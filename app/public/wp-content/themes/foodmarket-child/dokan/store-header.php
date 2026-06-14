<?php
/**
 * Foodmarket store-page header override.
 * Replaces Dokan's profile-frame markup with a branded hero: banner image
 * (or gradient fallback), store name, city + category chips, star rating,
 * then the Dokan store tabs row underneath.
 *
 * Override path: yourtheme/dokan/store-header.php (resolved by dokan_get_template_part).
 */
defined( 'ABSPATH' ) || exit;

$store_user = dokan()->vendor->get( get_query_var( 'author' ) );
$user_id    = (int) $store_user->get_id();
$store_name = $store_user->get_shop_name();
$store_tabs = dokan_get_store_tabs( $user_id );

// Uploaded banner (dashboard → Settings → Store) is the source of truth, with
// bundled demo art as the fallback. Shared with the homepage via the helper so
// /shop and /store stay visually consistent.
$image_url = function_exists( 'foodmarket_get_vendor_banner_url' )
	? foodmarket_get_vendor_banner_url( $user_id )
	: '';

$city     = function_exists( 'foodmarket_get_vendor_city' ) ? foodmarket_get_vendor_city( $user_id ) : '';
$category = function_exists( 'foodmarket_get_vendor_category' ) ? foodmarket_get_vendor_category( $user_id ) : null;
$rating   = dokan_get_seller_rating( $user_id );
$rating_avg   = isset( $rating['rating'] ) ? (float) $rating['rating'] : 0.0;
$rating_count = isset( $rating['count'] ) ? (int) $rating['count'] : 0;
?>
<section class="fm-store-hero<?php echo $image_url ? ' fm-store-hero--has-image' : ''; ?>">
	<?php if ( $image_url ) : ?>
		<img class="fm-store-hero__image" src="<?php echo esc_url( $image_url ); ?>" alt="" loading="eager">
	<?php endif; ?>
	<div class="fm-store-hero__scrim"></div>

	<div class="fm-store-hero__inner">
		<h1 class="fm-store-hero__name"><?php echo esc_html( $store_name ); ?></h1>

		<ul class="fm-store-hero__meta">
			<?php if ( $city ) : ?>
				<li class="fm-store-hero__chip">
					<i class="fas fa-map-marker-alt" aria-hidden="true"></i>
					<span><?php echo esc_html( $city ); ?></span>
				</li>
			<?php endif; ?>

			<?php if ( $category ) : ?>
				<li class="fm-store-hero__chip">
					<i class="fas fa-tag" aria-hidden="true"></i>
					<span><?php echo esc_html( $category->name ); ?></span>
				</li>
			<?php endif; ?>

			<li class="fm-store-hero__chip fm-store-hero__chip--rating">
				<i class="fas fa-star" aria-hidden="true"></i>
				<?php if ( $rating_count > 0 ) : ?>
					<span><?php echo esc_html( number_format_i18n( $rating_avg, 1 ) ); ?></span>
					<span class="fm-store-hero__chip-sub">
						<?php
						/* translators: %d: number of ratings */
						printf( esc_html( _n( '(%d review)', '(%d reviews)', $rating_count, 'foodmarket-child' ) ), $rating_count );
						?>
					</span>
				<?php else : ?>
					<span class="fm-store-hero__chip-sub"><?php esc_html_e( 'No reviews yet', 'foodmarket-child' ); ?></span>
				<?php endif; ?>
			</li>
		</ul>
	</div>
</section>

<?php if ( $store_tabs ) : ?>
	<nav class="fm-store-tabs" aria-label="<?php esc_attr_e( 'Store sections', 'foodmarket-child' ); ?>">
		<ul>
			<?php foreach ( $store_tabs as $key => $tab ) : ?>
				<?php if ( ! empty( $tab['url'] ) ) : ?>
					<li><a href="<?php echo esc_url( $tab['url'] ); ?>"><?php echo esc_html( $tab['title'] ); ?></a></li>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php do_action( 'dokan_after_store_tabs', $user_id ); ?>
		</ul>
	</nav>
<?php endif; ?>
