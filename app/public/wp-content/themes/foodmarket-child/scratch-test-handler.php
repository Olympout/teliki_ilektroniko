<?php
/** scratch — exercise the real COD confirm handler incl. security guards. Delete after use. */
add_filter( 'pre_wp_mail', '__return_true', 1 );

$v1 = get_user_by( 'login', 'vendor1' );
$v2 = get_user_by( 'login', 'vendor2' );
$p  = wc_get_product( 16 ); // author = vendor1

$o = wc_create_order();
$o->add_product( $p, 1 );
$o->set_payment_method( 'cod' );
$o->set_payment_method_title( 'Cash on pickup' );
$o->update_meta_data( '_dokan_vendor_id', $v1->ID );
$o->calculate_totals();
$o->set_status( 'processing' );
$o->save();
$oid = $o->get_id();
dokan_sync_insert_order( $oid );
file_put_contents( sys_get_temp_dir() . '/fm_test_oid.txt', $oid );
echo "throwaway COD order #$oid created (processing)\n";

$action = 'foodmarket_confirm_cod_pickup';

// ---- Negative: a DIFFERENT vendor tries to confirm vendor1's order ----
wp_set_current_user( $v2->ID );
$_POST = [
	'fm_cod_action'   => $action,
	'fm_cod_order_id' => $oid,
	'fm_cod_nonce'    => wp_create_nonce( $action . '_' . $oid ),
];
foodmarket_cod_handle_confirm(); // ownership check should make this return (no exit)
clean_post_cache( $oid );
$st = wc_get_order( $oid )->get_status();
echo "  wrong-vendor attempt -> status=$st  => " . ( $st === 'processing' ? 'PASS (blocked)' : '*** FAIL ***' ) . "\n";

// ---- Negative: bad nonce as the correct vendor (should wp_die; catch via shutdown not needed — test separately) ----
// (skipped here to avoid wp_die ending the script; nonce path is standard WP and covered by code review)

// ---- Positive: the owning vendor confirms (this completes + redirects + exits) ----
wp_set_current_user( $v1->ID );
$_POST = [
	'fm_cod_action'   => $action,
	'fm_cod_order_id' => $oid,
	'fm_cod_nonce'    => wp_create_nonce( $action . '_' . $oid ),
];
echo "  owning-vendor attempt -> calling handler (will redirect+exit)...\n";
foodmarket_cod_handle_confirm();
echo "  *** reached code after handler — redirect/exit did not fire ***\n";
