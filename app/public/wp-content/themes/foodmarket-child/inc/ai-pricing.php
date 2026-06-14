<?php
/**
 * AI Smart Discount Suggestions (Phase 8 Sub-step 3).
 *
 * Provides an "AI Suggestion" panel on the Dokan product-edit form for
 * Smart and Pro tier vendors. Calls the Anthropic Messages API via
 * inc/ai-helpers.php and returns a discount percentage + reasoning.
 *
 * For Saver and None tier vendors the same slot renders an upgrade card.
 */

defined( 'ABSPATH' ) || exit;

const FOODMARKET_AI_PRICING_CACHE_TTL = DAY_IN_SECONDS;
const FOODMARKET_AI_PRICING_NONCE     = 'foodmarket_ai_suggest';

/* -----------------------------------------------------------------------------
 * AJAX endpoint
 * -------------------------------------------------------------------------- */

add_action( 'wp_ajax_foodmarket_ai_suggest_discount', 'foodmarket_ai_suggest_discount_handler' );

function foodmarket_ai_suggest_discount_handler() {
	if ( ! check_ajax_referer( FOODMARKET_AI_PRICING_NONCE, '_wpnonce', false ) ) {
		wp_send_json_error( [ 'message' => 'Session expired. Please refresh the page.' ], 403 );
	}
	if ( ! current_user_can( 'foodmarket_ai_tools' ) ) {
		wp_send_json_error( [ 'message' => 'AI suggestions are available with the Smart and Pro tiers.' ], 403 );
	}

	$user_id = get_current_user_id();

	$product_id    = isset( $_POST['product_id'] ) ? (int) $_POST['product_id'] : 0;
	$title         = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
	$category_id   = isset( $_POST['category_term_id'] ) ? (int) $_POST['category_term_id'] : 0;
	$regular_price = isset( $_POST['regular_price'] )
		? (float) str_replace( ',', '.', (string) wp_unslash( $_POST['regular_price'] ) )
		: 0;
	$expiry_date   = isset( $_POST['expiry_date'] ) ? sanitize_text_field( wp_unslash( $_POST['expiry_date'] ) ) : '';

	if ( $title === '' || $regular_price <= 0 ) {
		wp_send_json_error( [ 'message' => 'Please fill in the product title and regular price first.' ], 400 );
	}
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $expiry_date ) ) {
		wp_send_json_error( [ 'message' => 'Please pick a valid expiry date first.' ], 400 );
	}

	$cache_key = 'foodmarket_ai_sugg_' . $user_id . '_' . md5(
		$product_id . '|' . $title . '|' . number_format( $regular_price, 2, '.', '' ) . '|' . $expiry_date . '|' . $category_id
	);
	$cached = get_transient( $cache_key );
	if ( is_array( $cached ) && isset( $cached['discount_pct'] ) ) {
		// Cache hits are free — served before the daily-quota gate.
		wp_send_json_success( $cached + [ 'cached' => true ] );
	}

	// Quota gates real API calls only (checked after the cache miss above).
	if ( ! foodmarket_ai_rate_check( $user_id ) ) {
		wp_send_json_error( [ 'message' => 'Daily AI quota reached. Please try again tomorrow.' ], 429 );
	}

	$days_until_expiry = foodmarket_ai_days_until_expiry( $expiry_date );
	$category_name     = foodmarket_ai_category_name( $category_id );
	$vendor_avg        = foodmarket_ai_vendor_avg_discount( $user_id, $category_id );
	$market_avg        = foodmarket_ai_market_avg_discount( $days_until_expiry );

	$system = 'You are a pricing assistant for a near-expiry food marketplace in Greece. Suggest a discount percentage that maximizes sell-through while preserving vendor margin. Always respond in valid JSON.';

	$user_msg = sprintf(
		"Product: %s\nCategory: %s\nDays until expiry: %d\nRegular price: €%s\nVendor's historical avg discount for this category: %s%%\nMarketplace avg discount at this urgency level: %s%%\n\nRespond with: {\"discount_pct\": <integer 10-70>, \"reasoning\": \"<one sentence in English, max 20 words>\"}",
		$title,
		$category_name !== '' ? $category_name : 'unknown',
		$days_until_expiry,
		number_format( $regular_price, 2, '.', '' ),
		$vendor_avg !== null ? (int) $vendor_avg : 'unknown',
		$market_avg !== null ? (int) $market_avg : 'unknown'
	);

	$res = foodmarket_call_anthropic( $system, $user_msg, [ 'max_tokens' => 200 ] );
	if ( ! $res['ok'] ) {
		wp_send_json_error( [ 'message' => 'AI is unavailable right now. Please try again in a moment.' ], 502 );
	}

	$parsed = foodmarket_ai_parse_suggestion( $res['text'] );
	if ( ! $parsed ) {
		error_log( '[foodmarket-ai] suggestion parse failed: ' . $res['text'] );
		wp_send_json_error( [ 'message' => 'AI response was malformed. Please try again.' ], 502 );
	}

	foodmarket_ai_rate_increment( $user_id );
	set_transient( $cache_key, $parsed, FOODMARKET_AI_PRICING_CACHE_TTL );

	wp_send_json_success( $parsed + [ 'cached' => false ] );
}

/* -----------------------------------------------------------------------------
 * Context computation helpers
 * -------------------------------------------------------------------------- */

function foodmarket_ai_days_until_expiry( $expiry_date ) {
	try {
		$today = new DateTimeImmutable( 'today', wp_timezone() );
		$exp   = new DateTimeImmutable( $expiry_date, wp_timezone() );
	} catch ( Exception $e ) {
		return 0;
	}
	$diff = (int) $today->diff( $exp )->format( '%r%a' );
	return max( 0, $diff );
}

function foodmarket_ai_category_name( $category_id ) {
	if ( ! $category_id ) {
		return '';
	}
	$term = get_term( $category_id, 'product_cat' );
	if ( ! $term || is_wp_error( $term ) ) {
		return '';
	}
	return $term->name;
}

/**
 * Vendor's avg discount across their last 10 published products in this category.
 * Returns int|null (null when not enough data).
 */
function foodmarket_ai_vendor_avg_discount( $vendor_id, $category_id ) {
	$args = [
		'post_type'      => 'product',
		'author'         => $vendor_id,
		'post_status'    => [ 'publish', 'pending' ],
		'posts_per_page' => 10,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'fields'         => 'ids',
		'no_found_rows'  => true,
	];
	if ( $category_id ) {
		$args['tax_query'] = [
			[ 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => (int) $category_id ],
		];
	}
	$pids = get_posts( $args );
	if ( ! $pids ) {
		return null;
	}
	$sum = 0;
	$n   = 0;
	foreach ( $pids as $pid ) {
		$product = wc_get_product( $pid );
		if ( ! $product ) {
			continue;
		}
		$r = (float) $product->get_regular_price();
		$s = (float) $product->get_sale_price();
		if ( $r > 0 && $s > 0 && $s < $r ) {
			$sum += ( $r - $s ) / $r * 100;
			$n++;
		}
	}
	return $n ? (int) round( $sum / $n ) : null;
}

/**
 * Marketplace-wide avg discount in the same urgency bucket as the candidate.
 * Buckets: critical (<=2 days), soon (3-5), normal (6+). Cached 1h per bucket.
 */
function foodmarket_ai_market_avg_discount( $days_until_expiry ) {
	$bucket    = foodmarket_ai_urgency_bucket( $days_until_expiry );
	$cache_key = 'foodmarket_ai_market_avg_' . $bucket;
	$cached    = get_transient( $cache_key );
	if ( $cached !== false ) {
		return $cached === '__null__' ? null : (int) $cached;
	}

	$pids = get_posts( [
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 60,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => [
			[ 'key' => FOODMARKET_META_EXPIRY, 'compare' => 'EXISTS' ],
		],
	] );
	$today = strtotime( 'today' );
	$sum   = 0;
	$n     = 0;
	foreach ( $pids as $pid ) {
		$expiry = get_post_meta( $pid, FOODMARKET_META_EXPIRY, true );
		if ( ! $expiry ) {
			continue;
		}
		$days = (int) round( ( strtotime( $expiry ) - $today ) / DAY_IN_SECONDS );
		if ( foodmarket_ai_urgency_bucket( $days ) !== $bucket ) {
			continue;
		}
		$product = wc_get_product( $pid );
		if ( ! $product ) {
			continue;
		}
		$r = (float) $product->get_regular_price();
		$s = (float) $product->get_sale_price();
		if ( $r > 0 && $s > 0 && $s < $r ) {
			$sum += ( $r - $s ) / $r * 100;
			$n++;
		}
	}
	$avg = $n ? (int) round( $sum / $n ) : null;
	set_transient( $cache_key, $avg === null ? '__null__' : $avg, HOUR_IN_SECONDS );
	return $avg;
}

function foodmarket_ai_urgency_bucket( $days ) {
	if ( $days <= 2 ) {
		return 'critical';
	}
	if ( $days <= 5 ) {
		return 'soon';
	}
	return 'normal';
}

/**
 * Pull discount_pct + reasoning out of the model's response. Tolerant of code
 * fences and extra prose around the JSON object.
 */
function foodmarket_ai_parse_suggestion( $text ) {
	$text = trim( (string) $text );
	if ( strpos( $text, '```' ) !== false ) {
		$text = preg_replace( '/```(?:json)?\s*(.+?)\s*```/s', '$1', $text );
	}
	if ( ! preg_match( '/\{[\s\S]*\}/', $text, $m ) ) {
		return null;
	}
	$data = json_decode( $m[0], true );
	if ( ! is_array( $data ) || ! isset( $data['discount_pct'], $data['reasoning'] ) ) {
		return null;
	}
	$pct       = (int) $data['discount_pct'];
	$pct       = max( 0, min( 99, $pct ) );
	$reasoning = sanitize_text_field( (string) $data['reasoning'] );
	if ( $reasoning === '' ) {
		return null;
	}
	return [
		'discount_pct' => $pct,
		'reasoning'    => $reasoning,
	];
}

/* -----------------------------------------------------------------------------
 * Frontend — AI panel on Dokan product edit + new product
 *
 * Hooked at priority 5 so it renders BEFORE inc/custom-fields.php's
 * "Foodmarket Fields" block (default priority 10).
 * -------------------------------------------------------------------------- */

// Edit screen only. The add-product popup is a client-side Underscore.js template
// rendered after page load, so ai-pricing.js's one-shot init() can't bind to a panel
// inside it — and the old `dokan_new_product_after_inventory_variants` hook doesn't
// exist in Dokan 5.0.3 anyway. AI suggestions are offered once the product exists.
add_action( 'dokan_product_edit_after_pricing', 'foodmarket_render_ai_panel_edit', 5, 2 );

function foodmarket_render_ai_panel_edit( $post, $post_id ) {
	foodmarket_render_ai_panel( (int) $post_id );
}

function foodmarket_render_ai_panel( $post_id ) {
	if ( current_user_can( 'foodmarket_ai_tools' ) ) {
		foodmarket_render_ai_panel_active( $post_id );
	} else {
		foodmarket_render_ai_panel_upgrade();
	}
}

function foodmarket_render_ai_panel_active( $post_id ) {
	?>
	<div class="fm-ai-panel" data-fm-ai-panel data-product-id="<?php echo (int) $post_id; ?>">
		<div class="fm-ai-panel__head">
			<span class="fm-ai-panel__icon" aria-hidden="true">&#10024;</span>
			<h4 class="fm-ai-panel__title"><?php esc_html_e( 'AI Discount Suggestion', 'foodmarket-child' ); ?></h4>
		</div>
		<p class="fm-ai-panel__desc"><?php esc_html_e( 'Get a data-driven discount recommendation based on your category, expiry urgency, and historical pricing.', 'foodmarket-child' ); ?></p>
		<button type="button" class="dokan-btn dokan-btn-theme fm-ai-panel__btn" data-fm-ai-trigger>
			<?php esc_html_e( 'Suggest discount %', 'foodmarket-child' ); ?>
		</button>
		<div class="fm-ai-panel__result" data-fm-ai-result hidden></div>
	</div>
	<?php
}

function foodmarket_render_ai_panel_upgrade() {
	$tier        = function_exists( 'foodmarket_get_premium_tier' ) ? foodmarket_get_premium_tier() : 'none';
	$upgrade_url = home_url( '/dashboard/upgrade-premium/' );
	$cta_tier    = $tier === 'saver' ? 'pro' : 'smart'; // Saver upgrades to Pro; None enters at Smart.

	if ( $tier === 'saver' ) {
		$title = __( 'Upgrade to Pro to unlock AI', 'foodmarket-child' );
		$desc  = __( "You're already a Premium vendor — add AI Smart Discount Suggestions by switching to the Pro tier.", 'foodmarket-child' );
	} else {
		$title = __( 'AI Smart Discount', 'foodmarket-child' );
		$desc  = sprintf(
			/* translators: %1$s and %2$s wrap tier names in <strong>. */
			__( 'Get instant pricing recommendations with the %1$sSmart%2$s and %1$sPro%2$s tiers.', 'foodmarket-child' ),
			'<strong>',
			'</strong>'
		);
	}
	?>
	<div class="fm-ai-panel fm-ai-panel--upgrade" data-fm-target-tier="<?php echo esc_attr( $cta_tier ); ?>">
		<div class="fm-ai-panel__head">
			<span class="fm-ai-panel__icon" aria-hidden="true">&#10024;</span>
			<h4 class="fm-ai-panel__title"><?php echo esc_html( $title ); ?></h4>
		</div>
		<p class="fm-ai-panel__desc"><?php echo wp_kses( $desc, [ 'strong' => [] ] ); ?></p>
		<a href="<?php echo esc_url( add_query_arg( 'tier', $cta_tier, $upgrade_url ) ); ?>" class="dokan-btn dokan-btn-theme fm-ai-panel__btn">
			<?php esc_html_e( 'Upgrade →', 'foodmarket-child' ); ?>
		</a>
	</div>
	<?php
}

/* -----------------------------------------------------------------------------
 * Enqueue ai-pricing.js on the seller dashboard (only for users with AI cap).
 * -------------------------------------------------------------------------- */

add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'dokan_is_seller_dashboard' ) || ! dokan_is_seller_dashboard() ) {
		return;
	}
	if ( ! current_user_can( 'foodmarket_ai_tools' ) ) {
		return;
	}
	$uri     = get_stylesheet_directory_uri();
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_script( 'foodmarket-ai-pricing', $uri . '/assets/js/ai-pricing.js', [], $version, true );
	wp_localize_script( 'foodmarket-ai-pricing', 'fmAiPricing', [
		'ajax_url' => admin_url( 'admin-ajax.php' ),
		'nonce'    => wp_create_nonce( FOODMARKET_AI_PRICING_NONCE ),
	] );
}, 25 );
