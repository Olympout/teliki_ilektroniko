<?php
/** scratch — verify the handler completed the order, then clean up. Delete after use. */
$oid = (int) @file_get_contents( sys_get_temp_dir() . '/fm_test_oid.txt' );
if ( ! $oid ) { echo "no test order id found\n"; return; }

$o  = wc_get_order( $oid );
$st = $o->get_status();
$by = (int) $o->get_meta( '_foodmarket_cod_confirmed_by' );
$at = (int) $o->get_meta( '_foodmarket_cod_confirmed_at' );
$v1 = get_user_by( 'login', 'vendor1' );

echo "order #$oid status=$st confirmed_by=$by (vendor1=" . ( $v1 ? $v1->ID : '?' ) . ") confirmed_at=" . ( $at ? 'set' : 'none' ) . "\n";
$pass = ( $st === 'completed' && $by === ( $v1 ? $v1->ID : 0 ) && $at );
echo "  => " . ( $pass ? 'PASS (vendor confirmation completed the order)' : '*** FAIL ***' ) . "\n";

foreach ( wc_get_order_notes( [ 'order_id' => $oid ] ) as $n ) {
	if ( strpos( $n->content, 'Cash pickup confirmed' ) !== false ) {
		echo "  order note: " . trim( $n->content ) . "\n";
	}
}

wp_delete_post( $oid, true );
@unlink( sys_get_temp_dir() . '/fm_test_oid.txt' );
echo "throwaway #$oid deleted\nDONE\n";
