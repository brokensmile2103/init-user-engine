<?php
/**
 * Secret Question: an extra check on the registration form.
 *
 * The admin writes one or more questions (Settings → General → Secret Question), one per
 * line, as `Question | answer | another accepted answer`.
 *
 * - Math captcha is on: the secret question replaces it.
 * - Cloudflare Turnstile is on: Turnstile stays and the secret question is added.
 * - Answer mode "all": the visitor answers every question.
 * - Answer mode "rotate": one question, picked by the server, is shown and answered.
 *
 * Answers never leave the server. The form asks `GET /inituser/v1/secret-question` for a
 * one-time token and the question text (a REST call, so page caches cannot freeze a
 * question), and sends the token and the answers back to `POST /inituser/v1/register`.
 *
 * The check is off, and registration works as before, when the option is off or when no
 * line of the list is valid.
 *
 * @package Init_User_Engine
 * @since   1.8.6
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lifetime of a question token, in seconds.
 *
 * @since 1.8.6
 *
 * @return int
 */
function init_plugin_suite_user_engine_secret_question_ttl() {
	return 15 * MINUTE_IN_SECONDS;
}

/**
 * Wrong answers an IP address may send within the lifetime of a token before it is refused.
 *
 * @since 1.8.6
 *
 * @return int
 */
function init_plugin_suite_user_engine_secret_question_fail_limit() {
	return 20;
}

// -----------------------------------------------------------------------------
// Settings
// -----------------------------------------------------------------------------

/**
 * Sanitize the Secret Question fields of the main settings form.
 *
 * @since 1.8.6
 *
 * @param array $input Raw settings input.
 * @return array<string, int|string> Clean values.
 */
function init_plugin_suite_user_engine_sanitize_secret_question_settings( $input ) {
	$input  = is_array( $input ) ? $input : array();
	$output = array();

	$output['secret_question_enabled'] = ! empty( $input['secret_question_enabled'] ) ? 1 : 0;

	$mode                           = (string) ( $input['secret_question_mode'] ?? 'all' );
	$output['secret_question_mode'] = in_array( $mode, array( 'all', 'rotate' ), true ) ? $mode : 'all';

	$list = (string) ( $input['secret_question_list'] ?? '' );
	$list = str_replace( array( "\r\n", "\r" ), "\n", $list );
	$list = sanitize_textarea_field( $list );
	$list = mb_substr( $list, 0, 10000 );

	$output['secret_question_list'] = trim( $list );

	return $output;
}

/**
 * Turn the text of the settings textarea into questions.
 *
 * One question per line: `Question | answer | another accepted answer`. A line is skipped when
 * it has no `|`, no question, no answer, or repeats an earlier question. At most 50 questions,
 * 10 answers per question.
 *
 * @since 1.8.6
 *
 * @param string $raw Text of the textarea.
 * @return array{questions: array<int, array{id: string, question: string, answers: string[]}>, ignored: int[]} Valid
 *         questions, and the (1-based) numbers of the non-empty lines that were skipped.
 */
function init_plugin_suite_user_engine_parse_secret_questions( $raw ) {
	$questions = array();
	$ignored   = array();
	$seen      = array();

	$lines = preg_split( '/\R/u', (string) $raw );
	$lines = is_array( $lines ) ? $lines : array();

	foreach ( $lines as $index => $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}

		$number = $index + 1;
		$parts  = array_map( 'trim', explode( '|', $line ) );

		$question = sanitize_text_field( (string) array_shift( $parts ) );
		$question = mb_substr( $question, 0, 200 );

		$answers = array();
		foreach ( $parts as $part ) {
			$part = mb_substr( sanitize_text_field( $part ), 0, 100 );
			if ( '' !== $part && ! in_array( $part, $answers, true ) ) {
				$answers[] = $part;
			}
		}
		$answers = array_slice( $answers, 0, 10 );

		$id = substr( hash( 'sha256', $question ), 0, 12 );

		if ( '' === $question || empty( $answers ) || isset( $seen[ $id ] ) || count( $questions ) >= 50 ) {
			$ignored[] = $number;
			continue;
		}

		$seen[ $id ] = true;
		$questions[] = array(
			'id'       => $id,
			'question' => $question,
			'answers'  => $answers,
		);
	}

	return array(
		'questions' => $questions,
		'ignored'   => $ignored,
	);
}

/**
 * The questions currently in use.
 *
 * @since 1.8.6
 *
 * @return array<int, array{id: string, question: string, answers: string[]}>
 */
function init_plugin_suite_user_engine_get_secret_questions() {
	static $cache = null;

	if ( null === $cache ) {
		$settings = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
		$settings = is_array( $settings ) ? $settings : array();
		$parsed   = init_plugin_suite_user_engine_parse_secret_questions( $settings['secret_question_list'] ?? '' );

		/**
		 * Filter the secret questions used on the registration form.
		 *
		 * Each item needs `id` (unique, letters and numbers), `question` (text) and `answers`
		 * (list of accepted answers).
		 *
		 * @since 1.8.6
		 *
		 * @param array $questions Questions read from the settings.
		 */
		$questions = apply_filters( 'init_plugin_suite_user_engine_secret_questions', $parsed['questions'] );
		$cache     = array();

		foreach ( is_array( $questions ) ? $questions : array() as $item ) {
			if ( ! is_array( $item ) || empty( $item['id'] ) || empty( $item['question'] ) || empty( $item['answers'] ) || ! is_array( $item['answers'] ) ) {
				continue;
			}

			$id = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $item['id'] );
			if ( '' === $id || isset( $cache[ $id ] ) ) {
				continue;
			}

			$cache[ $id ] = array(
				'id'       => $id,
				'question' => wp_strip_all_tags( (string) $item['question'] ),
				'answers'  => array_values( array_filter( array_map( 'strval', $item['answers'] ), 'strlen' ) ),
			);

			if ( empty( $cache[ $id ]['answers'] ) ) {
				unset( $cache[ $id ] );
			}
		}

		$cache = array_values( $cache );
	}

	return $cache;
}

/**
 * Whether the registration form asks a secret question.
 *
 * It needs the option to be on and at least one valid question, so a mistake in the list can
 * never lock visitors out of registering.
 *
 * @since 1.8.6
 *
 * @return bool
 */
function init_plugin_suite_user_engine_secret_question_active() {
	$settings = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );

	if ( ! is_array( $settings ) || empty( $settings['secret_question_enabled'] ) ) {
		return false;
	}

	return (bool) init_plugin_suite_user_engine_get_secret_questions();
}

/**
 * Answer mode: `all` or `rotate`.
 *
 * @since 1.8.6
 *
 * @return string
 */
function init_plugin_suite_user_engine_secret_question_mode() {
	$settings = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
	$mode     = is_array( $settings ) && isset( $settings['secret_question_mode'] ) ? $settings['secret_question_mode'] : 'all';

	return 'rotate' === $mode ? 'rotate' : 'all';
}

// -----------------------------------------------------------------------------
// Answer matching
// -----------------------------------------------------------------------------

/**
 * Bring an answer to a comparable form: no tags, one space between words, lower case.
 *
 * @since 1.8.6
 *
 * @param string $text Answer.
 * @return string
 */
function init_plugin_suite_user_engine_secret_question_normalize( $text ) {
	$text = wp_strip_all_tags( (string) $text );
	$text = mb_substr( $text, 0, 200 );

	if ( class_exists( 'Normalizer' ) ) {
		$normalized = Normalizer::normalize( $text, Normalizer::FORM_C );
		$text       = false === $normalized ? $text : $normalized;
	}

	$text = preg_replace( '/\s+/u', ' ', $text );

	return mb_strtolower( trim( (string) $text ), 'UTF-8' );
}

/**
 * Whether an answer matches one of the accepted answers.
 *
 * Capital letters, extra spaces and accents are ignored ("Ha Noi" matches "Hà Nội").
 *
 * @since 1.8.6
 *
 * @param string   $given    What the visitor typed.
 * @param string[] $accepted Accepted answers.
 * @param array    $question The question (`id`, `question`, `answers`).
 * @return bool
 */
function init_plugin_suite_user_engine_secret_question_match( $given, $accepted, $question = array() ) {
	$given_norm  = init_plugin_suite_user_engine_secret_question_normalize( $given );
	$given_loose = remove_accents( $given_norm );
	$matched     = false;

	if ( '' !== $given_norm ) {
		foreach ( $accepted as $answer ) {
			$answer_norm = init_plugin_suite_user_engine_secret_question_normalize( $answer );
			if ( '' === $answer_norm ) {
				continue;
			}

			if ( hash_equals( $answer_norm, $given_norm ) || hash_equals( remove_accents( $answer_norm ), $given_loose ) ) {
				$matched = true;
			}
		}
	}

	/**
	 * Filter whether an answer to a secret question is correct.
	 *
	 * @since 1.8.6
	 *
	 * @param bool     $matched  Result of the built-in comparison.
	 * @param string   $given    What the visitor typed.
	 * @param string[] $accepted Accepted answers.
	 * @param array    $question The question (`id`, `question`, `answers`).
	 */
	return (bool) apply_filters( 'init_plugin_suite_user_engine_secret_question_match', $matched, (string) $given, $accepted, $question );
}

// -----------------------------------------------------------------------------
// REST: get a question, verify the answers
// -----------------------------------------------------------------------------

add_action( 'rest_api_init', 'init_plugin_suite_user_engine_register_secret_question_route' );

/**
 * Register GET /secret-question.
 *
 * @since 1.8.6
 *
 * @return void
 */
function init_plugin_suite_user_engine_register_secret_question_route() {
	register_rest_route(
		INIT_PLUGIN_SUITE_IUE_NAMESPACE,
		'/secret-question',
		array(
			'methods'             => 'GET',
			'callback'            => 'init_plugin_suite_user_engine_api_get_secret_question',
			'permission_callback' => '__return_true',
		)
	);
}

/**
 * Transient key of a question token. Only the hash is stored, so the database cannot give a token away.
 *
 * @since 1.8.6
 *
 * @param string $token Token sent to the browser.
 * @return string
 */
function init_plugin_suite_user_engine_secret_question_key( $token ) {
	return 'iue_secretq_' . hash( 'sha256', (string) $token );
}

/**
 * Transient key that counts the wrong answers of one IP address.
 *
 * @since 1.8.6
 *
 * @return string
 */
function init_plugin_suite_user_engine_secret_question_fail_key() {
	$ip = function_exists( 'init_plugin_suite_user_engine_get_real_ip' ) ? init_plugin_suite_user_engine_get_real_ip() : '';

	return 'iue_secretq_fail_' . hash( 'sha256', '' !== $ip ? $ip : 'unknown' );
}

/**
 * GET /secret-question – a one-time token and the question(s) to show.
 *
 * Answers are never included.
 *
 * @since 1.8.6
 *
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_user_engine_api_get_secret_question() {
	if ( ! init_plugin_suite_user_engine_secret_question_active() ) {
		return new WP_Error(
			'secret_question_disabled',
			__( 'Secret question is not enabled.', 'init-user-engine' ),
			array( 'status' => 404 )
		);
	}

	$questions = init_plugin_suite_user_engine_get_secret_questions();
	$mode      = init_plugin_suite_user_engine_secret_question_mode();

	if ( 'rotate' === $mode && count( $questions ) > 1 ) {
		$questions = array( $questions[ wp_rand( 0, count( $questions ) - 1 ) ] );
	}

	$ids   = array();
	$items = array();
	foreach ( $questions as $question ) {
		$ids[]   = $question['id'];
		$items[] = array(
			'id'   => $question['id'],
			'text' => $question['question'],
		);
	}

	$token = wp_generate_password( 32, false, false );
	$ttl   = init_plugin_suite_user_engine_secret_question_ttl();

	set_transient(
		init_plugin_suite_user_engine_secret_question_key( $token ),
		array(
			'ids'      => $ids,
			'attempts' => 0,
		),
		$ttl
	);

	$response = new WP_REST_Response(
		array(
			'token'     => $token,
			'mode'      => $mode,
			'questions' => $items,
			'expires'   => time() + $ttl,
		),
		200
	);

	// Every visitor must get a fresh token: never cache this response.
	$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
	$response->header( 'Pragma', 'no-cache' );

	return $response;
}

/**
 * Check the answers sent with a registration.
 *
 * The token works once: it is used up as soon as the answers are right, or after 3 wrong tries.
 *
 * @since 1.8.6
 *
 * @param mixed $token   Token from GET /secret-question.
 * @param mixed $answers Answers keyed by question `id`.
 * @return true|WP_Error True when the check is off or the answers are right.
 */
function init_plugin_suite_user_engine_verify_secret_question( $token, $answers ) {
	if ( ! init_plugin_suite_user_engine_secret_question_active() ) {
		return true;
	}

	$fail_key = init_plugin_suite_user_engine_secret_question_fail_key();
	$fails    = (int) get_transient( $fail_key );

	if ( $fails >= init_plugin_suite_user_engine_secret_question_fail_limit() ) {
		return new WP_Error(
			'secret_rate_limit',
			__( 'Too many incorrect answers. Please try again later.', 'init-user-engine' ),
			array( 'status' => 429 )
		);
	}

	$token   = is_string( $token ) ? trim( $token ) : '';
	$answers = is_array( $answers ) ? $answers : array();

	if ( '' === $token || empty( $answers ) ) {
		return new WP_Error(
			'secret_required',
			__( 'Please answer the secret question.', 'init-user-engine' ),
			array( 'status' => 400 )
		);
	}

	if ( strlen( $token ) > 64 || ! preg_match( '/^[A-Za-z0-9]+$/', $token ) ) {
		return new WP_Error(
			'secret_invalid',
			__( 'Invalid secret question. Please try again.', 'init-user-engine' ),
			array( 'status' => 400 )
		);
	}

	$key  = init_plugin_suite_user_engine_secret_question_key( $token );
	$data = get_transient( $key );

	if ( ! is_array( $data ) || empty( $data['ids'] ) || ! is_array( $data['ids'] ) ) {
		return new WP_Error(
			'secret_expired',
			__( 'The secret question has expired. Please answer the new one.', 'init-user-engine' ),
			array( 'status' => 400 )
		);
	}

	if ( (int) ( $data['attempts'] ?? 0 ) >= 3 ) {
		delete_transient( $key );
		return new WP_Error(
			'secret_attempts',
			__( 'Too many incorrect answers. Please answer a new question.', 'init-user-engine' ),
			array( 'status' => 400 )
		);
	}

	// Questions the token was issued for, as they are now. If the admin edited the list in the meantime, start over.
	$current = array();
	foreach ( init_plugin_suite_user_engine_get_secret_questions() as $question ) {
		$current[ $question['id'] ] = $question;
	}

	$given_all = array();
	foreach ( $data['ids'] as $id ) {
		$id = (string) $id;

		if ( ! isset( $current[ $id ] ) ) {
			delete_transient( $key );
			return new WP_Error(
				'secret_expired',
				__( 'The secret question has expired. Please answer the new one.', 'init-user-engine' ),
				array( 'status' => 400 )
			);
		}

		$given = isset( $answers[ $id ] ) && is_string( $answers[ $id ] ) ? trim( $answers[ $id ] ) : '';
		if ( '' === $given ) {
			return new WP_Error(
				'secret_required',
				__( 'Please answer the secret question.', 'init-user-engine' ),
				array( 'status' => 400 )
			);
		}

		$given_all[ $id ] = $given;
	}

	// Check every answer (no early exit) so the reply does not tell which one was wrong.
	$all_correct = true;
	foreach ( $given_all as $id => $given ) {
		if ( ! init_plugin_suite_user_engine_secret_question_match( $given, $current[ $id ]['answers'], $current[ $id ] ) ) {
			$all_correct = false;
		}
	}

	if ( ! $all_correct ) {
		$data['attempts'] = (int) ( $data['attempts'] ?? 0 ) + 1;
		set_transient( $key, $data, init_plugin_suite_user_engine_secret_question_ttl() );
		set_transient( $fail_key, $fails + 1, init_plugin_suite_user_engine_secret_question_ttl() );

		return new WP_Error(
			'secret_wrong',
			__( 'Incorrect answer. Please try again.', 'init-user-engine' ),
			array( 'status' => 400 )
		);
	}

	delete_transient( $key );

	return true;
}
