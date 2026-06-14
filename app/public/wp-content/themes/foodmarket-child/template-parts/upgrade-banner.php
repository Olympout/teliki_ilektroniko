<?php
/**
 * Upgrade banner — shown at the top of Dokan dashboard pages for non-Pro
 * sellers. Tier-aware copy + dismiss button.
 *
 * @var string $fm_banner_tier  Current tier (none|saver|smart). Set by caller
 *                              via set_query_var().
 */
defined( 'ABSPATH' ) || exit;

$tier        = get_query_var( 'fm_banner_tier', 'none' );
$copy        = foodmarket_upgrade_banner_copy( $tier );
$upgrade_url = dokan_get_navigation_url( FOODMARKET_UPGRADE_QUERY_VAR );
if ( $copy['cta_tier'] ) {
	$upgrade_url = add_query_arg( 'tier', $copy['cta_tier'], $upgrade_url );
}
$tier_class = 'fm-upgrade-banner--' . sanitize_html_class( $tier );
?>
<aside class="fm-upgrade-banner <?php echo esc_attr( $tier_class ); ?>" data-fm-upgrade-banner role="region" aria-label="<?php esc_attr_e( 'Premium upgrade', 'foodmarket-child' ); ?>">
	<div class="fm-upgrade-banner__icon" aria-hidden="true">&#10024;</div>
	<div class="fm-upgrade-banner__copy">
		<strong class="fm-upgrade-banner__title"><?php echo esc_html( $copy['title'] ); ?></strong>
		<p class="fm-upgrade-banner__body"><?php echo esc_html( $copy['body'] ); ?></p>
	</div>
	<a class="fm-upgrade-banner__cta dokan-btn dokan-btn-theme" href="<?php echo esc_url( $upgrade_url ); ?>">
		<?php echo $tier === 'none'
			? esc_html__( 'Compare plans →', 'foodmarket-child' )
			: esc_html__( 'See Pro plan →', 'foodmarket-child' ); ?>
	</a>
	<button type="button" class="fm-upgrade-banner__dismiss" data-fm-upgrade-dismiss aria-label="<?php esc_attr_e( 'Dismiss for 7 days', 'foodmarket-child' ); ?>">
		&times;
	</button>
</aside>
