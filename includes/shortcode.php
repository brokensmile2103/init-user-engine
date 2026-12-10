<?php
if ( ! defined( 'ABSPATH' ) ) exit;

add_shortcode( 'init_user_engine', 'init_plugin_suite_user_engine_render_shortcode' );

// Shortcode handler: render avatar based on login state
function init_plugin_suite_user_engine_render_shortcode() {
	if ( is_user_logged_in() ) {
		return init_plugin_suite_user_engine_render_avatar_logged_in();
	} else {
		return init_plugin_suite_user_engine_render_avatar_guest();
	}
}

// Load template file (theme override supported)
function init_plugin_suite_user_engine_load_template( $filename, $args = [] ) {
	// 1.8.2: dashboard inside the header avatar is loaded on demand (includes/dashboard-lazy.php).
	if ( 'dashboard' === $filename && init_plugin_suite_user_engine_should_defer_dashboard() ) {
		$iue_user_id = isset( $args['iue_user_data']['user_id'] ) ? absint( $args['iue_user_data']['user_id'] ) : get_current_user_id();
		echo init_plugin_suite_user_engine_dashboard_placeholder( $iue_user_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built.
		return;
	}

	$template = locate_template( 'init-user-engine/' . $filename . '.php' );
	if ( ! $template ) {
		$template = INIT_PLUGIN_SUITE_IUE_TEMPLATES_PATH . $filename . '.php';
	}

	if ( ! file_exists( $template ) ) {
		return;
	}

	if ( ! empty( $args ) && is_array( $args ) ) {
		extract( $args, EXTR_SKIP );
	}

	include $template;
}

// Render guest avatar template
function init_plugin_suite_user_engine_render_avatar_guest() {
	ob_start();
	init_plugin_suite_user_engine_load_template( 'guest-avatar' );
	return ob_get_clean();
}

// Render logged-in user avatar template
function init_plugin_suite_user_engine_render_avatar_logged_in() {
	ob_start();
	init_plugin_suite_user_engine_dashboard_context( 'avatar', true );
	init_plugin_suite_user_engine_load_template( 'user-avatar' );
	init_plugin_suite_user_engine_dashboard_context( 'avatar', false );
	return ob_get_clean();
}
