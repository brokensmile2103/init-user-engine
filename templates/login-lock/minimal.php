<?php
/**
 * Login Lock Page design: Minimal.
 *
 * Theme override: your-theme/init-user-engine/login-lock/minimal.php
 *
 * Available variable:
 * - $iue_lock (array) Page data, see init_plugin_suite_user_engine_get_login_lock_data().
 *
 * @package Init_User_Engine
 * @since   1.8.1
 */

defined( 'ABSPATH' ) || exit;

$iue_lock = isset( $iue_lock ) && is_array( $iue_lock ) ? $iue_lock : array();
?>
<main class="<?php echo esc_attr( init_plugin_suite_user_engine_login_lock_classes( $iue_lock ) ); ?>">
	<div class="iue-lock-top">
		<?php init_plugin_suite_user_engine_login_lock_logo( $iue_lock ); ?>
	</div>

	<div class="iue-lock-center">
		<?php init_plugin_suite_user_engine_login_lock_message( $iue_lock, 'iue-lock-message--eyebrow', true ); ?>

		<?php if ( ! empty( $iue_lock['title'] ) ) : ?>
			<h1 class="iue-lock-title"><?php echo esc_html( $iue_lock['title'] ); ?></h1>
		<?php endif; ?>

		<?php if ( ! empty( $iue_lock['tagline'] ) ) : ?>
			<p class="iue-lock-tagline"><?php echo esc_html( $iue_lock['tagline'] ); ?></p>
		<?php endif; ?>

		<?php init_plugin_suite_user_engine_login_lock_form( $iue_lock ); ?>
	</div>

	<?php if ( ! empty( $iue_lock['footer'] ) ) : ?>
		<footer class="iue-lock-footer"><?php echo esc_html( $iue_lock['footer'] ); ?></footer>
	<?php endif; ?>
</main>
