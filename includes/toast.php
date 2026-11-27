<?php
/**
 * Toast notifications (1.8.0).
 *
 * window.InitUserEngineToast used to live inside member.js, so it only existed for
 * logged-in members. It now has its own script + style, loaded for guests too.
 *
 * Colors come from CSS variables (--iue-toast-*), so a theme can match its skins
 * and dark mode with a few lines of CSS:
 *
 *     html.my-dark .iue-toast-container { --iue-toast-bg: #1d1f23; --iue-toast-text: #eceff3; }
 *
 * @package Init_User_Engine
 * @since   1.8.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Positions offered in the settings.
 *
 * @since 1.8.0
 *
 * @return array Value => label.
 */
function init_plugin_suite_user_engine_toast_positions() {
	return array(
		'bottom-left'   => __( 'Bottom left', 'init-user-engine' ),
		'bottom-center' => __( 'Bottom center', 'init-user-engine' ),
		'bottom-right'  => __( 'Bottom right', 'init-user-engine' ),
		'top-left'      => __( 'Top left', 'init-user-engine' ),
		'top-center'    => __( 'Top center', 'init-user-engine' ),
		'top-right'     => __( 'Top right', 'init-user-engine' ),
	);
}

/**
 * Register and enqueue the toast assets on the front-end.
 *
 * @since 1.8.0
 *
 * @return void
 */
function init_plugin_suite_user_engine_enqueue_toast_assets() {
	$settings = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );

	wp_enqueue_style(
		'init-user-engine-toast',
		INIT_PLUGIN_SUITE_IUE_ASSETS_URL . 'css/toast.css',
		array(),
		INIT_PLUGIN_SUITE_IUE_VERSION
	);

	wp_enqueue_script(
		'init-user-engine-toast',
		INIT_PLUGIN_SUITE_IUE_ASSETS_URL . 'js/toast.js',
		array(),
		INIT_PLUGIN_SUITE_IUE_VERSION,
		true
	);

	$position = (string) ( $settings['toast_position'] ?? 'bottom-left' );

	/**
	 * Filters the toast settings sent to the browser.
	 *
	 * @since 1.8.0
	 *
	 * @param array $config {
	 *     @type string $position One of init_plugin_suite_user_engine_toast_positions().
	 *     @type int    $duration Milliseconds.
	 *     @type int    $max      Most toasts shown at once.
	 * }
	 */
	$config = (array) apply_filters(
		'init_plugin_suite_user_engine_toast_config',
		array(
			'position' => array_key_exists( $position, init_plugin_suite_user_engine_toast_positions() ) ? $position : 'bottom-left',
			'duration' => 1000 * max( 2, min( 30, absint( $settings['toast_duration'] ?? 6 ) ) ),
			'max'      => 4,
		)
	);

	wp_localize_script(
		'init-user-engine-toast',
		'InitUserEngineToastConfig',
		array(
			'position' => sanitize_key( $config['position'] ?? 'bottom-left' ),
			'duration' => absint( $config['duration'] ?? 6000 ),
			'max'      => max( 1, absint( $config['max'] ?? 4 ) ),
			'i18n'     => array(
				'close'         => __( 'Close', 'init-user-engine' ),
				'notifications' => __( 'Notifications', 'init-user-engine' ),
				'success'       => __( 'Success', 'init-user-engine' ),
				'error'         => __( 'Error', 'init-user-engine' ),
				'warning'       => __( 'Warning', 'init-user-engine' ),
				'info'          => __( 'Info', 'init-user-engine' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'init_plugin_suite_user_engine_enqueue_toast_assets' );
