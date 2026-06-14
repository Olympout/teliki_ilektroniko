<?php
/**
 * Foodmarket product card. Replaces WC's default content-product.php on shop archives,
 * category pages, and any [products] shortcode loop.
 */
defined( 'ABSPATH' ) || exit;

global $product;

if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}

$post_obj    = get_post( $product->get_id() );
$vendor_user = $post_obj ? get_user_by( 'id', $post_obj->post_author ) : null;
$vendor_name = '';
$vendor_city = '';
if ( $vendor_user && in_array( 'seller', (array) $vendor_user->roles, true ) ) {
	$store = get_user_meta( $vendor_user->ID, 'dokan_store_name', true );
	$vendor_name = $store ?: $vendor_user->display_name;
	if ( function_exists( 'foodmarket_get_vendor_city' ) ) {
		$vendor_city = foodmarket_get_vendor_city( $vendor_user->ID );
	}
}

$discount_pct = function_exists( 'foodmarket_get_discount_percentage' )
	? foodmarket_get_discount_percentage( $product->get_id() )
	: null;

$expiry_status = function_exists( 'foodmarket_get_expiry_status' )
	? foodmarket_get_expiry_status( $product->get_id() )
	: [ 'level' => null ];
$urgency_level = $expiry_status['level'] ?: 'none';
?>
<li <?php wc_product_class( 'fm-card', $product ); ?> data-fm-urgency="<?php echo esc_attr( $urgency_level ); ?>" data-fm-city="<?php echo esc_attr( $vendor_city ); ?>">
	<a class="fm-card__link" href="<?php the_permalink(); ?>">
		<div class="fm-card__media">
			<?php echo $product->get_image( 'woocommerce_thumbnail' ); ?>
			<?php if ( $discount_pct !== null && $discount_pct > 0 ) : ?>
				<span class="fm-card__discount">&minus;<?php echo (int) $discount_pct; ?>%</span>
			<?php endif; ?>
		</div>

		<div class="fm-card__body">
			<?php if ( $vendor_name ) : ?>
				<p class="fm-card__vendor"><?php echo esc_html( $vendor_name ); ?></p>
			<?php endif; ?>

			<?php if ( $vendor_city ) : ?>
				<p class="fm-card__location">
					<span class="fm-card__location-pin" aria-hidden="true">&#128205;</span>
					<?php echo esc_html( $vendor_city ); ?>
				</p>
			<?php endif; ?>

			<h3 class="fm-card__title"><?php echo esc_html( get_the_title() ); ?></h3>

			<div class="fm-card__price"><?php echo $product->get_price_html(); ?></div>

			<?php get_template_part( 'template-parts/expiry-badge', null, [ 'product_id' => $product->get_id() ] ); ?>
		</div>
	</a>
</li>
