<?php
/**
 * Foodmarket shop archive layout. Replaces WC's default archive-product.php.
 * Renders a hero band + urgency filter chips above the standard WC loop hooks.
 */
defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

/**
 * Hook: woocommerce_before_main_content.
 * Kept so plugins can still inject wrappers if they want.
 */
do_action( 'woocommerce_before_main_content' );
?>

<section class="fm-shop-hero">
	<h1 class="fm-shop-hero__title">
		<?php
		if ( is_search() ) {
			/* translators: %s: search query. */
			printf( esc_html__( 'Search results: "%s"', 'foodmarket-child' ), esc_html( get_search_query() ) );
		} elseif ( is_product_taxonomy() ) {
			single_term_title();
		} else {
			esc_html_e( 'Rescue Deals', 'foodmarket-child' );
		}
		?>
	</h1>
	<p class="fm-shop-hero__subtitle">
		<?php esc_html_e( 'Near-expiry food from local vendors at unbeatable prices. Save it before it\'s thrown out.', 'foodmarket-child' ); ?>
	</p>
</section>

<div class="fm-shop-filters" role="group" aria-label="<?php esc_attr_e( 'Filter by expiry urgency', 'foodmarket-child' ); ?>">
	<button type="button" class="fm-filter-chip is-active" data-fm-filter="all">
		<?php esc_html_e( 'All', 'foodmarket-child' ); ?>
	</button>
	<button type="button" class="fm-filter-chip fm-filter-chip--critical" data-fm-filter="critical">
		<?php esc_html_e( 'Critical (1–2 days)', 'foodmarket-child' ); ?>
	</button>
	<button type="button" class="fm-filter-chip fm-filter-chip--soon" data-fm-filter="soon">
		<?php esc_html_e( 'Soon (3–5 days)', 'foodmarket-child' ); ?>
	</button>
	<button type="button" class="fm-filter-chip fm-filter-chip--normal" data-fm-filter="normal">
		<?php esc_html_e( 'Normal (6+ days)', 'foodmarket-child' ); ?>
	</button>
</div>

<div class="fm-shop-location" id="fm-shop-location" hidden>
	<label class="fm-shop-location__label" for="fm-city-filter">
		<span class="fm-shop-location__pin" aria-hidden="true">&#128205;</span>
		<?php esc_html_e( 'City', 'foodmarket-child' ); ?>
	</label>
	<select id="fm-city-filter" class="fm-shop-location__select">
		<option value="all"><?php esc_html_e( 'All cities', 'foodmarket-child' ); ?></option>
	</select>
</div>

<?php
if ( woocommerce_product_loop() ) {

	do_action( 'woocommerce_before_shop_loop' );

	woocommerce_product_loop_start();

	if ( wc_get_loop_prop( 'total' ) ) {
		while ( have_posts() ) {
			the_post();
			do_action( 'woocommerce_shop_loop' );
			wc_get_template_part( 'content', 'product' );
		}
	}

	woocommerce_product_loop_end();

	do_action( 'woocommerce_after_shop_loop' );
} else {
	do_action( 'woocommerce_no_products_found' );
}
?>

<p id="fm-shop-empty" class="fm-shop-empty" hidden>
	<?php esc_html_e( 'No products match this filter — try another.', 'foodmarket-child' ); ?>
</p>

<?php
do_action( 'woocommerce_after_main_content' );
do_action( 'woocommerce_sidebar' );

get_footer( 'shop' );
