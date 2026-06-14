<?php
/**
 * Foodmarket store-page template override.
 * Drops Dokan's default left/right sidebar layout in favor of a clean,
 * single-column hero + product grid. Header markup lives in store-header.php;
 * cards come from WC's content-product.php (which we already overrode at the
 * theme level — same look as /shop).
 *
 * Override path: yourtheme/dokan/store.php (resolved by dokan_get_template_part).
 */
defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

if ( function_exists( 'yoast_breadcrumb' ) ) {
	yoast_breadcrumb( '<p id="breadcrumbs">', '</p>' );
}

do_action( 'woocommerce_before_main_content' );
?>

<div class="fm-store">

	<?php dokan_get_template_part( 'store-header' ); ?>

	<?php
	$store_user = dokan()->vendor->get( get_query_var( 'author' ) );
	do_action( 'dokan_store_profile_frame_after', $store_user->data, $store_user->get_shop_info() );
	?>

	<section class="fm-store__products">
		<?php if ( have_posts() ) : ?>
			<header class="fm-store__products-head">
				<h2 class="fm-store__products-title"><?php esc_html_e( 'Available deals', 'foodmarket-child' ); ?></h2>
			</header>

			<?php woocommerce_product_loop_start(); ?>

			<?php while ( have_posts() ) : the_post(); ?>
				<?php wc_get_template_part( 'content', 'product' ); ?>
			<?php endwhile; ?>

			<?php woocommerce_product_loop_end(); ?>

			<?php dokan_content_nav( 'nav-below' ); ?>

		<?php else : ?>
			<p class="fm-store__empty">
				<?php esc_html_e( 'This vendor doesn\'t have any active deals right now — check back soon.', 'foodmarket-child' ); ?>
			</p>
		<?php endif; ?>
	</section>

</div>

<?php
do_action( 'woocommerce_after_main_content' );
get_footer( 'shop' );
