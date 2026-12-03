<?php
/**
 * Login Lock Page: the whole HTML document.
 *
 * Shown instead of any page content while "Require Login to Access Site" is on.
 * It prints the chosen design from `login-lock/{style}.php`.
 *
 * Theme override: your-theme/init-user-engine/login-lock.php
 *
 * Available variable:
 * - $iue_lock (array) Page data, see init_plugin_suite_user_engine_get_login_lock_data().
 *
 * @package Init_User_Engine
 * @since   1.8.1
 */

defined( 'ABSPATH' ) || exit;

$iue_lock = isset( $iue_lock ) && is_array( $iue_lock ) ? $iue_lock : init_plugin_suite_user_engine_get_login_lock_data();
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
		<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>

	<?php if ( ! empty( $iue_lock['is_preview'] ) ) : ?>
		<div class="iue-lock-preview-bar" role="note">
			<strong><?php esc_html_e( 'Preview', 'init-user-engine' ); ?></strong>
			<span>
				<?php
				printf(
					/* translators: %s: Design name. */
					esc_html__( 'Design: %s. Visitors who are not logged in see this page. Forms are not sent.', 'init-user-engine' ),
					esc_html( $iue_lock['style_label'] )
				);
				?>
			</span>
		</div>
	<?php endif; ?>

	<?php
	init_plugin_suite_user_engine_load_template( 'login-lock/' . $iue_lock['style'], array( 'iue_lock' => $iue_lock ) );
	?>

	<?php wp_footer(); ?>
</body>
</html>
