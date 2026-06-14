<?php
/**
 * Foodmarket homepage. Owns the root URL because it sits above home.php /
 * index.php in WP's template hierarchy. Works whether Settings → Reading is
 * "Latest posts" or a static page.
 *
 * Sections: hero → featured deals → vendor showcase → how it works → vendor CTA.
 */
defined( 'ABSPATH' ) || exit;

get_header();

/* -----------------------------------------------------------------
 *  Data: featured deals (closest expiry first, ignore expired)
 * ----------------------------------------------------------------- */
$today = current_time( 'Y-m-d' );

$featured_q = new WP_Query( [
	'post_type'           => 'product',
	'post_status'         => 'publish',
	'posts_per_page'      => 4,
	'ignore_sticky_posts' => true,
	'meta_key'            => '_foodmarket_expiry_date',
	'orderby'             => 'meta_value',
	'order'               => 'ASC',
	'meta_query'          => [
		'relation' => 'AND',
		[
			'key'     => '_foodmarket_expiry_date',
			'value'   => $today,
			'compare' => '>=',
			'type'    => 'DATE',
		],
	],
] );

/* -----------------------------------------------------------------
 *  Data: vendor showcase
 * ----------------------------------------------------------------- */
$vendors = get_users( [
	'role'    => 'seller',
	'number'  => 6,
	'orderby' => 'registered',
	'order'   => 'ASC',
] );

$vendor_palette = [ '#004F37', '#1f7a52', '#0f5d3a' ]; // fallback banner color when no image
?>

<main class="fm-home">

	<!-- ───── Hero ───── -->
	<section class="fm-hero">
		<div class="fm-hero__inner">
			<p class="fm-hero__eyebrow"><?php esc_html_e( 'Local food, near expiry, big discounts', 'foodmarket-child' ); ?></p>
			<h1 class="fm-hero__title">
				<?php esc_html_e( 'Rescue food.', 'foodmarket-child' ); ?>
				<span class="fm-hero__title-accent"><?php esc_html_e( 'Save money.', 'foodmarket-child' ); ?></span>
			</h1>
			<p class="fm-hero__subtitle">
				<?php esc_html_e( 'Bakeries, cafes, and grocers in your area sell tomorrow\'s waste at today\'s discount. Up to 70% off.', 'foodmarket-child' ); ?>
			</p>
			<div class="fm-hero__actions">
				<a class="button fm-hero__cta" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
					<?php esc_html_e( 'Browse deals', 'foodmarket-child' ); ?>
				</a>
				<a class="button button--ghost fm-hero__cta-ghost" href="#fm-how-it-works">
					<?php esc_html_e( 'How it works', 'foodmarket-child' ); ?>
				</a>
			</div>
		</div>
		<div class="fm-hero__art" aria-hidden="true">
			<span class="fm-hero__blob fm-hero__blob--1"></span>
			<span class="fm-hero__blob fm-hero__blob--2"></span>
			<span class="fm-hero__blob fm-hero__blob--3"></span>
		</div>
	</section>

	<!-- ───── Featured deals ───── -->
	<section class="fm-section fm-featured">
		<header class="fm-section__head">
			<div>
				<h2 class="fm-section__title"><?php esc_html_e( 'Hurry up!', 'foodmarket-child' ); ?></h2>
				<p class="fm-section__sub"><?php esc_html_e( 'Get these before they\'re gone — sorted by closest expiry.', 'foodmarket-child' ); ?></p>
			</div>
			<a class="fm-section__link" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
				<?php esc_html_e( 'See all deals', 'foodmarket-child' ); ?> &rarr;
			</a>
		</header>

		<?php if ( $featured_q->have_posts() ) : ?>
			<ul class="products fm-featured__grid">
				<?php while ( $featured_q->have_posts() ) : $featured_q->the_post(); ?>
					<?php wc_get_template_part( 'content', 'product' ); ?>
				<?php endwhile; ?>
			</ul>
		<?php else : ?>
			<p class="fm-empty"><?php esc_html_e( 'No deals available right now — check back soon.', 'foodmarket-child' ); ?></p>
		<?php endif; wp_reset_postdata(); ?>
	</section>

	<!-- ───── Vendor showcase ───── -->
	<?php if ( ! empty( $vendors ) ) : ?>
		<section class="fm-section fm-vendors">
			<header class="fm-section__head">
				<div>
					<h2 class="fm-section__title"><?php esc_html_e( 'Local vendors', 'foodmarket-child' ); ?></h2>
					<p class="fm-section__sub"><?php esc_html_e( 'Independent bakeries, cafes, and producers rescuing their stock.', 'foodmarket-child' ); ?></p>
				</div>
			</header>

			<div class="fm-vendors__grid">
				<?php foreach ( $vendors as $i => $vendor ) :
					$store_name = get_user_meta( $vendor->ID, 'dokan_store_name', true ) ?: $vendor->display_name;
					$store_url  = function_exists( 'dokan_get_store_url' ) ? dokan_get_store_url( $vendor->ID ) : '#';
					$count_q    = new WP_Query( [
						'post_type'      => 'product',
						'post_status'    => 'publish',
						'author'         => $vendor->ID,
						'posts_per_page' => -1,
						'fields'         => 'ids',
						'no_found_rows'  => false,
					] );
					$product_count = (int) $count_q->found_posts;
					wp_reset_postdata();
					$initial   = mb_strtoupper( mb_substr( $store_name, 0, 1 ) );
					$accent    = $vendor_palette[ $i % count( $vendor_palette ) ];
					$image_url = function_exists( 'foodmarket_get_vendor_banner_url' )
						? foodmarket_get_vendor_banner_url( $vendor->ID )
						: '';
				?>
					<a class="fm-vendor-card" href="<?php echo esc_url( $store_url ); ?>">
						<div class="fm-vendor-card__banner<?php echo $image_url ? ' fm-vendor-card__banner--has-image' : ''; ?>"
						     style="background:<?php echo esc_attr( $accent ); ?>;">
							<?php if ( $image_url ) : ?>
								<img class="fm-vendor-card__image" src="<?php echo esc_url( $image_url ); ?>" alt="" loading="lazy">
							<?php else : ?>
								<span class="fm-vendor-card__initial"><?php echo esc_html( $initial ); ?></span>
							<?php endif; ?>
						</div>
						<div class="fm-vendor-card__body">
							<h3 class="fm-vendor-card__name"><?php echo esc_html( $store_name ); ?></h3>
							<p class="fm-vendor-card__meta">
								<?php
								/* translators: %d: product count */
								printf( esc_html( _n( '%d active deal', '%d active deals', $product_count, 'foodmarket-child' ) ), $product_count );
								?>
							</p>
							<span class="fm-vendor-card__link"><?php esc_html_e( 'Visit shop', 'foodmarket-child' ); ?> &rarr;</span>
						</div>
					</a>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<!-- ───── How it works ───── -->
	<section class="fm-section fm-how" id="fm-how-it-works">
		<header class="fm-section__head fm-section__head--center">
			<div>
				<h2 class="fm-section__title"><?php esc_html_e( 'How it works', 'foodmarket-child' ); ?></h2>
				<p class="fm-section__sub"><?php esc_html_e( 'Three steps. Real food. Real savings.', 'foodmarket-child' ); ?></p>
			</div>
		</header>

		<ol class="fm-how__steps">
			<li class="fm-how__step">
				<span class="fm-how__num">1</span>
				<h3 class="fm-how__heading"><?php esc_html_e( 'Browse local deals', 'foodmarket-child' ); ?></h3>
				<p class="fm-how__copy"><?php esc_html_e( 'See what nearby vendors are about to throw out — discounted up to 70%.', 'foodmarket-child' ); ?></p>
			</li>
			<li class="fm-how__step">
				<span class="fm-how__num">2</span>
				<h3 class="fm-how__heading"><?php esc_html_e( 'Order in seconds', 'foodmarket-child' ); ?></h3>
				<p class="fm-how__copy"><?php esc_html_e( 'Reserve and pay online. The vendor sets it aside for you.', 'foodmarket-child' ); ?></p>
			</li>
			<li class="fm-how__step">
				<span class="fm-how__num">3</span>
				<h3 class="fm-how__heading"><?php esc_html_e( 'Pick up &amp; enjoy', 'foodmarket-child' ); ?></h3>
				<p class="fm-how__copy"><?php esc_html_e( 'Swing by before closing. You save money, they save waste.', 'foodmarket-child' ); ?></p>
			</li>
		</ol>
	</section>

	<!-- ───── Vendor CTA ───── -->
	<section class="fm-section fm-vendor-cta">
		<div class="fm-vendor-cta__inner">
			<h2 class="fm-vendor-cta__title"><?php esc_html_e( 'Sell on Smart Food Rescue', 'foodmarket-child' ); ?></h2>
			<p class="fm-vendor-cta__sub">
				<?php esc_html_e( 'Turn unsold stock into revenue. We handle payments, you handle the food.', 'foodmarket-child' ); ?>
			</p>
			<a class="button fm-vendor-cta__btn" href="<?php echo esc_url( wp_registration_url() ); ?>">
				<?php esc_html_e( 'Become a vendor', 'foodmarket-child' ); ?>
			</a>
		</div>
	</section>

</main>

<?php
get_footer();
