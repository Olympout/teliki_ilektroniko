<?php
/**
 * Vendor helpers — read access to the foodmarket vendor profile fields.
 * Wraps user meta so templates don't reach into raw meta keys directly.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Vendor's city (entered at registration).
 *
 * @param int $user_id
 * @return string
 */
function foodmarket_get_vendor_city( $user_id ) {
	return (string) get_user_meta( (int) $user_id, '_foodmarket_vendor_city', true );
}

/**
 * Vendor's food category term (entered at registration).
 *
 * @param int $user_id
 * @return WP_Term|null
 */
function foodmarket_get_vendor_category( $user_id ) {
	$term_id = (int) get_user_meta( (int) $user_id, '_foodmarket_vendor_category', true );
	if ( ! $term_id ) {
		return null;
	}
	$term = get_term( $term_id, 'product_cat' );
	return ( $term && ! is_wp_error( $term ) ) ? $term : null;
}

/**
 * Vendor's banner image URL.
 *
 * Source of truth is the banner uploaded through the Dokan vendor dashboard
 * (Settings → Store), so vendors can self-manage it with no backend mapping.
 * Falls back to the bundled demo art for the original seed vendors, then to ''
 * so callers can render a gradient/initial placeholder instead.
 *
 * @param int $user_id
 * @return string Image URL, or '' when none is set.
 */
function foodmarket_get_vendor_banner_url( $user_id ) {
	$user_id = (int) $user_id;

	if ( function_exists( 'dokan' ) ) {
		$vendor = dokan()->vendor->get( $user_id );
		// get_banner_id() is 0 when nothing was uploaded; get_banner() would
		// otherwise hand back Dokan's default placeholder.
		if ( $vendor && (int) $vendor->get_banner_id() > 0 ) {
			return (string) $vendor->get_banner();
		}
	}

	// Legacy demo vendors shipped with bundled banner art, keyed by login.
	$demo = [
		'vendor1'         => 'sunrice_bakery.png',
		'vendor2'         => 'green_bowl.png',
		'vendor3'         => 'olive_table.png',
		'coffeefactory'   => 'coffee_factory.png',
		'athens.pastries' => 'athens_pastries.jpg',
	];
	$user  = get_userdata( $user_id );
	$login = $user ? $user->user_login : '';
	if ( isset( $demo[ $login ] ) ) {
		return get_stylesheet_directory_uri() . '/assets/img/' . $demo[ $login ];
	}

	return '';
}
