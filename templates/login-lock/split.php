<?php
/**
 * Login Lock Page design: Split Screen.
 *
 * Brand panel (background image or a gradient from the Theme Color) on one side,
 * the form on the other. On phones the brand panel becomes a short header.
 *
 * Theme override: your-theme/init-user-engine/login-lock/split.php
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
	<section class="iue-lock-aside">
		<div class="iue-lock-aside-art" aria-hidden="true">
			<span class="iue-lock-ring iue-lock-ring--1"></span>
			<span class="iue-lock-ring iue-lock-ring--2"></span>
		</div>

		<div class="iue-lock-aside-top">
			<?php init_plugin_suite_user_engine_login_lock_logo( $iue_lock ); ?>
		</div>

		<div class="iue-lock-aside-body">
			<?php if ( ! empty( $iue_lock['title'] ) ) : ?>
				<h1 class="iue-lock-title"><?php echo esc_html( $iue_lock['title'] ); ?></h1>
			<?php endif; ?>

			<?php if ( ! empty( $iue_lock['tagline'] ) ) : ?>
				<p class="iue-lock-tagline"><?php echo esc_html( $iue_lock['tagline'] ); ?></p>
			<?php endif; ?>

			<?php init_plugin_suite_user_engine_login_lock_message( $iue_lock, 'iue-lock-message--pill', true ); ?>
		</div>

		<?php if ( ! empty( $iue_lock['footer'] ) ) : ?>
			<footer class="iue-lock-footer"><?php echo esc_html( $iue_lock['footer'] ); ?></footer>
		<?php endif; ?>
	</section>

	<section class="iue-lock-main">
		<div class="iue-lock-main-inner">
			<?php init_plugin_suite_user_engine_login_lock_form( $iue_lock ); ?>
		</div>
	</section>
</main>
