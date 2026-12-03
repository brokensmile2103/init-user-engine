<?php
/**
 * Login Lock Page design: Classic Window.
 *
 * A theme-colored page with a loading indicator and the notice. The usual login
 * window (printed in the footer) opens on top and cannot be closed.
 *
 * Theme override: your-theme/init-user-engine/login-lock/classic.php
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
<div class="iue-require-login-gate">
	<span class="iue-require-login-spinner" aria-hidden="true"></span>
	<?php init_plugin_suite_user_engine_login_lock_message( $iue_lock ); ?>
	<noscript>
		<p>
			<a href="<?php echo esc_url( $iue_lock['login_url'] ?? wp_login_url() ); ?>"><?php esc_html_e( 'Click here to log in', 'init-user-engine' ); ?></a>
		</p>
	</noscript>
</div>
