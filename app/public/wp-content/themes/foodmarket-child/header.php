<?php
defined( 'ABSPATH' ) || exit;

$cart_count = ( class_exists( 'WooCommerce' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
$cart_url   = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="page" class="site">

	<header id="masthead" class="fm-header">
		<div class="fm-header__inner">

			<div class="fm-header__brand">
				<?php if ( function_exists( 'the_custom_logo' ) && has_custom_logo() ) {
					the_custom_logo();
				} else { ?>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="fm-header__logo">
						<span class="fm-header__logo-mark" aria-hidden="true">●</span>
						<span class="fm-header__logo-text"><?php bloginfo( 'name' ); ?></span>
					</a>
				<?php } ?>
			</div>

			<button class="fm-header__toggle"
			        type="button"
			        aria-expanded="false"
			        aria-controls="fm-primary-nav"
			        aria-label="<?php esc_attr_e( 'Toggle navigation', 'foodmarket-child' ); ?>"
			        data-fm-nav-toggle>
				<span class="fm-header__toggle-bar" aria-hidden="true"></span>
				<span class="fm-header__toggle-bar" aria-hidden="true"></span>
				<span class="fm-header__toggle-bar" aria-hidden="true"></span>
			</button>

			<nav id="fm-primary-nav" class="fm-header__nav" aria-label="<?php esc_attr_e( 'Primary', 'foodmarket-child' ); ?>">
				<?php if ( has_nav_menu( 'primary' ) ) :
					wp_nav_menu( [
						'theme_location' => 'primary',
						'menu_id'        => 'primary-menu',
						'menu_class'     => 'fm-nav',
						'container'      => false,
						'depth'          => 1,
					] );
				else : ?>
					<ul class="fm-nav">
						<li><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Shop', 'foodmarket-child' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/#fm-how-it-works' ) ); ?>"><?php esc_html_e( 'How it works', 'foodmarket-child' ); ?></a></li>
						<li><a href="<?php echo esc_url( wp_registration_url() ); ?>"><?php esc_html_e( 'Sell with us', 'foodmarket-child' ); ?></a></li>
					</ul>
				<?php endif; ?>
			</nav>

			<div class="fm-header__actions">
				<a class="fm-header__icon-link"
				   href="<?php echo esc_url( $account_url ); ?>"
				   aria-label="<?php esc_attr_e( 'My account', 'foodmarket-child' ); ?>">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
						<circle cx="12" cy="7" r="4"></circle>
					</svg>
				</a>

				<a class="fm-header__icon-link fm-header__cart"
				   href="<?php echo esc_url( $cart_url ); ?>"
				   aria-label="<?php esc_attr_e( 'View cart', 'foodmarket-child' ); ?>">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<circle cx="9" cy="21" r="1"></circle>
						<circle cx="20" cy="21" r="1"></circle>
						<path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"></path>
					</svg>
					<span class="fm-header__cart-count<?php echo $cart_count > 0 ? ' is-active' : ''; ?>"
					      data-fm-cart-count><?php echo (int) $cart_count; ?></span>
				</a>
			</div>

		</div>
	</header>

	<div id="content" class="site-content">
