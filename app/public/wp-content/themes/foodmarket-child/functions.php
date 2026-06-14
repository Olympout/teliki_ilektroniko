<?php
defined( 'ABSPATH' ) || exit;

add_action( 'wp_head', function () {
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
}, 1 );

add_action( 'wp_enqueue_scripts', function () {
	$version = wp_get_theme()->get( 'Version' );
	$uri     = get_stylesheet_directory_uri();

	wp_enqueue_style(
		'foodmarket-fonts',
		'https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Sora:wght@400;500;600;700&display=swap',
		[],
		null
	);
	wp_enqueue_style( 'foodmarket-child', get_stylesheet_uri(), [ 'foodmarket-fonts' ], $version );
	wp_enqueue_style( 'foodmarket-main',  $uri . '/assets/css/main.css', [ 'foodmarket-child' ], $version );

	$is_wc_view = class_exists( 'WooCommerce' )
		&& ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() );
	if ( $is_wc_view || is_front_page() ) {
		// Front page reuses the WC product-card markup, so it needs woocommerce.css too.
		wp_enqueue_style( 'foodmarket-wc', $uri . '/assets/css/woocommerce.css', [ 'foodmarket-main' ], $version );
	}

	if ( is_front_page() ) {
		wp_enqueue_style( 'foodmarket-home', $uri . '/assets/css/home.css', [ 'foodmarket-wc' ], $version );
	}

	$is_dokan_view = ( function_exists( 'dokan_is_seller_dashboard' ) && dokan_is_seller_dashboard() )
		|| ( function_exists( 'dokan_is_store_page' ) && dokan_is_store_page() );
	// Vendor registration form is rendered on the WC account page when logged out;
	// load dokan.css there too so the City + Food Category fields pick up our styling.
	$is_register_view = function_exists( 'is_account_page' ) && is_account_page() && ! is_user_logged_in();
	if ( $is_dokan_view || $is_register_view ) {
		wp_enqueue_style( 'foodmarket-dokan', $uri . '/assets/css/dokan.css', [ 'foodmarket-main' ], $version );
	}
	if ( $is_dokan_view ) {
		wp_enqueue_script( 'foodmarket-discount-calc', $uri . '/assets/js/discount-calc.js', [], $version, true );
	}

	wp_enqueue_script( 'foodmarket-main', $uri . '/assets/js/main.js', [], $version, true );

	// Countdown markup only lives in single-product, so don't ship it elsewhere.
	if ( function_exists( 'is_product' ) && is_product() ) {
		wp_enqueue_script( 'foodmarket-countdown', $uri . '/assets/js/countdown.js', [], $version, true );
	}

	// Help chatbot (Phase 8) — front-end only.
	wp_enqueue_style( 'foodmarket-chatbot', $uri . '/assets/css/chatbot.css', [ 'foodmarket-main' ], $version );
	wp_enqueue_script( 'foodmarket-chatbot', $uri . '/assets/js/chatbot.js', [], $version, true );
	$chatbot_context = function_exists( 'foodmarket_chatbot_detect_context' ) ? foodmarket_chatbot_detect_context() : 'other';
	wp_localize_script( 'foodmarket-chatbot', 'fmChatbot', [
		'rest_url' => esc_url_raw( rest_url( 'foodmarket/v1/chatbot' ) ),
		'nonce'    => wp_create_nonce( 'wp_rest' ),
		'context'  => $chatbot_context,
		'initial'  => [
			'greeting'      => foodmarket_chatbot_initial_greeting( $chatbot_context ),
			'quick_replies' => foodmarket_chatbot_context_quick_replies( $chatbot_context ),
		],
	] );
}, 20 );

// Help chatbot widget — render into wp_footer on front-end pages only.
add_action( 'wp_footer', function () {
	if ( is_admin() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ) {
		return;
	}
	get_template_part( 'template-parts/chatbot-widget' );
} );

// Discount-calc JS also needs to load on the WC admin product editor.
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
		return;
	}
	global $post_type;
	if ( $post_type !== 'product' ) {
		return;
	}
	wp_enqueue_script(
		'foodmarket-discount-calc',
		get_stylesheet_directory_uri() . '/assets/js/discount-calc.js',
		[],
		wp_get_theme()->get( 'Version' ),
		true
	);
} );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo' );
	add_theme_support( 'html5', [ 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ] );
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus( [
		'primary' => __( 'Primary Menu', 'foodmarket-child' ),
		'footer'  => __( 'Footer Menu', 'foodmarket-child' ),
	] );
} );

// WC's cart-page coupon input ships without an autocomplete attr → Chrome a11y
// issue. Add autocomplete="off" via field-args filter (used by woocommerce_form_field).
add_filter( 'woocommerce_form_field_args', function ( $args, $key ) {
	if ( $key === 'coupon_code' && empty( $args['custom_attributes']['autocomplete'] ) ) {
		$args['custom_attributes']['autocomplete'] = 'off';
	}
	return $args;
}, 10, 2 );

// Live-update the header cart count badge when products are added via AJAX.
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return $fragments;
	}
	$count = WC()->cart->get_cart_contents_count();
	ob_start();
	?>
	<span class="fm-header__cart-count<?php echo $count > 0 ? ' is-active' : ''; ?>" data-fm-cart-count><?php echo (int) $count; ?></span>
	<?php
	$fragments['span[data-fm-cart-count]'] = ob_get_clean();
	return $fragments;
} );

// WooCommerce HPOS (custom order tables) compatibility.
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

// WC's "Coming Soon" onboarding mode keeps flipping back to 'yes' after updates.
// Pin it off so the shop stays public.
add_filter( 'pre_option_woocommerce_coming_soon', function () {
	return 'no';
} );

foreach ( [ 'custom-fields', 'expiry-logic', 'expiry-disable', 'cod-vendor-validation', 'vendor-helpers', 'vendor-registration', 'chatbot', 'ai-helpers', 'premium', 'ai-pricing', 'upgrade-cta' ] as $module ) {
	$path = get_stylesheet_directory() . "/inc/{$module}.php";
	if ( file_exists( $path ) ) {
		require_once $path;
	}
}
