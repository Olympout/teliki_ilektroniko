<?php
/** scratch — stage a processing COD order so the vendor "Confirm pickup" button can be demoed. Delete after use. */
add_filter( 'pre_wp_mail', '__return_true', 1 ); // no real emails for a staged fixture

$vendor1  = get_user_by( 'login', 'vendor1' );      // Sunrise Bakery
$customer = get_user_by( 'login', 'customer1' );
$product  = wc_get_product( 16 );                   // Sourdough loaf (author vendor1)

if ( ! $vendor1 || ! $product ) {
	echo "missing vendor1 or product 16\n";
	return;
}

$order = wc_create_order();
$order->add_product( $product, 1 );
$order->set_customer_id( $customer ? $customer->ID : 0 );
$order->set_billing_first_name( 'Maria' );
$order->set_billing_last_name( 'Papadopoulou' );
$order->set_billing_email( $customer ? $customer->user_email : 'customer1@example.test' );
$order->set_billing_phone( '+30 698 123 4567' );
$order->set_billing_city( 'Athens' );
$order->set_billing_country( 'GR' );
$order->set_payment_method( 'cod' );
$order->set_payment_method_title( 'Cash on pickup' );
$order->update_meta_data( '_dokan_vendor_id', $vendor1->ID );
$order->calculate_totals();
$order->set_status( 'processing', 'Staged demo order — cash on pickup, awaiting vendor confirmation.' );
$order->save();

$oid = $order->get_id();
dokan_sync_insert_order( $oid );

// reload + report
$o = wc_get_order( $oid );
echo "Staged COD order #$oid\n";
echo "  status       : " . $o->get_status() . "\n";
echo "  payment      : " . $o->get_payment_method() . " (" . $o->get_payment_method_title() . ")\n";
echo "  total        : " . $o->get_total() . "\n";
echo "  seller       : " . get_userdata( dokan_get_seller_id_by_order( $o ) )->user_login . "\n";
echo "  confirmable  : " . ( foodmarket_cod_is_confirmable( $o ) ? 'YES' : 'no' ) . "\n";
echo "  view (vendor): " . dokan_get_navigation_url( 'orders' ) . "?order_id=$oid\n";
echo "\nDONE\n";
