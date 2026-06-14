<?php
/**
 * Phase 8 help chatbot — REST endpoint, matcher, rate limit, intent handlers.
 *
 * No external API. All replies come from inc/chatbot-knowledge.php or from
 * intent_* handlers that run live WP_Query lookups. Designed so a future
 * Phase 8b can layer an LLM fallback into foodmarket_chatbot_match() without
 * rewriting the REST layer.
 */
defined( 'ABSPATH' ) || exit;

const FOODMARKET_CHATBOT_NS              = 'foodmarket/v1';
const FOODMARKET_CHATBOT_ROUTE           = '/chatbot';
const FOODMARKET_CHATBOT_RATE_LIMIT      = 20;
const FOODMARKET_CHATBOT_RATE_WINDOW     = 5 * MINUTE_IN_SECONDS;
const FOODMARKET_CHATBOT_MIN_SCORE       = 2;
const FOODMARKET_CHATBOT_MAX_MESSAGE_LEN = 500;
const FOODMARKET_CHATBOT_VALID_CONTEXTS  = [ 'home', 'shop', 'product', 'cart', 'checkout', 'account', 'dashboard', 'store', 'other' ];

require_once __DIR__ . '/chatbot-knowledge.php';

/**
 * Resolve a legal/info page URL by slug, falling back to a numeric post ID.
 *
 * The KB used to hardcode get_permalink( 3|10|42|43 ) — those IDs are
 * seeding-order dependent and differ on production. Resolving by slug first
 * keeps the bot's links correct on any install.
 *
 * @param string $slug        Page slug (post_name).
 * @param int    $fallback_id Post ID to use if the slug can't be resolved.
 * @return string             Permalink, or '' if neither resolves.
 */
function foodmarket_legal_page_url( $slug, $fallback_id = 0 ) {
	$page = get_page_by_path( $slug );
	if ( $page ) {
		return (string) get_permalink( $page->ID );
	}
	return $fallback_id ? (string) get_permalink( (int) $fallback_id ) : '';
}

add_action( 'rest_api_init', function () {
	register_rest_route(
		FOODMARKET_CHATBOT_NS,
		FOODMARKET_CHATBOT_ROUTE,
		[
			'methods'             => 'POST',
			'callback'            => 'foodmarket_chatbot_rest_handler',
			'permission_callback' => 'foodmarket_chatbot_permission_check',
			'args'                => [
				'message'      => [ 'type' => 'string', 'required' => true ],
				'page_context' => [ 'type' => 'string', 'required' => false ],
				'history'      => [ 'type' => 'array',  'required' => false ],
			],
		]
	);
} );

/**
 * Require a valid wp_rest nonce. Works for logged-in users + guests with a
 * session cookie (WC sets one for cart-bearing visitors).
 */
function foodmarket_chatbot_permission_check( WP_REST_Request $request ) {
	$nonce = $request->get_header( 'X-WP-Nonce' );
	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new WP_Error( 'rest_forbidden', __( 'Invalid or missing nonce.', 'foodmarket-child' ), [ 'status' => 403 ] );
	}
	return true;
}

function foodmarket_chatbot_rest_handler( WP_REST_Request $request ) {
	// Rate limit.
	$rl = foodmarket_chatbot_check_rate_limit();
	if ( is_wp_error( $rl ) ) {
		return $rl;
	}

	// Sanitize input.
	$message      = sanitize_text_field( (string) $request->get_param( 'message' ) );
	$message      = mb_substr( $message, 0, FOODMARKET_CHATBOT_MAX_MESSAGE_LEN );
	$page_context = sanitize_key( (string) $request->get_param( 'page_context' ) );
	if ( ! in_array( $page_context, FOODMARKET_CHATBOT_VALID_CONTEXTS, true ) ) {
		$page_context = 'other';
	}

	if ( $message === '' ) {
		return new WP_REST_Response( foodmarket_chatbot_fallback_reply( $page_context, 'empty' ), 200 );
	}

	// Run matcher.
	$match = foodmarket_chatbot_match( $message, $page_context );

	// Resolve intent handler if present, otherwise use static answer.
	$entry = $match['entry'];
	if ( $entry && isset( $entry['intent'] ) ) {
		$handler = 'foodmarket_chatbot_intent_' . $entry['intent'];
		if ( function_exists( $handler ) ) {
			$payload = $handler();
			// Merge entry-level follow_ups underneath handler-provided ones.
			if ( ! empty( $entry['follow_ups'] ) ) {
				$payload['follow_ups'] = array_merge( $payload['follow_ups'] ?? [], $entry['follow_ups'] );
			}
		} else {
			$payload = foodmarket_chatbot_fallback_reply( $page_context, 'missing_handler' );
		}
	} elseif ( $entry ) {
		$payload = [
			'reply'      => $entry['answer'] ?? '',
			'follow_ups' => $entry['follow_ups'] ?? [],
			'sources'    => $entry['sources'] ?? [],
		];
	} else {
		$payload = foodmarket_chatbot_fallback_reply( $page_context, 'no_match' );
	}

	foodmarket_chatbot_log( $entry['id'] ?? '__fallback', $page_context );

	return new WP_REST_Response( $payload, 200 );
}

// ---------------------------------------------------------------------------
// Context detection (shared by widget template + JS localize)
// ---------------------------------------------------------------------------

/**
 * Resolve the current page into a context slug the matcher understands.
 * Used by the widget template + wp_localize_script so client and server agree.
 *
 * Dokan conditionals are guarded with function_exists — on some routes they
 * may not be loaded by wp_footer; we fall back to URL inspection.
 */
function foodmarket_chatbot_detect_context() {
	if ( is_admin() ) {
		return 'other';
	}
	if ( function_exists( 'is_front_page' ) && is_front_page() ) {
		return 'home';
	}
	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() || is_product_tag() ) ) {
		return 'shop';
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		return 'product';
	}
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		return 'cart';
	}
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		return 'checkout';
	}
	// Dokan dashboard — function_exists guard, fall back to URL.
	if ( function_exists( 'dokan_is_seller_dashboard' ) && dokan_is_seller_dashboard() ) {
		return 'dashboard';
	}
	if ( str_starts_with( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '/dashboard/' ) ) {
		return 'dashboard';
	}
	if ( function_exists( 'dokan_is_store_page' ) && dokan_is_store_page() ) {
		return 'store';
	}
	if ( str_starts_with( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '/store/' ) ) {
		return 'store';
	}
	// is_account_page() last because it returns true for /dashboard/ too on some setups.
	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		return 'account';
	}
	return 'other';
}

/**
 * Context-aware greeting for the seed bubble when the panel first opens.
 */
function foodmarket_chatbot_initial_greeting( $context ) {
	$greetings = [
		'home'      => '<p>Hi! I can help you find deals, explain how the marketplace works, or answer questions about pickup, refunds, anything else. What\'s up?</p>',
		'shop'      => '<p>Browsing the shop — need help? I can show you what expires today, explain urgency levels, or filter by category.</p>',
		'product'   => '<p>Got a question about this product? Allergens, expiry, payment — fire away.</p>',
		'cart'      => '<p>Help with checkout, payment, or pickup? I\'ve got you.</p>',
		'checkout'  => '<p>Almost done — got a question about payment or pickup?</p>',
		'account'   => '<p>I can help with your orders, refunds, login, or anything account-related.</p>',
		'dashboard' => '<p>Hi vendor! Ask me about adding products, payouts, commission, or how the urgency badge works.</p>',
		'store'     => '<p>Browsing this vendor. Ask me anything about the marketplace or this store.</p>',
		'other'     => '<p>Hi! How can I help?</p>',
	];
	return $greetings[ $context ] ?? $greetings['other'];
}

// ---------------------------------------------------------------------------
// Matcher
// ---------------------------------------------------------------------------

/**
 * Score every KB entry against the message + context, return the winner
 * (or null if no entry crossed the confidence threshold).
 *
 * @return array{ entry: array|null, score: int, runners_up: array }
 */
function foodmarket_chatbot_match( $message, $page_context ) {
	$kb     = foodmarket_chatbot_knowledge();
	$norm   = foodmarket_chatbot_normalize( $message );
	$scored = [];

	foreach ( $kb as $entry ) {
		// Track content score (keywords + patterns) separately from context bonus —
		// context alone must not be enough to cross the confidence threshold.
		$content_score = 0;

		// Keyword hits — keywords are normalized the same way as the message
		// so stemming applies symmetrically (e.g. KB 'spoiled' -> 'spoil' matches msg 'spoiled' -> 'spoil').
		if ( ! empty( $entry['keywords'] ) ) {
			foreach ( array_unique( $entry['keywords'] ) as $kw ) {
				$kw_norm = foodmarket_chatbot_normalize( $kw );
				if ( $kw_norm !== '' && str_contains( $norm, $kw_norm ) ) {
					$content_score += 1;
				}
			}
		}

		// Pattern hits — regex matches against the original (case-insensitive in pattern).
		if ( ! empty( $entry['patterns'] ) ) {
			foreach ( $entry['patterns'] as $pattern ) {
				if ( @preg_match( $pattern, $message ) === 1 ) {
					$content_score += 3;
				}
			}
		}

		$score = $content_score;

		// Context bonus only sweetens real matches — never wins on its own.
		// 'any' in contexts means "boost-eligible on every page".
		if ( $content_score > 0 && ! empty( $entry['contexts'] ) ) {
			$contexts = $entry['contexts'];
			if ( in_array( $page_context, $contexts, true ) || in_array( 'any', $contexts, true ) ) {
				$score += 2;
			}
		}

		if ( $score > 0 ) {
			$scored[] = [ 'entry' => $entry, 'score' => $score ];
		}
	}

	usort( $scored, fn( $a, $b ) => $b['score'] <=> $a['score'] );

	$winner = $scored[0] ?? null;
	if ( ! $winner || $winner['score'] < FOODMARKET_CHATBOT_MIN_SCORE ) {
		return [ 'entry' => null, 'score' => 0, 'runners_up' => $scored ];
	}

	return [
		'entry'      => $winner['entry'],
		'score'      => $winner['score'],
		'runners_up' => array_slice( $scored, 1, 3 ),
	];
}

/**
 * Lowercase, collapse whitespace, lightly stem plural / verb forms so the
 * keyword list doesn't have to enumerate every inflection.
 */
function foodmarket_chatbot_normalize( $message ) {
	$s = strtolower( $message );
	$s = preg_replace( '/[^\p{L}\p{N}\s]+/u', ' ', $s );
	$s = preg_replace( '/\s+/', ' ', trim( $s ) );

	// Light stemming on words > 4 chars: drop trailing -ing, -ed, -es, -s.
	$tokens = array_map( function ( $w ) {
		if ( mb_strlen( $w ) > 4 ) {
			$w = preg_replace( '/(ing|ed|es|s)$/', '', $w );
		}
		return $w;
	}, explode( ' ', $s ) );

	return implode( ' ', $tokens );
}

// ---------------------------------------------------------------------------
// Fallback + intent handlers
// ---------------------------------------------------------------------------

function foodmarket_chatbot_fallback_reply( $page_context, $reason = 'no_match' ) {
	$reply = '<p>I\'m not sure I understood that. Try one of these:</p>';
	return [
		'reply'      => $reply,
		'follow_ups' => foodmarket_chatbot_context_quick_replies( $page_context ),
		'sources'    => [],
	];
}

/**
 * 3 quick-reply chips that make sense for the given page context. Derived
 * from KB entries whose contexts include $page_context or 'any'.
 */
function foodmarket_chatbot_context_quick_replies( $page_context ) {
	$universal = [
		[ 'label' => 'How does Smart Food Rescue work?', 'query' => 'how does it work' ],
		[ 'label' => 'What do urgency colors mean?',     'query' => 'what do urgency colors mean' ],
		[ 'label' => 'How do I pay?',                    'query' => 'how do i pay' ],
	];

	$by_context = [
		'product'   => [ [ 'label' => 'Is near-expiry food safe?', 'query' => 'is near expiry food safe' ] ],
		'cart'      => [ [ 'label' => 'What payment methods?',     'query' => 'how do i pay' ] ],
		'checkout'  => [ [ 'label' => 'Is my card secure?',        'query' => 'how do i pay' ] ],
		'shop'      => [ [ 'label' => 'Show me what expires today', 'query' => 'what expires today' ] ],
		'home'      => [ [ 'label' => 'Show me the cheapest deals', 'query' => 'show me the cheapest deals' ] ],
		'dashboard' => [ [ 'label' => 'How does the payout work?', 'query' => 'how do i get paid' ] ],
	];

	$picks = $by_context[ $page_context ] ?? [];
	foreach ( $universal as $u ) {
		if ( count( $picks ) >= 3 ) {
			break;
		}
		$picks[] = $u;
	}
	return array_slice( $picks, 0, 3 );
}

/**
 * Intent: products expiring today. Returns up to 5 with title, vendor, price.
 */
function foodmarket_chatbot_intent_expiring_today() {
	$today = current_time( 'Y-m-d' );
	$q = new WP_Query( [
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 5,
		'meta_query'     => [
			[ 'key' => '_foodmarket_expiry_date', 'value' => $today, 'compare' => '=' ],
		],
		'no_found_rows'  => true,
	] );

	if ( ! $q->have_posts() ) {
		return [
			'reply'      => '<p>Nothing on the platform expires today. Check tomorrow\'s critical deals on the shop page.</p>',
			'follow_ups' => [ [ 'label' => 'Browse the shop', 'query' => 'where is the shop' ] ],
			'sources'    => [ [ 'title' => 'Shop', 'url' => get_permalink( wc_get_page_id( 'shop' ) ) ] ],
		];
	}

	$items = '<ul class="fm-chatbot__product-list">';
	foreach ( $q->posts as $post ) {
		$product = wc_get_product( $post->ID );
		if ( ! $product ) {
			continue;
		}
		$vendor       = get_user_by( 'id', (int) $post->post_author );
		$vendor_label = $vendor ? esc_html( $vendor->display_name ) : 'Unknown vendor';
		$items .= sprintf(
			'<li><a href="%1$s">%2$s</a> — %3$s <span class="fm-chatbot__price">%4$s</span></li>',
			esc_url( get_permalink( $post->ID ) ),
			esc_html( $product->get_name() ),
			$vendor_label,
			wp_kses_post( $product->get_price_html() )
		);
	}
	$items .= '</ul>';

	return [
		'reply'      => '<p>Expiring today — grab these now:</p>' . $items,
		'follow_ups' => [
			[ 'label' => 'Show me the cheapest deals', 'query' => 'show me the cheapest deals' ],
			[ 'label' => 'What do urgency colors mean?', 'query' => 'what do urgency colors mean' ],
		],
		'sources'    => [],
	];
}

/**
 * Intent: cheapest 5 active products by sale price ascending.
 */
function foodmarket_chatbot_intent_cheapest_now() {
	$q = new WP_Query( [
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 5,
		'meta_key'       => '_sale_price',
		'orderby'        => 'meta_value_num',
		'order'          => 'ASC',
		'meta_query'     => [
			[ 'key' => '_sale_price', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' ],
		],
		'no_found_rows'  => true,
	] );

	if ( ! $q->have_posts() ) {
		return [
			'reply'      => '<p>No active deals right now — check back soon.</p>',
			'follow_ups' => [],
			'sources'    => [],
		];
	}

	$items = '<ul class="fm-chatbot__product-list">';
	$shown = 0;
	foreach ( $q->posts as $post ) {
		$product = wc_get_product( $post->ID );
		// Skip products whose sale isn't actually active (e.g. expired/scheduled
		// sale dates) — the _sale_price meta can linger after a sale ends.
		if ( ! $product || ! $product->is_on_sale() ) {
			continue;
		}
		$items .= sprintf(
			'<li><a href="%1$s">%2$s</a> <span class="fm-chatbot__price">%3$s</span></li>',
			esc_url( get_permalink( $post->ID ) ),
			esc_html( $product->get_name() ),
			wp_kses_post( $product->get_price_html() )
		);
		$shown++;
	}
	$items .= '</ul>';

	if ( ! $shown ) {
		return [
			'reply'      => '<p>No active deals right now — check back soon.</p>',
			'follow_ups' => [],
			'sources'    => [],
		];
	}

	return [
		'reply'      => '<p>The cheapest deals on the platform right now:</p>' . $items,
		'follow_ups' => [
			[ 'label' => 'What expires today?', 'query' => 'what expires today' ],
		],
		'sources'    => [],
	];
}

/**
 * Intent: list all approved vendors with their city.
 */
function foodmarket_chatbot_intent_list_vendors() {
	$vendors = get_users( [
		'role'   => 'seller',
		'number' => 20,
	] );

	if ( ! $vendors ) {
		return [
			'reply'      => '<p>No vendors registered yet.</p>',
			'follow_ups' => [],
			'sources'    => [],
		];
	}

	$items = '<ul class="fm-chatbot__vendor-list">';
	foreach ( $vendors as $vendor ) {
		$store_url = function_exists( 'dokan_get_store_url' ) ? dokan_get_store_url( $vendor->ID ) : home_url( '/' );
		$city      = function_exists( 'foodmarket_get_vendor_city' ) ? foodmarket_get_vendor_city( $vendor->ID ) : '';
		$store     = function_exists( 'dokan_get_store_info' ) ? dokan_get_store_info( $vendor->ID ) : [];
		$name      = ! empty( $store['store_name'] ) ? $store['store_name'] : $vendor->display_name;
		$items .= sprintf(
			'<li><a href="%1$s">%2$s</a>%3$s</li>',
			esc_url( $store_url ),
			esc_html( $name ),
			$city ? ' — ' . esc_html( $city ) : ''
		);
	}
	$items .= '</ul>';

	return [
		'reply'      => '<p>Our active vendors:</p>' . $items,
		'follow_ups' => [],
		'sources'    => [],
	];
}

// ---------------------------------------------------------------------------
// Rate limit + logging
// ---------------------------------------------------------------------------

/**
 * 20 messages per 5 minutes per IP hash. Returns WP_Error on 429.
 */
function foodmarket_chatbot_check_rate_limit() {
	$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
	$ip_hash  = substr( hash( 'sha256', $ip . wp_salt( 'auth' ) ), 0, 16 );
	$key      = "fm_chatbot_rl_{$ip_hash}";
	$count    = (int) get_transient( $key );

	if ( $count >= FOODMARKET_CHATBOT_RATE_LIMIT ) {
		return new WP_Error(
			'rest_too_many_requests',
			__( 'You\'re sending messages too fast. Take a short break and try again in a few minutes.', 'foodmarket-child' ),
			[ 'status' => 429 ]
		);
	}

	set_transient( $key, $count + 1, FOODMARKET_CHATBOT_RATE_WINDOW );
	return true;
}

/**
 * Opt-in ring buffer log for matcher-tuning. Off by default — enable with:
 *   add_filter( 'foodmarket_chatbot_logging_enabled', '__return_true' );
 *
 * Stores only [timestamp, matched_id, context]. NEVER stores the message
 * text or the IP — see decisions log.
 */
function foodmarket_chatbot_log( $matched_id, $page_context ) {
	if ( ! apply_filters( 'foodmarket_chatbot_logging_enabled', false ) ) {
		return;
	}
	$log = get_transient( 'fm_chatbot_log' ) ?: [];
	array_unshift( $log, [
		'ts'  => current_time( 'mysql' ),
		'id'  => (string) $matched_id,
		'ctx' => (string) $page_context,
	] );
	$log = array_slice( $log, 0, 200 );
	set_transient( 'fm_chatbot_log', $log, DAY_IN_SECONDS );
}
