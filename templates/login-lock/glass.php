<?php
/**
 * Login Lock Page design: Glass.
 *
 * A frosted glass card over the background image, or over a slowly moving
 * gradient made from the Theme Color when no image is set.
 *
 * Theme override: your-theme/init-user-engine/login-lock/glass.php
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
	<div class="iue-lock-backdrop" aria-hidden="true">
		<span class="iue-lock-blob iue-lock-blob--1"></span>
		<span class="iue-lock-blob iue-lock-blob--2"></span>
		<span class="iue-lock-blob iue-lock-blob--3"></span>
	</div>

	<div class="iue-lock-glass">
		<header class="iue-lock-brand">
			<?php init_plugin_suite_user_engine_login_lock_logo( $iue_lock ); ?>

			<div class="iue-lock-brand-text">
				<?php if ( ! empty( $iue_lock['title'] ) ) : ?>
					<h1 class="iue-lock-title"><?php echo esc_html( $iue_lock['title'] ); ?></h1>
				<?php endif; ?>

				<?php if ( ! empty( $iue_lock['tagline'] ) ) : ?>
					<p class="iue-lock-tagline"><?php echo esc_html( $iue_lock['tagline'] ); ?></p>
				<?php endif; ?>
			</div>
		</header>

		<?php init_plugin_suite_user_engine_login_lock_message( $iue_lock, 'iue-lock-message--pill', true ); ?>

		<?php init_plugin_suite_user_engine_login_lock_form( $iue_lock ); ?>
	</div>

	<?php if ( ! empty( $iue_lock['footer'] ) ) : ?>
		<footer class="iue-lock-footer"><?php echo esc_html( $iue_lock['footer'] ); ?></footer>
	<?php endif; ?>
</main>
