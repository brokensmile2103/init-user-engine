<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Add settings page to admin menu
add_action( 'admin_menu', function () {
	add_menu_page(
		__( 'Init User Engine', 'init-user-engine' ),
		__( 'User Engine', 'init-user-engine' ),
		'manage_options',
		INIT_PLUGIN_SUITE_IUE_SLUG,
		'init_plugin_suite_user_engine_render_settings_page',
		init_plugin_suite_user_engine_admin_icon_url( 'init-user-engine/init-user-engine' ),
		102
	);

	add_submenu_page(
		INIT_PLUGIN_SUITE_IUE_SLUG,
		__( 'Settings', 'init-user-engine' ),
		__( 'Settings', 'init-user-engine' ),
		'manage_options',
		INIT_PLUGIN_SUITE_IUE_SLUG,
		'init_plugin_suite_user_engine_render_settings_page'
	);

	// 1.8.1: Trang khóa đăng nhập (Require Login + mẫu thiết kế) — includes/login-lock.php.
	add_submenu_page(
		INIT_PLUGIN_SUITE_IUE_SLUG,
		__( 'Login Lock Page', 'init-user-engine' ),
		__( 'Login Lock Page', 'init-user-engine' ),
		'manage_options',
		'init-user-engine-login-lock',
		'init_plugin_suite_user_engine_render_login_lock_settings_page'
	);

	add_submenu_page(
		INIT_PLUGIN_SUITE_IUE_SLUG,
		__( 'Send Notification', 'init-user-engine' ),
		__( 'Send Notification', 'init-user-engine' ),
		'manage_options',
		'init-user-engine-send-notification',
		'init_plugin_suite_user_engine_render_send_notification_page'
	);

	require_once INIT_PLUGIN_SUITE_IUE_INCLUDES_PATH . 'tools/send-notification.php';

	add_submenu_page(
        INIT_PLUGIN_SUITE_IUE_SLUG,
        __('Inbox Statistics', 'init-user-engine'),
        __('Inbox Statistics', 'init-user-engine'),
        'manage_options',
        'init-user-engine-inbox-stats',
        'init_plugin_suite_user_engine_render_inbox_stats_page'
    );

    require_once INIT_PLUGIN_SUITE_IUE_INCLUDES_PATH . 'tools/inbox-statistics.php';

	add_submenu_page(
		INIT_PLUGIN_SUITE_IUE_SLUG,
		__( 'Top-up Coin/Cash', 'init-user-engine' ),
		__( 'Top-up Coin/Cash', 'init-user-engine' ),
		'manage_options',
		'init-user-engine-topup',
		'init_plugin_suite_user_engine_render_topup_page'
	);

	require_once INIT_PLUGIN_SUITE_IUE_INCLUDES_PATH . 'tools/topup.php';

	add_submenu_page(
	    INIT_PLUGIN_SUITE_IUE_SLUG,
	    __( 'Redeem Codes', 'init-user-engine' ),
	    __( 'Redeem Codes', 'init-user-engine' ),
	    'manage_options',
	    'init-user-engine-redeem-codes',
	    'init_plugin_suite_user_engine_render_redeem_codes_page'
	);

	require_once INIT_PLUGIN_SUITE_IUE_INCLUDES_PATH . 'tools/redeem-codes.php';

	add_submenu_page(
	    INIT_PLUGIN_SUITE_IUE_SLUG,
	    __( 'VIP Codes', 'init-user-engine' ),
	    __( 'VIP Codes', 'init-user-engine' ),
	    'manage_options',
	    'init-user-engine-vip-codes',
	    'init_plugin_suite_user_engine_render_vip_codes_page'
	);

	require_once INIT_PLUGIN_SUITE_IUE_INCLUDES_PATH . 'tools/vip-codes.php';
} );

// Register settings
add_action( 'admin_init', function () {
	register_setting(
		INIT_PLUGIN_SUITE_IUE_OPTION,
		INIT_PLUGIN_SUITE_IUE_OPTION,
		'init_plugin_suite_user_engine_sanitize_settings'
	);
} );

// Sanitize input
function init_plugin_suite_user_engine_sanitize_settings( $input ) {
	// 1.8.1: trang "Login Lock Page" dùng chung option này nhưng chỉ gửi các trường của nó
	// → giữ nguyên mọi cài đặt khác (xem includes/login-lock.php).
	if ( init_plugin_suite_user_engine_is_login_lock_screen_input( $input ) ) {
		return init_plugin_suite_user_engine_sanitize_login_lock_screen( $input );
	}

	$output = [];

	$output['theme_color'] 				 = sanitize_hex_color( $input['theme_color'] ?? '#0073aa' );

	$output['label_coin']           	 = sanitize_text_field( $input['label_coin'] ?? 'Coin' );
	$output['label_cash']           	 = sanitize_text_field( $input['label_cash'] ?? 'Cash' );

	$policy 							 = sanitize_text_field( $input['avatar_upload_policy'] ?? 'default' );
	$allowed_policies 					 = ['default', 'disable_all', 'vip_only'];
	$output['avatar_upload_policy'] 	 = in_array( $policy, $allowed_policies, true ) ? $policy : 'default';

	$output['avatar_vip_keep_original']  = ! empty( $input['avatar_vip_keep_original'] ) ? 1 : 0;

	$max_mb_raw 						 = $input['avatar_max_upload_mb'] ?? '';
	$max_mb_val	 						 = is_numeric( $max_mb_raw ) ? (float) $max_mb_raw : 0;
	$output['avatar_max_upload_mb'] 	 = max( 0, $max_mb_val );

	// 1.7.8: kích thước avatar (px). Rỗng/không hợp lệ = mặc định; sắp xếp lại để Nhỏ <= Vừa <= Lớn.
	$iue_avatar_sizes = array();
	foreach ( init_plugin_suite_user_engine_avatar_size_defaults() as $iue_slot => $iue_default ) {
		$iue_avatar_sizes[] = init_plugin_suite_user_engine_clamp_avatar_size( $input[ 'avatar_size_' . $iue_slot ] ?? '', $iue_default );
	}
	sort( $iue_avatar_sizes, SORT_NUMERIC );
	foreach ( array_keys( init_plugin_suite_user_engine_avatar_size_defaults() ) as $iue_index => $iue_slot ) {
		$output[ 'avatar_size_' . $iue_slot ] = $iue_avatar_sizes[ $iue_index ];
	}

	// 0 = không giới hạn; tối đa 3650 ngày (10 năm).
	$output['display_name_change_days']  = max( 0, min( 3650, (int) ( $input['display_name_change_days'] ?? 0 ) ) );

	// 1.7.6: giới hạn độ dài các trường trong Chỉnh sửa hồ sơ (1..trần cứng; rỗng/không hợp lệ = mặc định).
	foreach ( init_plugin_suite_user_engine_profile_limit_bounds() as $iue_field => $iue_bound ) {
		$iue_key            = 'profile_max_' . $iue_field;
		$output[ $iue_key ] = init_plugin_suite_user_engine_clamp_profile_limit( $input[ $iue_key ] ?? '', $iue_bound['default'], $iue_bound['cap'] );
	}


	$output['hide_admin_bar_subscriber'] = ! empty( $input['hide_admin_bar_subscriber'] ) ? 1 : 0;
	$output['block_wp_admin_subscriber'] = ! empty( $input['block_wp_admin_subscriber'] ) ? 1 : 0;
	$output['disable_gravatar'] 		 = ! empty( $input['disable_gravatar'] ) ? 1 : 0;
	$output['disable_captcha'] 			 = ! empty( $input['disable_captcha'] ) ? 1 : 0;
	$output['disable_registration'] 	 = ! empty( $input['disable_registration'] ) ? 1 : 0;
	$output['login_after_register'] 	 = ! empty( $input['login_after_register'] ) ? 1 : 0;
	$output['lostpass_modal']            = ! empty( $input['lostpass_modal'] ) ? 1 : 0;
	$output['lazy_dashboard']            = ! empty( $input['lazy_dashboard'] ) ? 1 : 0; // 1.8.2

	$output['turnstile_site_key']   	 = sanitize_text_field( $input['turnstile_site_key'] ?? '' );
	$output['turnstile_secret_key'] 	 = sanitize_text_field( $input['turnstile_secret_key'] ?? '' );

	$turnstile_theme 					 = $input['turnstile_theme'] ?? 'auto';
	$output['turnstile_theme'] 			 = in_array( $turnstile_theme, [ 'auto', 'light', 'dark' ], true ) ? $turnstile_theme : 'auto';

	// 1.8.6: Secret Question (replaces the math captcha, or comes on top of Turnstile).
	$output = array_merge( $output, init_plugin_suite_user_engine_sanitize_secret_question_settings( $input ) );

	$output['protect_wp_login_form']        = ! empty( $input['protect_wp_login_form'] ) ? 1 : 0;
	$output['protect_wp_register_form']     = ! empty( $input['protect_wp_register_form'] ) ? 1 : 0;
	$output['protect_wp_lostpassword_form'] = ! empty( $input['protect_wp_lostpassword_form'] ) ? 1 : 0;

	$output['checkin_coin']         	 = absint( $input['checkin_coin'] ?? 10 );
	$output['checkin_exp']          	 = absint( $input['checkin_exp'] ?? 50 );
	$output['checkin_cash']         	 = absint( $input['checkin_cash'] ?? 0 );

	$output['checkin_restore_days'] 	 = absint( $input['checkin_restore_days'] ?? 0 );
	$output['checkin_restore_cost'] 	 = absint( $input['checkin_restore_cost'] ?? 100 );

	$output['comment_exp']       		 = absint( $input['comment_exp'] ?? 10 );
	$output['comment_coin']      		 = absint( $input['comment_coin'] ?? 2 );
	$output['comment_daily_cap'] 		 = absint( $input['comment_daily_cap'] ?? 0 );

	$output['online_minutes']       	 = absint( $input['online_minutes'] ?? 10 );
	$output['online_coin']          	 = absint( $input['online_coin'] ?? 100 );
	$output['online_exp']           	 = absint( $input['online_exp'] ?? 50 );
	$output['online_cash']          	 = absint( $input['online_cash'] ?? 0 );

	// 1.8.0: Daily Tasks + Toast.
	$output['daily_tasks_enabled']       = ! empty( $input['daily_tasks_enabled'] ) ? 1 : 0;
	foreach ( array(
		'task_comment' => array( 'target' => 3, 'coin' => 10, 'exp' => 20, 'cash' => 0 ),
		'task_read'    => array( 'target' => 0, 'coin' => 10, 'exp' => 20, 'cash' => 0 ),
		'daily_bonus'  => array( 'coin' => 0, 'exp' => 0, 'cash' => 0 ),
	) as $iue_prefix => $iue_defaults ) {
		foreach ( $iue_defaults as $iue_field => $iue_default ) {
			$iue_value = absint( $input[ $iue_prefix . '_' . $iue_field ] ?? $iue_default );
			$output[ $iue_prefix . '_' . $iue_field ] = 'target' === $iue_field ? min( 1000, $iue_value ) : $iue_value;
		}
	}
	$iue_toast_pos             = (string) ( $input['toast_position'] ?? 'bottom-left' );
	$output['toast_position']  = array_key_exists( $iue_toast_pos, init_plugin_suite_user_engine_toast_positions() ) ? $iue_toast_pos : 'bottom-left';
	$output['toast_duration']  = max( 2, min( 30, absint( $input['toast_duration'] ?? 6 ) ) );

	$output['custom_register_url']  	 = esc_url_raw( $input['custom_register_url'] ?? '' );
	$output['custom_lostpass_url']  	 = esc_url_raw( $input['custom_lostpass_url'] ?? '' );

	for ( $i = 1; $i <= 6; $i++ ) {
		$key = 'vip_price_' . $i;

		$default_prices = [
			1 => 7000,
			2 => 30000,
			3 => 90000,
			4 => 180000,
			5 => 360000,
			6 => 999999,
		];

		$output[ $key ] = absint( $input[ $key ] ?? $default_prices[ $i ] );
	}

	$output['vip_bonus_coin'] 	= absint( $input['vip_bonus_coin'] ?? 0 );
	$output['vip_bonus_exp']  	= absint( $input['vip_bonus_exp'] ?? 0 );

	$output['ref_reward_coin']  = absint( $input['ref_reward_coin'] ?? 100 );
	$output['ref_reward_exp']   = absint( $input['ref_reward_exp'] ?? 50 );
	$output['ref_reward_cash']  = absint( $input['ref_reward_cash'] ?? 0 );
	$output['ref_new_coin']     = absint( $input['ref_new_coin'] ?? 50 );
	$output['ref_new_exp']      = absint( $input['ref_new_exp'] ?? 20 );
	$output['ref_new_cash']     = absint( $input['ref_new_cash'] ?? 0 );

	$rate_raw = $input['rate_coin_per_cash'] ?? 0;
	$rate_val = is_numeric( $rate_raw ) ? (float) $rate_raw : 0;
	$output['rate_coin_per_cash'] = max( 0, $rate_val );

	$vip_currency = sanitize_text_field( $input['vip_payment_currency'] ?? 'coin' );
	$output['vip_payment_currency'] = in_array( $vip_currency, [ 'coin', 'cash', 'both' ], true ) ? $vip_currency : 'coin';

	$output['vip_disable_stacking'] = ! empty( $input['vip_disable_stacking'] ) ? 1 : 0;
	$output['vip_disable_purchase'] = ! empty( $input['vip_disable_purchase'] ) ? 1 : 0;

	for ( $i = 1; $i <= 6; $i++ ) {
		$key = 'vip_cash_price_' . $i;
		$output[ $key ] = absint( $input[ $key ] ?? 0 );
	}

	$output['vip_bonus_cash'] = absint( $input['vip_bonus_cash'] ?? 0 );

	$rate_cash_raw = $input['rate_cash_per_coin'] ?? 0;
	$rate_cash_val = is_numeric( $rate_cash_raw ) ? (float) $rate_cash_raw : 0;
	$output['rate_cash_per_coin'] = max( 0, $rate_cash_val );

	// 1.7.4: tự động xóa tin đã đọc quá X ngày (0 = tắt, tối đa 3650 ngày) — xem includes/inbox.php.
	$output['inbox_auto_delete_days'] = max( 0, min( 3650, (int) ( $input['inbox_auto_delete_days'] ?? 0 ) ) );

	// 1.7.2: Buffer writes in object cache (xem includes/write-behind.php).
	$output['buffer_log_writes'] = ! empty( $input['buffer_log_writes'] ) ? 1 : 0;

	// 1.8.1: Require Login + Trang khóa đăng nhập nằm ở trang riêng → giữ nguyên giá trị đã lưu.
	$output = array_merge( $output, init_plugin_suite_user_engine_login_lock_values_for_main_screen( $input ) );

	return $output;
}

// Render settings page
function init_plugin_suite_user_engine_render_settings_page() {
	$options = get_option( INIT_PLUGIN_SUITE_IUE_OPTION );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Init User Engine Settings', 'init-user-engine' ); ?></h1>

		<?php settings_errors(); ?>

		<form method="post" action="options.php">
			<?php settings_fields( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'General', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Theme Color', 'init-user-engine' ); ?></th>
					<td>
						<input type="text" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[theme_color]"
							value="<?php echo esc_attr( $options['theme_color'] ?? '#0073aa' ); ?>" class="regular-text" />
						<p class="description"><?php esc_html_e( 'Used as the main highlight color in user modals.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Coin Label', 'init-user-engine' ); ?></th>
					<td>
						<input type="text" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[label_coin]"
							value="<?php echo esc_attr( $options['label_coin'] ?? 'Coin' ); ?>" class="regular-text" />
						<p class="description"><?php esc_html_e( 'Singular label used to represent the virtual currency (e.g., Xu, Coin).', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Cash Label', 'init-user-engine' ); ?></th>
					<td>
						<input type="text" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[label_cash]"
							value="<?php echo esc_attr( $options['label_cash'] ?? 'Cash' ); ?>" class="regular-text" />
						<p class="description"><?php esc_html_e( 'Label for premium currency or real-money equivalent (e.g., Cash, Kim cương).', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Exchange Rate: Cash → Coin', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" step="0.0001"
							name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[rate_coin_per_cash]"
							value="<?php echo esc_attr( $options['rate_coin_per_cash'] ?? 0 ); ?>" />
						<p class="description">
							<?php esc_html_e( 'Coin received for 1 Cash. Set to 0 to disable conversion.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Exchange Rate: Coin → Cash', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" step="0.0001"
							name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[rate_cash_per_coin]"
							value="<?php echo esc_attr( $options['rate_cash_per_coin'] ?? 0 ); ?>" />
						<p class="description">
							<?php esc_html_e( 'Cash received for 1 Coin. Set to 0 to disable conversion.', 'init-user-engine' ); ?>
						</p>

						<p class="description" role="alert" style="margin-top:8px;">
							<span style="display:inline-block; padding:8px 10px; border-radius:6px; background:#fff3f3; border:1px solid #f5c2c2;">
								<strong style="color:#c00; font-weight:700;">
									<?php esc_html_e( 'DANGER — Exchange Misconfiguration Risk', 'init-user-engine' ); ?>
								</strong>
								<br>
								<small style="color:#7a0000; display:block; margin-top:2px;">
									<?php esc_html_e( 'If both exchange directions are enabled simultaneously, users may exploit rate differences to generate infinite Coin/Cash.', 'init-user-engine' ); ?>
								</small>
								<small style="color:#7a0000; display:block; margin-top:2px;">
									<?php esc_html_e( 'VIP bonus percentages are excluded from exchange transactions. However, enabling both directions simultaneously may still allow users to exploit rate differences.', 'init-user-engine' ); ?>
								</small>
								<small style="color:#7a0000; display:block; margin-top:2px;">
									<?php esc_html_e( 'Recommendation: enable only one direction, or ensure the product of both rates is strictly less than 1.', 'init-user-engine' ); ?>
								</small>
							</span>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Hide Admin Bar (Subscriber)', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[hide_admin_bar_subscriber]"
								value="1"
								<?php checked( $options['hide_admin_bar_subscriber'] ?? 1, 1 ); ?>
							/>
							<?php esc_html_e( 'Hide admin bar on frontend for users with Subscriber role.', 'init-user-engine' ); ?>
						</label>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Block wp-admin (Subscriber)', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[block_wp_admin_subscriber]"
								value="1"
								<?php checked( $options['block_wp_admin_subscriber'] ?? 0, 1 ); ?>
							/>
							<?php esc_html_e( 'Send users with Subscriber role to the homepage when they open wp-admin.', 'init-user-engine' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Applies to users who cannot edit posts. AJAX, REST API and admin-post.php requests keep working, so front-end features are not affected. Members edit their profile from the front-end dashboard instead.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Disable Captcha', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[disable_captcha]"
								value="1"
								<?php checked( $options['disable_captcha'] ?? 0, 1 ); ?>
							/>
							<?php esc_html_e( 'Turn off captcha validation during registration.', 'init-user-engine' ); ?>
						</label>
						<p class="description" role="alert" style="margin-top:8px;">
							<span style="display:inline-block; padding:8px 10px; border-radius:6px; background:#fff3f3; border:1px solid #f5c2c2;">
								<strong style="color:#c00; font-weight:700;">
									<?php esc_html_e( 'DANGER — Captcha will be COMPLETELY DISABLED.', 'init-user-engine' ); ?>
								</strong>
								<br>
								<small style="color:#7a0000; display:block; margin-top:2px;">
									<?php esc_html_e( 'This removes all captcha protections including Cloudflare Turnstile. FOR TESTING ONLY — NEVER enable on production sites.', 'init-user-engine' ); ?>
								</small>
							</span>
						</p>
						<p class="description" style="margin-top:6px;">
							<?php esc_html_e( 'Use only if you fully trust your traffic or have strong external protection services (e.g., Cloudflare WAF or Rate Limit).', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Disable New Registrations', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[disable_registration]"
								value="1"
								<?php checked( $options['disable_registration'] ?? 0, 1 ); ?>
							/>
							<?php esc_html_e( 'Temporarily close all new user registrations.', 'init-user-engine' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'When enabled, the Init User Engine will stop accepting new sign-ups through its system. This does not affect other plugins or WordPress default registration.', 'init-user-engine' ); ?><br>
							<?php esc_html_e( 'Perfect for maintenance periods or when you want to keep the community invite-only.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Login After Register', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[login_after_register]"
								value="1"
								<?php checked( $options['login_after_register'] ?? 0, 1 ); ?>
							/>
							<?php esc_html_e( 'Automatically log new users in right after they successfully register.', 'init-user-engine' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'When enabled, users skip the login step entirely and land on the site already signed in after creating their account.', 'init-user-engine' ); ?><br>
							<?php esc_html_e( 'Disabled by default, so registration and login remain two separate, explicit steps.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Lost Password in Modal', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[lostpass_modal]"
								value="1"
								<?php checked( $options['lostpass_modal'] ?? 1, 1 ); ?>
							/>
							<?php esc_html_e( 'Show the "Forgot password?" form right inside the login modal.', 'init-user-engine' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Uses the native WordPress password reset flow, so your site must be able to send emails. Disable it if your site has not set up email sending yet — the link will then go to the default wp-login.php page.', 'init-user-engine' ); ?><br>
							<?php esc_html_e( 'If a Custom Lost Password URL is set below, that URL always takes priority.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Lazy Mini Dashboard', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[lazy_dashboard]"
								value="1"
								<?php checked( $options['lazy_dashboard'] ?? 1, 1 ); ?>
							/>
							<?php esc_html_e( 'Load the mini dashboard only when a member opens it.', 'init-user-engine' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Pages print only the avatar, so they are lighter and faster to build. The dashboard is fetched when the member clicks, hovers or focuses the avatar, and uses your theme\'s dashboard template if it has one. The online reward countdown keeps running without opening it.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'Display Name', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><label for="iue-display-name-change-days"><?php esc_html_e( 'Display Name Change Limit (days)', 'init-user-engine' ); ?></label></th>
					<td>
						<input type="number" min="0" max="3650" step="1" class="small-text"
							id="iue-display-name-change-days"
							name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[display_name_change_days]"
							value="<?php echo esc_attr( $options['display_name_change_days'] ?? 0 ); ?>" />
						<?php esc_html_e( 'days', 'init-user-engine' ); ?>
						<p class="description">
							<?php esc_html_e( 'Members can change their display name only once in this many days (for example 7, like TikTok). Set to 0 to allow unlimited changes.', 'init-user-engine' ); ?><br>
							<?php esc_html_e( 'Applies everywhere a member can change their own display name: the Edit Profile modal, the WordPress profile page (wp-admin/profile.php), the REST API and WooCommerce Account details.', 'init-user-engine' ); ?><br>
							<?php esc_html_e( 'Administrators (users who can edit other users) are not limited, and can still change any member’s display name from Users → Edit user without starting the member’s waiting period.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th colspan="2">
						<h2><?php esc_html_e( 'Profile Field Limits', 'init-user-engine' ); ?></h2>
						<p class="description" style="margin-top:4px;">
							<?php esc_html_e( 'Maximum number of characters members can enter in the Edit Profile modal. When a field is too long, nothing is saved and the member sees which field to shorten.', 'init-user-engine' ); ?>
						</p>
					</th>
				</tr>

				<?php
				$iue_profile_limits = init_plugin_suite_user_engine_get_profile_field_limits();
				$iue_profile_bounds = init_plugin_suite_user_engine_profile_limit_bounds();
				$iue_profile_rows   = array(
					'display_name' => __( 'Display Name', 'init-user-engine' ),
					'bio'          => __( 'Bio', 'init-user-engine' ),
					'discord'      => __( 'Discord', 'init-user-engine' ),
					'url'          => __( 'Links (Facebook, Twitter, Website)', 'init-user-engine' ),
				);

				foreach ( $iue_profile_rows as $iue_field => $iue_label ) :
					$iue_input_id = 'iue-profile-max-' . str_replace( '_', '-', $iue_field );
					?>
					<tr>
						<th scope="row"><label for="<?php echo esc_attr( $iue_input_id ); ?>"><?php echo esc_html( $iue_label ); ?></label></th>
						<td>
							<input type="number" min="1" max="<?php echo esc_attr( $iue_profile_bounds[ $iue_field ]['cap'] ); ?>" step="1" class="small-text"
								id="<?php echo esc_attr( $iue_input_id ); ?>"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[profile_max_<?php echo esc_attr( $iue_field ); ?>]"
								value="<?php echo esc_attr( $iue_profile_limits[ $iue_field ] ); ?>" />
							<?php esc_html_e( 'characters', 'init-user-engine' ); ?>
							<p class="description">
								<?php
								printf(
									/* translators: 1: Default number of characters. 2: Highest allowed number of characters. */
									esc_html__( 'Default: %1$s. Allowed: 1 to %2$s.', 'init-user-engine' ),
									esc_html( number_format_i18n( $iue_profile_bounds[ $iue_field ]['default'] ) ),
									esc_html( number_format_i18n( $iue_profile_bounds[ $iue_field ]['cap'] ) )
								);
								?>
							</p>
						</td>
					</tr>
				<?php endforeach; ?>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'Avatar', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Avatar Upload Policy', 'init-user-engine' ); ?></th>
					<td>
						<?php $current = $options['avatar_upload_policy'] ?? 'default'; ?>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Avatar Upload Policy', 'init-user-engine' ); ?></legend>
							<label>
								<input type="radio"
									name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[avatar_upload_policy]"
									value="default" <?php checked( $current, 'default' ); ?> />
								<?php esc_html_e( 'Default (do not disable)', 'init-user-engine' ); ?>
							</label><br>
							<label>
								<input type="radio"
									name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[avatar_upload_policy]"
									value="disable_all" <?php checked( $current, 'disable_all' ); ?> />
								<?php esc_html_e( 'Disable avatar upload (everyone)', 'init-user-engine' ); ?>
							</label><br>
							<label>
								<input type="radio"
									name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[avatar_upload_policy]"
									value="vip_only" <?php checked( $current, 'vip_only' ); ?> />
								<?php esc_html_e( 'Allow only VIPs to upload avatar', 'init-user-engine' ); ?>
							</label>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Control site-wide avatar upload permission.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Keep Original Avatar (GIF) for VIPs', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[avatar_vip_keep_original]"
								value="1"
								<?php checked( $options['avatar_vip_keep_original'] ?? 0, 1 ); ?>
							/>
							<?php esc_html_e( 'Allow VIP users to keep the original uploaded GIF avatar (no cropping).', 'init-user-engine' ); ?>
						</label>

						<p class="description">
							<?php esc_html_e( 'Only applies to GIF files. Other image formats (PNG/JPG/WebP) will still be cropped and resized.', 'init-user-engine' ); ?>
						</p>

						<p class="description" style="color:#d63638;font-weight:600;">
							<?php esc_html_e( 'Warning: GIF avatars can be large and may affect performance. Enable only if you understand the risks.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Avatar Sizes (px)', 'init-user-engine' ); ?></th>
					<td>
						<?php
						$iue_size_bounds = init_plugin_suite_user_engine_avatar_size_bounds();
						$iue_size_labels = array(
							'small'  => __( 'Small', 'init-user-engine' ),
							'medium' => __( 'Medium', 'init-user-engine' ),
							'large'  => __( 'Large', 'init-user-engine' ),
						);
						?>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Avatar Sizes (px)', 'init-user-engine' ); ?></legend>
							<?php foreach ( init_plugin_suite_user_engine_avatar_size_defaults() as $iue_slot => $iue_default ) : ?>
								<?php $iue_size_id = 'iue-avatar-size-' . $iue_slot; ?>
								<label for="<?php echo esc_attr( $iue_size_id ); ?>" style="display:inline-block;margin-right:14px;">
									<?php echo esc_html( $iue_size_labels[ $iue_slot ] ); ?>
									<input type="number" class="small-text" id="<?php echo esc_attr( $iue_size_id ); ?>"
										min="<?php echo esc_attr( $iue_size_bounds['min'] ); ?>"
										max="<?php echo esc_attr( $iue_size_bounds['max'] ); ?>"
										step="1"
										name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[avatar_size_<?php echo esc_attr( $iue_slot ); ?>]"
										value="<?php echo esc_attr( init_plugin_suite_user_engine_clamp_avatar_size( $options[ 'avatar_size_' . $iue_slot ] ?? '', $iue_default ) ); ?>" />
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php
							printf(
								/* translators: 1: Lowest size in pixels. 2: Highest size in pixels. */
								esc_html__( 'Each new avatar is cropped to a square and saved in these 3 sizes. Default: 50, 80, 150. Allowed: %1$s to %2$s px.', 'init-user-engine' ),
								esc_html( number_format_i18n( $iue_size_bounds['min'] ) ),
								esc_html( number_format_i18n( $iue_size_bounds['max'] ) )
							);
							?>
						</p>
						<p class="description">
							<?php esc_html_e( 'Only new uploads use the new sizes: the original image is not kept, so existing avatars cannot be cut again. Each avatar is shown with the closest size that is not smaller than needed.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Max Avatar Upload Size (MB)', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" step="0.1"
							name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[avatar_max_upload_mb]"
							value="<?php echo esc_attr( $options['avatar_max_upload_mb'] ?? 10 ); ?>" />
						<p class="description">
							<?php esc_html_e( 'Limit for avatar file size in megabytes. Set to 0 to disable the limit.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Disable Gravatar Completely', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[disable_gravatar]"
								value="1"
								<?php checked( $options['disable_gravatar'] ?? 0, 1 ); ?>
							/>
							<?php esc_html_e( 'Disable all Gravatar calls and use a local default SVG instead.', 'init-user-engine' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Improves performance by preventing external requests to gravatar.com.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th colspan="2">
						<h2><?php esc_html_e( 'Cloudflare Turnstile', 'init-user-engine' ); ?></h2>
						<p class="description" style="margin-top:4px;">
							<?php esc_html_e( 'When both keys are provided, Cloudflare Turnstile will automatically replace the default captcha system on the registration form.', 'init-user-engine' ); ?>
						</p>
					</th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Site Key', 'init-user-engine' ); ?></th>
					<td>
						<input type="text" class="regular-text" id="iue-turnstile-site-key"
							name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[turnstile_site_key]"
							value="<?php echo esc_attr( $options['turnstile_site_key'] ?? '' ); ?>"
							autocomplete="off" />
						<p class="description">
							<?php esc_html_e( 'Public site key from your Cloudflare Turnstile dashboard. Required to render the widget on the frontend.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Secret Key', 'init-user-engine' ); ?></th>
					<td>
						<input type="password" class="regular-text" id="iue-turnstile-secret-key"
							name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[turnstile_secret_key]"
							value="<?php echo esc_attr( $options['turnstile_secret_key'] ?? '' ); ?>"
							autocomplete="new-password" />
						<p class="description">
							<?php esc_html_e( 'Private secret key used for server-side verification of Turnstile responses.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Test API', 'init-user-engine' ); ?></th>
					<td>
						<?php
						$turnstile_site_key_val   = $options['turnstile_site_key'] ?? '';
						$turnstile_secret_key_val = $options['turnstile_secret_key'] ?? '';
						$turnstile_test_btn_ready = ( '' !== trim( $turnstile_site_key_val ) ) && ( '' !== trim( $turnstile_secret_key_val ) );
						?>
						<button type="button" class="button" id="iue-turnstile-test-btn"
							<?php disabled( $turnstile_test_btn_ready, false ); ?>
							title="<?php echo esc_attr__( 'Please enter both Site Key and Secret Key before testing.', 'init-user-engine' ); ?>"
							data-label-default="<?php echo esc_attr__( 'Test API', 'init-user-engine' ); ?>"
							data-label-testing="<?php echo esc_attr__( 'Testing…', 'init-user-engine' ); ?>"
							data-msg-missing-keys="<?php echo esc_attr__( 'Please enter both Site Key and Secret Key before testing.', 'init-user-engine' ); ?>"
							data-msg-request-failed="<?php echo esc_attr__( 'Request failed. Please try again.', 'init-user-engine' ); ?>">
							<?php esc_html_e( 'Test API', 'init-user-engine' ); ?>
						</button>
						<span id="iue-turnstile-test-result" class="iue-turnstile-test-result"></span>
						<p class="description">
							<?php esc_html_e( 'Sends a request to Cloudflare to verify the Secret Key above, using the values currently in these fields (no need to save first). This only confirms the Secret Key — the Site Key is confirmed once the widget actually renders in the browser.', 'init-user-engine' ); ?>
							<?php esc_html_e( 'The button is enabled once both fields above have a value.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Theme', 'init-user-engine' ); ?></th>
					<td>
						<select name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[turnstile_theme]">
							<?php
							$current_theme = $options['turnstile_theme'] ?? 'auto';
							$themes = [
								'auto'  => __( 'Auto (match system/OS preference)', 'init-user-engine' ),
								'light' => __( 'Light mode', 'init-user-engine' ),
								'dark'  => __( 'Dark mode', 'init-user-engine' ),
							];
							foreach ( $themes as $val => $label ) {
								printf(
									'<option value="%1$s"%2$s>%3$s</option>',
									esc_attr( $val ),
									selected( $current_theme, $val, false ),
									esc_html( $label )
								);
							}
							?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Choose the visual style of the captcha widget (auto, light, or dark).', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<?php
				// 1.8.6: Secret Question.
				$iue_sq_parsed = init_plugin_suite_user_engine_parse_secret_questions( $options['secret_question_list'] ?? '' );
				$iue_sq_valid  = count( $iue_sq_parsed['questions'] );
				$iue_sq_mode   = 'rotate' === ( $options['secret_question_mode'] ?? 'all' ) ? 'rotate' : 'all';
				?>
				<tr>
					<th colspan="2">
						<h2><?php esc_html_e( 'Secret Question', 'init-user-engine' ); ?></h2>
						<p class="description" style="margin-top:4px;">
							<?php esc_html_e( 'Ask visitors your own question(s) on the registration form. It replaces the built-in math captcha; when Cloudflare Turnstile is set up, Turnstile stays and the question is added. The Disable Captcha switch does not turn it off.', 'init-user-engine' ); ?>
						</p>
					</th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Secret Question', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[secret_question_enabled]"
								value="1"
								<?php checked( $options['secret_question_enabled'] ?? 0, 1 ); ?>
							/>
							<?php esc_html_e( 'Ask a secret question when someone registers.', 'init-user-engine' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Needs at least one valid question below. Without one, the registration form keeps working as before.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><label for="iue-secret-question-mode"><?php esc_html_e( 'Answer Mode', 'init-user-engine' ); ?></label></th>
					<td>
						<select id="iue-secret-question-mode" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[secret_question_mode]">
							<option value="all" <?php selected( $iue_sq_mode, 'all' ); ?>><?php esc_html_e( 'All questions – the visitor answers every question', 'init-user-engine' ); ?></option>
							<option value="rotate" <?php selected( $iue_sq_mode, 'rotate' ); ?>><?php esc_html_e( 'Rotate – one random question, the visitor answers only that one', 'init-user-engine' ); ?></option>
						</select>
					</td>
				</tr>

				<tr>
					<th scope="row"><label for="iue-secret-question-list"><?php esc_html_e( 'Questions', 'init-user-engine' ); ?></label></th>
					<td>
						<textarea class="large-text code" rows="6" id="iue-secret-question-list"
							name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[secret_question_list]"
							placeholder="<?php echo esc_attr( "What is the name of this site? | Init HTML | InitHTML\nWhat color is the sky on a clear day? | blue" ); ?>"><?php echo esc_textarea( $options['secret_question_list'] ?? '' ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'One question per line, written as:', 'init-user-engine' ); ?>
							<code>Question | answer</code>
							<?php esc_html_e( 'Add more accepted answers after more | signs. Capital letters, extra spaces and accents are ignored.', 'init-user-engine' ); ?>
						</p>
						<p class="description">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %d: Number of valid questions. */
									_n( '%d valid question found.', '%d valid questions found.', $iue_sq_valid, 'init-user-engine' ),
									$iue_sq_valid
								)
							);
							?>
							<?php if ( ! empty( $iue_sq_parsed['ignored'] ) ) : ?>
								<strong style="color:#b32d2e;">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: Comma-separated line numbers. */
											__( 'Ignored lines (missing question or answer, or repeated question): %s', 'init-user-engine' ),
											implode( ', ', $iue_sq_parsed['ignored'] )
										)
									);
									?>
								</strong>
							<?php endif; ?>
						</p>
					</td>
				</tr>

				<tr>
					<th colspan="2">
						<h2><?php esc_html_e( 'Protect Default WordPress Forms', 'init-user-engine' ); ?></h2>
						<p class="description" style="margin-top:4px;">
							<?php esc_html_e( 'Extend the Cloudflare Turnstile widget configured above to the native WordPress login, registration, and lost password forms (e.g. wp-login.php). Requires both Site Key and Secret Key to be set, and Disable Captcha to be off.', 'init-user-engine' ); ?>
						</p>
					</th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Login Form', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[protect_wp_login_form]"
								value="1"
								<?php checked( $options['protect_wp_login_form'] ?? 0, 1 ); ?>
							/>
							<?php esc_html_e( 'Protect the default WordPress login form (wp-login.php and the login modal).', 'init-user-engine' ); ?>
						</label>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Registration Form', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[protect_wp_register_form]"
								value="1"
								<?php checked( $options['protect_wp_register_form'] ?? 0, 1 ); ?>
							/>
							<?php esc_html_e( "Protect WordPress's native registration form (wp-login.php?action=register).", 'init-user-engine' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Only relevant if "Anyone can register" is enabled under Settings → General. Separate from this plugin\'s own registration form and endpoint.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Lost Password Form', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[protect_wp_lostpassword_form]"
								value="1"
								<?php checked( $options['protect_wp_lostpassword_form'] ?? 0, 1 ); ?>
							/>
							<?php esc_html_e( 'Protect the "Lost your password?" form.', 'init-user-engine' ); ?>
						</label>
					</td>
				</tr>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'Custom Links', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Custom Register URL', 'init-user-engine' ); ?></th>
					<td>
						<input type="url" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[custom_register_url]"
							value="<?php echo esc_attr( $options['custom_register_url'] ?? '' ); ?>" class="regular-text" />
						<p class="description"><?php esc_html_e( 'Redirect here when user clicks "Register". Leave blank to use default wp-login.php?action=register.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Custom Lost Password URL', 'init-user-engine' ); ?></th>
					<td>
						<input type="url" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[custom_lostpass_url]"
							value="<?php echo esc_attr( $options['custom_lostpass_url'] ?? '' ); ?>" class="regular-text" />
						<p class="description"><?php esc_html_e( 'Redirect here when user clicks "Lost password". Takes priority over the Lost Password in Modal option. Leave blank to use the modal form (or the default wp-login.php?action=lostpassword when that option is off).', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'Check-in Reward', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Coin Reward', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[checkin_coin]"
							value="<?php echo esc_attr( $options['checkin_coin'] ?? 10 ); ?>" />
						<p class="description"><?php esc_html_e( 'Coin awarded each time the user checks in daily.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'EXP Reward', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[checkin_exp]"
							value="<?php echo esc_attr( $options['checkin_exp'] ?? 50 ); ?>" />
						<p class="description"><?php esc_html_e( 'EXP gained from daily check-in.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Cash Reward', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[checkin_cash]"
							value="<?php echo esc_attr( $options['checkin_cash'] ?? 0 ); ?>" />
						<p class="description"><?php esc_html_e( 'Cash rewarded upon check-in (rarely used, mostly 0).', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'Streak Recovery', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Missed Days Allowed', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" step="1" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[checkin_restore_days]"
							value="<?php echo esc_attr( $options['checkin_restore_days'] ?? 0 ); ?>" />
						<p class="description"><?php esc_html_e( 'How many missed check-in days a member can cover to keep their streak. 0 = disabled (any missed day resets the streak).', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Coin Cost per Missed Day', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" step="1" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[checkin_restore_cost]"
							value="<?php echo esc_attr( $options['checkin_restore_cost'] ?? 100 ); ?>" />
						<p class="description"><?php esc_html_e( 'Coin deducted for each missed day when a member keeps their streak. 0 = free.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'Comment Reward', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'EXP per Comment', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0"
							name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[comment_exp]"
							value="<?php echo esc_attr( $options['comment_exp'] ?? 10 ); ?>" />
						<p class="description"><?php esc_html_e( 'EXP awarded for each valid comment.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Coin per Comment', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0"
							name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[comment_coin]"
							value="<?php echo esc_attr( $options['comment_coin'] ?? 2 ); ?>" />
						<p class="description"><?php esc_html_e( 'Coin awarded for each valid comment.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Daily Comment Cap', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0"
							name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[comment_daily_cap]"
							value="<?php echo esc_attr( $options['comment_daily_cap'] ?? 0 ); ?>" />
						<p class="description"><?php esc_html_e( 'Maximum number of comments per day eligible for rewards. 0 = unlimited. System uses daily check-in as reset anchor.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'Online Reward', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Minutes Required', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[online_minutes]"
							value="<?php echo esc_attr( $options['online_minutes'] ?? 10 ); ?>" />
						<p class="description"><?php esc_html_e( 'Minimum minutes user must stay online to receive reward.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Coin Reward', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[online_coin]"
							value="<?php echo esc_attr( $options['online_coin'] ?? 100 ); ?>" />
						<p class="description"><?php esc_html_e( 'Coin rewarded when online duration is met.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'EXP Reward', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[online_exp]"
							value="<?php echo esc_attr( $options['online_exp'] ?? 50 ); ?>" />
						<p class="description"><?php esc_html_e( 'EXP rewarded after being online for required time.', 'init-user-engine' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Cash Reward', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[online_cash]"
							value="<?php echo esc_attr( $options['online_cash'] ?? 0 ); ?>" />
						<p class="description"><?php esc_html_e( 'Cash rewarded for being active online.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'Daily Tasks', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Claimable Tasks', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox" id="iue-daily-tasks-enabled"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[daily_tasks_enabled]"
								value="1"
								<?php checked( $options['daily_tasks_enabled'] ?? 0, 1 ); ?>
							/>
							<?php esc_html_e( 'Add tasks with a progress bar and a reward members claim from the Daily Tasks window.', 'init-user-engine' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Progress resets every day (site time zone). Check-in and Online Reward stay in the list as automatic tasks. Themes and plugins can add their own tasks with the init_plugin_suite_user_engine_daily_task_definitions filter.', 'init-user-engine' ); ?></p>
					</td>
				</tr>
<?php
$iue_dt_groups = array(
	'task_comment' => array(
		'label'    => __( 'Comment Task', 'init-user-engine' ),
		'target'   => __( 'Comments needed per day. 0 = off.', 'init-user-engine' ),
		'defaults' => array( 'target' => 3, 'coin' => 10, 'exp' => 20, 'cash' => 0 ),
	),
	'task_read'    => array(
		'label'    => __( 'Read Task', 'init-user-engine' ),
		'target'   => __( 'Different posts to open per day. 0 = off.', 'init-user-engine' ),
		'defaults' => array( 'target' => 0, 'coin' => 10, 'exp' => 20, 'cash' => 0 ),
	),
	'daily_bonus'  => array(
		'label'    => __( 'All-done Bonus', 'init-user-engine' ),
		'target'   => '',
		'defaults' => array( 'coin' => 0, 'exp' => 0, 'cash' => 0 ),
	),
);
foreach ( $iue_dt_groups as $iue_dt_prefix => $iue_dt_group ) :
	?>
				<tr class="iue-daily-task-row">
					<th scope="row"><?php echo esc_html( $iue_dt_group['label'] ); ?></th>
					<td>
						<div class="iue-inline-fields">
							<?php if ( '' !== $iue_dt_group['target'] ) : ?>
							<label>
								<span><?php esc_html_e( 'Goal', 'init-user-engine' ); ?></span>
								<input type="number" min="0" step="1" class="small-text"
									name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION . '[' . $iue_dt_prefix . '_target]' ); ?>"
									value="<?php echo esc_attr( $options[ $iue_dt_prefix . '_target' ] ?? $iue_dt_group['defaults']['target'] ); ?>" />
							</label>
							<?php endif; ?>
							<?php
							foreach ( array(
								'coin' => init_plugin_suite_user_engine_get_coin_label(),
								'exp'  => __( 'EXP', 'init-user-engine' ),
								'cash' => init_plugin_suite_user_engine_get_cash_label(),
							) as $iue_dt_type => $iue_dt_label ) :
								?>
							<label>
								<span><?php echo esc_html( $iue_dt_label ); ?></span>
								<input type="number" min="0" step="1" class="small-text"
									name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION . '[' . $iue_dt_prefix . '_' . $iue_dt_type . ']' ); ?>"
									value="<?php echo esc_attr( $options[ $iue_dt_prefix . '_' . $iue_dt_type ] ?? $iue_dt_group['defaults'][ $iue_dt_type ] ); ?>" />
							</label>
							<?php endforeach; ?>
						</div>
						<p class="description">
							<?php
							if ( 'daily_bonus' === $iue_dt_prefix ) {
								esc_html_e( 'Paid once a member has checked in, claimed the online reward and claimed every other task today. All 0 = off.', 'init-user-engine' );
							} else {
								echo esc_html( $iue_dt_group['target'] );
								if ( 'task_comment' === $iue_dt_prefix ) {
									echo ' ' . esc_html__( 'Paid on top of the Comment Reward above.', 'init-user-engine' );
								} else {
									echo ' ' . esc_html__( 'Counts posts of the "post" type (filter: init_plugin_suite_user_engine_daily_task_read_post_types).', 'init-user-engine' );
								}
							}
							?>
						</p>
					</td>
				</tr>
<?php endforeach; ?>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'Toast Notifications', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Position', 'init-user-engine' ); ?></th>
					<td>
						<select name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[toast_position]">
							<?php
							foreach ( init_plugin_suite_user_engine_toast_positions() as $iue_pos => $iue_pos_label ) {
								printf(
									'<option value="%1$s" %2$s>%3$s</option>',
									esc_attr( $iue_pos ),
									selected( $options['toast_position'] ?? 'bottom-left', $iue_pos, false ),
									esc_html( $iue_pos_label )
								);
							}
							?>
						</select>
						<p class="description"><?php esc_html_e( 'Where short messages (rewards, errors, copied links…) appear. Left and right are swapped on right-to-left languages. On phones they span the screen width.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Duration', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="2" max="30" step="1" class="small-text"
							name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[toast_duration]"
							value="<?php echo esc_attr( $options['toast_duration'] ?? 6 ); ?>" />
						<?php esc_html_e( 'seconds', 'init-user-engine' ); ?>
						<p class="description"><?php esc_html_e( 'How long a message stays. The timer pauses while the pointer is over it.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'VIP', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'VIP Payment Currency', 'init-user-engine' ); ?></th>
					<td>
						<?php
						$current_currency = $options['vip_payment_currency'] ?? 'coin';
						$currencies       = [
							'coin' => __( 'Coin', 'init-user-engine' ),
							'cash' => __( 'Cash', 'init-user-engine' ),
							'both' => __( 'Both (allow user to choose)', 'init-user-engine' ),
						];
						?>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'VIP Payment Currency', 'init-user-engine' ); ?></legend>
							<?php foreach ( $currencies as $val => $label ) : ?>
								<label>
									<input type="radio"
										name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[vip_payment_currency]"
										value="<?php echo esc_attr( $val ); ?>"
										<?php checked( $current_currency, $val ); ?> />
									<?php echo esc_html( $label ); ?>
								</label><br>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Select which currency users can use to purchase VIP packages.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Disable VIP Stacking', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[vip_disable_stacking]"
								value="1"
								<?php checked( ! empty( $options['vip_disable_stacking'] ) ); ?> />
							<?php esc_html_e( 'Prevent users from purchasing/activating VIP again while their current VIP is still active.', 'init-user-engine' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'When enabled, a user must wait until their current VIP expires before they can buy or redeem another VIP package/code. When disabled (default), new VIP time is added on top of the remaining time.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Disable VIP Purchase', 'init-user-engine' ); ?></th>
					<td>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[vip_disable_purchase]"
								value="1"
								<?php checked( ! empty( $options['vip_disable_purchase'] ) ); ?> />
							<?php esc_html_e( 'Completely turn off VIP purchasing/activation for all users.', 'init-user-engine' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'When enabled, the VIP purchase UI is hidden and the purchase/redeem endpoints are blocked. Existing active VIP members are not affected.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'VIP Pricing (by Coin)', 'init-user-engine' ); ?></h2></th>
				</tr>

				<?php
				$vip_labels = [
					1 => '7 days',
					2 => '30 days',
					3 => '90 days',
					4 => '180 days',
					5 => '360 days',
					6 => 'Lifetime',
				];

				$default_prices = [
					1 => 7000,
					2 => 30000,
					3 => 90000,
					4 => 180000,
					5 => 360000,
					6 => 999999,
				];

				foreach ( $vip_labels as $i => $label ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<td>
							<?php
							$field_name = sprintf( '%s[vip_price_%d]', INIT_PLUGIN_SUITE_IUE_OPTION, $i );
							$price_value = $options[ 'vip_price_' . $i ] ?? $default_prices[ $i ];
							?>
							<input type="number" min="0" name="<?php echo esc_attr( $field_name ); ?>"
							       value="<?php echo esc_attr( $price_value ); ?>" />
							<p class="description"><?php esc_html_e( 'Set to 0 to disable this VIP package.', 'init-user-engine' ); ?></p>
						</td>
					</tr>
				<?php endforeach; ?>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'VIP Pricing (by Cash)', 'init-user-engine' ); ?></h2></th>
				</tr>

				<?php
				$vip_cash_labels = [
					1 => '7 days',
					2 => '30 days',
					3 => '90 days',
					4 => '180 days',
					5 => '360 days',
					6 => 'Lifetime',
				];

				$default_cash_prices = [
					1 => 0,
					2 => 0,
					3 => 0,
					4 => 0,
					5 => 0,
					6 => 0,
				];

				foreach ( $vip_cash_labels as $i => $label ) :
					$field_name  = sprintf( '%s[vip_cash_price_%d]', INIT_PLUGIN_SUITE_IUE_OPTION, $i );
					$price_value = $options[ 'vip_cash_price_' . $i ] ?? $default_cash_prices[ $i ];
					?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<td>
							<input type="number" min="0" name="<?php echo esc_attr( $field_name ); ?>"
								value="<?php echo esc_attr( $price_value ); ?>" />
							<p class="description">
								<?php esc_html_e( 'Set to 0 to disable this VIP package for Cash.', 'init-user-engine' ); ?>
							</p>
						</td>
					</tr>
					<?php
				endforeach;
				?>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'VIP Bonus', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Bonus Coin (%)', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[vip_bonus_coin]"
						       value="<?php echo esc_attr( $options['vip_bonus_coin'] ?? 0 ); ?>" />
						<p class="description"><?php esc_html_e( 'Extra Coin gained when VIP, in percent.', 'init-user-engine' ); ?></p>
						<p class="description"><?php esc_html_e( 'This bonus does not apply to Cash/Coin exchange.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Bonus Cash (%)', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0"
							name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[vip_bonus_cash]"
							value="<?php echo esc_attr( $options['vip_bonus_cash'] ?? 0 ); ?>" />
						<p class="description">
							<?php esc_html_e( 'Extra Cash gained when VIP, in percent.', 'init-user-engine' ); ?>
						</p>
						<p class="description">
							<?php esc_html_e( 'This bonus does not apply to Cash/Coin exchange.', 'init-user-engine' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Bonus EXP (%)', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[vip_bonus_exp]"
						       value="<?php echo esc_attr( $options['vip_bonus_exp'] ?? 0 ); ?>" />
						<p class="description"><?php esc_html_e( 'Extra EXP gained when VIP, in percent.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th colspan="2"><h2><?php esc_html_e( 'Referral Reward', 'init-user-engine' ); ?></h2></th>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Coin for Referrer', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[ref_reward_coin]" value="<?php echo esc_attr( $options['ref_reward_coin'] ?? 100 ); ?>" />
						<p class="description"><?php esc_html_e( 'Coin reward given to the person who shared their referral link.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'EXP for Referrer', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[ref_reward_exp]" value="<?php echo esc_attr( $options['ref_reward_exp'] ?? 50 ); ?>" />
						<p class="description"><?php esc_html_e( 'EXP granted to referrer when someone registers through their link.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Cash for Referrer', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[ref_reward_cash]" value="<?php echo esc_attr( $options['ref_reward_cash'] ?? 0 ); ?>" />
						<p class="description"><?php esc_html_e( 'Cash awarded to the referrer.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Coin for New User', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[ref_new_coin]" value="<?php echo esc_attr( $options['ref_new_coin'] ?? 50 ); ?>" />
						<p class="description"><?php esc_html_e( 'Coin bonus for new user who signs up via referral.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'EXP for New User', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[ref_new_exp]" value="<?php echo esc_attr( $options['ref_new_exp'] ?? 20 ); ?>" />
						<p class="description"><?php esc_html_e( 'EXP bonus for the new referred user.', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Cash for New User', 'init-user-engine' ); ?></th>
					<td>
						<input type="number" min="0" name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[ref_new_cash]" value="<?php echo esc_attr( $options['ref_new_cash'] ?? 0 ); ?>" />
						<p class="description"><?php esc_html_e( 'Cash given to new user (rarely used).', 'init-user-engine' ); ?></p>
					</td>
				</tr>

				<?php init_plugin_suite_user_engine_render_inbox_cleanup_settings( (array) $options ); ?>

				<?php init_plugin_suite_user_engine_render_write_behind_settings( (array) $options ); ?>
			</table>

			<?php submit_button(); ?>
		</form>

		<?php init_plugin_suite_user_engine_render_write_behind_flush_form(); ?>
	</div>
	<?php
}

/**
 * Mục "Inbox" trên trang Cài đặt: tự động xóa tin đã đọc (1.7.4).
 *
 * @since 1.7.4
 * @param array $options Cài đặt hiện tại.
 * @return void
 */
function init_plugin_suite_user_engine_render_inbox_cleanup_settings( $options ) {
	$days  = absint( $options['inbox_auto_delete_days'] ?? 0 );
	$last  = get_option( 'iue_inbox_autodelete_last' );
	$state = get_option( 'iue_inbox_autodelete_state' );
	?>
	<tr id="iue-inbox-cleanup">
		<th colspan="2"><h2><?php esc_html_e( 'Inbox', 'init-user-engine' ); ?></h2></th>
	</tr>
	<tr>
		<th scope="row"><label for="iue-inbox-auto-delete-days"><?php esc_html_e( 'Delete Read Messages After (days)', 'init-user-engine' ); ?></label></th>
		<td>
			<input type="number" min="0" max="3650" step="1" id="iue-inbox-auto-delete-days"
				name="<?php echo esc_attr( INIT_PLUGIN_SUITE_IUE_OPTION ); ?>[inbox_auto_delete_days]"
				value="<?php echo esc_attr( $days ); ?>" />
			<p class="description"><?php esc_html_e( 'Automatically delete messages that have been read and were received more than this many days ago. 0 = never delete.', 'init-user-engine' ); ?></p>
			<p class="description"><?php esc_html_e( 'Unread messages, pinned messages and messages carrying a redeem code or VIP code assigned to the member are always kept. Runs once a day in the background, in small batches.', 'init-user-engine' ); ?></p>
			<?php if ( $days > 0 && is_array( $state ) && ! empty( $state['max_id'] ) ) : ?>
				<p class="description">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: number of messages deleted so far */
							__( 'Cleanup in progress: %s messages deleted so far.', 'init-user-engine' ),
							number_format_i18n( (int) ( $state['deleted'] ?? 0 ) )
						)
					);
					?>
				</p>
			<?php elseif ( is_array( $last ) && ! empty( $last['time'] ) ) : ?>
				<p class="description">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: human-readable time difference, e.g. "2 hours", 2: number of messages deleted */
							__( 'Last cleanup: %1$s ago, %2$s messages deleted.', 'init-user-engine' ),
							human_time_diff( (int) $last['time'], time() ),
							number_format_i18n( (int) ( $last['deleted'] ?? 0 ) )
						)
					);
					?>
				</p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}
