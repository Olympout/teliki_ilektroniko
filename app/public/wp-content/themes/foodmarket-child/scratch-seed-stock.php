<?php
/**
 * scratch — fill stock on every product + re-spread expiry dates for the 2026-06-16 demo.
 * Idempotent: safe to run more than once. Delete after use.
 */

// product_id => [ stock_qty, expiry_Ymd|null ]  (null expiry = leave untouched)
$plan = [
	16 => [ 12, '2026-06-17' ], // Sourdough loaf      (Sunrise Bakery)  -> critical on 06-16
	17 => [  8, '2026-06-19' ], // Croissant 6-pack    (Sunrise Bakery)  -> soon
	18 => [ 15, '2026-06-17' ], // Mediterranean salad (Green Bowl Cafe) -> critical
	19 => [ 10, '2026-06-20' ], // Vegan wrap          (Green Bowl Cafe) -> soon  (was 06-14: would auto-hide on demo day)
	20 => [ 18, '2026-06-18' ], // Tzatziki dip        (Olive Table)     -> critical
	21 => [ 24, '2026-06-23' ], // Tomato pasta jar    (Olive Table)     -> normal
	31 => [ 14, null         ], // Espresso (DRAFT, expired) -> stock only; kept as the "already paused" fixture
	32 => [ 20, '2026-06-21' ], // Cold brew bottle    (Coffee Factory)  -> soon
	33 => [ 16, '2026-06-28' ], // Decaf coffee beans  (Coffee Factory)  -> normal
	37 => [  9, '2026-06-24' ], // Baklava box         (Athens Pastries) -> normal
];

printf( "%-4s %-30s %-8s %-10s %-12s\n", 'ID', 'Name', 'Stock', 'Expiry', 'Status' );
foreach ( $plan as $pid => $row ) {
	list( $qty, $expiry ) = $row;
	$product = wc_get_product( $pid );
	if ( ! $product ) {
		printf( "%-4d  !! not found\n", $pid );
		continue;
	}

	// --- Stock ---
	$product->set_manage_stock( true );
	$product->set_stock_quantity( $qty );
	$product->set_stock_status( 'instock' );
	$product->set_backorders( 'no' );

	// --- Expiry (only when specified) ---
	if ( $expiry !== null ) {
		update_post_meta( $pid, '_foodmarket_expiry_date', $expiry );
	}

	$product->save();

	printf(
		"%-4d %-30s %-8d %-10s %-12s\n",
		$pid,
		substr( get_the_title( $pid ), 0, 30 ),
		$qty,
		get_post_meta( $pid, '_foodmarket_expiry_date', true ) ?: '-',
		get_post_status( $pid )
	);
}
echo "\nDONE\n";
