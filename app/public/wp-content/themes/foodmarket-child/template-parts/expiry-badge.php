<?php
defined( 'ABSPATH' ) || exit;

$product_id = isset( $args['product_id'] ) ? (int) $args['product_id'] : 0;
if ( ! $product_id || ! function_exists( 'foodmarket_get_expiry_status' ) ) {
	return;
}

$status = foodmarket_get_expiry_status( $product_id );
if ( empty( $status['level'] ) ) {
	return;
}
?>
<span class="fm-expiry fm-expiry--<?php echo esc_attr( $status['level'] ); ?>">
	<span class="fm-expiry__icon" aria-hidden="true">●</span>
	<?php echo esc_html( $status['label'] ); ?>
</span>
