<?php
/**
 * Premium upgrade landing page — rendered at /dashboard/upgrade-premium/.
 *
 * Shows: hero, 3 side-by-side tier cards, per-tier value math (accordions),
 * interest form (tier-tagged), FAQ.
 */
defined( 'ABSPATH' ) || exit;

$user        = wp_get_current_user();
$current_tier = foodmarket_get_premium_tier( $user->ID );
$default_cta  = isset( $_GET['tier'] ) ? sanitize_key( $_GET['tier'] ) : 'pro';
if ( ! in_array( $default_cta, [ 'saver', 'smart', 'pro' ], true ) ) {
	$default_cta = 'pro';
}
$thanks_tier  = isset( $_GET['interest'] ) && $_GET['interest'] === 'thanks'
	? ( isset( $_GET['tier'] ) ? sanitize_key( $_GET['tier'] ) : '' )
	: '';

$tier_label = [
	'saver' => __( 'Saver', 'foodmarket-child' ),
	'smart' => __( 'Smart', 'foodmarket-child' ),
	'pro'   => __( 'Pro', 'foodmarket-child' ),
];
?>
<div class="fm-upgrade-page">

	<header class="fm-upgrade-hero">
		<h1 class="fm-upgrade-hero__title"><?php esc_html_e( 'Smart Food Rescue Premium', 'foodmarket-child' ); ?></h1>
		<p class="fm-upgrade-hero__sub"><?php esc_html_e( 'Three plans. Choose what fits your business.', 'foodmarket-child' ); ?></p>
		<?php if ( $current_tier !== 'none' ) : ?>
			<p class="fm-upgrade-hero__chipline">
				<?php
				/* translators: %s = current tier name. */
				printf( esc_html__( 'You are currently on the %s tier.', 'foodmarket-child' ), '<strong>' . esc_html( $tier_label[ $current_tier ] ?? $current_tier ) . '</strong>' );
				?>
			</p>
		<?php endif; ?>
	</header>

	<?php if ( $thanks_tier && isset( $tier_label[ $thanks_tier ] ) ) : ?>
		<div class="fm-upgrade-thanks" role="status">
			<strong>✓ <?php esc_html_e( 'Activation request received.', 'foodmarket-child' ); ?></strong>
			<p>
				<?php
				/* translators: %s = tier name (wrapped in <strong>). */
				printf( esc_html__( 'Our team will activate your %s plan within 24 hours and email you a confirmation.', 'foodmarket-child' ), '<strong>' . esc_html( $tier_label[ $thanks_tier ] ) . '</strong>' );
				?>
			</p>
		</div>
	<?php endif; ?>

	<!-- ============================ 3-tier cards ============================ -->
	<section class="fm-tier-cards" aria-label="<?php esc_attr_e( 'Compare plans', 'foodmarket-child' ); ?>">

		<article class="fm-tier-card fm-tier-card--saver">
			<header class="fm-tier-card__head">
				<h2 class="fm-tier-card__name"><?php esc_html_e( 'Saver', 'foodmarket-child' ); ?></h2>
				<p class="fm-tier-card__tag"><?php esc_html_e( 'Lower commission', 'foodmarket-child' ); ?></p>
			</header>
			<div class="fm-tier-card__price">
				<span class="fm-tier-card__amount">€99</span>
				<span class="fm-tier-card__period"><?php esc_html_e( '/month', 'foodmarket-child' ); ?></span>
			</div>
			<p class="fm-tier-card__annual"><?php esc_html_e( '€990/year — save 2 months', 'foodmarket-child' ); ?></p>
			<ul class="fm-tier-card__features">
				<li class="is-yes"><?php esc_html_e( '7% commission (was 10%)', 'foodmarket-child' ); ?></li>
				<li class="is-no"><?php esc_html_e( 'AI Smart Discount Suggestions', 'foodmarket-child' ); ?></li>
				<li class="is-yes"><?php esc_html_e( 'Premium Vendor Badge', 'foodmarket-child' ); ?></li>
				<li class="is-no"><?php esc_html_e( 'Featured Placement', 'foodmarket-child' ); ?></li>
				<li class="is-no"><?php esc_html_e( 'Priority Support', 'foodmarket-child' ); ?></li>
			</ul>
			<button type="button" class="dokan-btn dokan-btn-theme fm-tier-card__cta" data-fm-tier-cta="saver"<?php disabled( $current_tier === 'saver' ); ?>>
				<?php echo $current_tier === 'saver'
					? esc_html__( 'Your current plan', 'foodmarket-child' )
					: esc_html__( 'Choose Saver', 'foodmarket-child' ); ?>
			</button>
		</article>

		<article class="fm-tier-card fm-tier-card--smart">
			<header class="fm-tier-card__head">
				<h2 class="fm-tier-card__name"><?php esc_html_e( 'Smart', 'foodmarket-child' ); ?></h2>
				<p class="fm-tier-card__tag"><?php esc_html_e( 'AI-powered pricing', 'foodmarket-child' ); ?></p>
			</header>
			<div class="fm-tier-card__price">
				<span class="fm-tier-card__amount">€79</span>
				<span class="fm-tier-card__period"><?php esc_html_e( '/month', 'foodmarket-child' ); ?></span>
			</div>
			<p class="fm-tier-card__annual"><?php esc_html_e( '€790/year — save 2 months', 'foodmarket-child' ); ?></p>
			<ul class="fm-tier-card__features">
				<li class="is-no"><?php esc_html_e( '7% commission (was 10%)', 'foodmarket-child' ); ?></li>
				<li class="is-yes"><?php esc_html_e( 'AI Smart Discount Suggestions', 'foodmarket-child' ); ?></li>
				<li class="is-yes"><?php esc_html_e( 'Premium Vendor Badge', 'foodmarket-child' ); ?></li>
				<li class="is-no"><?php esc_html_e( 'Featured Placement', 'foodmarket-child' ); ?></li>
				<li class="is-no"><?php esc_html_e( 'Priority Support', 'foodmarket-child' ); ?></li>
			</ul>
			<button type="button" class="dokan-btn dokan-btn-theme fm-tier-card__cta" data-fm-tier-cta="smart"<?php disabled( $current_tier === 'smart' ); ?>>
				<?php echo $current_tier === 'smart'
					? esc_html__( 'Your current plan', 'foodmarket-child' )
					: esc_html__( 'Choose Smart', 'foodmarket-child' ); ?>
			</button>
		</article>

		<article class="fm-tier-card fm-tier-card--pro">
			<span class="fm-tier-card__ribbon"><?php esc_html_e( 'Best value', 'foodmarket-child' ); ?></span>
			<header class="fm-tier-card__head">
				<h2 class="fm-tier-card__name"><?php esc_html_e( 'Pro', 'foodmarket-child' ); ?></h2>
				<p class="fm-tier-card__tag"><?php esc_html_e( 'Everything', 'foodmarket-child' ); ?></p>
			</header>
			<div class="fm-tier-card__price">
				<span class="fm-tier-card__amount">€149</span>
				<span class="fm-tier-card__period"><?php esc_html_e( '/month', 'foodmarket-child' ); ?></span>
			</div>
			<p class="fm-tier-card__annual"><?php esc_html_e( '€1,490/year — save 2 months', 'foodmarket-child' ); ?></p>
			<ul class="fm-tier-card__features">
				<li class="is-yes"><?php esc_html_e( '7% commission (was 10%)', 'foodmarket-child' ); ?></li>
				<li class="is-yes"><?php esc_html_e( 'AI Smart Discount Suggestions', 'foodmarket-child' ); ?></li>
				<li class="is-yes"><?php esc_html_e( 'Premium Vendor Badge', 'foodmarket-child' ); ?></li>
				<li class="is-yes"><?php esc_html_e( 'Featured Placement (rolling out)', 'foodmarket-child' ); ?></li>
				<li class="is-yes"><?php esc_html_e( 'Priority Support', 'foodmarket-child' ); ?></li>
			</ul>
			<button type="button" class="dokan-btn dokan-btn-theme fm-tier-card__cta fm-tier-card__cta--pro" data-fm-tier-cta="pro"<?php disabled( $current_tier === 'pro' ); ?>>
				<?php echo $current_tier === 'pro'
					? esc_html__( 'Your current plan', 'foodmarket-child' )
					: esc_html__( 'Choose Pro', 'foodmarket-child' ); ?>
			</button>
		</article>
	</section>

	<p class="fm-upgrade-note">
		<?php esc_html_e( 'Cancel anytime. No long-term commitment. 30-day money-back guarantee.', 'foodmarket-child' ); ?>
	</p>

	<!-- ============================ Value math accordions ============================ -->
	<section class="fm-tier-math" aria-label="<?php esc_attr_e( 'Per-tier value', 'foodmarket-child' ); ?>">
		<details class="fm-tier-math__item">
			<summary><strong><?php esc_html_e( 'Saver — when does it pay off?', 'foodmarket-child' ); ?></strong></summary>
			<p><?php esc_html_e( 'Save 3% on every sale. Break-even at €3,300/month gross — vendors above that earn back the subscription and beyond.', 'foodmarket-child' ); ?></p>
		</details>
		<details class="fm-tier-math__item">
			<summary><strong><?php esc_html_e( 'Smart — what does the AI actually do?', 'foodmarket-child' ); ?></strong></summary>
			<p><?php esc_html_e( 'The AI considers your category, expiry urgency, and your past pricing to suggest the optimal discount. Saves time, reduces food waste, increases sell-through.', 'foodmarket-child' ); ?></p>
		</details>
		<details class="fm-tier-math__item">
			<summary><strong><?php esc_html_e( 'Pro — why it’s the best value', 'foodmarket-child' ); ?></strong></summary>
			<p><?php esc_html_e( 'Save on commission AND unlock AI. Best-value pick for vendors who want both immediate savings and long-term tools. Featured placement in the shop archive ships in our next release.', 'foodmarket-child' ); ?></p>
		</details>
	</section>

	<!-- ============================ Interest form ============================ -->
	<section class="fm-upgrade-form-wrap" id="fm-interest-form" aria-label="<?php esc_attr_e( 'Activate your plan', 'foodmarket-child' ); ?>">
		<h2><?php esc_html_e( 'Activate your plan', 'foodmarket-child' ); ?></h2>
		<p class="fm-upgrade-form-wrap__lede"><?php esc_html_e( 'Submit your details below. Our team activates new subscriptions within 24 hours and emails you a confirmation. You can change or cancel anytime.', 'foodmarket-child' ); ?></p>

		<form class="fm-upgrade-form" method="post" action="">
			<?php wp_nonce_field( FOODMARKET_UPGRADE_NONCE_INTEREST ); ?>
			<input type="hidden" name="foodmarket_upgrade_interest_submit" value="1">
			<input type="hidden" name="foodmarket_interest_tier" id="foodmarket_interest_tier" value="<?php echo esc_attr( $default_cta ); ?>">

			<div class="fm-upgrade-form__row">
				<label for="fm-form-name"><?php esc_html_e( 'Name', 'foodmarket-child' ); ?></label>
				<input type="text" id="fm-form-name" value="<?php echo esc_attr( $user->display_name ); ?>" readonly>
			</div>
			<div class="fm-upgrade-form__row">
				<label for="fm-form-email"><?php esc_html_e( 'Email', 'foodmarket-child' ); ?></label>
				<input type="email" id="fm-form-email" value="<?php echo esc_attr( $user->user_email ); ?>" readonly>
			</div>
			<div class="fm-upgrade-form__row">
				<label for="fm-form-tier-display"><?php esc_html_e( 'Tier', 'foodmarket-child' ); ?></label>
				<input type="text" id="fm-form-tier-display" value="<?php echo esc_attr( $tier_label[ $default_cta ] ?? $default_cta ); ?>" readonly data-fm-tier-display>
			</div>
			<div class="fm-upgrade-form__row">
				<label for="foodmarket_interest_note"><?php esc_html_e( 'Anything we should know about your store? (optional)', 'foodmarket-child' ); ?></label>
				<textarea id="foodmarket_interest_note" name="foodmarket_interest_note" rows="3"></textarea>
			</div>
			<div class="fm-upgrade-form__actions">
				<button type="submit" class="dokan-btn dokan-btn-theme"><?php esc_html_e( 'Submit activation request', 'foodmarket-child' ); ?></button>
			</div>
		</form>
	</section>

	<!-- ============================ FAQ ============================ -->
	<section class="fm-upgrade-faq" aria-label="<?php esc_attr_e( 'FAQ', 'foodmarket-child' ); ?>">
		<h2><?php esc_html_e( 'FAQ', 'foodmarket-child' ); ?></h2>
		<details>
			<summary><?php esc_html_e( 'How is billing handled?', 'foodmarket-child' ); ?></summary>
			<p><?php esc_html_e( 'Monthly subscription. We contact you after submission to confirm your payment method and activate the plan. Invoices are emailed automatically each month.', 'foodmarket-child' ); ?></p>
		</details>
		<details>
			<summary><?php esc_html_e( 'Can I switch plans later?', 'foodmarket-child' ); ?></summary>
			<p><?php esc_html_e( 'Yes — change anytime from this page. We pro-rate the difference for the current month.', 'foodmarket-child' ); ?></p>
		</details>
		<details>
			<summary><?php esc_html_e( 'Will my data be used to train AI?', 'foodmarket-child' ); ?></summary>
			<p><?php esc_html_e( 'No. Each suggestion request is stateless. We don’t share vendor data with Anthropic.', 'foodmarket-child' ); ?></p>
		</details>
		<details>
			<summary><?php esc_html_e( 'Refund policy?', 'foodmarket-child' ); ?></summary>
			<p><?php esc_html_e( '30-day money-back guarantee on any plan. Cancel within 30 days for a full refund, no questions asked.', 'foodmarket-child' ); ?></p>
		</details>
	</section>
</div>
