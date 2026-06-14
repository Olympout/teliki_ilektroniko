<?php
/**
 * Foodmarket single product page. Replaces WC's default single-product.php.
 *
 * Layout: gallery (left) + sticky info column (right) above the fold, then
 * WC's tabs + related products below. A sticky add-to-cart bar follows
 * the user once the main CTA scrolls out of view.
 */
defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

/** Plugins still get their wrapper hooks. */
do_action( 'woocommerce_before_main_content' );

while ( have_posts() ) :
	the_post();
	global $product;
	if ( ! $product ) {
		continue;
	}

	$product_id    = $product->get_id();
	$post_obj      = get_post( $product_id );
	$vendor_user   = $post_obj ? get_user_by( 'id', $post_obj->post_author ) : null;
	$vendor_name   = '';
	$vendor_url    = '';
	if ( $vendor_user && in_array( 'seller', (array) $vendor_user->roles, true ) ) {
		$store       = get_user_meta( $vendor_user->ID, 'dokan_store_name', true );
		$vendor_name = $store ?: $vendor_user->display_name;
		if ( function_exists( 'dokan_get_store_url' ) ) {
			$vendor_url = dokan_get_store_url( $vendor_user->ID );
		}
	}

	$discount_pct = function_exists( 'foodmarket_get_discount_percentage' )
		? foodmarket_get_discount_percentage( $product_id )
		: null;
	?>

	<?php do_action( 'woocommerce_before_single_product' ); ?>

	<article id="product-<?php the_ID(); ?>" <?php wc_product_class( 'fm-single', $product ); ?>>

		<div class="fm-single__grid">

			<div class="fm-single__gallery">
				<?php
				/**
				 * WC's gallery output — gives us zoom / lightbox / thumbnail slider
				 * via the theme supports already declared in functions.php.
				 */
				do_action( 'woocommerce_before_single_product_summary' );
				?>
				<?php if ( $discount_pct !== null && $discount_pct > 0 ) : ?>
					<span class="fm-single__discount">&minus;<?php echo (int) $discount_pct; ?>%</span>
				<?php endif; ?>
			</div>

			<div class="fm-single__info">

				<?php if ( $vendor_name ) : ?>
					<p class="fm-single__vendor">
						<?php if ( $vendor_url ) : ?>
							<a href="<?php echo esc_url( $vendor_url ); ?>"><?php echo esc_html( $vendor_name ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $vendor_name ); ?>
						<?php endif; ?>
					</p>
				<?php endif; ?>

				<h1 class="fm-single__title"><?php the_title(); ?></h1>

				<div class="fm-single__badges">
					<?php get_template_part( 'template-parts/expiry-badge', null, [ 'product_id' => $product_id ] ); ?>
				</div>

				<div class="fm-single__price"><?php echo $product->get_price_html(); ?></div>

				<?php get_template_part( 'template-parts/countdown-timer', null, [ 'product_id' => $product_id ] ); ?>

				<?php if ( $product->get_short_description() ) : ?>
					<div class="fm-single__excerpt">
						<?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?>
					</div>
				<?php endif; ?>

				<div class="fm-single__cart" id="fm-single-cart">
					<?php woocommerce_template_single_add_to_cart(); ?>
				</div>

				<div class="fm-single__meta">
					<?php woocommerce_template_single_meta(); ?>
				</div>

			</div>
		</div>

		<div class="fm-single__below">
			<?php
			/**
			 * Standard WC summary hooks for plugins (tabs at prio 10, upsells at 15,
			 * related products at 20) — kept verbatim so add-ons keep working.
			 */
			do_action( 'woocommerce_after_single_product_summary' );
			?>
		</div>

	</article>

	<?php do_action( 'woocommerce_after_single_product' ); ?>

	<aside class="fm-sticky-cart" id="fm-sticky-cart" data-target="#fm-single-cart" hidden>
		<div class="fm-sticky-cart__inner">
			<div class="fm-sticky-cart__media">
				<?php echo $product->get_image( 'woocommerce_thumbnail' ); ?>
			</div>
			<div class="fm-sticky-cart__body">
				<p class="fm-sticky-cart__title"><?php echo esc_html( get_the_title() ); ?></p>
				<div class="fm-sticky-cart__price"><?php echo $product->get_price_html(); ?></div>
			</div>
			<button type="button" class="button fm-sticky-cart__button" data-fm-sticky-add>
				<?php esc_html_e( 'Add to cart', 'foodmarket-child' ); ?>
			</button>
		</div>
	</aside>

	<?php
endwhile;

do_action( 'woocommerce_after_main_content' );

get_footer( 'shop' );
