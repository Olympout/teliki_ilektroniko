<?php
/**
 * AI Helpers — Anthropic API client + per-user rate limiting.
 *
 * Reusable, feature-agnostic. Phase 8 features (Smart Discount Suggestions
 * in inc/ai-pricing.php) call foodmarket_call_anthropic() through this module.
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'FOODMARKET_AI_DEFAULT_MODEL' ) ) {
	define( 'FOODMARKET_AI_DEFAULT_MODEL', 'claude-haiku-4-5' );
}
if ( ! defined( 'FOODMARKET_AI_DAILY_LIMIT' ) ) {
	define( 'FOODMARKET_AI_DAILY_LIMIT', 50 );
}

/**
 * Call the Anthropic Messages API.
 *
 * @param string $system  System prompt.
 * @param string $user    User message content.
 * @param array  $args    Optional: model, max_tokens, temperature, timeout.
 * @return array          ['ok' => bool, 'text' => string, 'error' => string|null]
 */
function foodmarket_call_anthropic( $system, $user, $args = [] ) {
	$defaults = [
		'model'       => FOODMARKET_AI_DEFAULT_MODEL,
		'max_tokens'  => 512,
		'temperature' => 0.3,
		'timeout'     => 15,
	];
	$args = array_merge( $defaults, $args );

	if ( ! defined( 'ANTHROPIC_API_KEY' ) || ! ANTHROPIC_API_KEY ) {
		$msg = 'ANTHROPIC_API_KEY constant not defined in wp-config.php';
		error_log( '[foodmarket-ai] ' . $msg );
		return [ 'ok' => false, 'text' => '', 'error' => $msg ];
	}

	$body = wp_json_encode( [
		'model'       => $args['model'],
		'max_tokens'  => (int) $args['max_tokens'],
		'temperature' => (float) $args['temperature'],
		'system'      => (string) $system,
		'messages'    => [
			[ 'role' => 'user', 'content' => (string) $user ],
		],
	] );

	$response = wp_remote_post( 'https://api.anthropic.com/v1/messages', [
		'headers' => [
			'x-api-key'         => ANTHROPIC_API_KEY,
			'anthropic-version' => '2023-06-01',
			'content-type'      => 'application/json',
		],
		'body'    => $body,
		'timeout' => (int) $args['timeout'],
	] );

	if ( is_wp_error( $response ) ) {
		$msg = 'HTTP error: ' . $response->get_error_message();
		error_log( '[foodmarket-ai] ' . $msg );
		return [ 'ok' => false, 'text' => '', 'error' => $msg ];
	}

	$status = wp_remote_retrieve_response_code( $response );
	$raw    = wp_remote_retrieve_body( $response );
	$data   = json_decode( $raw, true );

	if ( $status < 200 || $status >= 300 ) {
		$api_err = isset( $data['error']['message'] ) ? $data['error']['message'] : 'unknown';
		$msg     = sprintf( 'API %d: %s', $status, $api_err );
		error_log( '[foodmarket-ai] ' . $msg );
		return [ 'ok' => false, 'text' => '', 'error' => $msg ];
	}

	// Anthropic response shape: { content: [ { type: 'text', text: '...' }, ... ] }
	$text = '';
	if ( ! empty( $data['content'] ) && is_array( $data['content'] ) ) {
		foreach ( $data['content'] as $block ) {
			if ( isset( $block['type'], $block['text'] ) && $block['type'] === 'text' ) {
				$text .= $block['text'];
			}
		}
	}

	if ( $text === '' ) {
		$msg = 'API returned empty content';
		error_log( '[foodmarket-ai] ' . $msg . ' raw=' . $raw );
		return [ 'ok' => false, 'text' => '', 'error' => $msg ];
	}

	return [ 'ok' => true, 'text' => $text, 'error' => null ];
}

/**
 * Check if the user is under their daily AI call quota.
 *
 * @param int $user_id  WP user ID. Defaults to current user.
 * @param int $limit    Daily limit (default: FOODMARKET_AI_DAILY_LIMIT).
 * @return bool         True if under limit, false if at or over.
 */
function foodmarket_ai_rate_check( $user_id = 0, $limit = 0 ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}
	$limit = $limit ? (int) $limit : FOODMARKET_AI_DAILY_LIMIT;
	$count = (int) get_transient( foodmarket_ai_rate_key( $user_id ) );
	return $count < $limit;
}

/**
 * Increment a user's daily AI counter. Call after a successful API response.
 *
 * @param int $user_id  WP user ID. Defaults to current user.
 * @return int          New count.
 */
function foodmarket_ai_rate_increment( $user_id = 0 ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return 0;
	}
	$key   = foodmarket_ai_rate_key( $user_id );
	$count = (int) get_transient( $key ) + 1;
	// Transient TTL: keep alive through the rest of the UTC day.
	$ttl = max( 60, strtotime( 'tomorrow UTC' ) - time() );
	set_transient( $key, $count, $ttl );
	return $count;
}

/**
 * Transient key for today's per-user counter.
 */
function foodmarket_ai_rate_key( $user_id ) {
	return 'foodmarket_ai_calls_' . (int) $user_id . '_' . gmdate( 'Ymd' );
}

/**
 * WP-CLI health check: `wp foodmarket ai ping`
 *
 * Calls the API with a trivial prompt to confirm wiring + the key is valid.
 * Does NOT increment the rate counter (admin diagnostics shouldn't burn quota).
 */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'foodmarket ai ping', function ( $args, $assoc_args ) {
		$model = isset( $assoc_args['model'] ) ? $assoc_args['model'] : FOODMARKET_AI_DEFAULT_MODEL;
		WP_CLI::log( "Pinging Anthropic ({$model})..." );

		$start = microtime( true );
		$res   = foodmarket_call_anthropic(
			'You are a health-check responder. Reply with exactly: pong',
			'ping',
			[ 'model' => $model, 'max_tokens' => 16 ]
		);
		$ms = (int) round( ( microtime( true ) - $start ) * 1000 );

		if ( ! $res['ok'] ) {
			WP_CLI::error( "FAIL ({$ms}ms): " . $res['error'] );
		}
		WP_CLI::success( "OK ({$ms}ms): " . trim( $res['text'] ) );
	} );
}
