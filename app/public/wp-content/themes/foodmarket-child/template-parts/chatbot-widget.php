<?php
/**
 * Phase 8 help chatbot — floating widget markup.
 * Rendered into wp_footer() by functions.php. Hidden on wp-admin.
 *
 * Page context is detected server-side and emitted as data-fm-context so
 * the JS can read it without another round-trip. Stays in sync with the
 * value passed via wp_localize_script.
 */
defined( 'ABSPATH' ) || exit;

$context = function_exists( 'foodmarket_chatbot_detect_context' )
	? foodmarket_chatbot_detect_context()
	: 'other';
?>
<div class="fm-chatbot" data-fm-context="<?php echo esc_attr( $context ); ?>">
	<button
		type="button"
		class="fm-chatbot__fab"
		aria-label="<?php esc_attr_e( 'Open help chat', 'foodmarket-child' ); ?>"
		aria-expanded="false"
		aria-controls="fm-chatbot-panel"
	>
		<svg class="fm-chatbot__fab-icon" viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
			<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
		</svg>
		<svg class="fm-chatbot__fab-close" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
			<path d="M18 6 6 18M6 6l12 12"/>
		</svg>
	</button>

	<div
		id="fm-chatbot-panel"
		class="fm-chatbot__panel"
		role="dialog"
		aria-modal="true"
		aria-labelledby="fm-chatbot-title"
		hidden
	>
		<header class="fm-chatbot__header">
			<div>
				<h2 id="fm-chatbot-title" class="fm-chatbot__title"><?php esc_html_e( 'Smart Food Rescue help', 'foodmarket-child' ); ?></h2>
				<p class="fm-chatbot__subtitle"><?php esc_html_e( 'Quick answers about deals, pickup, and refunds.', 'foodmarket-child' ); ?></p>
			</div>
			<button
				type="button"
				class="fm-chatbot__close"
				aria-label="<?php esc_attr_e( 'Close help chat', 'foodmarket-child' ); ?>"
			>
				<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M18 6 6 18M6 6l12 12"/>
				</svg>
			</button>
		</header>

		<ol class="fm-chatbot__messages" aria-live="polite" tabindex="-1"></ol>

		<ul class="fm-chatbot__quick-replies" aria-label="<?php esc_attr_e( 'Suggested questions', 'foodmarket-child' ); ?>"></ul>

		<form class="fm-chatbot__form" autocomplete="off">
			<label class="screen-reader-text" for="fm-chatbot-input"><?php esc_html_e( 'Type your question', 'foodmarket-child' ); ?></label>
			<input
				id="fm-chatbot-input"
				class="fm-chatbot__input"
				type="text"
				name="message"
				maxlength="500"
				autocomplete="off"
				placeholder="<?php esc_attr_e( 'Ask a question…', 'foodmarket-child' ); ?>"
				required
			>
			<button type="submit" class="fm-chatbot__send" aria-label="<?php esc_attr_e( 'Send message', 'foodmarket-child' ); ?>">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M22 2L11 13M22 2L15 22L11 13L2 9L22 2Z"/>
				</svg>
			</button>
		</form>
	</div>
</div>
