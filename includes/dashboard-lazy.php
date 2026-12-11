<?php
/**
 * Lazy Mini Dashboard (1.8.2)
 *
 * - The avatar in the header prints an empty `.iue-dashboard` placeholder instead of the whole
 *   dashboard. member.js asks GET /dashboard for the HTML the first time the member opens,
 *   hovers or focuses the avatar.
 * - The endpoint renders `dashboard.php` through the normal template loader, so a theme's
 *   `init-user-engine/dashboard.php` override is used exactly as before.
 * - The placeholder carries the check-in state (data-checkin / data-rewarded) so the online
 *   reward countdown keeps running even if the dashboard is never opened, and the level / EXP
 *   numbers (data-level / data-exp / data-exp-max) so the Experience Log opens without it.
 * - Off in Settings → General, or: add_filter( 'init_plugin_suite_user_engine_lazy_dashboard', '__return_false' ).
 *
 * @package Init_User_Engine
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the mini dashboard is loaded on demand (default: on).
 *
 * @return bool
 */
function init_plugin_suite_user_engine_lazy_dashboard_enabled() {
	$options = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
	$enabled = ! is_array( $options ) || ! isset( $options['lazy_dashboard'] ) || ! empty( $options['lazy_dashboard'] );

	/**
	 * Filters whether the mini dashboard is loaded on demand.
	 *
	 * Return false to print the whole dashboard in the page, as before 1.8.2.
	 *
	 * @since 1.8.2
	 *
	 * @param bool $enabled Whether the dashboard is lazy loaded.
	 */
	return (bool) apply_filters( 'init_plugin_suite_user_engine_lazy_dashboard', $enabled );
}

/**
 * Per-request rendering context.
 *
 * - 'avatar'   true while user-avatar.php renders: only that dashboard is deferred.
 * - 'page_url' page the dashboard is shown on (REST render), without query string.
 *
 * @param string $key   Context key.
 * @param mixed  $value New value (null = read only).
 * @return mixed
 */
function init_plugin_suite_user_engine_dashboard_context( $key, $value = null ) {
	static $context = array(
		'avatar'   => false,
		'page_url' => '',
	);

	if ( null !== $value ) {
		$context[ $key ] = $value;
	}

	return isset( $context[ $key ] ) ? $context[ $key ] : null;
}

/**
 * URL of the page the dashboard is rendered for.
 *
 * On a normal page load this is empty (use the current request). While GET /dashboard renders
 * the dashboard, it is the page the member is looking at, so templates can mark the active menu.
 *
 * @return string
 */
function init_plugin_suite_user_engine_dashboard_page_url() {
	return (string) init_plugin_suite_user_engine_dashboard_context( 'page_url' );
}

/**
 * Keep only a same-site URL, without query string or fragment.
 *
 * @param string $url Raw URL.
 * @return string
 */
function init_plugin_suite_user_engine_sanitize_dashboard_page_url( $url ) {
	$url = esc_url_raw( (string) $url );
	if ( '' === $url ) {
		return '';
	}

	$parts = wp_parse_url( $url );
	$home  = wp_parse_url( home_url( '/' ) );
	if ( empty( $parts['host'] ) || empty( $home['host'] ) || strtolower( $parts['host'] ) !== strtolower( $home['host'] ) ) {
		return '';
	}

	$scheme = isset( $parts['scheme'] ) ? $parts['scheme'] : ( isset( $home['scheme'] ) ? $home['scheme'] : 'https' );
	$port   = isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
	$path   = isset( $parts['path'] ) ? $parts['path'] : '/';

	return $scheme . '://' . $parts['host'] . $port . $path;
}

/**
 * Variables passed to dashboard.php (same keys as templates/user-avatar.php).
 *
 * @param int $user_id User ID.
 * @return array
 */
function init_plugin_suite_user_engine_dashboard_args( $user_id ) {
	$user_id = absint( $user_id );

	$args = array(
		'iue_user_data' => array(
			'user_id' => $user_id,
			'avatar'  => init_plugin_suite_user_engine_get_avatar( $user_id, 50, array( 'overlay' => true ) ),
			'coin'    => init_plugin_suite_user_engine_get_coin( $user_id ),
			'cash'    => init_plugin_suite_user_engine_get_cash( $user_id ),
			'level'   => init_plugin_suite_user_engine_get_level( $user_id ),
		),
	);

	/**
	 * Filters the variables passed to dashboard.php when it is rendered on demand.
	 *
	 * @since 1.8.2
	 *
	 * @param array $args    Template variables.
	 * @param int   $user_id User ID.
	 */
	return (array) apply_filters( 'init_plugin_suite_user_engine_dashboard_args', $args, $user_id );
}

/**
 * Render dashboard.php (theme override included) to a string.
 *
 * @param int $user_id User ID.
 * @return string
 */
function init_plugin_suite_user_engine_render_dashboard( $user_id ) {
	$in_avatar = init_plugin_suite_user_engine_dashboard_context( 'avatar' );
	init_plugin_suite_user_engine_dashboard_context( 'avatar', false );

	ob_start();
	init_plugin_suite_user_engine_load_template( 'dashboard', init_plugin_suite_user_engine_dashboard_args( $user_id ) );
	$html = (string) ob_get_clean();

	init_plugin_suite_user_engine_dashboard_context( 'avatar', $in_avatar );

	return $html;
}

/**
 * Empty dashboard printed in the header until the member opens it.
 *
 * @param int $user_id User ID.
 * @return string
 */
function init_plugin_suite_user_engine_dashboard_placeholder( $user_id ) {
	$user_id  = absint( $user_id );
	$checked  = init_plugin_suite_user_engine_has_checked_in_today( $user_id );
	$rewarded = (bool) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_rewarded', false );
	$unread   = (int) init_plugin_suite_user_engine_get_unread_inbox_count( $user_id );

	// Same numbers as the level badge of dashboard.php (Experience Log, Alt + E).
	$level        = absint( init_plugin_suite_user_engine_get_level( $user_id ) );
	$exp_now      = (int) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_exp', 0 );
	$exp_required = (int) init_plugin_suite_user_engine_exp_required( $level );

	$html = sprintf(
		'<div class="iue-dashboard iue-dashboard-lazy" data-iue-lazy="1" data-checkin="%1$s" data-rewarded="%2$s" data-unread="%3$s" data-level="%4$s" data-exp="%5$s" data-exp-max="%6$s" aria-busy="false">'
		. '<div class="iue-dashboard-loading" role="status">'
		. '<span class="iue-dashboard-spinner" aria-hidden="true"></span>'
		. '<span class="iue-dashboard-loading-text">%7$s</span>'
		. '</div></div>',
		$checked ? '1' : '0',
		$rewarded ? '1' : '0',
		esc_attr( (string) $unread ),
		esc_attr( (string) $level ),
		esc_attr( (string) $exp_now ),
		esc_attr( (string) $exp_required ),
		esc_html__( 'Loading…', 'init-user-engine' )
	);

	/**
	 * Filters the placeholder printed instead of the dashboard.
	 *
	 * Keep the `.iue-dashboard` element with `data-iue-lazy`, `data-checkin`, `data-rewarded`,
	 * `data-level`, `data-exp` and `data-exp-max`.
	 *
	 * @since 1.8.2
	 *
	 * @param string $html    Placeholder HTML.
	 * @param int    $user_id User ID.
	 */
	return (string) apply_filters( 'init_plugin_suite_user_engine_dashboard_placeholder', $html, $user_id );
}

/**
 * Should this dashboard.php call print the placeholder instead?
 *
 * @return bool
 */
function init_plugin_suite_user_engine_should_defer_dashboard() {
	if ( ! init_plugin_suite_user_engine_dashboard_context( 'avatar' ) ) {
		return false;
	}
	if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() ) {
		return false;
	}
	return init_plugin_suite_user_engine_lazy_dashboard_enabled();
}

// GET /dashboard – HTML of the mini dashboard (lazy load).
add_action( 'rest_api_init', 'init_plugin_suite_user_engine_register_dashboard_route' );

/**
 * Register GET /dashboard.
 */
function init_plugin_suite_user_engine_register_dashboard_route() {
	register_rest_route(
		INIT_PLUGIN_SUITE_IUE_NAMESPACE,
		'/dashboard',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'init_plugin_suite_user_engine_api_get_dashboard',
			'permission_callback' => 'is_user_logged_in',
			'args'                => array(
				'url' => array(
					'type'              => 'string',
					'required'          => false,
					'sanitize_callback' => 'init_plugin_suite_user_engine_sanitize_dashboard_page_url',
				),
			),
		)
	);
}

/**
 * Path of a same-site URL in the format of $wp->request (relative to home, no slashes around).
 *
 * @param string $page_url Sanitized page URL.
 * @return string|null Null when the URL is outside the site.
 */
function init_plugin_suite_user_engine_dashboard_request_path( $page_url ) {
	$path      = (string) wp_parse_url( $page_url, PHP_URL_PATH );
	$home_path = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	$path      = trim( rawurldecode( $path ), '/' );

	if ( '' === $home_path ) {
		return $path;
	}
	if ( $path === $home_path ) {
		return '';
	}
	if ( 0 === strpos( $path, $home_path . '/' ) ) {
		return (string) substr( $path, strlen( $home_path ) + 1 );
	}

	return null;
}

/**
 * GET /dashboard callback.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function init_plugin_suite_user_engine_api_get_dashboard( WP_REST_Request $request ) {
	$user_id  = get_current_user_id();
	$page_url = (string) $request->get_param( 'url' );

	init_plugin_suite_user_engine_dashboard_context( 'page_url', $page_url );

	/**
	 * Fires before the dashboard is rendered for GET /dashboard.
	 *
	 * @since 1.8.2
	 *
	 * @param int    $user_id  User ID.
	 * @param string $page_url Page the member is on (same site, no query string), or ''.
	 */
	do_action( 'init_plugin_suite_user_engine_before_dashboard_render', $user_id, $page_url );

	// Templates that read $wp->request (e.g. older themes) see the member's page, not the REST route.
	global $wp;
	$request_path = '' !== $page_url ? init_plugin_suite_user_engine_dashboard_request_path( $page_url ) : null;
	$old_request  = ( $wp instanceof WP ) ? $wp->request : null;
	if ( null !== $request_path && $wp instanceof WP ) {
		$wp->request = $request_path;
	}

	$html = init_plugin_suite_user_engine_render_dashboard( $user_id );

	if ( $wp instanceof WP ) {
		$wp->request = $old_request;
	}

	$response = new WP_REST_Response(
		array(
			'html' => $html,
		)
	);

	// Personal data: never stored by browsers, proxies or CDNs.
	$response->header( 'Cache-Control', 'no-store, private, max-age=0' );

	return $response;
}
