<?php
/**
 * Login Lock Page.
 *
 * The page a visitor sees when "Require Login to Access Site" is on. The admin
 * picks one of several designs (Classic window, Centered Card, Split Screen,
 * Glass, Minimal). Logo, title, tagline and notice are filled in automatically
 * from the site settings unless the admin types their own.
 *
 * Every part is a template, so a theme can override it:
 *
 * - your-theme/init-user-engine/login-lock.php           Whole page (HTML document).
 * - your-theme/init-user-engine/login-lock/{style}.php   One design (card, split...).
 * - your-theme/init-user-engine/login-lock/form.php      The form panel used by the designs.
 *
 * Admins can preview any design from Settings without logging out.
 *
 * @package Init_User_Engine
 * @since   1.8.1
 */

defined( 'ABSPATH' ) || exit;

// -----------------------------------------------------------------------------
// Designs and settings
// -----------------------------------------------------------------------------

/**
 * Designs available for the Login Lock Page.
 *
 * Each entry: `label` (string), `description` (string), `inline` (bool, true when
 * the login form is part of the page instead of a popup window).
 *
 * A theme can add its own design and ship the template
 * `your-theme/init-user-engine/login-lock/{key}.php`:
 *
 *     add_filter( 'init_plugin_suite_user_engine_login_lock_styles', function ( $styles ) {
 *         $styles['brand'] = array( 'label' => 'My Brand', 'inline' => true );
 *         return $styles;
 *     } );
 *
 * @since 1.8.1
 *
 * @return array<string, array{label: string, description: string, inline: bool}>
 */
function init_plugin_suite_user_engine_login_lock_styles() {
	$styles = array(
		'classic' => array(
			'label'       => __( 'Classic Window', 'init-user-engine' ),
			'description' => __( 'Theme-colored page with the login window on top. Same as earlier versions.', 'init-user-engine' ),
			'inline'      => false,
		),
		'card'    => array(
			'label'       => __( 'Centered Card', 'init-user-engine' ),
			'description' => __( 'Logo, title and form together in one card on a soft background.', 'init-user-engine' ),
			'inline'      => true,
		),
		'split'   => array(
			'label'       => __( 'Split Screen', 'init-user-engine' ),
			'description' => __( 'A large brand panel on one side, the form on the other. Stacks on phones.', 'init-user-engine' ),
			'inline'      => true,
		),
		'glass'   => array(
			'label'       => __( 'Glass', 'init-user-engine' ),
			'description' => __( 'A frosted glass card over your background image or a colorful gradient.', 'init-user-engine' ),
			'inline'      => true,
		),
		'minimal' => array(
			'label'       => __( 'Minimal', 'init-user-engine' ),
			'description' => __( 'A plain page with a large heading and no decoration.', 'init-user-engine' ),
			'inline'      => true,
		),
	);

	/**
	 * Filter the designs offered for the Login Lock Page.
	 *
	 * @since 1.8.1
	 *
	 * @param array $styles Designs keyed by slug.
	 */
	$styles = apply_filters( 'init_plugin_suite_user_engine_login_lock_styles', $styles );

	$clean = array();
	foreach ( (array) $styles as $key => $style ) {
		$key = sanitize_key( $key );
		if ( '' === $key || ! is_array( $style ) ) {
			continue;
		}

		$clean[ $key ] = array(
			'label'       => isset( $style['label'] ) ? (string) $style['label'] : $key,
			'description' => isset( $style['description'] ) ? (string) $style['description'] : '',
			'inline'      => isset( $style['inline'] ) ? (bool) $style['inline'] : true,
		);
	}

	if ( ! isset( $clean['classic'] ) ) {
		$clean['classic'] = array(
			'label'       => __( 'Classic Window', 'init-user-engine' ),
			'description' => '',
			'inline'      => false,
		);
	}

	return $clean;
}

/**
 * Default values of the Login Lock Page settings.
 *
 * Classic is the default so sites that already use Require Login look the same
 * after updating.
 *
 * @since 1.8.1
 *
 * @return array<string, int|string>
 */
function init_plugin_suite_user_engine_login_lock_defaults() {
	return array(
		'require_login'           => 0,
		'login_lock_style'        => 'classic',
		'login_lock_scheme'       => 'auto',
		'login_lock_show_logo'    => 1,
		'login_lock_show_title'   => 1,
		'login_lock_show_tagline' => 1,
		'login_lock_show_message' => 1,
		'login_lock_show_footer'  => 1,
		'login_lock_logo'         => '',
		'login_lock_title'        => '',
		'login_lock_tagline'      => '',
		'login_lock_message'      => '',
		'login_lock_bg'           => '',
		'login_lock_noindex'      => 0,
		'login_lock_nocache'      => 0,
	);
}

/**
 * HTML tags allowed in the notice line.
 *
 * @since 1.8.1
 *
 * @return array
 */
function init_plugin_suite_user_engine_login_lock_allowed_html() {
	return array(
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'br'     => array(),
		'code'   => array(),
	);
}

/**
 * Sanitize the Login Lock Page fields of the settings form.
 *
 * Called from init_plugin_suite_user_engine_sanitize_settings().
 *
 * @since 1.8.1
 *
 * @param array $input Raw settings input.
 * @return array<string, int|string> Clean values, keyed like the defaults.
 */
function init_plugin_suite_user_engine_sanitize_login_lock_settings( $input ) {
	$input  = is_array( $input ) ? $input : array();
	$output = array();

	$output['require_login'] = ! empty( $input['require_login'] ) ? 1 : 0;

	$style                      = sanitize_key( (string) ( $input['login_lock_style'] ?? 'classic' ) );
	$output['login_lock_style'] = array_key_exists( $style, init_plugin_suite_user_engine_login_lock_styles() ) ? $style : 'classic';

	$scheme                      = (string) ( $input['login_lock_scheme'] ?? 'auto' );
	$output['login_lock_scheme'] = in_array( $scheme, array( 'auto', 'light', 'dark' ), true ) ? $scheme : 'auto';

	foreach ( array( 'logo', 'title', 'tagline', 'message', 'footer' ) as $part ) {
		$output[ 'login_lock_show_' . $part ] = ! empty( $input[ 'login_lock_show_' . $part ] ) ? 1 : 0;
	}

	// 1.8.5: both off by default (the page can be indexed and cached).
	$output['login_lock_noindex'] = ! empty( $input['login_lock_noindex'] ) ? 1 : 0;
	$output['login_lock_nocache'] = ! empty( $input['login_lock_nocache'] ) ? 1 : 0;

	$output['login_lock_logo']    = esc_url_raw( trim( (string) ( $input['login_lock_logo'] ?? '' ) ) );
	$output['login_lock_bg']      = esc_url_raw( trim( (string) ( $input['login_lock_bg'] ?? '' ) ) );
	$output['login_lock_title']   = mb_substr( sanitize_text_field( (string) ( $input['login_lock_title'] ?? '' ) ), 0, 200 );
	$output['login_lock_tagline'] = mb_substr( sanitize_text_field( (string) ( $input['login_lock_tagline'] ?? '' ) ), 0, 300 );

	$message = trim( (string) ( $input['login_lock_message'] ?? '' ) );
	$message = mb_substr( $message, 0, 1000 );
	$message = wp_kses( $message, init_plugin_suite_user_engine_login_lock_allowed_html() );

	$output['login_lock_message'] = trim( $message );

	return $output;
}

/**
 * Whether a settings form submission comes from the Login Lock Page screen.
 *
 * That screen saves into the same option as the main Settings screen, with a
 * hidden `iue_settings_screen` field so the other settings can be kept.
 *
 * @since 1.8.1
 *
 * @param mixed $input Raw settings input.
 * @return bool
 */
function init_plugin_suite_user_engine_is_login_lock_screen_input( $input ) {
	return is_array( $input ) && isset( $input['iue_settings_screen'] ) && 'login_lock' === $input['iue_settings_screen'];
}

/**
 * Sanitize a submission of the Login Lock Page screen.
 *
 * Only Require Login and the Login Lock Page fields change; every other saved
 * setting is kept as it is.
 *
 * @since 1.8.1
 *
 * @param array $input Raw settings input.
 * @return array Full option value.
 */
function init_plugin_suite_user_engine_sanitize_login_lock_screen( $input ) {
	$saved = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
	$saved = is_array( $saved ) ? $saved : array();

	return array_merge( $saved, init_plugin_suite_user_engine_sanitize_login_lock_settings( $input ) );
}

/**
 * Require Login and Login Lock Page values to store when the main Settings screen is saved.
 *
 * The main screen does not contain these fields, so the saved values are kept.
 * When the input already holds them (WordPress sanitizes a brand-new option a
 * second time with the full value), they are sanitized from the input instead.
 *
 * @since 1.8.1
 *
 * @param array $input Raw settings input.
 * @return array<string, int|string>
 */
function init_plugin_suite_user_engine_login_lock_values_for_main_screen( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$defaults = init_plugin_suite_user_engine_login_lock_defaults();

	if ( array_intersect_key( $input, $defaults ) ) {
		return init_plugin_suite_user_engine_sanitize_login_lock_settings( $input );
	}

	$saved = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );

	return is_array( $saved ) ? array_intersect_key( $saved, $defaults ) : array();
}

/**
 * Login Lock Page settings merged with their defaults.
 *
 * @since 1.8.1
 *
 * @return array<string, int|string>
 */
function init_plugin_suite_user_engine_get_login_lock_settings() {
	$settings = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
	$settings = is_array( $settings ) ? $settings : array();
	$defaults = init_plugin_suite_user_engine_login_lock_defaults();

	return array_merge( $defaults, array_intersect_key( $settings, $defaults ) );
}

// -----------------------------------------------------------------------------
// Page data (automatic logo, title, tagline, notice)
// -----------------------------------------------------------------------------

/**
 * Default notice shown on the Login Lock Page.
 *
 * @since 1.8.1
 *
 * @return string
 */
function init_plugin_suite_user_engine_login_lock_default_message() {
	return __( 'This site is available to logged-in members only.', 'init-user-engine' );
}

/**
 * Logo used when the admin has not chosen one: Site Logo, then Site Icon.
 *
 * @since 1.8.1
 *
 * @return string Image URL, or an empty string when the site has neither.
 */
function init_plugin_suite_user_engine_login_lock_auto_logo_url() {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	if ( $logo_id ) {
		$url = wp_get_attachment_image_url( $logo_id, 'full' );
		if ( $url ) {
			return $url;
		}
	}

	if ( function_exists( 'has_site_icon' ) && has_site_icon() ) {
		return (string) get_site_icon_url( 192 );
	}

	return '';
}

/**
 * Everything a Login Lock Page template needs.
 *
 * Keys:
 * - `style`, `style_label`, `inline`, `scheme`, `is_preview`
 * - `logo`        array{ type: 'image'|'text'|'', url: string, alt: string, initial: string }
 * - `title`, `tagline`, `footer` (plain text, '' when hidden)
 * - `message`     (HTML limited to init_plugin_suite_user_engine_login_lock_allowed_html(), '' when hidden)
 * - `background`  (image URL or '')
 * - `login_url`   (wp-login.php URL that comes back to the current page)
 * - `home_url`
 * - `noindex`, `nocache` (bool, from the Search Engines / Browser Cache options; 1.8.5)
 *
 * @since 1.8.1
 *
 * @param string $style      Design slug. Empty = the saved one.
 * @param bool   $is_preview Whether the page is an admin preview.
 * @return array
 */
function init_plugin_suite_user_engine_get_login_lock_data( $style = '', $is_preview = false ) {
	$settings = init_plugin_suite_user_engine_get_login_lock_settings();
	$styles   = init_plugin_suite_user_engine_login_lock_styles();

	$style = sanitize_key( (string) $style );
	if ( '' === $style || ! isset( $styles[ $style ] ) ) {
		$style = isset( $styles[ $settings['login_lock_style'] ] ) ? $settings['login_lock_style'] : 'classic';
	}

	$site_name = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );

	// Logo: custom image > Site Logo > Site Icon > first letter of the site title.
	$logo = array(
		'type'    => '',
		'url'     => '',
		'alt'     => $site_name,
		'initial' => '',
	);

	if ( ! empty( $settings['login_lock_show_logo'] ) ) {
		$logo_url = '' !== $settings['login_lock_logo'] ? $settings['login_lock_logo'] : init_plugin_suite_user_engine_login_lock_auto_logo_url();

		if ( '' !== $logo_url ) {
			$logo['type'] = 'image';
			$logo['url']  = $logo_url;
		} elseif ( '' !== $site_name ) {
			$logo['type']    = 'text';
			$logo['initial'] = mb_strtoupper( mb_substr( $site_name, 0, 1 ) );
		}
	}

	$title = '';
	if ( ! empty( $settings['login_lock_show_title'] ) ) {
		$title = '' !== $settings['login_lock_title'] ? $settings['login_lock_title'] : $site_name;
	}

	$tagline = '';
	if ( ! empty( $settings['login_lock_show_tagline'] ) ) {
		$tagline = '' !== $settings['login_lock_tagline'] ? $settings['login_lock_tagline'] : wp_strip_all_tags( (string) get_bloginfo( 'description' ) );
	}

	$message = '';
	if ( ! empty( $settings['login_lock_show_message'] ) ) {
		$message = '' !== $settings['login_lock_message'] ? $settings['login_lock_message'] : esc_html( init_plugin_suite_user_engine_login_lock_default_message() );
	}

	$footer = '';
	if ( ! empty( $settings['login_lock_show_footer'] ) ) {
		$footer = sprintf(
			/* translators: 1: Current year. 2: Site title. */
			__( '© %1$s %2$s', 'init-user-engine' ),
			wp_date( 'Y' ),
			$site_name
		);
	}

	$data = array(
		'style'       => $style,
		'style_label' => $styles[ $style ]['label'],
		'inline'      => $styles[ $style ]['inline'],
		'scheme'      => $settings['login_lock_scheme'],
		'is_preview'  => (bool) $is_preview,
		'logo'        => $logo,
		'title'       => $title,
		'tagline'     => $tagline,
		'message'     => $message,
		'footer'      => $footer,
		'background'  => $settings['login_lock_bg'],
		'login_url'   => wp_login_url( home_url( add_query_arg( array() ) ) ),
		'home_url'    => home_url( '/' ),
		'noindex'     => ! empty( $settings['login_lock_noindex'] ),
		'nocache'     => ! empty( $settings['login_lock_nocache'] ),
	);

	/**
	 * Filter the data passed to the Login Lock Page templates.
	 *
	 * @since 1.8.1
	 *
	 * @param array  $data     Page data (see init_plugin_suite_user_engine_get_login_lock_data()).
	 * @param string $style    Design slug.
	 * @param array  $settings Login Lock Page settings.
	 */
	$data = apply_filters( 'init_plugin_suite_user_engine_login_lock_data', $data, $style, $settings );

	// Keep the keys templates rely on, whatever a filter returned.
	return wp_parse_args(
		is_array( $data ) ? $data : array(),
		array(
			'style'       => $style,
			'style_label' => '',
			'inline'      => true,
			'scheme'      => 'auto',
			'is_preview'  => false,
			'logo'        => $logo,
			'title'       => '',
			'tagline'     => '',
			'message'     => '',
			'footer'      => '',
			'background'  => '',
			'login_url'   => wp_login_url(),
			'home_url'    => home_url( '/' ),
			'noindex'     => false,
			'nocache'     => false,
		)
	);
}

// -----------------------------------------------------------------------------
// Template helpers (also usable in theme overrides)
// -----------------------------------------------------------------------------

/**
 * Print the logo of the Login Lock Page.
 *
 * @since 1.8.1
 *
 * @param array  $iue_lock Page data.
 * @param string $css_class Extra CSS class.
 * @return void
 */
function init_plugin_suite_user_engine_login_lock_logo( $iue_lock, $css_class = '' ) {
	$logo  = isset( $iue_lock['logo'] ) && is_array( $iue_lock['logo'] ) ? $iue_lock['logo'] : array();
	$type  = $logo['type'] ?? '';
	$class = trim( 'iue-lock-logo ' . $css_class );

	if ( 'image' === $type && ! empty( $logo['url'] ) ) {
		printf(
			'<span class="%1$s iue-lock-logo--image"><img src="%2$s" alt="%3$s" decoding="async"></span>',
			esc_attr( $class ),
			esc_url( $logo['url'] ),
			esc_attr( $logo['alt'] ?? '' )
		);
	} elseif ( 'text' === $type && ! empty( $logo['initial'] ) ) {
		printf(
			'<span class="%1$s iue-lock-logo--text" aria-hidden="true">%2$s</span>',
			esc_attr( $class ),
			esc_html( $logo['initial'] )
		);
	}
}

/**
 * Print the notice line of the Login Lock Page (limited HTML).
 *
 * @since 1.8.1
 *
 * @param array  $iue_lock  Page data.
 * @param string $css_class Extra CSS class.
 * @param bool   $icon      Show a small lock icon before the text.
 * @return void
 */
function init_plugin_suite_user_engine_login_lock_message( $iue_lock, $css_class = '', $icon = false ) {
	if ( empty( $iue_lock['message'] ) ) {
		return;
	}

	printf( '<p class="%s">', esc_attr( trim( 'iue-lock-message ' . $css_class ) ) );

	if ( $icon ) {
		echo '<svg class="iue-lock-message-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="10.5" width="16" height="10.5" rx="2.5"/><path d="M8 10.5V7a4 4 0 0 1 8 0v3.5"/></svg>';
	}

	echo '<span>' . wp_kses( $iue_lock['message'], init_plugin_suite_user_engine_login_lock_allowed_html() ) . '</span></p>';
}

/**
 * CSS classes of the root element of a Login Lock Page design.
 *
 * @since 1.8.1
 *
 * @param array  $iue_lock  Page data.
 * @param string $css_class Extra CSS classes.
 * @return string Classes, not escaped.
 */
function init_plugin_suite_user_engine_login_lock_classes( $iue_lock, $css_class = '' ) {
	$scheme  = in_array( $iue_lock['scheme'] ?? 'auto', array( 'auto', 'light', 'dark' ), true ) ? $iue_lock['scheme'] : 'auto';
	$classes = array(
		'iue-lock',
		'iue-lock--' . sanitize_html_class( $iue_lock['style'] ?? 'card' ),
		'iue-lock--scheme-' . $scheme,
	);

	if ( ! empty( $iue_lock['background'] ) ) {
		$classes[] = 'iue-lock--has-image';
	}

	if ( '' !== $css_class ) {
		$classes[] = $css_class;
	}

	return implode( ' ', $classes );
}

/**
 * Print the shared form panel (template `login-lock/form.php`).
 *
 * @since 1.8.1
 *
 * @param array $iue_lock Page data.
 * @return void
 */
function init_plugin_suite_user_engine_login_lock_form( $iue_lock ) {
	init_plugin_suite_user_engine_load_template( 'login-lock/form', array( 'iue_lock' => $iue_lock ) );
}

/**
 * Whether a template exists in the theme or in the plugin.
 *
 * @since 1.8.1
 *
 * @param string $name Template name without `.php`, e.g. `login-lock/card`.
 * @return bool
 */
function init_plugin_suite_user_engine_template_exists( $name ) {
	return (bool) locate_template( 'init-user-engine/' . $name . '.php' )
		|| file_exists( INIT_PLUGIN_SUITE_IUE_TEMPLATES_PATH . $name . '.php' );
}

// -----------------------------------------------------------------------------
// Request state
// -----------------------------------------------------------------------------

/**
 * Read or update the state of the Login Lock Page for the current request.
 *
 * @since 1.8.1
 *
 * @param array|null $set Values to merge in, or null to only read.
 * @return array{active: bool, style: string, inline: bool, preview: bool}
 */
function init_plugin_suite_user_engine_login_lock_context( $set = null ) {
	static $context = array(
		'active'  => false,
		'style'   => '',
		'inline'  => false,
		'preview' => false,
	);

	if ( is_array( $set ) ) {
		$context = array_merge( $context, array_intersect_key( $set, $context ) );
	}

	return $context;
}

/**
 * Whether the current request shows a Login Lock Page design with the form inside the page.
 *
 * The usual login window in the footer is not printed then (same element IDs).
 *
 * @since 1.8.1
 *
 * @return bool
 */
function init_plugin_suite_user_engine_login_lock_is_inline() {
	$context = init_plugin_suite_user_engine_login_lock_context();
	return $context['active'] && $context['inline'];
}

/**
 * Whether the current request is an admin preview of the Login Lock Page.
 *
 * Guest scripts and styles are loaded during a preview even though the admin is logged in.
 *
 * @since 1.8.1
 *
 * @return bool
 */
function init_plugin_suite_user_engine_is_login_lock_preview() {
	$context = init_plugin_suite_user_engine_login_lock_context();
	return $context['active'] && $context['preview'];
}

// -----------------------------------------------------------------------------
// Rendering
// -----------------------------------------------------------------------------

/**
 * Print the Login Lock Page (full HTML document). The caller exits afterwards.
 *
 * @since 1.8.1
 *
 * @param bool   $is_preview Admin preview.
 * @param string $style      Design slug. Empty = the saved one.
 * @return void
 */
function init_plugin_suite_user_engine_render_login_lock_page( $is_preview = false, $style = '' ) {
	$iue_lock = init_plugin_suite_user_engine_get_login_lock_data( $style, $is_preview );

	// A design added by a filter without a template falls back to the Centered Card.
	if ( ! init_plugin_suite_user_engine_template_exists( 'login-lock/' . $iue_lock['style'] ) ) {
		$iue_lock['style']  = 'card';
		$iue_lock['inline'] = true;
	}

	init_plugin_suite_user_engine_login_lock_context(
		array(
			'active'  => true,
			'style'   => $iue_lock['style'],
			'inline'  => (bool) $iue_lock['inline'],
			'preview' => (bool) $is_preview,
		)
	);

	add_action( 'wp_enqueue_scripts', 'init_plugin_suite_user_engine_login_lock_enqueue_assets', 20 );

	add_filter(
		'body_class',
		static function ( $classes ) use ( $iue_lock ) {
			$classes[] = 'iue-require-login';
			$classes[] = 'iue-login-lock';
			$classes[] = 'iue-login-lock--' . sanitize_html_class( $iue_lock['style'] );
			if ( $iue_lock['is_preview'] ) {
				$classes[] = 'iue-login-lock-preview';
			}
			return $classes;
		}
	);

	add_filter(
		'pre_get_document_title',
		static function () {
			return sprintf(
				/* translators: %s: Site title. */
				__( 'Log in – %s', 'init-user-engine' ),
				wp_strip_all_tags( (string) get_bloginfo( 'name' ) )
			);
		},
		99
	);

	// Optional (1.8.5): ask search engines not to index the page.
	if ( ! empty( $iue_lock['noindex'] ) && function_exists( 'wp_robots_no_robots' ) ) {
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
	}

	if ( $is_preview ) {
		add_filter( 'show_admin_bar', '__return_false' );
	}

	// Optional (1.8.5): send no-cache headers so browsers and caches do not keep the page.
	if ( ! empty( $iue_lock['nocache'] ) ) {
		nocache_headers();
	}

	/**
	 * Fires before the Login Lock Page is printed.
	 *
	 * @since 1.8.1
	 *
	 * @param array $iue_lock Page data.
	 */
	do_action( 'init_plugin_suite_user_engine_before_login_lock', $iue_lock );

	init_plugin_suite_user_engine_load_template( 'login-lock', array( 'iue_lock' => $iue_lock ) );
}

/**
 * Scripts and styles of the Login Lock Page.
 *
 * Classic keeps the files of earlier versions (require-login.css/js). Designs with
 * the form inside the page use login-lock.css. login-lock.js loads for all of them.
 *
 * @since 1.8.1
 *
 * @return void
 */
function init_plugin_suite_user_engine_login_lock_enqueue_assets() {
	$context = init_plugin_suite_user_engine_login_lock_context();

	if ( $context['inline'] ) {
		wp_enqueue_style(
			'init-user-engine-login-lock',
			INIT_PLUGIN_SUITE_IUE_ASSETS_URL . 'css/login-lock.css',
			array( 'init-user-engine-guest' ),
			INIT_PLUGIN_SUITE_IUE_VERSION
		);

		$iue_lock = init_plugin_suite_user_engine_get_login_lock_data( $context['style'], $context['preview'] );
		if ( '' !== $iue_lock['background'] ) {
			wp_add_inline_style(
				'init-user-engine-login-lock',
				'.iue-lock{--iue-lock-image:url("' . esc_url_raw( $iue_lock['background'] ) . '");}'
			);
		}
	} else {
		init_plugin_suite_user_engine_enqueue_require_login_assets();
	}

	wp_enqueue_script(
		'init-user-engine-login-lock',
		INIT_PLUGIN_SUITE_IUE_ASSETS_URL . 'js/login-lock.js',
		array( 'init-user-engine-guest' ),
		INIT_PLUGIN_SUITE_IUE_VERSION,
		true
	);

	wp_localize_script(
		'init-user-engine-login-lock',
		'InitUserEngineLoginLock',
		array(
			'inline'  => (bool) $context['inline'],
			'preview' => (bool) $context['preview'],
			'i18n'    => array(
				'preview_blocked' => __( 'Preview: forms are not sent.', 'init-user-engine' ),
			),
		)
	);
}

// -----------------------------------------------------------------------------
// Admin preview
// -----------------------------------------------------------------------------

/**
 * URL that previews the Login Lock Page.
 *
 * @since 1.8.1
 *
 * @param string $style Design slug.
 * @return string
 */
function init_plugin_suite_user_engine_login_lock_preview_url( $style = '' ) {
	$args = array( 'iue_lock_preview' => 1 );
	if ( '' !== $style ) {
		$args['iue_lock_style'] = sanitize_key( $style );
	}

	return wp_nonce_url( add_query_arg( $args, home_url( '/' ) ), 'iue_lock_preview', 'iue_lock_nonce' );
}

add_action( 'template_redirect', 'init_plugin_suite_user_engine_maybe_preview_login_lock', 5 );

/**
 * Show the Login Lock Page to an admin who opened a preview link from Settings.
 *
 * @since 1.8.1
 *
 * @return void
 */
function init_plugin_suite_user_engine_maybe_preview_login_lock() {
	if ( ! isset( $_GET['iue_lock_preview'], $_GET['iue_lock_nonce'] ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_GET['iue_lock_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'iue_lock_preview' ) ) {
		return;
	}

	$style = isset( $_GET['iue_lock_style'] ) ? sanitize_key( wp_unslash( $_GET['iue_lock_style'] ) ) : '';

	init_plugin_suite_user_engine_render_login_lock_page( true, $style );
	exit;
}

// -----------------------------------------------------------------------------
// Settings section
// -----------------------------------------------------------------------------

add_action( 'admin_enqueue_scripts', 'init_plugin_suite_user_engine_login_lock_admin_assets' );

/**
 * Media picker and design cards on the settings page.
 *
 * @since 1.8.1
 *
 * @param string $hook_suffix Current admin page.
 * @return void
 */
function init_plugin_suite_user_engine_login_lock_admin_assets( $hook_suffix ) {
	// The hook name of a submenu page contains the (translated) parent menu title,
	// so match the page slug only.
	if ( false === strpos( (string) $hook_suffix, 'init-user-engine-login-lock' ) ) {
		return;
	}

	wp_enqueue_media();

	wp_enqueue_style(
		'init-user-engine-login-lock-admin',
		INIT_PLUGIN_SUITE_IUE_ASSETS_URL . 'css/login-lock-admin.css',
		array(),
		INIT_PLUGIN_SUITE_IUE_VERSION
	);

	wp_enqueue_script(
		'init-user-engine-login-lock-admin',
		INIT_PLUGIN_SUITE_IUE_ASSETS_URL . 'js/login-lock-admin.js',
		array(),
		INIT_PLUGIN_SUITE_IUE_VERSION,
		true
	);
}

/**
 * Print an image URL field with a "Choose image" button.
 *
 * @since 1.8.1
 *
 * @param string $key   Setting key.
 * @param string $value Current value.
 * @param string $id    Input ID.
 * @return void
 */
function init_plugin_suite_user_engine_login_lock_image_field( $key, $value, $id ) {
	?>
	<div class="iue-lock-media">
		<input type="url" class="regular-text" id="<?php echo esc_attr( $id ); ?>"
			name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION . '[' . $key . ']' ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			placeholder="https://" />
		<button type="button" class="button iue-lock-media-pick"
			data-target="<?php echo esc_attr( $id ); ?>"
			data-title="<?php esc_attr_e( 'Choose an image', 'init-user-engine' ); ?>"
			data-button="<?php esc_attr_e( 'Use this image', 'init-user-engine' ); ?>">
			<?php esc_html_e( 'Choose image', 'init-user-engine' ); ?>
		</button>
		<button type="button" class="button-link iue-lock-media-clear" data-target="<?php echo esc_attr( $id ); ?>">
			<?php esc_html_e( 'Clear', 'init-user-engine' ); ?>
		</button>
	</div>
	<?php
}

/**
 * Settings screen: User Engine → Login Lock Page.
 *
 * Saves into the main plugin option. A hidden field tells the sanitize callback
 * to keep every setting that is not on this screen.
 *
 * @since 1.8.1
 *
 * @return void
 */
function init_plugin_suite_user_engine_render_login_lock_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$options = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
	$options = is_array( $options ) ? $options : array();
	?>
	<div class="wrap iue-lock-settings">
		<h1><?php esc_html_e( 'Login Lock Page', 'init-user-engine' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'What visitors see while Require Login to Access Site is on. Logo, title, tagline and notice are filled in automatically from your site; type your own text to replace them.', 'init-user-engine' ); ?>
		</p>

		<?php settings_errors(); ?>

		<form method="post" action="options.php">
			<?php settings_fields( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>
			<input type="hidden" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION . '[iue_settings_screen]' ); ?>" value="login_lock" />

			<table class="form-table" role="presentation">
				<?php init_plugin_suite_user_engine_render_login_lock_settings( $options ); ?>
			</table>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Settings rows of the Login Lock Page screen (inside the settings table).
 *
 * The first row turns Require Login on or off; the other rows are dimmed while it is off.
 *
 * @since 1.8.1
 *
 * @param array $options Saved settings.
 * @return void
 */
function init_plugin_suite_user_engine_render_login_lock_settings( $options ) {
	$options     = is_array( $options ) ? $options : array();
	$lock        = init_plugin_suite_user_engine_get_login_lock_settings();
	$styles      = init_plugin_suite_user_engine_login_lock_styles();
	$opt         = INIT_PLUGIN_SUITE_IUE_OPTION;
	$accent      = sanitize_hex_color( $options['theme_color'] ?? '#0073aa' );
	$accent      = $accent ? $accent : '#0073aa';
	$site_name   = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
	$site_desc   = wp_strip_all_tags( (string) get_bloginfo( 'description' ) );
	$auto_logo   = init_plugin_suite_user_engine_login_lock_auto_logo_url();
	$show_fields = array(
		'logo'    => __( 'Logo', 'init-user-engine' ),
		'title'   => __( 'Title', 'init-user-engine' ),
		'tagline' => __( 'Tagline', 'init-user-engine' ),
		'message' => __( 'Notice', 'init-user-engine' ),
		'footer'  => __( 'Copyright line', 'init-user-engine' ),
	);
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Require Login to Access Site', 'init-user-engine' ); ?></th>
		<td>
			<label>
				<input type="checkbox" id="iue-require-login"
					name="<?php echo esc_attr( $opt . '[require_login]' ); ?>"
					value="1"
					<?php checked( ! empty( $lock['require_login'] ) ); ?>
				/>
				<?php esc_html_e( 'Require users to log in before viewing any page on the site.', 'init-user-engine' ); ?>
			</label>
			<div class="iue-lock-note">
				<strong><?php esc_html_e( 'Note — the entire site becomes private.', 'init-user-engine' ); ?></strong>
				<small><?php esc_html_e( 'When enabled, this site is accessible to logged-in users only. Visitors who are not logged in will see the Login Lock Page (design options below) instead of any page content, until they sign in.', 'init-user-engine' ); ?></small>
				<small><?php esc_html_e( 'REST API, AJAX, cron, and feed requests are not affected and continue to work normally.', 'init-user-engine' ); ?></small>
			</div>
		</td>
	</tr>

	<tr class="iue-lock-row">
		<th scope="row"><?php esc_html_e( 'Design', 'init-user-engine' ); ?></th>
		<td>
			<fieldset>
				<legend class="screen-reader-text"><?php esc_html_e( 'Design', 'init-user-engine' ); ?></legend>
				<div class="iue-lock-styles" style="--iue-thumb-accent: <?php echo esc_attr( $accent ); ?>;">
					<?php foreach ( $styles as $iue_key => $iue_style ) : ?>
						<?php $iue_known = in_array( $iue_key, array( 'classic', 'card', 'split', 'glass', 'minimal' ), true ); ?>
						<div class="iue-lock-style">
							<label class="iue-lock-style-label">
								<input type="radio" class="iue-lock-style-input"
									name="<?php echo esc_attr( $opt . '[login_lock_style]' ); ?>"
									value="<?php echo esc_attr( $iue_key ); ?>"
									<?php checked( $lock['login_lock_style'], $iue_key ); ?> />
								<span class="iue-lock-thumb iue-lock-thumb--<?php echo esc_attr( $iue_known ? $iue_key : 'custom' ); ?>" aria-hidden="true">
									<span class="t-a"></span><span class="t-b"></span><span class="t-c"></span><span class="t-d"></span>
								</span>
								<span class="iue-lock-style-name"><?php echo esc_html( $iue_style['label'] ); ?></span>
								<?php if ( '' !== $iue_style['description'] ) : ?>
									<span class="iue-lock-style-desc"><?php echo esc_html( $iue_style['description'] ); ?></span>
								<?php endif; ?>
							</label>
							<a class="iue-lock-style-preview" target="_blank" rel="noopener"
								href="<?php echo esc_url( init_plugin_suite_user_engine_login_lock_preview_url( $iue_key ) ); ?>">
								<?php esc_html_e( 'Preview', 'init-user-engine' ); ?>
								<span class="screen-reader-text"><?php echo esc_html( $iue_style['label'] ); ?></span>
							</a>
						</div>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<p class="description"><?php esc_html_e( 'Preview opens in a new tab and shows the saved texts. Save your changes first to see them in the preview.', 'init-user-engine' ); ?></p>
		</td>
	</tr>

	<tr class="iue-lock-row">
		<th scope="row"><label for="iue-lock-scheme"><?php esc_html_e( 'Color Scheme', 'init-user-engine' ); ?></label></th>
		<td>
			<select id="iue-lock-scheme" name="<?php echo esc_attr( $opt . '[login_lock_scheme]' ); ?>">
				<option value="auto" <?php selected( $lock['login_lock_scheme'], 'auto' ); ?>><?php esc_html_e( 'Auto (follow the visitor’s device)', 'init-user-engine' ); ?></option>
				<option value="light" <?php selected( $lock['login_lock_scheme'], 'light' ); ?>><?php esc_html_e( 'Light', 'init-user-engine' ); ?></option>
				<option value="dark" <?php selected( $lock['login_lock_scheme'], 'dark' ); ?>><?php esc_html_e( 'Dark', 'init-user-engine' ); ?></option>
			</select>
			<p class="description"><?php esc_html_e( 'Accent colors come from the Theme Color in Settings. Classic Window keeps the colors of the login window.', 'init-user-engine' ); ?></p>
		</td>
	</tr>

	<tr class="iue-lock-row">
		<th scope="row"><?php esc_html_e( 'Show', 'init-user-engine' ); ?></th>
		<td>
			<fieldset class="iue-lock-show">
				<legend class="screen-reader-text"><?php esc_html_e( 'Show', 'init-user-engine' ); ?></legend>
				<?php foreach ( $show_fields as $iue_part => $iue_label ) : ?>
					<label>
						<input type="checkbox" value="1"
							name="<?php echo esc_attr( $opt . '[login_lock_show_' . $iue_part . ']' ); ?>"
							<?php checked( ! empty( $lock[ 'login_lock_show_' . $iue_part ] ) ); ?> />
						<?php echo esc_html( $iue_label ); ?>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<p class="description"><?php esc_html_e( 'Classic Window shows the notice only.', 'init-user-engine' ); ?></p>
		</td>
	</tr>

	<tr class="iue-lock-row">
		<th scope="row"><label for="iue-lock-logo"><?php esc_html_e( 'Logo', 'init-user-engine' ); ?></label></th>
		<td>
			<?php init_plugin_suite_user_engine_login_lock_image_field( 'login_lock_logo', $lock['login_lock_logo'], 'iue-lock-logo' ); ?>
			<p class="description">
				<?php esc_html_e( 'Leave empty for automatic: the Site Logo of your theme, then the Site Icon, then the first letter of the site title.', 'init-user-engine' ); ?>
				<?php if ( '' !== $auto_logo ) : ?>
					<br><?php esc_html_e( 'Automatic logo found:', 'init-user-engine' ); ?>
					<img class="iue-lock-auto-logo" src="<?php echo esc_url( $auto_logo ); ?>" alt="" />
				<?php endif; ?>
			</p>
		</td>
	</tr>

	<tr class="iue-lock-row">
		<th scope="row"><label for="iue-lock-title"><?php esc_html_e( 'Title', 'init-user-engine' ); ?></label></th>
		<td>
			<input type="text" class="regular-text" id="iue-lock-title"
				name="<?php echo esc_attr( $opt . '[login_lock_title]' ); ?>"
				value="<?php echo esc_attr( $lock['login_lock_title'] ); ?>"
				placeholder="<?php echo esc_attr( $site_name ); ?>" />
			<p class="description"><?php esc_html_e( 'Leave empty to use the site title.', 'init-user-engine' ); ?></p>
		</td>
	</tr>

	<tr class="iue-lock-row">
		<th scope="row"><label for="iue-lock-tagline"><?php esc_html_e( 'Tagline', 'init-user-engine' ); ?></label></th>
		<td>
			<input type="text" class="large-text" id="iue-lock-tagline"
				name="<?php echo esc_attr( $opt . '[login_lock_tagline]' ); ?>"
				value="<?php echo esc_attr( $lock['login_lock_tagline'] ); ?>"
				placeholder="<?php echo esc_attr( $site_desc ); ?>" />
			<p class="description"><?php esc_html_e( 'Leave empty to use the tagline from Settings → General.', 'init-user-engine' ); ?></p>
		</td>
	</tr>

	<tr class="iue-lock-row">
		<th scope="row"><label for="iue-lock-message"><?php esc_html_e( 'Notice', 'init-user-engine' ); ?></label></th>
		<td>
			<textarea class="large-text" rows="2" id="iue-lock-message"
				name="<?php echo esc_attr( $opt . '[login_lock_message]' ); ?>"
				placeholder="<?php echo esc_attr( init_plugin_suite_user_engine_login_lock_default_message() ); ?>"><?php echo esc_textarea( $lock['login_lock_message'] ); ?></textarea>
			<p class="description"><?php esc_html_e( 'Leave empty for the default text. Links, bold and italic are allowed, e.g. a link to your contact page.', 'init-user-engine' ); ?></p>
		</td>
	</tr>

	<tr class="iue-lock-row">
		<th scope="row"><label for="iue-lock-bg"><?php esc_html_e( 'Background Image', 'init-user-engine' ); ?></label></th>
		<td>
			<?php init_plugin_suite_user_engine_login_lock_image_field( 'login_lock_bg', $lock['login_lock_bg'], 'iue-lock-bg' ); ?>
			<p class="description"><?php esc_html_e( 'Used by Split Screen and Glass. Leave empty for a gradient made from the Theme Color.', 'init-user-engine' ); ?></p>
		</td>
	</tr>

	<tr class="iue-lock-row">
		<th scope="row"><?php esc_html_e( 'Search Engines', 'init-user-engine' ); ?></th>
		<td>
			<label>
				<input type="checkbox" value="1"
					name="<?php echo esc_attr( $opt . '[login_lock_noindex]' ); ?>"
					<?php checked( ! empty( $lock['login_lock_noindex'] ) ); ?> />
				<?php esc_html_e( 'Enable noindex', 'init-user-engine' ); ?>
			</label>
			<p class="description"><?php esc_html_e( 'Asks search engines not to index the Login Lock Page. Off by default, so the page can still be indexed.', 'init-user-engine' ); ?></p>
		</td>
	</tr>

	<tr class="iue-lock-row">
		<th scope="row"><?php esc_html_e( 'Browser Cache', 'init-user-engine' ); ?></th>
		<td>
			<label>
				<input type="checkbox" value="1"
					name="<?php echo esc_attr( $opt . '[login_lock_nocache]' ); ?>"
					<?php checked( ! empty( $lock['login_lock_nocache'] ) ); ?> />
				<?php esc_html_e( 'Enable nocache_headers', 'init-user-engine' ); ?>
			</label>
			<p class="description"><?php esc_html_e( 'Sends no-cache headers so browsers and caching layers do not keep the Login Lock Page. Off by default, so the page can still be cached.', 'init-user-engine' ); ?></p>
		</td>
	</tr>

	<tr class="iue-lock-row">
		<th scope="row"><?php esc_html_e( 'Customize in Your Theme', 'init-user-engine' ); ?></th>
		<td>
			<p class="description"><?php esc_html_e( 'Copy a file from the plugin’s templates folder into your theme to change it. The theme file is used instead of the plugin file:', 'init-user-engine' ); ?></p>
			<ul class="iue-lock-files">
				<li><code>your-theme/init-user-engine/login-lock.php</code> — <?php esc_html_e( 'the whole page', 'init-user-engine' ); ?></li>
				<li><code>your-theme/init-user-engine/login-lock/{design}.php</code> — <?php esc_html_e( 'one design (classic, card, split, glass, minimal)', 'init-user-engine' ); ?></li>
				<li><code>your-theme/init-user-engine/login-lock/form.php</code> — <?php esc_html_e( 'the form panel shared by the designs', 'init-user-engine' ); ?></li>
			</ul>
			<p class="description"><?php esc_html_e( 'Add your own design with the init_plugin_suite_user_engine_login_lock_styles filter, and change the texts with init_plugin_suite_user_engine_login_lock_data.', 'init-user-engine' ); ?></p>
		</td>
	</tr>
	<?php
}
