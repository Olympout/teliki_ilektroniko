<?php
/**
 * Countdown timer to a product's expiry date. Renders nothing if no expiry set.
 * Driven by assets/js/countdown.js (live-ticking).
 */
defined( 'ABSPATH' ) || exit;

$product_id = isset( $args['product_id'] ) ? (int) $args['product_id'] : 0;
if ( ! $product_id || ! function_exists( 'foodmarket_get_expiry_date' ) ) {
	return;
}

$expiry = foodmarket_get_expiry_date( $product_id );
if ( ! $expiry ) {
	return;
}

$status = foodmarket_get_expiry_status( $product_id );
$level  = $status['level'] ?: 'normal';
$is_expired = ( $level === 'expired' );
?>
<div class="fm-countdown fm-countdown--<?php echo esc_attr( $level ); ?>"
     data-fm-expiry="<?php echo esc_attr( $expiry ); ?>"
     role="timer"
     aria-live="polite"
     aria-atomic="true">
	<p class="fm-countdown__label">
		<?php echo $is_expired
			? esc_html__( 'This product has expired', 'foodmarket-child' )
			: esc_html__( 'Time left to rescue', 'foodmarket-child' ); ?>
	</p>
	<div class="fm-countdown__units" aria-hidden="<?php echo $is_expired ? 'true' : 'false'; ?>">
		<div class="fm-countdown__unit">
			<span class="fm-countdown__value" data-fm-unit="days">--</span>
			<span class="fm-countdown__name"><?php esc_html_e( 'days', 'foodmarket-child' ); ?></span>
		</div>
		<div class="fm-countdown__unit">
			<span class="fm-countdown__value" data-fm-unit="hours">--</span>
			<span class="fm-countdown__name"><?php esc_html_e( 'hrs', 'foodmarket-child' ); ?></span>
		</div>
		<div class="fm-countdown__unit">
			<span class="fm-countdown__value" data-fm-unit="minutes">--</span>
			<span class="fm-countdown__name"><?php esc_html_e( 'min', 'foodmarket-child' ); ?></span>
		</div>
		<div class="fm-countdown__unit">
			<span class="fm-countdown__value" data-fm-unit="seconds">--</span>
			<span class="fm-countdown__name"><?php esc_html_e( 'sec', 'foodmarket-child' ); ?></span>
		</div>
	</div>
</div>
