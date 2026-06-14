<?php
/**
 * Premium Upgrade CTA + 3-tier landing page (Phase 8 Sub-step 4).
 *
 * Adds:
 *  - Dokan dashboard subpage at /dashboard/upgrade-premium/
 *  - Sidebar nav entry "✨ Become Premium" (or tier-aware variant)
 *  - Full-width upgrade banner on every dashboard page (dismissable, re-shows
 *    after 7 days)
 *  - Tier-tagged interest form + admin email notification
 *
 * Pro-tier vendors see NO upgrade CTAs anywhere — they're already on the top
 * tier. Saver/Smart vendors see "Upgrade to Pro" prompts targeted at the
 * specific benefit they lack (AI / commission).
 */

defined( 'ABSPATH' ) || exit;

const FOODMARKET_UPGRADE_BANNER_DISMISS_DAYS = 7;
const FOODMARKET_UPGRADE_NONCE_INTEREST      = 'foodmarket_upgrade_interest';
const FOODMARKET_UPGRADE_NONCE_DISMISS       = 'foodmarket_upgrade_dismiss';
const FOODMARKET_UPGRADE_QUERY_VAR           = 'upgrade-premium';

/* -----------------------------------------------------------------------------
 * Dokan subpage registration
 * -------------------------------------------------------------------------- */

add_filter( 'dokan_query_var_filter', function ( $vars ) {
	$vars[] = FOODMARKET_UPGRADE_QUERY_VAR;
	return $vars;
} );

add_filter( 'dokan_get_dashboard_nav', function ( $urls ) {
	if ( ! is_user_logged_in() ) {
		return $urls;
	}
	$tier = foodmarket_get_premium_tier();
	if ( $tier === 'pro' ) {
		return $urls; // Pro vendors don't need an upgrade entry.
	}
	$title = $tier === 'none'
		? __( '✨ Become Premium', 'foodmarket-child' )
		: __( '✨ Upgrade to Pro', 'foodmarket-child' );

	$urls[ FOODMARKET_UPGRADE_QUERY_VAR ] = [
		'title' => $title,
		'icon'  => '<i class="fas fa-star"></i>',
		'url'   => dokan_get_navigation_url( FOODMARKET_UPGRADE_QUERY_VAR ),
		'pos'   => 5,
	];
	return $urls;
} );

add_action( 'dokan_load_custom_template', function ( $query_vars ) {
	if ( ! isset( $query_vars[ FOODMARKET_UPGRADE_QUERY_VAR ] ) ) {
		return;
	}
	get_template_part( 'template-parts/upgrade-cta' );
} );

/* -----------------------------------------------------------------------------
 * Dashboard banner
 * -------------------------------------------------------------------------- */

add_action( 'dokan_dashboard_content_before', 'foodmarket_render_upgrade_banner', 5 );

function foodmarket_render_upgrade_banner() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	$user = wp_get_current_user();
	if ( ! in_array( 'seller', (array) $user->roles, true ) ) {
		return;
	}
	$tier = foodmarket_get_premium_tier( $user->ID );
	if ( $tier === 'pro' ) {
		return; // Pro vendors see nothing.
	}
	if ( foodmarket_upgrade_banner_dismissed( $user->ID ) ) {
		return;
	}

	// Skip the banner on the upgrade page itself — it's redundant alongside the
	// hero of the page they're already viewing.
	global $wp;
	if ( isset( $wp->query_vars[ FOODMARKET_UPGRADE_QUERY_VAR ] ) ) {
		return;
	}

	set_query_var( 'fm_banner_tier', $tier );
	get_template_part( 'template-parts/upgrade-banner' );
}

function foodmarket_upgrade_banner_dismissed( $user_id ) {
	$dismissed = get_user_meta( $user_id, '_foodmarket_premium_banner_dismissed_at', true );
	if ( ! $dismissed ) {
		return false;
	}
	$ts = strtotime( $dismissed );
	if ( ! $ts ) {
		return false;
	}
	return ( time() - $ts ) < ( FOODMARKET_UPGRADE_BANNER_DISMISS_DAYS * DAY_IN_SECONDS );
}

/**
 * Tier-aware copy for the banner. Returned keys: title, body, cta_tier.
 */
function foodmarket_upgrade_banner_copy( $tier ) {
	if ( $tier === 'saver' ) {
		return [
			'title'    => __( 'Add AI Smart Discount — upgrade to Pro', 'foodmarket-child' ),
			'body'     => __( "You're saving on commission. Add AI pricing suggestions by switching to the Pro tier.", 'foodmarket-child' ),
			'cta_tier' => 'pro',
		];
	}
	if ( $tier === 'smart' ) {
		return [
			'title'    => __( 'Reduce commission — upgrade to Pro', 'foodmarket-child' ),
			'body'     => __( 'You already have AI tools. Cut commission from 10% to 7% by switching to the Pro tier.', 'foodmarket-child' ),
			'cta_tier' => 'pro',
		];
	}
	return [
		'title'    => __( 'Choose your Premium plan — AI tools, lower commission, or both', 'foodmarket-child' ),
		'body'     => __( 'Smart Food Rescue Premium has three plans. Compare them and pick what fits your business.', 'foodmarket-child' ),
		'cta_tier' => '',
	];
}

/* -----------------------------------------------------------------------------
 * Dismiss banner — AJAX
 * -------------------------------------------------------------------------- */

add_action( 'wp_ajax_foodmarket_dismiss_upgrade_banner', function () {
	if ( ! check_ajax_referer( FOODMARKET_UPGRADE_NONCE_DISMISS, '_wpnonce', false ) ) {
		wp_send_json_error( [ 'message' => 'Invalid nonce.' ], 403 );
	}
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( [ 'message' => 'Not logged in.' ], 403 );
	}
	update_user_meta( get_current_user_id(), '_foodmarket_premium_banner_dismissed_at', current_time( 'mysql' ) );
	wp_send_json_success();
} );

/* -----------------------------------------------------------------------------
 * Interest form submission
 * -------------------------------------------------------------------------- */

add_action( 'template_redirect', function () {
	if ( empty( $_POST['foodmarket_upgrade_interest_submit'] ) ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		return;
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], FOODMARKET_UPGRADE_NONCE_INTEREST ) ) {
		return;
	}
	$user = wp_get_current_user();
	if ( ! in_array( 'seller', (array) $user->roles, true ) ) {
		return;
	}

	$tier = isset( $_POST['foodmarket_interest_tier'] ) ? sanitize_key( $_POST['foodmarket_interest_tier'] ) : '';
	if ( ! in_array( $tier, [ 'saver', 'smart', 'pro' ], true ) ) {
		return;
	}
	$note = isset( $_POST['foodmarket_interest_note'] )
		? sanitize_textarea_field( wp_unslash( $_POST['foodmarket_interest_note'] ) )
		: '';

	update_user_meta( $user->ID, '_foodmarket_premium_interest', current_time( 'mysql' ) );
	update_user_meta( $user->ID, '_foodmarket_premium_interest_tier', $tier );
	update_user_meta( $user->ID, '_foodmarket_premium_interest_note', $note );

	foodmarket_send_upgrade_interest_email( $user, $tier, $note );

	$url = add_query_arg( [ 'interest' => 'thanks', 'tier' => $tier ], dokan_get_navigation_url( FOODMARKET_UPGRADE_QUERY_VAR ) );
	wp_safe_redirect( $url );
	exit;
} );

function foodmarket_send_upgrade_interest_email( $user, $tier, $note ) {
	$admin_email = get_option( 'admin_email' );
	$site        = get_bloginfo( 'name' );
	$subject     = sprintf( '[%s] Plan activation request: %s', $site, strtoupper( $tier ) );
	$lines       = [
		'A vendor has requested activation of a Premium plan.',
		'',
		'Vendor:  ' . $user->display_name . ' (' . $user->user_login . ')',
		'Email:   ' . $user->user_email,
		'Plan:    ' . $tier,
		'Note:    ' . ( $note !== '' ? $note : '(none)' ),
		'',
		'Action: confirm payment method with the vendor, then assign the tier from:',
		admin_url( 'user-edit.php?user_id=' . $user->ID ),
	];
	wp_mail( $admin_email, $subject, implode( "\n", $lines ) );
}

/* -----------------------------------------------------------------------------
 * Enqueue upgrade-cta.js — dismiss + tier-CTA-to-form coupling
 * -------------------------------------------------------------------------- */

add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'dokan_is_seller_dashboard' ) || ! dokan_is_seller_dashboard() ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		return;
	}
	$tier = foodmarket_get_premium_tier();
	if ( $tier === 'pro' ) {
		return;
	}

	$uri     = get_stylesheet_directory_uri();
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_script( 'foodmarket-upgrade-cta', $uri . '/assets/js/upgrade-cta.js', [], $version, true );
	wp_localize_script( 'foodmarket-upgrade-cta', 'fmUpgrade', [
		'ajax_url'      => admin_url( 'admin-ajax.php' ),
		'dismiss_nonce' => wp_create_nonce( FOODMARKET_UPGRADE_NONCE_DISMISS ),
	] );
}, 25 );
