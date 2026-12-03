<?php
/**
 * Login Lock Page: form panel shared by the designs.
 *
 * Contains the same login / register / lost password forms as the login window
 * (template `login-form.php`). The wrapper ID `iue-lock-form` tells guest.js to
 * run the forms inside the page instead of a popup window, and the element with
 * `data-iue-view-title` gets the name of the open form (Login, Register...).
 *
 * Theme override: your-theme/init-user-engine/login-lock/form.php
 *
 * Available variable:
 * - $iue_lock (array) Page data.
 *
 * @package Init_User_Engine
 * @since   1.8.1
 */

defined( 'ABSPATH' ) || exit;

$iue_lock = isset( $iue_lock ) && is_array( $iue_lock ) ? $iue_lock : array();
?>
<div class="iue-lock-form" id="iue-lock-form">
	<h2 class="iue-lock-form-title" data-iue-view-title><?php esc_html_e( 'Login', 'init-user-engine' ); ?></h2>

	<?php
	/**
	 * Fires before the forms of the Login Lock Page.
	 *
	 * @since 1.8.1
	 *
	 * @param array $iue_lock Page data.
	 */
	do_action( 'init_plugin_suite_user_engine_login_lock_before_form', $iue_lock );

	init_plugin_suite_user_engine_load_template( 'login-form' );

	/**
	 * Fires after the forms of the Login Lock Page.
	 *
	 * @since 1.8.1
	 *
	 * @param array $iue_lock Page data.
	 */
	do_action( 'init_plugin_suite_user_engine_login_lock_after_form', $iue_lock );
	?>
</div>
