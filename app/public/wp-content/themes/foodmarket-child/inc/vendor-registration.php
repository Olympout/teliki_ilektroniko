<?php
/**
 * Vendor registration extensions.
 *
 * Adds City + Food Category + agreement checkboxes to Dokan's seller form,
 * validates them server-side, and persists to user meta.
 * Also adds a Terms & Conditions checkbox to the standard WooCommerce
 * customer registration form (buyer role / my-account page).
 *
 * Meta keys:
 *   _foodmarket_vendor_city      string
 *   _foodmarket_vendor_category  int (product_cat term ID)
 *
 * Hooks used:
 *   dokan_seller_registration_field_after      render vendor fields
 *   dokan_seller_registration_required_fields  declare required + error msgs
 *   woocommerce_register_form                  render customer T&C checkbox
 *   woocommerce_registration_errors            extra validation
 *   dokan_new_seller_created                   save to user meta
 */
defined( 'ABSPATH' ) || exit;

/**
 * Get the food category terms available on the registration dropdown.
 * Dynamic — survives terms being added/renamed/deleted later.
 * Excludes the default "Uncategorized" term.
 *
 * @return WP_Term[]
 */
function foodmarket_get_vendor_category_choices() {
	$default = (int) get_option( 'default_product_cat' );
	$args    = [
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	];
	if ( $default ) {
		$args['exclude'] = [ $default ];
	}
	$terms = get_terms( $args );
	return is_wp_error( $terms ) ? [] : $terms;
}

// Render City + Food Category + agreement checkboxes inside the seller-only block.
add_action( 'dokan_seller_registration_field_after', function () {
	$city          = isset( $_POST['foodmarket_vendor_city'] ) ? sanitize_text_field( wp_unslash( $_POST['foodmarket_vendor_city'] ) ) : '';
	$selected_term = isset( $_POST['foodmarket_vendor_category'] ) ? (int) $_POST['foodmarket_vendor_category'] : 0;
	$choices       = foodmarket_get_vendor_category_choices();
	$terms_chk     = ! empty( $_POST['foodmarket_vendor_terms'] );
	$agreement_chk = ! empty( $_POST['foodmarket_vendor_agreement'] );
	?>
	<p class="form-row form-group form-row-wide">
		<label for="foodmarket-vendor-city"><?php esc_html_e( 'City', 'foodmarket-child' ); ?> <span class="required">*</span></label>
		<input type="text" class="input-text form-control" name="foodmarket_vendor_city" id="foodmarket-vendor-city" value="<?php echo esc_attr( $city ); ?>" required />
	</p>

	<p class="form-row form-group form-row-wide">
		<label for="foodmarket-vendor-category"><?php esc_html_e( 'Food Category', 'foodmarket-child' ); ?> <span class="required">*</span></label>
		<select name="foodmarket_vendor_category" id="foodmarket-vendor-category" class="input-text form-control" required>
			<option value=""><?php esc_html_e( 'Select a category…', 'foodmarket-child' ); ?></option>
			<?php foreach ( $choices as $term ) : ?>
				<option value="<?php echo (int) $term->term_id; ?>" <?php selected( $selected_term, $term->term_id ); ?>>
					<?php echo esc_html( $term->name ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</p>

	<p class="form-row form-group form-row-wide">
		<label class="foodmarket-reg-checkbox">
			<input type="checkbox" name="foodmarket_vendor_terms" value="1" <?php checked( $terms_chk ); ?> />
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: linked page name */
					__( 'I agree to the %s', 'foodmarket-child' ),
					'<a href="' . esc_url( home_url( '/terms-and-conditions/' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Terms &amp; Conditions', 'foodmarket-child' ) . '</a>'
				),
				[ 'a' => [ 'href' => true, 'target' => true, 'rel' => true ] ]
			);
			?>
			<span class="required">*</span>
		</label>
	</p>

	<p class="form-row form-group form-row-wide">
		<label class="foodmarket-reg-checkbox">
			<input type="checkbox" name="foodmarket_vendor_agreement" value="1" <?php checked( $agreement_chk ); ?> />
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: linked page name */
					__( 'I agree to the %s', 'foodmarket-child' ),
					'<a href="' . esc_url( home_url( '/vendor-agreement/' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Vendor Agreement', 'foodmarket-child' ) . '</a>'
				),
				[ 'a' => [ 'href' => true, 'target' => true, 'rel' => true ] ]
			);
			?>
			<span class="required">*</span>
		</label>
	</p>
	<?php
} );

// Plug into Dokan's existing required-field validator so empty submissions
// surface a friendly WP_Error instead of saving a half-filled vendor.
add_filter( 'dokan_seller_registration_required_fields', function ( $fields ) {
	$fields['foodmarket_vendor_city']      = __( 'Please enter your city.', 'foodmarket-child' );
	$fields['foodmarket_vendor_category']  = __( 'Please pick a food category.', 'foodmarket-child' );
	$fields['foodmarket_vendor_terms']     = __( 'Please accept the Terms &amp; Conditions.', 'foodmarket-child' );
	$fields['foodmarket_vendor_agreement'] = __( 'Please accept the Vendor Agreement.', 'foodmarket-child' );
	return $fields;
} );

// T&C checkbox on the standard WooCommerce customer registration (my-account page).
// dokan_seller_registration_field_after handles the seller form; this targets buyers only.
add_action( 'woocommerce_register_form', function () {
	$checked = ! empty( $_POST['foodmarket_customer_terms'] );
	?>
	<p class="form-row form-group form-row-wide">
		<label class="foodmarket-reg-checkbox">
			<input type="checkbox" name="foodmarket_customer_terms" value="1" <?php checked( $checked ); ?> />
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: linked page name */
					__( 'I agree to the %s', 'foodmarket-child' ),
					'<a href="' . esc_url( home_url( '/terms-and-conditions/' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Terms &amp; Conditions', 'foodmarket-child' ) . '</a>'
				),
				[ 'a' => [ 'href' => true, 'target' => true, 'rel' => true ] ]
			);
			?>
			<span class="required">*</span>
		</label>
	</p>
	<?php
} );

// Validate customer T&C (buyer role / standard WC registration only).
add_filter( 'woocommerce_registration_errors', function ( $errors ) {
	$role = isset( $_POST['role'] ) ? $_POST['role'] : '';
	if ( $role === 'seller' ) {
		return $errors; // seller form handled by dokan_seller_registration_required_fields.
	}
	if ( empty( $_POST['foodmarket_customer_terms'] ) ) {
		$errors->add( 'foodmarket-customer-terms', __( 'Please accept the Terms &amp; Conditions.', 'foodmarket-child' ) );
	}
	return $errors;
}, 25 );

// Extra check: category must be a real product_cat term ID, not just non-empty.
// Runs on woocommerce_registration_errors (Dokan attaches its validator here too).
add_filter( 'woocommerce_registration_errors', function ( $errors ) {
	if ( empty( $_POST['role'] ) || $_POST['role'] !== 'seller' ) {
		return $errors;
	}
	$term_id = isset( $_POST['foodmarket_vendor_category'] ) ? (int) $_POST['foodmarket_vendor_category'] : 0;
	if ( ! $term_id ) {
		return $errors; // empty case is handled by the required-fields filter above.
	}
	$term = get_term( $term_id, 'product_cat' );
	if ( ! $term || is_wp_error( $term ) ) {
		$errors->add( 'foodmarket-category-invalid', __( 'Selected food category is not valid.', 'foodmarket-child' ) );
	}
	return $errors;
}, 20 );

// Persist to user meta after Dokan finishes creating the vendor.
// dokan_new_seller_created runs inside Registration::save_vendor_info() which
// has already nonce-verified + role-checked the request, so we can trust POST.
add_action( 'dokan_new_seller_created', function ( $user_id ) {
	if ( isset( $_POST['foodmarket_vendor_city'] ) ) {
		update_user_meta(
			$user_id,
			'_foodmarket_vendor_city',
			sanitize_text_field( wp_unslash( $_POST['foodmarket_vendor_city'] ) )
		);
	}
	if ( isset( $_POST['foodmarket_vendor_category'] ) ) {
		$term_id = (int) $_POST['foodmarket_vendor_category'];
		$term    = get_term( $term_id, 'product_cat' );
		if ( $term && ! is_wp_error( $term ) ) {
			update_user_meta( $user_id, '_foodmarket_vendor_category', $term_id );
		}
	}
}, 10, 1 );
