<?php
/**
 * Cash-on-pickup validation by the vendor (not the admin).
 *
 * For "Cash on pickup" (COD) orders the customer pays the vendor in cash when they
 * collect the order — so the *vendor* is the one who can actually confirm the money
 * changed hands. This adds a prominent "Confirm pickup & cash received" button to the
 * vendor's order page in their Dokan dashboard that completes the order in one click,
 * guarded by a nonce + an ownership check. Admin keeps the normal status controls in
 * wp-admin as a fallback, and sees a note that cash pickups are the vendor's to confirm.
 *
 * Why a dedicated button when Dokan already has a status dropdown: the dropdown is a
 * generic, easy-to-miss control. A single labelled action makes "the vendor validates
 * the cash" explicit and unambiguous — which is the whole point.
 */
defined( 'ABSPATH' ) || exit;

const FOODMARKET_COD_CONFIRM_ACTION = 'foodmarket_confirm_cod_pickup';
const FOODMARKET_COD_CONFIRMED_BY   = '_foodmarket_cod_confirmed_by'; // vendor user id
const FOODMARKET_COD_CONFIRMED_AT   = '_foodmarket_cod_confirmed_at'; // unix ts

/* =============================================================
 *  Eligibility
 * ============================================================= */

/**
 * Is this a cash-on-pickup order a vendor can still validate?
 * COD payment method + a status that hasn't completed/cancelled/refunded yet.
 */
function foodmarket_cod_is_confirmable( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return false;
	}
	if ( $order->get_payment_method() !== 'cod' ) {
		return false;
	}
	return in_array( $order->get_status(), [ 'processing', 'on-hold' ], true );
}

/**
 * Can the current user validate THIS cash order? They must own it and have order rights,
 * and vendor status changes must be enabled (mirrors Dokan's own gate).
 */
function foodmarket_cod_user_can_confirm( $order ) {
	if ( ! $order instanceof WC_Order || ! function_exists( 'dokan_get_seller_id_by_order' ) ) {
		return false;
	}
	if ( ! current_user_can( 'dokan_manage_order' ) ) {
		return false;
	}
	if ( dokan_get_option( 'order_status_change', 'dokan_selling', 'on' ) !== 'on' ) {
		return false;
	}
	$seller_id = (int) dokan_get_seller_id_by_order( $order );
	return $seller_id && $seller_id === get_current_user_id();
}

/* =============================================================
 *  Vendor dashboard — confirm button + success notice
 * ============================================================= */

add_action( 'dokan_order_detail_after_order_general_details', 'foodmarket_cod_render_success_notice', 5 );
function foodmarket_cod_render_success_notice( $order ) {
	if ( ! isset( $_GET['fm_cod'] ) || $_GET['fm_cod'] !== 'confirmed' ) {
		return;
	}
	if ( ! $order instanceof WC_Order || ! $order->get_meta( FOODMARKET_COD_CONFIRMED_BY ) ) {
		return;
	}
	echo '<div class="dokan-alert dokan-alert-success" style="margin-bottom:16px;border-radius:8px;">'
		. '<strong>&#10003; ' . esc_html__( 'Cash pickup confirmed.', 'foodmarket-child' ) . '</strong> '
		. esc_html__( 'The order is now marked complete and the customer has been emailed.', 'foodmarket-child' )
		. '</div>';
}

add_action( 'dokan_order_detail_after_order_general_details', 'foodmarket_cod_render_confirm_panel', 10 );
function foodmarket_cod_render_confirm_panel( $order ) {
	if ( ! foodmarket_cod_is_confirmable( $order ) || ! foodmarket_cod_user_can_confirm( $order ) ) {
		return;
	}
	$order_id = $order->get_id();
	?>
	<div class="dokan-panel dokan-panel-default fm-cod-confirm" style="border:2px solid #004F37;border-radius:8px;overflow:hidden;">
		<div class="dokan-panel-heading" style="background:#004F37;color:#fff;border-bottom:none;">
			<strong>&#128181; <?php esc_html_e( 'Cash on pickup', 'foodmarket-child' ); ?></strong>
		</div>
		<div class="dokan-panel-body">
			<p style="margin-top:0;">
				<?php esc_html_e( 'This order is paid in cash when the customer collects it. Once they have picked it up and paid you, confirm it here to complete the order. This is yours to validate — the admin does not confirm cash pickups for you.', 'foodmarket-child' ); ?>
			</p>
			<form method="post" action="">
				<input type="hidden" name="fm_cod_action" value="<?php echo esc_attr( FOODMARKET_COD_CONFIRM_ACTION ); ?>">
				<input type="hidden" name="fm_cod_order_id" value="<?php echo esc_attr( $order_id ); ?>">
				<?php wp_nonce_field( FOODMARKET_COD_CONFIRM_ACTION . '_' . $order_id, 'fm_cod_nonce' ); ?>
				<button type="submit" class="dokan-btn dokan-btn-success dokan-btn-theme">
					&#10003; <?php esc_html_e( 'Confirm pickup &amp; cash received', 'foodmarket-child' ); ?>
				</button>
			</form>
		</div>
	</div>
	<?php
}

/* =============================================================
 *  Handle the confirmation (front-end POST on the dashboard)
 * ============================================================= */

add_action( 'template_redirect', 'foodmarket_cod_handle_confirm' );
function foodmarket_cod_handle_confirm() {
	if ( empty( $_POST['fm_cod_action'] ) || $_POST['fm_cod_action'] !== FOODMARKET_COD_CONFIRM_ACTION ) {
		return;
	}

	$order_id = isset( $_POST['fm_cod_order_id'] ) ? absint( $_POST['fm_cod_order_id'] ) : 0;
	if ( ! $order_id ) {
		return;
	}

	$nonce = isset( $_POST['fm_cod_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['fm_cod_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, FOODMARKET_COD_CONFIRM_ACTION . '_' . $order_id ) ) {
		wp_die( esc_html__( 'Security check failed. Please go back and try again.', 'foodmarket-child' ) );
	}

	$order = wc_get_order( $order_id );
	if ( ! $order || ! foodmarket_cod_is_confirmable( $order ) || ! foodmarket_cod_user_can_confirm( $order ) ) {
		return; // silently ignore — not a confirmable cash order this user owns
	}

	$order->update_meta_data( FOODMARKET_COD_CONFIRMED_BY, get_current_user_id() );
	$order->update_meta_data( FOODMARKET_COD_CONFIRMED_AT, time() );
	$order->update_status(
		'completed',
		__( 'Cash pickup confirmed by vendor — payment received in cash on collection.', 'foodmarket-child' )
	);
	$order->save();

	// Post/Redirect/Get so a browser refresh can't re-submit.
	wp_safe_redirect( add_query_arg( 'fm_cod', 'confirmed' ) );
	exit;
}

/* =============================================================
 *  Admin reinforcement (does NOT block admin — fallback stays)
 * ============================================================= */

add_action( 'woocommerce_admin_order_data_after_order_details', 'foodmarket_cod_admin_note' );
function foodmarket_cod_admin_note( $order ) {
	if ( ! $order instanceof WC_Order || $order->get_payment_method() !== 'cod' ) {
		return;
	}

	$by = (int) $order->get_meta( FOODMARKET_COD_CONFIRMED_BY );
	if ( $by ) {
		$user  = get_userdata( $by );
		$at    = (int) $order->get_meta( FOODMARKET_COD_CONFIRMED_AT );
		$when  = $at ? ' (' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $at ) ) . ')' : '';
		echo '<p class="form-field form-field-wide" style="color:#004F37;">&#10003; <strong>'
			. esc_html__( 'Cash pickup confirmed by vendor', 'foodmarket-child' ) . '</strong>'
			. ( $user ? ' — ' . esc_html( $user->display_name ) : '' ) . $when . '</p>';
	} elseif ( in_array( $order->get_status(), [ 'processing', 'on-hold' ], true ) ) {
		echo '<p class="form-field form-field-wide" style="color:#6B7763;"><em>'
			. esc_html__( 'Cash on pickup — normally confirmed by the vendor once the customer collects and pays in cash.', 'foodmarket-child' )
			. '</em></p>';
	}
}
