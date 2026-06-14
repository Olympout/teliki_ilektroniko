<?php
/**
 * Premium Vendor Tier system (Phase 8).
 *
 * Tiers: none (default) / saver / smart / pro
 *  - saver: 7% commission (vs 10%) + Premium badge
 *  - smart: AI Smart Discount Suggestions + Premium badge
 *  - pro:   both + featured placement (Phase 9)
 *
 * Tier is admin-assigned manually in Phase 8. Billing comes in Phase 9.
 */

defined( 'ABSPATH' ) || exit;

const FOODMARKET_TIERS         = [ 'none', 'saver', 'smart', 'pro' ];
const FOODMARKET_TIER_META     = '_foodmarket_premium_tier';
const FOODMARKET_TIER_SET_META = '_foodmarket_premium_tier_set_at';

/* -----------------------------------------------------------------------------
 * Helpers
 * -------------------------------------------------------------------------- */

/**
 * @param int|null $user_id
 * @return string  one of 'none' / 'saver' / 'smart' / 'pro'
 */
function foodmarket_get_premium_tier( $user_id = null ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return 'none';
	}
	$tier = get_user_meta( $user_id, FOODMARKET_TIER_META, true );
	return in_array( $tier, FOODMARKET_TIERS, true ) ? $tier : 'none';
}

function foodmarket_is_premium_vendor( $user_id = null ) {
	return foodmarket_get_premium_tier( $user_id ) !== 'none';
}

function foodmarket_tier_has_ai( $tier ) {
	return in_array( $tier, [ 'smart', 'pro' ], true );
}

function foodmarket_tier_has_commission_discount( $tier ) {
	return in_array( $tier, [ 'saver', 'pro' ], true );
}

/**
 * Human-readable label.
 */
function foodmarket_tier_label( $tier ) {
	$labels = [ 'none' => 'None', 'saver' => 'Saver', 'smart' => 'Smart', 'pro' => 'Pro' ];
	return isset( $labels[ $tier ] ) ? $labels[ $tier ] : 'None';
}

/* -----------------------------------------------------------------------------
 * Capability — granted only if tier has AI AND user has the seller role
 * -------------------------------------------------------------------------- */

add_filter( 'user_has_cap', function ( $allcaps, $caps, $args, $user ) {
	if ( ! ( $user instanceof WP_User ) ) {
		return $allcaps;
	}
	if ( ! in_array( 'seller', (array) $user->roles, true ) ) {
		return $allcaps;
	}
	$tier = foodmarket_get_premium_tier( $user->ID );
	if ( foodmarket_tier_has_ai( $tier ) ) {
		$allcaps['foodmarket_ai_tools'] = true;
	}
	return $allcaps;
}, 10, 4 );

/* -----------------------------------------------------------------------------
 * Commission discount
 *
 * Saver and Pro tiers pay 7% commission (vs the standard 10%).
 *
 * IMPORTANT: Dokan 5.0+ computes order commission from a Settings strategy chain
 * (Vendor → Product → Category → Global) reading dedicated meta — NOT from the
 * legacy `dokan_get_seller_percentage` filter, which was deprecated in 3.14.0 and
 * is no longer consulted in the live order flow. So we set the modern vendor-level
 * meta directly whenever a tier is assigned (see foodmarket_sync_vendor_commission_meta).
 *
 * The legacy filter below is kept purely as a fallback for sites still running
 * Dokan < 3.14; on 5.0.3 it never fires.
 * -------------------------------------------------------------------------- */

const FOODMARKET_COMMISSION_DISCOUNT_PCT = 7; // admin (platform) percentage for discounted tiers

add_filter( 'dokan_get_seller_percentage', function ( $percentage, $product_id = 0, $order_id = 0 ) {
	$seller_id = 0;
	if ( $product_id ) {
		$product = get_post( (int) $product_id );
		if ( $product ) {
			$seller_id = (int) $product->post_author;
		}
	}
	if ( ! $seller_id ) {
		return $percentage;
	}
	$tier = foodmarket_get_premium_tier( $seller_id );
	if ( foodmarket_tier_has_commission_discount( $tier ) ) {
		return 100 - FOODMARKET_COMMISSION_DISCOUNT_PCT; // seller keeps 93%
	}
	return $percentage;
}, 10, 3 );

/**
 * Sync a vendor's Dokan commission meta to match their premium tier.
 *
 * Writes the modern vendor-level admin commission that Dokan 5.0's Settings\Vendor
 * strategy reads. Commission-discount tiers get a 7% admin percentage; everyone else
 * has the override removed so they fall back to the global rate.
 *
 * @param int    $user_id
 * @param string $tier     one of FOODMARKET_TIERS
 */
function foodmarket_sync_vendor_commission_meta( $user_id, $tier ) {
	$user_id = (int) $user_id;
	if ( ! $user_id ) {
		return;
	}
	if ( foodmarket_tier_has_commission_discount( $tier ) ) {
		update_user_meta( $user_id, 'dokan_admin_percentage', (string) FOODMARKET_COMMISSION_DISCOUNT_PCT );
		update_user_meta( $user_id, 'dokan_admin_percentage_type', 'percentage' );
	} else {
		// Remove the override → vendor falls back to the global commission (10%).
		delete_user_meta( $user_id, 'dokan_admin_percentage' );
		delete_user_meta( $user_id, 'dokan_admin_percentage_type' );
	}
}

/**
 * One-time backfill: sync commission meta for every existing seller so vendors who
 * were assigned a tier before this fix landed get the correct rate. Idempotent.
 */
add_action( 'admin_init', function () {
	if ( get_option( 'foodmarket_commission_meta_synced' ) ) {
		return;
	}
	$sellers = get_users( [ 'role' => 'seller', 'fields' => [ 'ID' ] ] );
	foreach ( $sellers as $seller ) {
		foodmarket_sync_vendor_commission_meta( $seller->ID, foodmarket_get_premium_tier( $seller->ID ) );
	}
	update_option( 'foodmarket_commission_meta_synced', 1 );
} );

/* -----------------------------------------------------------------------------
 * Admin user-edit screen — tier section (sellers only, admin can change)
 * -------------------------------------------------------------------------- */

add_action( 'show_user_profile', 'foodmarket_render_tier_user_field' );
add_action( 'edit_user_profile', 'foodmarket_render_tier_user_field' );
function foodmarket_render_tier_user_field( $user ) {
	if ( ! ( $user instanceof WP_User ) || ! in_array( 'seller', (array) $user->roles, true ) ) {
		return;
	}
	$tier    = foodmarket_get_premium_tier( $user->ID );
	$set_at  = get_user_meta( $user->ID, FOODMARKET_TIER_SET_META, true );
	$can_edit = current_user_can( 'edit_users' );
	?>
	<h2>Foodmarket — Premium Tier</h2>
	<table class="form-table" role="presentation">
		<tr>
			<th><label for="foodmarket_premium_tier">Premium tier</label></th>
			<td>
				<?php if ( $can_edit ) : ?>
					<?php wp_nonce_field( 'foodmarket_save_tier_' . $user->ID, '_foodmarket_tier_nonce' ); ?>
					<select name="foodmarket_premium_tier" id="foodmarket_premium_tier">
						<?php foreach ( FOODMARKET_TIERS as $opt ) : ?>
							<option value="<?php echo esc_attr( $opt ); ?>"<?php selected( $tier, $opt ); ?>>
								<?php echo esc_html( foodmarket_tier_label( $opt ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description">
						Saver = 7% commission. Smart = AI tools. Pro = both. None = standard 10% commission, no AI.
					</p>
				<?php else : ?>
					<strong><?php echo esc_html( foodmarket_tier_label( $tier ) ); ?></strong>
					<p class="description">Only administrators can change this.</p>
				<?php endif; ?>
			</td>
		</tr>
		<?php if ( $set_at ) : ?>
		<tr>
			<th>Tier set on</th>
			<td><code><?php echo esc_html( $set_at ); ?></code></td>
		</tr>
		<?php endif; ?>
	</table>
	<?php
}

add_action( 'personal_options_update', 'foodmarket_save_tier_user_field' );
add_action( 'edit_user_profile_update', 'foodmarket_save_tier_user_field' );
function foodmarket_save_tier_user_field( $user_id ) {
	if ( ! current_user_can( 'edit_users' ) ) {
		return;
	}
	if ( empty( $_POST['_foodmarket_tier_nonce'] )
		|| ! wp_verify_nonce( $_POST['_foodmarket_tier_nonce'], 'foodmarket_save_tier_' . $user_id ) ) {
		return;
	}
	$user = get_userdata( $user_id );
	if ( ! $user || ! in_array( 'seller', (array) $user->roles, true ) ) {
		return;
	}
	$submitted = isset( $_POST['foodmarket_premium_tier'] ) ? sanitize_key( $_POST['foodmarket_premium_tier'] ) : '';
	if ( ! in_array( $submitted, FOODMARKET_TIERS, true ) ) {
		return;
	}
	$current = foodmarket_get_premium_tier( $user_id );
	if ( $submitted === $current ) {
		return;
	}
	update_user_meta( $user_id, FOODMARKET_TIER_META, $submitted );
	update_user_meta( $user_id, FOODMARKET_TIER_SET_META, current_time( 'mysql' ) );
	foodmarket_sync_vendor_commission_meta( $user_id, $submitted );
}

/* -----------------------------------------------------------------------------
 * Bulk action on Users screen — assign tier to multiple users at once
 * -------------------------------------------------------------------------- */

add_filter( 'bulk_actions-users', function ( $actions ) {
	if ( ! current_user_can( 'edit_users' ) ) {
		return $actions;
	}
	$actions['foodmarket_tier_none']  = 'Assign tier: None';
	$actions['foodmarket_tier_saver'] = 'Assign tier: Saver';
	$actions['foodmarket_tier_smart'] = 'Assign tier: Smart';
	$actions['foodmarket_tier_pro']   = 'Assign tier: Pro';
	return $actions;
} );

add_filter( 'handle_bulk_actions-users', function ( $redirect, $action, $user_ids ) {
	if ( strpos( $action, 'foodmarket_tier_' ) !== 0 ) {
		return $redirect;
	}
	if ( ! current_user_can( 'edit_users' ) ) {
		return $redirect;
	}
	$tier = substr( $action, strlen( 'foodmarket_tier_' ) );
	if ( ! in_array( $tier, FOODMARKET_TIERS, true ) ) {
		return $redirect;
	}
	$updated = 0;
	$now     = current_time( 'mysql' );
	foreach ( (array) $user_ids as $uid ) {
		$user = get_userdata( (int) $uid );
		if ( ! $user || ! in_array( 'seller', (array) $user->roles, true ) ) {
			continue;
		}
		update_user_meta( $uid, FOODMARKET_TIER_META, $tier );
		update_user_meta( $uid, FOODMARKET_TIER_SET_META, $now );
		foodmarket_sync_vendor_commission_meta( $uid, $tier );
		$updated++;
	}
	return add_query_arg( [ 'foodmarket_tier_updated' => $updated, 'foodmarket_tier' => $tier ], $redirect );
}, 10, 3 );

add_action( 'admin_notices', function () {
	if ( empty( $_GET['foodmarket_tier_updated'] ) ) {
		return;
	}
	$n    = (int) $_GET['foodmarket_tier_updated'];
	$tier = isset( $_GET['foodmarket_tier'] ) ? sanitize_key( $_GET['foodmarket_tier'] ) : '';
	if ( ! in_array( $tier, FOODMARKET_TIERS, true ) ) {
		return;
	}
	printf(
		'<div class="notice notice-success is-dismissible"><p>Assigned tier <strong>%s</strong> to %d seller(s).</p></div>',
		esc_html( foodmarket_tier_label( $tier ) ),
		$n
	);
} );

/* -----------------------------------------------------------------------------
 * Dokan dashboard — tier chip ("PREMIUM · {TIER}")
 * -------------------------------------------------------------------------- */

add_action( 'dokan_dashboard_content_inside_before', function () {
	$tier = foodmarket_get_premium_tier();
	if ( $tier === 'none' ) {
		return;
	}
	printf(
		'<div class="fm-tier-chip fm-tier-%1$s">PREMIUM · %2$s</div>',
		esc_attr( $tier ),
		esc_html( strtoupper( foodmarket_tier_label( $tier ) ) )
	);
} );
