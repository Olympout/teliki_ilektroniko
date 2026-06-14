<?php
defined( 'ABSPATH' ) || exit;

defined( 'FOODMARKET_META_EXPIRY' ) || define( 'FOODMARKET_META_EXPIRY', '_foodmarket_expiry_date' );

/**
 * Y-m-d expiry date for a product, or null if unset/invalid.
 */
function foodmarket_get_expiry_date( $product_id ) {
	if ( ! $product_id ) {
		return null;
	}
	$value = get_post_meta( (int) $product_id, FOODMARKET_META_EXPIRY, true );
	return ( $value && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) ? $value : null;
}

/**
 * Signed days until expiry (negative = expired). Null if no expiry set.
 */
function foodmarket_days_until_expiry( $product_id ) {
	$expiry = foodmarket_get_expiry_date( $product_id );
	if ( ! $expiry ) {
		return null;
	}
	try {
		$tz       = wp_timezone();
		$today    = new DateTimeImmutable( 'today', $tz );
		$expiry_d = new DateTimeImmutable( $expiry, $tz );
		$diff     = $today->diff( $expiry_d );
		return (int) $diff->days * ( $diff->invert ? -1 : 1 );
	} catch ( Exception $e ) {
		return null;
	}
}

/**
 * Resolve urgency level + label.
 *
 * @return array{level: string|null, days: int|null, label: string}
 *   level ∈ { expired, critical, soon, normal, null }
 */
function foodmarket_get_expiry_status( $product_id ) {
	$days = foodmarket_days_until_expiry( $product_id );
	if ( $days === null ) {
		return [ 'level' => null, 'days' => null, 'label' => '' ];
	}

	if ( $days < 0 ) {
		$abs   = abs( $days );
		$level = 'expired';
		$label = sprintf(
			/* translators: %d: number of days. */
			_n( 'Expired %d day ago', 'Expired %d days ago', $abs, 'foodmarket-child' ),
			$abs
		);
	} elseif ( $days === 0 ) {
		$level = 'critical';
		$label = __( 'Expires today', 'foodmarket-child' );
	} elseif ( $days === 1 ) {
		$level = 'critical';
		$label = __( 'Expires tomorrow', 'foodmarket-child' );
	} elseif ( $days <= 2 ) {
		$level = 'critical';
		$label = sprintf( __( 'Expires in %d days', 'foodmarket-child' ), $days );
	} elseif ( $days <= 5 ) {
		$level = 'soon';
		$label = sprintf( __( 'Expires in %d days', 'foodmarket-child' ), $days );
	} else {
		$level = 'normal';
		$label = sprintf( __( 'Expires in %d days', 'foodmarket-child' ), $days );
	}

	return [ 'level' => $level, 'days' => $days, 'label' => $label ];
}

/**
 * Discount % off the regular price, derived from WC's regular vs sale price.
 * Returns int 0–100, or null if no active discount.
 */
function foodmarket_get_discount_percentage( $product_id ) {
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return null;
	}
	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	if ( $regular > 0 && $sale > 0 && $sale < $regular ) {
		return (int) round( ( $regular - $sale ) / $regular * 100 );
	}
	return null;
}
