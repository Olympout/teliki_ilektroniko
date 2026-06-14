<?php
/** scratch — confirm the COD panel renders on the vendor order page. Delete after use. */
wp_set_current_user( get_user_by( 'login', 'vendor1' )->ID );
$o = wc_get_order( 104 );
ob_start();
do_action( 'dokan_order_detail_after_order_general_details', $o );
$html = ob_get_clean();
echo ( strpos( $html, 'Confirm pickup' ) !== false ) ? "RESULT: button RENDERS on vendor order page\n" : "RESULT: *** button MISSING ***\n";
echo '  COD heading present : ' . ( strpos( $html, 'Cash on pickup' ) !== false ? 'yes' : 'no' ) . "\n";
echo '  nonce field present : ' . ( strpos( $html, 'fm_cod_nonce' ) !== false ? 'yes' : 'no' ) . "\n";
echo '  form action present : ' . ( strpos( $html, 'foodmarket_confirm_cod_pickup' ) !== false ? 'yes' : 'no' ) . "\n";

// And confirm it does NOT render for a non-owner viewing it.
wp_set_current_user( get_user_by( 'login', 'vendor2' )->ID );
ob_start();
do_action( 'dokan_order_detail_after_order_general_details', $o );
$html2 = ob_get_clean();
echo '  hidden from non-owner: ' . ( strpos( $html2, 'Confirm pickup' ) === false ? 'yes (correct)' : '*** NO — leaked ***' ) . "\n";
echo "DONE\n";
