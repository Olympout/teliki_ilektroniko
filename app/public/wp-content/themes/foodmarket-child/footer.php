<?php
defined( 'ABSPATH' ) || exit;
?>
	</div><!-- #content -->

	<footer id="colophon" class="fm-footer">
		<div class="fm-footer__inner">

			<div class="fm-footer__brand">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="fm-footer__logo">
					<span class="fm-footer__logo-mark" aria-hidden="true">●</span>
					<span class="fm-footer__logo-text"><?php bloginfo( 'name' ); ?></span>
				</a>
				<p class="fm-footer__tagline">
					<?php esc_html_e( 'Rescuing local food before it goes to waste. One discounted meal at a time.', 'foodmarket-child' ); ?>
				</p>
			</div>

			<div class="fm-footer__col">
				<h4 class="fm-footer__heading"><?php esc_html_e( 'Shop', 'foodmarket-child' ); ?></h4>
				<ul class="fm-footer__list">
					<li><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'All deals', 'foodmarket-child' ); ?></a></li>
					<li><a href="<?php echo esc_url( add_query_arg( 'fm', 'critical', wc_get_page_permalink( 'shop' ) ) ); ?>"><?php esc_html_e( 'Expiring soon', 'foodmarket-child' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/#fm-how-it-works' ) ); ?>"><?php esc_html_e( 'How it works', 'foodmarket-child' ); ?></a></li>
				</ul>
			</div>

			<div class="fm-footer__col">
				<h4 class="fm-footer__heading"><?php esc_html_e( 'For vendors', 'foodmarket-child' ); ?></h4>
				<ul class="fm-footer__list">
					<li><a href="<?php echo esc_url( wp_registration_url() ); ?>"><?php esc_html_e( 'Become a vendor', 'foodmarket-child' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/dashboard/' ) ); ?>"><?php esc_html_e( 'Vendor dashboard', 'foodmarket-child' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/store-listing/' ) ); ?>"><?php esc_html_e( 'Store directory', 'foodmarket-child' ); ?></a></li>
				</ul>
			</div>

			<div class="fm-footer__col">
				<h4 class="fm-footer__heading"><?php esc_html_e( 'Legal', 'foodmarket-child' ); ?></h4>
				<ul class="fm-footer__list">
					<?php if ( $privacy = get_privacy_policy_url() ) : ?>
						<li><a href="<?php echo esc_url( $privacy ); ?>"><?php esc_html_e( 'Privacy policy', 'foodmarket-child' ); ?></a></li>
					<?php endif; ?>
					<li><a href="<?php echo esc_url( home_url( '/terms-and-conditions/' ) ); ?>"><?php esc_html_e( 'Terms &amp; conditions', 'foodmarket-child' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/refund_returns/' ) ); ?>"><?php esc_html_e( 'Refunds &amp; returns', 'foodmarket-child' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/vendor-agreement/' ) ); ?>"><?php esc_html_e( 'Vendor agreement', 'foodmarket-child' ); ?></a></li>
					<li><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'My account', 'foodmarket-child' ); ?></a></li>
				</ul>
			</div>

		</div>

		<div class="fm-footer__bottom">
			<p class="fm-footer__copyright">
				&copy; <?php echo esc_html( date_i18n( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>.
				<?php esc_html_e( 'Built to keep good food out of bins.', 'foodmarket-child' ); ?>
			</p>
		</div>
	</footer>

</div><!-- #page -->
<?php wp_footer(); ?>
</body>
</html>
