<?php
defined( 'ABSPATH' ) || exit;

defined( 'FOODMARKET_META_EXPIRY' )      || define( 'FOODMARKET_META_EXPIRY',      '_foodmarket_expiry_date' );
defined( 'FOODMARKET_DISCOUNT_INPUT' )   || define( 'FOODMARKET_DISCOUNT_INPUT',   '_foodmarket_discount_percentage' );

// Note: the discount percentage is NOT stored as its own postmeta — it's a UI input that
// drives WC's sale_price. On display, it's derived from (regular - sale) / regular.

/* =============================================================
 *  WooCommerce admin product editor
 * ============================================================= */

add_action( 'woocommerce_product_options_general_product_data', 'foodmarket_render_admin_product_fields' );
function foodmarket_render_admin_product_fields() {
	global $post;

	echo '<div class="options_group foodmarket-fields">';
	echo '<p class="form-field"><strong>' . esc_html__( 'Food Marketplace', 'foodmarket-child' ) . '</strong></p>';

	woocommerce_wp_text_input( [
		'id'          => FOODMARKET_META_EXPIRY,
		'label'       => __( 'Expiry date', 'foodmarket-child' ),
		'type'        => 'date',
		'desc_tip'    => true,
		'description' => __( 'Date the product expires (drives the urgency badge).', 'foodmarket-child' ),
	] );

	woocommerce_wp_text_input( [
		'id'                => FOODMARKET_DISCOUNT_INPUT,
		'label'             => __( 'Discount %', 'foodmarket-child' ),
		'type'              => 'number',
		'value'             => foodmarket_compute_displayed_discount( $post ? $post->ID : 0 ),
		'desc_tip'          => true,
		'description'       => __( 'Percent off the Regular Price. Sale Price below is filled in automatically.', 'foodmarket-child' ),
		'placeholder'       => '0',
		'custom_attributes' => [ 'step' => '1', 'min' => '0', 'max' => '99' ],
	] );

	echo '</div>';
}

add_action( 'woocommerce_admin_process_product_object', 'foodmarket_save_admin_product_fields' );
function foodmarket_save_admin_product_fields( $product ) {
	foodmarket_persist_fields_from_post( $product );
	// WC saves $product after this hook — no explicit save() needed.
}

/* =============================================================
 *  Dokan vendor product editor (edit + new product)
 * ============================================================= */

add_action( 'dokan_product_edit_after_pricing', 'foodmarket_render_dokan_edit_fields', 10, 2 );
function foodmarket_render_dokan_edit_fields( $post, $post_id ) {
	foodmarket_render_dokan_field_block( $post_id );
}

// NB: `dokan_new_product_after_inventory_variants` does NOT exist in Dokan 5.0.3 —
// the add-product form/popup fires `dokan_new_product_after_product_tags` instead.
add_action( 'dokan_new_product_after_product_tags', 'foodmarket_render_dokan_new_fields' );
function foodmarket_render_dokan_new_fields() {
	foodmarket_render_dokan_field_block( 0 );
}

function foodmarket_render_dokan_field_block( $post_id ) {
	$expiry   = $post_id ? get_post_meta( $post_id, FOODMARKET_META_EXPIRY, true ) : '';
	$discount = $post_id ? foodmarket_compute_displayed_discount( $post_id ) : '';
	?>
	<div class="dokan-form-group dokan-clearfix foodmarket-fields-header" style="border-top:1px solid #eee; padding-top:16px; margin-top:8px;">
		<h3 style="margin:0 0 12px; font-size:14px;"><?php esc_html_e( 'Food Marketplace', 'foodmarket-child' ); ?></h3>
	</div>

	<div class="dokan-form-group">
		<label class="form-label" for="<?php echo esc_attr( FOODMARKET_META_EXPIRY ); ?>"><?php esc_html_e( 'Expiry date', 'foodmarket-child' ); ?></label>
		<input type="date" id="<?php echo esc_attr( FOODMARKET_META_EXPIRY ); ?>" name="<?php echo esc_attr( FOODMARKET_META_EXPIRY ); ?>" value="<?php echo esc_attr( $expiry ); ?>" class="dokan-form-control">
	</div>

	<div class="dokan-form-group">
		<label class="form-label" for="<?php echo esc_attr( FOODMARKET_DISCOUNT_INPUT ); ?>"><?php esc_html_e( 'Discount %', 'foodmarket-child' ); ?></label>
		<input type="number" step="1" min="0" max="99" id="<?php echo esc_attr( FOODMARKET_DISCOUNT_INPUT ); ?>" name="<?php echo esc_attr( FOODMARKET_DISCOUNT_INPUT ); ?>" value="<?php echo esc_attr( $discount ); ?>" class="dokan-form-control" placeholder="0">
		<small class="form-text text-muted"><?php esc_html_e( 'Percent off the Regular Price above. Sale Price fills in automatically.', 'foodmarket-child' ); ?></small>
	</div>
	<?php
}

add_action( 'dokan_process_product_meta', 'foodmarket_save_dokan_product_fields' );
add_action( 'dokan_new_product_added',    'foodmarket_save_dokan_product_fields' );
function foodmarket_save_dokan_product_fields( $post_id ) {
	$product = wc_get_product( $post_id );
	if ( ! $product ) {
		return;
	}
	foodmarket_persist_fields_from_post( $product );
	$product->save();
}

/* =============================================================
 *  Shared persistence
 * ============================================================= */

function foodmarket_persist_fields_from_post( $product ) {
	if ( ! $product ) {
		return;
	}
	$product_id = $product->get_id();
	if ( ! $product_id ) {
		return;
	}

	// Expiry
	if ( isset( $_POST[ FOODMARKET_META_EXPIRY ] ) ) {
		$raw = sanitize_text_field( wp_unslash( $_POST[ FOODMARKET_META_EXPIRY ] ) );
		if ( $raw === '' || preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ) {
			update_post_meta( $product_id, FOODMARKET_META_EXPIRY, $raw );
		}
	}

	// Discount % → derive sale_price server-side (covers no-JS / form-tools that drop fields)
	if ( isset( $_POST[ FOODMARKET_DISCOUNT_INPUT ] ) ) {
		$raw = wp_unslash( $_POST[ FOODMARKET_DISCOUNT_INPUT ] );
		$pct = $raw === '' ? null : max( 0, min( 100, (int) $raw ) );

		$regular = (float) $product->get_regular_price();
		if ( $regular > 0 ) {
			if ( $pct !== null && $pct > 0 && $pct < 100 ) {
				$sale = round( $regular * ( 1 - $pct / 100 ), 2 );
				$product->set_sale_price( (string) $sale );
				$product->set_price( (string) $sale );
			} elseif ( $pct === 0 ) {
				// Explicit 0 — vendor cleared the discount → drop sale price.
				$product->set_sale_price( '' );
				$product->set_price( (string) $regular );
			}
			// $pct === null (field left blank, e.g. the add-product popup) → leave
			// WooCommerce's own sale price untouched so we never clobber a price the
			// vendor set via Dokan's native "Discounted Price" field.
		}
	}
}

/**
 * Derive the discount % to pre-fill in the form: round((regular - sale) / regular * 100).
 */
function foodmarket_compute_displayed_discount( $product_id ) {
	if ( ! $product_id ) {
		return '';
	}
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return '';
	}
	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	if ( $regular > 0 && $sale > 0 && $sale < $regular ) {
		return (string) (int) round( ( $regular - $sale ) / $regular * 100 );
	}
	return '';
}
