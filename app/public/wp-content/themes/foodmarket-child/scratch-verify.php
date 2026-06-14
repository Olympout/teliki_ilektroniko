<?php
/** scratch — verify Task 2 (auto-pause) + Task 3 (COD confirm). Blocks real email. Delete after use. */

echo "=== MODULE LOAD ===\n";
$fns = [
	'foodmarket_disable_expired_products', 'foodmarket_expiry_catchup_maybe_run',
	'foodmarket_cod_is_confirmable', 'foodmarket_cod_user_can_confirm',
	'foodmarket_cod_handle_confirm', 'foodmarket_cod_render_confirm_panel',
	'foodmarket_cod_admin_note',
];
foreach ( $fns as $fn ) {
	echo '  ' . str_pad( $fn, 40 ) . ( function_exists( $fn ) ? 'OK' : '*** MISSING ***' ) . "\n";
}

echo "\n=== HOOK REGISTRATION ===\n";
echo '  template_redirect -> handle_confirm : ' . ( has_action( 'template_redirect', 'foodmarket_cod_handle_confirm' ) !== false ? 'OK' : 'MISSING' ) . "\n";
echo '  dokan_order_detail_after_order_general_details -> panel : ' . ( has_action( 'dokan_order_detail_after_order_general_details', 'foodmarket_cod_render_confirm_panel' ) !== false ? 'OK' : 'MISSING' ) . "\n";
echo '  init -> expiry catchup : ' . ( has_action( 'init', 'foodmarket_expiry_catchup_maybe_run' ) !== false ? 'OK' : 'MISSING' ) . "\n";

echo "\n=== CRON ===\n";
$next = wp_next_scheduled( 'foodmarket_disable_expired_products' );
echo '  next scheduled run : ' . ( $next ? wp_date( 'Y-m-d H:i', $next ) : '*** NOT SCHEDULED ***' ) . "\n";
echo '  DISABLE_WP_CRON    : ' . ( ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) ? 'true (cron off!)' : 'false (cron fires on traffic)' ) . "\n";

echo "\n=== TASK 2: auto-pause test on a throwaway product ===\n";
add_filter( 'pre_wp_mail', '__return_true', 1 ); // block real Brevo send during the test
$vendor1 = get_user_by( 'login', 'vendor1' );
$tmp = wc_get_product_object( 'simple' );
$tmp->set_name( 'ZZ TEST expired fixture' );
$tmp->set_status( 'publish' );
$tmp->set_regular_price( '1.00' );
$tmp->save();
$tid = $tmp->get_id();
wp_update_post( [ 'ID' => $tid, 'post_author' => $vendor1 ? $vendor1->ID : 1 ] );
update_post_meta( $tid, '_foodmarket_expiry_date', ( new DateTimeImmutable( '-5 days', wp_timezone() ) )->format( 'Y-m-d' ) );

$before = get_post_status( $tid );
$paused = foodmarket_disable_expired_products();
clean_post_cache( $tid );
$after  = get_post_status( $tid );
$flag   = get_post_meta( $tid, '_foodmarket_expired_disabled', true );
echo "  throwaway #$tid : before=$before  after=$after  flag=" . ( $flag ? 'set' : 'none' ) . "  (function paused $paused product[s])\n";
echo '  expected         : before=publish after=draft flag=set  => ' . ( $before === 'publish' && $after === 'draft' && $flag ? 'PASS' : '*** FAIL ***' ) . "\n";
wp_delete_post( $tid, true );
echo "  throwaway force-deleted\n";

echo "\n=== demo products untouched (should all be publish except 31=draft) ===\n";
foreach ( [ 16, 17, 18, 19, 20, 21, 31, 32, 33, 37 ] as $pid ) {
	echo "  #$pid " . get_post_status( $pid ) . "\n";
}

echo "\n=== TASK 3: COD orders + confirmability ===\n";
$orders = wc_get_orders( [ 'limit' => 60, 'orderby' => 'ID', 'order' => 'DESC' ] );
$found_processing_cod = false;
foreach ( $orders as $o ) {
	if ( $o->get_payment_method() !== 'cod' ) {
		continue;
	}
	$conf   = foodmarket_cod_is_confirmable( $o );
	$seller = function_exists( 'dokan_get_seller_id_by_order' ) ? (int) dokan_get_seller_id_by_order( $o ) : 0;
	$suser  = $seller ? get_userdata( $seller ) : null;
	if ( $conf ) {
		$found_processing_cod = true;
	}
	echo '  #' . $o->get_id() . ' status=' . str_pad( $o->get_status(), 11 ) . ' confirmable=' . ( $conf ? 'YES' : 'no ' ) . ' seller=' . ( $suser ? $suser->user_login : $seller ) . "\n";
}
echo "\n  A 'confirmable=YES' COD order is needed to demo the vendor button. Found one: " . ( $found_processing_cod ? 'YES' : 'NO — will need to stage one' ) . "\n";

echo "\nDONE\n";
