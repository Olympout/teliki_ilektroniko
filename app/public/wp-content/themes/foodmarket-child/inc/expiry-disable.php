<?php
/**
 * Auto-disable expired products.
 *
 * A daily job moves any published product whose expiry date has passed to
 * `draft` status — so it disappears from the shop and the vendor store page
 * but is NOT deleted. The owning vendor gets a branded email listing what was
 * paused and a direct link to update the expiry date and republish.
 *
 * "Disabled" is deliberately modelled as WooCommerce draft status: draft
 * products are excluded from all front-end product queries automatically, yet
 * remain editable in the vendor's Dokan dashboard. Re-publishing clears the
 * marker meta set here.
 */
defined( 'ABSPATH' ) || exit;

defined( 'FOODMARKET_META_EXPIRY' ) || define( 'FOODMARKET_META_EXPIRY', '_foodmarket_expiry_date' );

const FOODMARKET_EXPIRY_CRON_HOOK   = 'foodmarket_disable_expired_products';
const FOODMARKET_META_EXPIRED_FLAG  = '_foodmarket_expired_disabled'; // unix ts when auto-paused

/* =============================================================
 *  Scheduling
 * ============================================================= */

add_action( 'init', 'foodmarket_expiry_schedule_cron' );
function foodmarket_expiry_schedule_cron() {
	if ( wp_next_scheduled( FOODMARKET_EXPIRY_CRON_HOOK ) ) {
		return;
	}
	// First run at the next 00:15 in the site's timezone, then daily.
	try {
		$first = new DateTimeImmutable( 'tomorrow 00:15', wp_timezone() );
		$ts    = $first->getTimestamp();
	} catch ( Exception $e ) {
		$ts = time() + DAY_IN_SECONDS;
	}
	wp_schedule_event( $ts, 'daily', FOODMARKET_EXPIRY_CRON_HOOK );
}

// Clean up the schedule if this theme is switched away.
add_action( 'switch_theme', function () {
	wp_clear_scheduled_hook( FOODMARKET_EXPIRY_CRON_HOOK );
} );

add_action( FOODMARKET_EXPIRY_CRON_HOOK, 'foodmarket_disable_expired_products' );

const FOODMARKET_EXPIRY_CATCHUP_OPT = 'foodmarket_expiry_catchup_last'; // unix ts of last opportunistic run

/**
 * Demo-reliability net for the auto-pause.
 *
 * WP-Cron only fires on site traffic, so on a quiet site the daily pause can lag
 * and an expired item can briefly linger in the shop. This runs the SAME check
 * opportunistically on a normal page load — at most once an hour, and never during
 * cron / AJAX / REST / WP-CLI — so expired products get paused promptly during a
 * live demo without depending on an external system cron.
 *
 * The owning vendor is still the one who must fix it: the pause only hides the
 * product + emails the vendor a "set a new expiry date and relist" link. This net
 * just guarantees the pause happens. Production should still add a real system cron
 * (see CLAUDE.md → Pre-Launch Action Items); this is a safety net, not a replacement.
 */
add_action( 'init', 'foodmarket_expiry_catchup_maybe_run', 20 );
function foodmarket_expiry_catchup_maybe_run() {
	if ( wp_doing_cron()
		|| wp_doing_ajax()
		|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
		|| ( defined( 'WP_CLI' ) && WP_CLI )
	) {
		return;
	}

	$last = (int) get_option( FOODMARKET_EXPIRY_CATCHUP_OPT, 0 );
	if ( ( time() - $last ) < HOUR_IN_SECONDS ) {
		return;
	}

	// Stamp first so a slow/erroring run can't be retried on every request this hour.
	update_option( FOODMARKET_EXPIRY_CATCHUP_OPT, time(), false );
	foodmarket_disable_expired_products();
}

// When a vendor republishes a product, drop the auto-paused marker.
add_action( 'transition_post_status', 'foodmarket_expiry_clear_flag_on_publish', 10, 3 );
function foodmarket_expiry_clear_flag_on_publish( $new_status, $old_status, $post ) {
	if ( ! $post || $post->post_type !== 'product' ) {
		return;
	}
	if ( $new_status === 'publish' && $old_status !== 'publish' ) {
		delete_post_meta( $post->ID, FOODMARKET_META_EXPIRED_FLAG );
	}
}

/* =============================================================
 *  Core: find + pause expired products, notify vendors
 * ============================================================= */

/**
 * Pause every published product past its expiry date and email each owner.
 *
 * @return int Number of products paused.
 */
function foodmarket_disable_expired_products() {
	$today = ( new DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );

	$q = new WP_Query( [
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		// Candidates: has a non-empty expiry that is strictly before today.
		'meta_query'     => [
			'relation' => 'AND',
			[ 'key' => FOODMARKET_META_EXPIRY, 'value' => '', 'compare' => '!=' ],
			[ 'key' => FOODMARKET_META_EXPIRY, 'value' => $today, 'compare' => '<', 'type' => 'DATE' ],
		],
	] );

	if ( empty( $q->posts ) ) {
		return 0;
	}

	$by_vendor = []; // vendor_id => [ [ id, name, expiry, days_ago, edit_url ], ... ]
	$paused    = 0;

	foreach ( $q->posts as $pid ) {
		// Re-validate in PHP — never pause a product without a real, past expiry.
		$days = foodmarket_days_until_expiry( $pid );
		if ( $days === null || $days >= 0 ) {
			continue;
		}

		$product = wc_get_product( $pid );
		if ( ! $product ) {
			continue;
		}

		$product->set_status( 'draft' );
		$product->save();
		update_post_meta( $pid, FOODMARKET_META_EXPIRED_FLAG, time() );
		$paused++;

		$vendor_id = (int) get_post_field( 'post_author', $pid );
		$by_vendor[ $vendor_id ][] = [
			'id'       => $pid,
			'name'     => get_the_title( $pid ),
			'expiry'   => foodmarket_get_expiry_date( $pid ),
			'days_ago' => abs( (int) $days ),
			'edit_url' => foodmarket_expiry_vendor_edit_url( $pid, $vendor_id ),
		];
	}

	foreach ( $by_vendor as $vendor_id => $products ) {
		foodmarket_send_expired_products_email( $vendor_id, $products );
	}

	return $paused;
}

/**
 * Best link for a vendor to fix + relist one of their products.
 */
function foodmarket_expiry_vendor_edit_url( $product_id, $vendor_id ) {
	if ( function_exists( 'dokan_edit_product_url' ) ) {
		return dokan_edit_product_url( $product_id );
	}
	if ( function_exists( 'dokan_get_navigation_url' ) ) {
		return dokan_get_navigation_url( 'products' );
	}
	return admin_url( 'post.php?post=' . (int) $product_id . '&action=edit' );
}

/* =============================================================
 *  Vendor notification email
 * ============================================================= */

/**
 * Send one branded email to a vendor listing the products that were paused.
 *
 * @param int   $vendor_id
 * @param array $products  Rows from foodmarket_disable_expired_products().
 */
function foodmarket_send_expired_products_email( $vendor_id, $products ) {
	$user = get_userdata( $vendor_id );
	if ( ! $user || ! is_email( $user->user_email ) || empty( $products ) ) {
		return;
	}

	$store_name = get_user_meta( $vendor_id, 'dokan_store_name', true ) ?: $user->display_name;
	$count      = count( $products );

	$subject = sprintf(
		/* translators: %d: number of products. */
		_n( '%d product paused — past its expiry date', '%d products paused — past their expiry date', $count, 'foodmarket-child' ),
		$count
	);
	$heading = __( 'Expired products paused', 'foodmarket-child' );

	$rows = '';
	foreach ( $products as $p ) {
		$rows .= sprintf(
			'<tr>
				<td style="padding:8px 12px;border-bottom:1px solid #eee;">%1$s</td>
				<td style="padding:8px 12px;border-bottom:1px solid #eee;white-space:nowrap;">%2$s</td>
				<td style="padding:8px 12px;border-bottom:1px solid #eee;white-space:nowrap;">%3$s</td>
				<td style="padding:8px 12px;border-bottom:1px solid #eee;"><a href="%4$s" style="color:#004F37;font-weight:600;">%5$s</a></td>
			</tr>',
			esc_html( $p['name'] ),
			esc_html( $p['expiry'] ),
			esc_html( sprintf( _n( '%d day ago', '%d days ago', $p['days_ago'], 'foodmarket-child' ), $p['days_ago'] ) ),
			esc_url( $p['edit_url'] ),
			esc_html__( 'Update & relist', 'foodmarket-child' )
		);
	}

	$body  = '<p>' . sprintf(
		/* translators: %s: store name. */
		esc_html__( 'Hi %s,', 'foodmarket-child' ),
		esc_html( $store_name )
	) . '</p>';
	$body .= '<p>' . esc_html(
		_n(
			'The following product passed its expiry date, so we automatically paused it. Selling food past its expiry date isn\'t allowed, so it has been hidden from the shop and your store page.',
			'The following products passed their expiry date, so we automatically paused them. Selling food past its expiry date isn\'t allowed, so they have been hidden from the shop and your store page.',
			$count,
			'foodmarket-child'
		)
	) . '</p>';

	$body .= '<table cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;margin:16px 0;">
		<thead><tr>
			<th align="left" style="padding:8px 12px;border-bottom:2px solid #004F37;">' . esc_html__( 'Product', 'foodmarket-child' ) . '</th>
			<th align="left" style="padding:8px 12px;border-bottom:2px solid #004F37;">' . esc_html__( 'Expiry', 'foodmarket-child' ) . '</th>
			<th align="left" style="padding:8px 12px;border-bottom:2px solid #004F37;">' . esc_html__( 'Expired', 'foodmarket-child' ) . '</th>
			<th align="left" style="padding:8px 12px;border-bottom:2px solid #004F37;"></th>
		</tr></thead>
		<tbody>' . $rows . '</tbody>
	</table>';

	$body .= '<p><strong>' . esc_html__( 'Nothing was deleted.', 'foodmarket-child' ) . '</strong> '
		. esc_html__( 'Your products are saved as drafts. To list one again, open it, set a new expiry date in the future, and republish.', 'foodmarket-child' ) . '</p>';

	$mailer = WC()->mailer();
	// Deliberately NOT calling WC_Emails::style_inline(): its CSS inliner hard-
	// crashes the PHP process on this environment. wrap_message() gives the
	// branded header/footer, and the table + links below carry their own inline
	// styles, so the notification renders fine without the inliner.
	$content = $mailer->wrap_message( $heading, $body );

	$mailer->send(
		$user->user_email,
		$subject,
		$content,
		"Content-Type: text/html\r\n"
	);
}
