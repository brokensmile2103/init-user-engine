<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Register REST API routes for check-in, reward, and transaction log
add_action( 'rest_api_init', 'init_plugin_suite_user_engine_register_rest_routes' );

function init_plugin_suite_user_engine_register_rest_routes() {
    $namespace = INIT_PLUGIN_SUITE_IUE_NAMESPACE;

    // POST /register – Đăng ký người dùng mới
    register_rest_route( $namespace, '/register', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_register_user',
        'permission_callback' => '__return_true',
    ]);

    // GET /captcha – Tạo captcha đơn giản
    register_rest_route( $namespace, '/captcha', [
        'methods'             => 'GET',
        'callback'            => 'init_plugin_suite_user_engine_api_get_captcha',
        'permission_callback' => '__return_true',
    ]);

    // POST /checkin – Điểm danh hằng ngày
    register_rest_route( $namespace, '/checkin', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_checkin',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ] );

	// GET /balance – Số dư Coin/Cash hiện tại (đồng bộ số dư trực tiếp).
	register_rest_route(
		$namespace,
		'/balance',
		array(
			'methods'             => 'GET',
			'callback'            => 'init_plugin_suite_user_engine_api_get_balance',
			'permission_callback' => 'is_user_logged_in',
		)
	);

    // POST /claim-reward – Nhận thưởng sau khi online 10 phút
    register_rest_route( $namespace, '/claim-reward', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_claim_reward',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ] );

    // GET /transactions – Lấy lịch sử giao dịch
    register_rest_route( $namespace, '/transactions', [
        'methods'             => 'GET',
        'callback'            => 'init_plugin_suite_user_engine_api_get_transactions',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ]);

    // GET /daily-tasks – Lấy nhiệm vụ hàng ngày
    register_rest_route( $namespace, '/daily-tasks', [
        'methods'             => 'GET',
        'callback'            => 'init_plugin_suite_user_engine_api_get_daily_tasks',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ]);

    // GET /exp-log – Lấy log EXP riêng
    register_rest_route( $namespace, '/exp-log', [
        'methods'             => 'GET',
        'callback'            => 'init_plugin_suite_user_engine_api_get_exp_log',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ] );

    // GET /inbox – Lấy danh sách inbox
    register_rest_route( $namespace, '/inbox', [
        'methods'             => 'GET',
        'callback'            => 'init_plugin_suite_user_engine_api_get_inbox',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ] );

    // POST /inbox/mark-read
    register_rest_route( $namespace, '/inbox/mark-read', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_mark_inbox_read',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ]);

    // POST /inbox/mark-all-read
    register_rest_route( $namespace, '/inbox/mark-all-read', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_mark_inbox_all_read',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ]);

    // POST /inbox/delete – Xoá 1 tin nhắn
    register_rest_route( $namespace, '/inbox/delete', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_delete_inbox_item',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ] );

    // POST /inbox/delete-all – Xoá toàn bộ hộp thư
    register_rest_route( $namespace, '/inbox/delete-all', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_delete_inbox_all',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ] );

    // POST /vip/purchase – Mua gói VIP
    register_rest_route( $namespace, '/vip/purchase', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_purchase_vip',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ] );

    // GET /referral-log – Lấy lịch sử giới thiệu
    register_rest_route( $namespace, '/referral-log', [
        'methods'             => 'GET',
        'callback'            => 'init_plugin_suite_user_engine_api_get_referral_log',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ] );

    // POST /avatar – Upload avatar mới
    register_rest_route( $namespace, '/avatar', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_upload_avatar',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ]);

    // POST /avatar/remove – Xóa custom avatar để dùng mặc định
    register_rest_route( $namespace, '/avatar/remove', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_remove_avatar',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ]);

    // POST /profile/update – Cập nhật thông tin hồ sơ người dùng
    register_rest_route( $namespace, '/profile/update', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_update_profile',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ]);

    // GET /profile/me – Lấy thông tin hồ sơ người dùng hiện tại
    register_rest_route( $namespace, '/profile/me', [
        'methods'             => 'GET',
        'callback'            => 'init_plugin_suite_user_engine_api_get_profile',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ]);

    // POST /exchange – Convert Cash to Coin
    register_rest_route( $namespace, '/exchange', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_exchange_cash_to_coin',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ] );

    // POST /exchange-reverse – Convert Coin to Cash
    register_rest_route( $namespace, '/exchange-reverse', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_exchange_coin_to_cash',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ] );

    // POST /redeem-code – Áp dụng mã redeem
    register_rest_route( $namespace, '/redeem-code', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_redeem_code',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ] );

    // POST /redeem-vip-code – Áp dụng mã VIP code
    register_rest_route( $namespace, '/redeem-vip-code', [
        'methods'             => 'POST',
        'callback'            => 'init_plugin_suite_user_engine_api_redeem_vip_code',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ] );
}

// Enhanced Captcha với better validation
function init_plugin_suite_user_engine_api_get_captcha() {
    $session_id = wp_generate_password(16, false, false);
    $timestamp  = time();

    // 0: ký hiệu + - × ; 1: chữ plus/minus/times ; 2: ngân hàng kiến thức số cơ bản ; 3: biến thể ngữ cảnh (mẹo)
    $mode = wp_rand(0, 3);

    // ===== MODE 0: Biểu thức ký hiệu =====
    if ( $mode === 0 ) {
        $ops = ['+', '-', '×'];
        $op  = $ops[array_rand($ops)];
        $a   = wp_rand(2, 19);
        $b   = wp_rand(1, 9);

        if ( $op === '-' && $b > $a ) {
            list($a, $b) = [$b, $a];
        }

        if ( $op === '+' )       { $answer = $a + $b; }
        elseif ( $op === '-' )  { $answer = $a - $b; }
        else                    { $answer = $a * $b; }

        // translators: %1$d and %3$d are numbers; %2$s is the operator (+, −, ×).
        $question = sprintf( __('%1$d %2$s %3$d = ?', 'init-user-engine'), $a, $op, $b );

    // ===== MODE 1: Biểu thức chữ =====
    } elseif ( $mode === 1 ) {
        $ops = ['plus', 'minus', 'times'];
        $op  = $ops[array_rand($ops)];
        $a   = wp_rand(2, 19);
        $b   = wp_rand(1, 9);

        if ( $op === 'minus' && $b > $a ) {
            list($a, $b) = [$b, $a];
        }

        if ( $op === 'plus' ) {
            $answer  = $a + $b;
            // translators: %1$d and %2$d are numbers.
            $question = sprintf( __('What is %1$d plus %2$d?', 'init-user-engine'), $a, $b );
        } elseif ( $op === 'minus' ) {
            $answer  = $a - $b;
            // translators: %1$d and %2$d are numbers.
            $question = sprintf( __('What is %1$d minus %2$d?', 'init-user-engine'), $a, $b );
        } else {
            $answer  = $a * $b;
            // translators: %1$d and %2$d are numbers.
            $question = sprintf( __('What is %1$d times %2$d?', 'init-user-engine'), $a, $b );
        }

    // ===== MODE 2: Ngân hàng kiến thức số cơ bản (mở rộng) =====
    } elseif ( $mode === 2 ) {
        $questions = [
            ['question' => __('How many days in a week?', 'init-user-engine'),                             'answer' => 7],
            ['question' => __('How many months in a year?', 'init-user-engine'),                           'answer' => 12],
            ['question' => __('How many minutes in an hour?', 'init-user-engine'),                         'answer' => 60],
            ['question' => __('How many hours in a day?', 'init-user-engine'),                             'answer' => 24],
            ['question' => __('How many days in February (non-leap year)?', 'init-user-engine'),           'answer' => 28],
            ['question' => __('How many sides does a square have?', 'init-user-engine'),                   'answer' => 4],
            ['question' => __('How many sides does a triangle have?', 'init-user-engine'),                 'answer' => 3],
            ['question' => __('How many legs does a spider have?', 'init-user-engine'),                    'answer' => 8],
            ['question' => __('How many letters are in the English alphabet?', 'init-user-engine'),        'answer' => 26],
            ['question' => __('What is 10 divided by 2?', 'init-user-engine'),                             'answer' => 5],
            ['question' => __('What is 100 divided by 25?', 'init-user-engine'),                           'answer' => 4],
            ['question' => __('What is 2 cubed?', 'init-user-engine'),                                     'answer' => 8],
            ['question' => __('What is 3 squared?', 'init-user-engine'),                                   'answer' => 9],
            ['question' => __('What is 5 times 6?', 'init-user-engine'),                                   'answer' => 30],
            ['question' => __('What is 9 minus 4?', 'init-user-engine'),                                   'answer' => 5],
            ['question' => __('What is 7 plus 8?', 'init-user-engine'),                                    'answer' => 15],
            ['question' => __('How many quarters make a whole (1.00)?', 'init-user-engine'),               'answer' => 4],
            ['question' => __('How many seasons are in a year?', 'init-user-engine'),                      'answer' => 4],
            ['question' => __('How many wheels does a bicycle have?', 'init-user-engine'),                 'answer' => 2],
            ['question' => __('How many fingers do humans normally have in total?', 'init-user-engine'),   'answer' => 10],
            ['question' => __('How many days are in a fortnight?', 'init-user-engine'),                    'answer' => 14],
            ['question' => __('How many decades are in a century?', 'init-user-engine'),                   'answer' => 10],
            ['question' => __('How many zeros are in one thousand?', 'init-user-engine'),                  'answer' => 3],
            ['question' => __('How many centimeters are in a meter?', 'init-user-engine'),                 'answer' => 100],
            ['question' => __('How many millimeters are in a centimeter?', 'init-user-engine'),            'answer' => 10],
            ['question' => __('How many days are in June?', 'init-user-engine'),                           'answer' => 30],
            ['question' => __('How many days are in July?', 'init-user-engine'),                           'answer' => 31],
            ['question' => __('How many even numbers are there between 1 and 5?', 'init-user-engine'),     'answer' => 2],  // 2,4
            ['question' => __('How many vowels are in the word "code"?', 'init-user-engine'),              'answer' => 2],  // o,e
            ['question' => __('How many corners does a rectangle have?', 'init-user-engine'),              'answer' => 4],
            ['question' => __('How many feet are in a yard?', 'init-user-engine'),                         'answer' => 3],
            ['question' => __('How many halves are in a whole?', 'init-user-engine'),                      'answer' => 2],
            ['question' => __('How many thirds are in a whole?', 'init-user-engine'),                      'answer' => 3],
            ['question' => __('How many letters are in the word "seven"?', 'init-user-engine'),            'answer' => 5],
            ['question' => __('How many minutes are in 2 hours?', 'init-user-engine'),                     'answer' => 120],
            ['question' => __('How many days are in 3 weeks?', 'init-user-engine'),                        'answer' => 21],
            ['question' => __('How many months are in 2 years?', 'init-user-engine'),                      'answer' => 24],
            ['question' => __('How many quarters are in a year?', 'init-user-engine'),                     'answer' => 4],
            ['question' => __('How many digits are there in a PIN like "1234"?', 'init-user-engine'),      'answer' => 4],
            ['question' => __('How many letters are in the word "ten"?', 'init-user-engine'),              'answer' => 3],
        ];

        /**
         * Cho phép mở rộng ngân hàng câu hỏi qua hook.
         * Dev có thể add thêm phần tử ['question' => '...', 'answer' => (int)].
         */
        $questions = apply_filters( 'init_plugin_suite_user_engine_captcha_bank', $questions );

        $selected = $questions[array_rand($questions)];
        $question = $selected['question'];
        $answer   = (int) $selected['answer'];

    // ===== MODE 3: Biến thể ngữ cảnh (tránh hardcode/phishing mẫu) =====
    } else {
        // Tạo một vài mẫu hỏi đổi câu chữ nhưng vẫn trả lời số
        $templates = [
            // translators: %d is a number.
            function() { $x = wp_rand(2,9); return [ sprintf( __('Give the next even number after %d.', 'init-user-engine'), $x ), ($x % 2 === 0) ? $x+2 : $x+1 ]; },

            // (no placeholders) kept as sprintf for consistency; translators note not required.
            function() { $x = wp_rand(3,9); return [ sprintf( __('How many letters are there in the word "cat"? (hint: c-a-t)', 'init-user-engine') ), 3 ]; },

            // translators: %1$d and %2$d are numbers (counts of apples).
            function() { $a = wp_rand(2,7); $b = wp_rand(2,7); return [ sprintf( __('Add %1$d apples and %2$d apples.', 'init-user-engine'), $a, $b ), $a+$b ]; },

            // (no placeholders) kept as sprintf for consistency; translators note not required.
            function() { $x = wp_rand(2,5); return [ sprintf( __('How many sides does a regular pentagon have?', 'init-user-engine') ), 5 ]; },

            // translators: %s is a repeated numeric string like "1111".
            function() { $x = wp_rand(2,6); return [ sprintf( __('Count the digits in "%s".', 'init-user-engine'), str_repeat('1', $x) ), $x ]; },

            // translators: %d is a number to be doubled.
            function() { $a = wp_rand(2,9); return [ sprintf( __('Double %d is?', 'init-user-engine'), $a ), 2*$a ]; },

            // translators: %d is the resulting number after halving.
            function() { $a = wp_rand(2,9); return [ sprintf( __('Half of %d is?', 'init-user-engine'), 2*$a ), $a ]; },
        ];

        $maker    = $templates[array_rand($templates)];
        list($question, $answer) = $maker();
        $answer = (int) $answer;
    }

    // ===== Token hóa + chống tái sử dụng =====
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
    $ip         = function_exists('init_plugin_suite_user_engine_get_real_ip') ? init_plugin_suite_user_engine_get_real_ip() : '';

    // Gắn UA+IP hash nhẹ để giảm lạm dụng token cross-client
    $key_data    = $session_id . '|' . $timestamp . '|' . substr( md5( $user_agent . $ip ), 0, 8 );
    $captcha_key = 'iue_captcha_' . hash('sha256', $key_data);

    $captcha_data = [
        'answer'    => (int) $answer,
        'session'   => $session_id,
        'timestamp' => $timestamp,
        'ip'        => $ip,
        'attempts'  => 0,
    ];

    set_transient( $captcha_key, $captcha_data, 15 * MINUTE_IN_SECONDS );

    return [
        'question' => $question,
        'token'    => base64_encode( $key_data ),
        'expires'  => $timestamp + ( 15 * MINUTE_IN_SECONDS ),
    ];
}

// Enhanced register function
function init_plugin_suite_user_engine_api_register_user( WP_REST_Request $request ) {
    // ---- CHECK GLOBAL REGISTRATION SETTING ----
    $settings = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, [] );

    if ( ! empty( $settings['disable_registration'] ) ) {
        return new WP_Error(
            'registration_disabled',
            __( 'New registrations are currently disabled.', 'init-user-engine' ),
            [ 'status' => 403 ]
        );
    }

    $data     = $request->get_json_params();
    $username = sanitize_user( $data['username'] ?? '' );
    $email    = sanitize_email( $data['email'] ?? '' );
    $password = $data['password'] ?? '';

    $honeypot = sanitize_text_field( $data['iue_hp'] ?? '' );
    if ( ! empty( $honeypot ) ) {
        return new WP_Error( 'bot_detected', __( 'Bot submission detected.', 'init-user-engine' ), [ 'status' => 403 ] );
    }

    // Check setting disable_captcha
    $disable_captcha = ! empty( $settings['disable_captcha'] );

    // 1.8.6: when a Secret Question is set up it replaces the math captcha (Turnstile, if on, stays).
    $secret_question_active = function_exists( 'init_plugin_suite_user_engine_secret_question_active' ) && init_plugin_suite_user_engine_secret_question_active();

    // ---- CAPTCHA / TURNSTILE ----
    if ( ! $disable_captcha ) {
        $has_turnstile = ! empty( $settings['turnstile_site_key'] ) && ! empty( $settings['turnstile_secret_key'] );

        if ( $has_turnstile ) {
            // Ưu tiên JSON payload
            $turnstile_token = sanitize_text_field( $data['turnstile_token'] ?? '' );
            if ( $turnstile_token === '' ) {
                $turnstile_token = sanitize_text_field( $data['cf_turnstile_response'] ?? '' );
            }

            // Hỗ trợ form submit (application/x-www-form-urlencoded hoặc multipart) qua REST
            if ( $turnstile_token === '' ) {
                $maybe_token = $request->get_param( 'cf-turnstile-response' );
                if ( is_string( $maybe_token ) ) {
                    $turnstile_token = sanitize_text_field( wp_unslash( $maybe_token ) );
                }
            }

            $ip         = function_exists( 'init_plugin_suite_user_engine_get_real_ip' ) ? init_plugin_suite_user_engine_get_real_ip() : '';
            $verify_res = init_plugin_suite_user_engine_verify_turnstile( $turnstile_token, $ip );
            if ( is_wp_error( $verify_res ) ) {
                return $verify_res;
            }
        } elseif ( ! $secret_question_active ) {
            // Fallback: captcha cũ
            $captcha_token  = sanitize_text_field( $data['captcha_token'] ?? '' );
            $captcha_answer = intval( $data['captcha_answer'] ?? 0 );

            $captcha_result = init_plugin_suite_user_engine_validate_captcha( $captcha_token, $captcha_answer );
            if ( is_wp_error( $captcha_result ) ) {
             return $captcha_result;
            }
        }
    }

    // ---- Secret Question (1.8.6) ----
    // Checked after Turnstile, so Turnstile gates every guess. "Disable Captcha" does not switch it off.
    if ( $secret_question_active ) {
        $secret_token   = $data['secret_token'] ?? $request->get_param( 'secret_token' );
        $secret_answers = $data['secret_answers'] ?? $request->get_param( 'secret_answers' );

        $secret_result = init_plugin_suite_user_engine_verify_secret_question( $secret_token, $secret_answers );
        if ( is_wp_error( $secret_result ) ) {
            return $secret_result;
        }
    }

    // ---- Privacy Policy consent (1.8.4) ----
    if ( function_exists( 'init_plugin_suite_user_engine_register_privacy_policy' ) && init_plugin_suite_user_engine_register_privacy_policy() ) {
        $consent = $data['privacy_consent'] ?? $request->get_param( 'privacy_consent' );
        if ( ! rest_sanitize_boolean( $consent ) ) {
            return new WP_Error( 'privacy_required', __( 'Please agree to the Privacy Policy to register.', 'init-user-engine' ), [ 'status' => 400 ] );
        }
    }

    // ---- Rate limiting per IP ----
    $ip       = function_exists( 'init_plugin_suite_user_engine_get_real_ip' ) ? init_plugin_suite_user_engine_get_real_ip() : '';
    $rate_key = 'iue_register_rate_' . hash( 'sha256', $ip ?: 'unknown' );
    $attempts = get_transient( $rate_key ) ?: 0;

    if ( $attempts >= 5 ) {
        return new WP_Error( 'rate_limit', __( 'Too many registration attempts. Please try again later.', 'init-user-engine' ), [ 'status' => 429 ] );
    }

    // ---- Validate dữ liệu ----
    if ( strlen( $username ) < 3 ) {
        return new WP_Error( 'invalid_username', __( 'Username must be at least 3 characters.', 'init-user-engine' ), [ 'status' => 400 ] );
    }

    if ( ! preg_match( '/^[a-zA-Z0-9_]+$/', $username ) ) {
        return new WP_Error( 'invalid_username_chars', __( 'Username can only contain letters, numbers and underscores.', 'init-user-engine' ), [ 'status' => 400 ] );
    }

    if ( ! is_email( $email ) ) {
        return new WP_Error( 'invalid_email', __( 'Please enter a valid email address.', 'init-user-engine' ), [ 'status' => 400 ] );
    }

    if ( username_exists( $username ) ) {
        return new WP_Error( 'username_taken', __( 'Username already exists.', 'init-user-engine' ), [ 'status' => 400 ] );
    }

    if ( email_exists( $email ) ) {
        return new WP_Error( 'email_taken', __( 'Email already registered.', 'init-user-engine' ), [ 'status' => 400 ] );
    }

    if ( strlen( $password ) < 6 ) {
        return new WP_Error( 'weak_password', __( 'Password must be at least 6 characters.', 'init-user-engine' ), [ 'status' => 400 ] );
    }

    if ( ! preg_match( '/^(?=.*[a-zA-Z])(?=.*\d)/', $password ) ) {
        return new WP_Error( 'weak_password', __( 'Password must contain both letters and numbers.', 'init-user-engine' ), [ 'status' => 400 ] );
    }

    $errors = apply_filters( 'init_plugin_suite_user_engine_validate_register_fields', [], [
        'username' => $username,
        'email'    => $email,
        'password' => $password,
    ] );
    if ( ! empty( $errors ) && is_array( $errors ) ) {
        return new WP_REST_Response( [
            'status' => 'validation_failed',
            'errors' => array_values( $errors ),
        ], 400 );
    }

    set_transient( $rate_key, $attempts + 1, HOUR_IN_SECONDS );

    $user_id = wp_create_user( $username, $password, $email );

    if ( is_wp_error( $user_id ) ) {
        return new WP_Error( 'registration_failed', $user_id->get_error_message(), [ 'status' => 500 ] );
    }

    delete_transient( $rate_key );

    do_action( 'init_plugin_suite_user_engine_after_register', $user_id );

    // ---- Optional: auto-login right after registration (opt-in, default off) ----
    $auto_login = ! empty( $settings['login_after_register'] );

    if ( $auto_login ) {
        $new_user = get_userdata( $user_id );

        if ( $new_user ) {
            wp_clear_auth_cookie();
            wp_set_current_user( $user_id );
            wp_set_auth_cookie( $user_id, true );

            /** This action is documented in wp-includes/user.php */
            do_action( 'wp_login', $new_user->user_login, $new_user );
        } else {
            $auto_login = false;
        }
    }

    return new WP_REST_Response( [
        'status'      => 'registered',
        'message'     => $auto_login
            ? __( 'Welcome! Logging you in…', 'init-user-engine' )
            : __( 'Registration successful. You can now log in.', 'init-user-engine' ),
        'auto_login'  => $auto_login,
    ], 200 );
}

// Enhanced captcha validation
function init_plugin_suite_user_engine_validate_captcha($token, $user_answer) {
    if (empty($token) || $user_answer === 0) {
        return new WP_Error('captcha_required', __('Please complete the captcha.', 'init-user-engine'), ['status' => 400]);
    }

    // Decode token
    $key_data = base64_decode($token);
    if (!$key_data) {
        return new WP_Error('captcha_invalid', __('Invalid captcha token.', 'init-user-engine'), ['status' => 400]);
    }

    $captcha_key = 'iue_captcha_' . hash('sha256', $key_data);
    $captcha_data = get_transient($captcha_key);

    if (false === $captcha_data || !is_array($captcha_data)) {
        return new WP_Error('captcha_expired', __('Captcha has expired. Please try again.', 'init-user-engine'), ['status' => 400]);
    }

    // Check attempts (prevent brute force)
    if ($captcha_data['attempts'] >= 3) {
        delete_transient($captcha_key);
        return new WP_Error('captcha_attempts', __('Too many captcha attempts. Please get a new one.', 'init-user-engine'), ['status' => 400]);
    }

    // Validate answer
    if (intval($captcha_data['answer']) !== intval($user_answer)) {
        // Increment attempts
        $captcha_data['attempts']++;
        set_transient($captcha_key, $captcha_data, 15 * MINUTE_IN_SECONDS);
        
        return new WP_Error('captcha_wrong', __('Incorrect captcha answer. Please try again.', 'init-user-engine'), ['status' => 400]);
    }

    // Validate IP (optional extra security)
    $current_ip = init_plugin_suite_user_engine_get_real_ip();
    if ($captcha_data['ip'] !== $current_ip) {
        delete_transient($captcha_key);
        return new WP_Error('captcha_ip_mismatch', __('Captcha validation failed. Please try again.', 'init-user-engine'), ['status' => 400]);
    }

    // Success - cleanup
    delete_transient($captcha_key);
    return true;
}

/**
 * POST /checkin - run the check-in for the current user, one request at a time.
 *
 * The check-in reads, charges and writes the same user meta, so overlapping
 * requests must never run together (no double reward, no double charge).
 * Guarded by the atomic per-user lock (see includes/wallet.php), which is
 * released automatically even after a fatal error.
 *
 * Optional JSON body (all used by the streak recovery flow):
 * - prompt_restore (bool): if the user may keep a broken streak, answer with
 *   status "restore_available" instead of checking in. Nothing is changed.
 * - restore_streak (bool): pay Coin for the missed days and keep the streak.
 * - restore_cost (int):    the price the user was shown; rejected if it changed.
 *
 * @param WP_REST_Request $request Request object.
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_user_engine_api_checkin( WP_REST_Request $request ) {
	$user_id = get_current_user_id();

	// Atomic per-user lock (1.6.8): the old transient mutex was a get-then-set,
	// so two requests arriving together could both pass it.
	if ( ! init_plugin_suite_user_engine_lock_user( $user_id, 5 ) ) {
		return new WP_Error(
			'busy',
			__( 'Another check-in is in progress. Please wait a moment.', 'init-user-engine' ),
			array( 'status' => 409 )
		);
	}

	try {
		return init_plugin_suite_user_engine_do_checkin( $request );
	} finally {
		init_plugin_suite_user_engine_unlock_user( $user_id );
	}
}

// Handle daily check-in, reward EXP/coin, update streak and milestones
function init_plugin_suite_user_engine_do_checkin( WP_REST_Request $request ) {
    $user_id = get_current_user_id();
    if ( ! $user_id ) {
        return new WP_Error( 'unauthorized', 'Unauthorized', [ 'status' => 401 ] );
    }

    $today   = init_plugin_suite_user_engine_today(); // dùng current_time() bên trong
    $last    = init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_last', '' );
    $streak  = (int) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_streak', 0 );
    $total   = (int) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_total', 0 );

    if ( $last === $today ) {
        return new WP_REST_Response( [ 'status' => 'already_checked_in' ], 200 );
    }

	// Paid streak recovery (opt-in in Settings; $restore is null when disabled or not applicable).
	$restore      = init_plugin_suite_user_engine_get_streak_restore_offer( $user_id );
	$restore_paid = null;

	if ( rest_sanitize_boolean( $request->get_param( 'restore_streak' ) ) ) {
		// Charges only if the offer is still valid and the price matches what the user saw.
		$restore_paid = init_plugin_suite_user_engine_pay_streak_restore( $user_id, $restore, $request->get_param( 'restore_cost' ) );

		if ( is_wp_error( $restore_paid ) ) {
			return $restore_paid;
		}
	} elseif ( $restore && rest_sanitize_boolean( $request->get_param( 'prompt_restore' ) ) ) {
		// Let the user decide first; nothing has been changed or charged yet.
		return new WP_REST_Response( array_merge( array( 'status' => 'restore_available' ), $restore ), 200 );
	}

	// A paid restore keeps the streak alive: the missed days are covered, today counts as +1.
    // Tính hôm qua dựa trên timezone site (tránh lệch UTC)
    $yesterday = gmdate( 'Y-m-d', strtotime( '-1 day', current_time( 'timestamp' ) ) );
    $streak    = ( $last === $yesterday || $restore_paid ) ? $streak + 1 : 1;
    $total    += 1;

    init_plugin_suite_user_engine_update_meta( $user_id, 'iue_checkin_last', $today );
    init_plugin_suite_user_engine_update_meta( $user_id, 'iue_checkin_streak', $streak );
    init_plugin_suite_user_engine_update_meta( $user_id, 'iue_checkin_total', $total );

    // Lấy settings (vẫn hợp lệ nếu giá trị = 0)
    $settings     = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, [] );
    $exp_added    = isset( $settings['checkin_exp'] )     ? absint( $settings['checkin_exp'] )     : 50;
    $coin_added   = isset( $settings['checkin_coin'] )    ? absint( $settings['checkin_coin'] )    : 10;
    $cash_added   = isset( $settings['checkin_cash'] )    ? absint( $settings['checkin_cash'] )    : 0;
    
    $is_vip    = init_plugin_suite_user_engine_is_vip();
    $minutes   = isset( $settings['online_minutes'] ) ? absint( $settings['online_minutes'] ) : 10;

    if ( $is_vip ) {
        $minutes = max( 1, ceil( $minutes / 2 ) );
    }

    $minutes = apply_filters( 'init_plugin_suite_user_engine_online_minutes', $minutes, $user_id, $is_vip );
    $online_wait = $minutes * 60;

    // Khởi tạo đầu ra
    $new_exp_data = [
        'current_exp'      => (int) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_exp', 0 ),
        'current_level'    => (int) init_plugin_suite_user_engine_get_level( $user_id ),
        'level_up_count'   => 0,
        'total_bonus_coin' => 0,
        'exp_added'        => 0,
    ];
    $new_coin = init_plugin_suite_user_engine_get_coin( $user_id );
    $new_cash = init_plugin_suite_user_engine_get_cash( $user_id );

    // Cộng EXP
    if ( $exp_added > 0 ) {
        $new_exp_data = init_plugin_suite_user_engine_add_exp( $user_id, $exp_added );
        init_plugin_suite_user_engine_log_exp( $user_id, $exp_added, 'checkin', 'add' );
    }

    // Cộng Coin
    if ( $coin_added > 0 ) {
        $new_coin = init_plugin_suite_user_engine_add_coin( $user_id, $coin_added );
        init_plugin_suite_user_engine_log_transaction( $user_id, 'coin', $coin_added, 'checkin', 'add' );
    }

    // Cộng Cash
    if ( $cash_added > 0 ) {
        $new_cash = init_plugin_suite_user_engine_add_cash( $user_id, $cash_added );
        init_plugin_suite_user_engine_log_transaction( $user_id, 'cash', $cash_added, 'checkin', 'add' );
    }

    // Bonus theo mốc streak
    $milestones = apply_filters( 'init_plugin_suite_user_engine_checkin_milestones', [ 7, 30, 90, 180, 365 ] );
    foreach ( $milestones as $m ) {
        if ( $streak % $m === 0 ) {
            $bonus_coin = $m * 2;
            $bonus_exp  = $m;

            $new_coin     = init_plugin_suite_user_engine_add_coin( $user_id, $bonus_coin );
            $new_exp_data = init_plugin_suite_user_engine_add_exp( $user_id, $bonus_exp );

            init_plugin_suite_user_engine_log_transaction( $user_id, 'coin', $bonus_coin, "milestone_$m", 'add' );
            init_plugin_suite_user_engine_log_exp( $user_id, $bonus_exp, "milestone_$m", 'add' );

            // translators: %d is streak days
            $title   = sprintf( __( 'You reached a %d-day check-in streak!', 'init-user-engine' ), $m );
            $content = __( 'Your consistency is impressive! We just sent you a bonus reward.', 'init-user-engine' );

            init_plugin_suite_user_engine_send_inbox(
                $user_id,
                $title,
                $content,
                'checkin'
            );
        }
    }

    // Setup thời gian chờ nhận thưởng (dùng current_time)
    init_plugin_suite_user_engine_update_meta( $user_id, 'iue_claim_after_timestamp', current_time( 'timestamp' ) + $online_wait );
    init_plugin_suite_user_engine_update_meta( $user_id, 'iue_checkin_rewarded', false );

    do_action( 'init_plugin_suite_user_engine_after_checkin', $user_id, [
        'streak' => $streak,
        'exp'    => $new_exp_data['exp_added'],
        'coin'   => $coin_added,
        'cash'   => $cash_added,
    ] );

	if ( $restore_paid ) {
		/**
		 * Fires after a member paid Coin to keep their check-in streak.
		 *
		 * @since 1.6.5
		 *
		 * @param int $user_id     User ID.
		 * @param int $missed_days Missed days that were covered.
		 * @param int $cost        Coin charged.
		 * @param int $streak      The streak after today's check-in.
		 */
		do_action( 'init_plugin_suite_user_engine_streak_restored', $user_id, $restore_paid['missed_days'], $restore_paid['cost'], $streak );
	}

    return new WP_REST_Response( [
        'status'            => 'success',
        'streak'            => $streak,
		'streak_restored'   => (bool) $restore_paid,
        'exp'               => $new_exp_data['current_exp'],
        'coin'              => $new_coin,
        'cash'              => $new_cash,
        'level'             => $new_exp_data['current_level'],
        'level_up_count'    => $new_exp_data['level_up_count'],
        'total_bonus_coin'  => $new_exp_data['total_bonus_coin'],
        'exp_added'         => $new_exp_data['exp_added'],
    ], 200 );
}

/**
 * GET /balance - current Coin and Cash of the signed-in user, read from the database.
 *
 * Used by the live balance sync to refresh a page restored from the back/forward
 * cache, or whenever a script needs the exact balance.
 *
 * @since 1.6.9
 *
 * @return WP_REST_Response
 */
function init_plugin_suite_user_engine_api_get_balance() {
	$response = rest_ensure_response( init_plugin_suite_user_engine_get_balances( get_current_user_id() ) );
	$response->header( 'Cache-Control', 'no-store, private' );

	return $response;
}

/**
 * POST /claim-reward - pay the "stay online" bonus, at most once per check-in.
 *
 * Runs under the per-user lock: without it, several parallel requests could all
 * read iue_checkin_rewarded = false and each pay the bonus.
 *
 * @param WP_REST_Request $request Request object.
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_user_engine_api_claim_reward( WP_REST_Request $request ) {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return new WP_Error( 'unauthorized', 'Unauthorized', array( 'status' => 401 ) );
	}

	if ( ! init_plugin_suite_user_engine_lock_user( $user_id, 5 ) ) {
		return init_plugin_suite_user_engine_busy_error();
	}

	try {
		return init_plugin_suite_user_engine_do_claim_reward( $request );
	} finally {
		init_plugin_suite_user_engine_unlock_user( $user_id );
	}
}

/**
 * Pay the online bonus. Must run while holding the per-user lock.
 *
 * @since 1.6.8 Split out of init_plugin_suite_user_engine_api_claim_reward().
 *
 * @param WP_REST_Request $request Request object.
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_user_engine_do_claim_reward( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Kept for symmetry with the REST callback.
    $user_id = get_current_user_id();

    $now          = current_time( 'timestamp' );
    $today        = init_plugin_suite_user_engine_today();
    $last_checkin = init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_last', '' );
    $rewarded     = (bool) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_rewarded', false );
    $claim_after  = (int) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_claim_after_timestamp', 0 );

    if ( $last_checkin !== $today ) {
        return new WP_REST_Response( [ 'status' => 'not_checked_in' ], 400 );
    }

    if ( $rewarded ) {
        return new WP_REST_Response( [ 'status' => 'already_rewarded' ], 200 );
    }

    if ( $now < $claim_after ) {
        return new WP_REST_Response( [
            'status' => 'too_early',
            'wait'   => $claim_after - $now,
        ], 403 );
    }

    // Đánh dấu đã nhận thưởng
    init_plugin_suite_user_engine_update_meta( $user_id, 'iue_checkin_rewarded', true );

    // Lấy từ cài đặt
    $settings   = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, [] );
    $exp_added  = isset( $settings['online_exp'] )  ? absint( $settings['online_exp'] )  : 50;
    $coin_added = isset( $settings['online_coin'] ) ? absint( $settings['online_coin'] ) : 100;
    $cash_added = isset( $settings['online_cash'] ) ? absint( $settings['online_cash'] ) : 0;

    // Khởi tạo dữ liệu đầu ra
    $new_exp_data = [
        'current_exp'      => (int) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_exp', 0 ),
        'current_level'    => (int) init_plugin_suite_user_engine_get_level( $user_id ),
        'level_up_count'   => 0,
        'total_bonus_coin' => 0,
        'exp_added'        => 0,
    ];
    $new_coin = init_plugin_suite_user_engine_get_coin( $user_id );
    $new_cash = init_plugin_suite_user_engine_get_cash( $user_id );

    // Cộng EXP
    if ( $exp_added > 0 ) {
        $new_exp_data = init_plugin_suite_user_engine_add_exp( $user_id, $exp_added );
        init_plugin_suite_user_engine_log_exp( $user_id, $exp_added, 'reward', 'add' );
    }

    // Cộng Coin
    if ( $coin_added > 0 ) {
        $new_coin = init_plugin_suite_user_engine_add_coin( $user_id, $coin_added );
        init_plugin_suite_user_engine_log_transaction( $user_id, 'coin', $coin_added, 'reward', 'add' );
    }

    // Cộng Cash
    if ( $cash_added > 0 ) {
        $new_cash = init_plugin_suite_user_engine_add_cash( $user_id, $cash_added );
        init_plugin_suite_user_engine_log_transaction( $user_id, 'cash', $cash_added, 'reward', 'add' );
    }

    do_action( 'init_plugin_suite_user_engine_after_claim_reward', $user_id, [
        'exp'  => $exp_added,
        'coin' => $coin_added,
        'cash' => $cash_added,
    ] );

    return new WP_REST_Response( [
        'status'            => 'reward_claimed',
        'exp'               => $new_exp_data['current_exp'],
        'coin'              => $new_coin,
        'cash'              => $new_cash,
        'level'             => $new_exp_data['current_level'],
        'level_up_count'    => $new_exp_data['level_up_count'],
        'total_bonus_coin'  => $new_exp_data['total_bonus_coin'],
        'exp_added'         => $new_exp_data['exp_added'],
    ], 200 );
}

/**
 * REST POST /avatar: upload a new avatar.
 *
 * The image is cropped to a centered square and saved once for each size set in
 * Settings → Avatar → Avatar Sizes (default 50, 80 and 150 px). The original file
 * is not kept (except a GIF for VIPs when allowed), so the sizes of an avatar never
 * change after upload.
 *
 * @since 1.7.8 Sizes come from the settings; photos taken in portrait are turned upright.
 *
 * @param WP_REST_Request $request Request.
 * @return array|WP_Error
 */
function init_plugin_suite_user_engine_api_upload_avatar( WP_REST_Request $request ) {
	if ( ! is_user_logged_in() ) {
		return new WP_Error( 'unauthorized', 'Not logged in.', array( 'status' => 403 ) );
	}

	// Guard: policy + VIP + per-user ban.
	$user_id = get_current_user_id();
	if ( ! init_plugin_suite_user_engine_can_upload_avatar( $user_id ) ) {
		// The upload button is hidden from members who cannot upload, so this is a bypass attempt.
		init_plugin_suite_user_engine_security_event( 'rest/' . INIT_PLUGIN_SUITE_IUE_NAMESPACE . '/avatar', 'forbidden_avatar_upload' );

		return new WP_Error(
			'forbidden_avatar_upload',
			__( 'You are not allowed to upload an avatar.', 'init-user-engine' ),
			array( 'status' => 403 )
		);
	}

	$files = $request->get_file_params();
	$file  = $files['avatar'] ?? null;
	if ( ! is_array( $file ) || empty( $file['tmp_name'] ) || ! is_string( $file['tmp_name'] ) ) {
		return new WP_Error( 'no_file', __( 'No file uploaded.', 'init-user-engine' ), array( 'status' => 400 ) );
	}

	// 1.7.6: giới hạn số lần upload / giờ (chống spam đầy ổ đĩa).
	$rate = init_plugin_suite_user_engine_avatar_rate_limit( $user_id );
	if ( is_wp_error( $rate ) ) {
		return $rate;
	}

	// Avatar hiện tại, để xoá file cũ sau khi lưu avatar mới thành công.
	$previous_avatar = (string) get_user_meta( $user_id, 'iue_custom_avatar', true );

	// Enforce max size (MB) from settings (0 = no limit).
	$settings = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
	$settings = is_array( $settings ) ? $settings : array();
	$max_mb   = isset( $settings['avatar_max_upload_mb'] ) && is_numeric( $settings['avatar_max_upload_mb'] )
		? max( 0, (float) $settings['avatar_max_upload_mb'] )
		: 0.0;

	$too_large = new WP_Error(
		'file_too_large',
		sprintf(
			/* translators: %s = max size in MB */
			__( 'Image too large (max %sMB)', 'init-user-engine' ),
			rtrim( rtrim( number_format( (float) $max_mb, 2, '.', '' ), '0' ), '.' )
		),
		array( 'status' => 400 )
	);

	if ( $max_mb > 0 && ! empty( $file['size'] ) && ( (int) $file['size'] > $max_mb * 1024 * 1024 ) ) {
		return $too_large;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$upload_dir = wp_upload_dir();
	$avatar_dir = trailingslashit( $upload_dir['basedir'] ) . 'init-user-engine/avatars/';

	if ( ! file_exists( $avatar_dir ) ) {
		wp_mkdir_p( $avatar_dir );
	}

	// Let WP sanitize + unique + move như bình thường.
	// 1.7.6: chỉ nhận file ảnh (jpg/png/gif/webp), WP kiểm tra cả đuôi file lẫn nội dung thật.
	$move = wp_handle_upload(
		$file,
		array(
			'test_form' => false,
			'test_type' => true,
			'mimes'     => init_plugin_suite_user_engine_avatar_mimes(),
		)
	);
	if ( isset( $move['error'] ) ) {
		return new WP_Error( 'upload_failed', $move['error'], array( 'status' => 500 ) );
	}

	$tmp_file = $move['file'];

	// Double-check size sau khi WP xử lý.
	if ( $max_mb > 0 ) {
		$moved_size = (int) filesize( $tmp_file );
		if ( $moved_size > $max_mb * 1024 * 1024 ) {
			wp_delete_file( $tmp_file );
			return $too_large;
		}
	}

	$mime_type = ! empty( $move['type'] ) ? strtolower( (string) $move['type'] ) : '';
	$ext       = strtolower( pathinfo( $tmp_file, PATHINFO_EXTENSION ) );

	$editor = wp_get_image_editor( $tmp_file );
	if ( is_wp_error( $editor ) ) {
		wp_delete_file( $tmp_file );
		return $editor;
	}

	// 1.7.8: ảnh chụp dọc bằng điện thoại (EXIF Orientation) bị nằm ngang → xoay lại cho đúng chiều trước khi cắt.
	if ( method_exists( $editor, 'maybe_exif_rotate' ) ) {
		$editor->maybe_exif_rotate();
	}

	$size  = $editor->get_size();
	$short = min( $size['width'], $size['height'] );
	$x     = max( 0, (int) floor( ( $size['width'] - $short ) / 2 ) );
	$y     = max( 0, (int) floor( ( $size['height'] - $short ) / 2 ) );

	$basename = 'avatar-' . $user_id . '-' . time();

	// VIP flag + chỉ giữ ORIGINAL mặc định khi là GIF.
	$is_vip            = init_plugin_suite_user_engine_is_vip( $user_id );
	$vip_keep_flag     = ! empty( $settings['avatar_vip_keep_original'] ) && $is_vip;
	$default_keep_orig = $vip_keep_flag && ( 'image/gif' === $mime_type || 'gif' === $ext );

	// Filter cho phép override quyết định giữ original.
	$keep_original = apply_filters(
		'init_plugin_suite_user_engine_should_keep_original',
		$default_keep_orig,
		$user_id,
		$mime_type,
		$ext,
		$settings
	);

	$saved_paths = array();
	$url_orig    = '';

	if ( $keep_original ) {
		// Lưu file gốc cạnh các size, hậu tố -orig.(ext gốc nếu hợp lệ, fallback gif).
		$save_ext  = in_array( $ext, array( 'gif', 'jpg', 'jpeg', 'png', 'webp' ), true ) ? $ext : 'gif';
		$orig_path = $avatar_dir . wp_unique_filename( $avatar_dir, "{$basename}-orig.{$save_ext}" );

		if ( ! copy( $tmp_file, $orig_path ) ) {
			// Nếu copy fail, thử save lại (có thể mất animation).
			$editor_orig = wp_get_image_editor( $tmp_file );
			$saved_orig  = is_wp_error( $editor_orig ) ? $editor_orig : $editor_orig->save( $orig_path );

			if ( is_wp_error( $saved_orig ) ) {
				wp_delete_file( $tmp_file );
				return new WP_Error( 'save_original_failed', __( 'Could not save original file.', 'init-user-engine' ), array( 'status' => 500 ) );
			}

			$orig_path = $saved_orig['path'];
		}

		$saved_paths[] = $orig_path;
		$url_orig      = init_plugin_suite_user_engine_avatar_path_to_url( $orig_path );
	}

	// ===== 1.7.8: cắt vuông trung tâm 1 lần, rồi thu nhỏ dần từ size lớn nhất xuống =====
	// Chỉ mở file gốc 1 lần thay vì mỗi size 1 lần (ảnh gốc có thể nặng vài MB).
	$sizes = array_reverse( init_plugin_suite_user_engine_get_avatar_sizes() );
	$urls  = array();
	$error = $editor->crop( $x, $y, $short, $short );

	if ( ! is_wp_error( $error ) ) {
		foreach ( $sizes as $px ) {
			$current = $editor->get_size();

			// Ảnh nhỏ hơn size cần cắt: giữ nguyên, không phóng to; đã lưu 1 bản y hệt thì dùng lại.
			if ( $current['width'] <= $px && ! empty( $urls ) ) {
				$urls[ $px ] = end( $urls );
				continue;
			}

			if ( $current['width'] > $px ) {
				$resized = $editor->resize( $px, $px, true );
				if ( is_wp_error( $resized ) ) {
					$error = $resized;
					break;
				}
			}

			$saved = $editor->save( "{$avatar_dir}{$basename}-{$px}.jpg", 'image/jpeg' );
			if ( is_wp_error( $saved ) ) {
				$error = $saved;
				break;
			}

			$saved_paths[] = $saved['path'];
			$urls[ $px ]   = init_plugin_suite_user_engine_avatar_path_to_url( $saved['path'] );
		}
	}

	// Xong việc với file tạm do WP upload.
	wp_delete_file( $tmp_file );

	// Lỗi: xoá các file vừa tạo, avatar cũ giữ nguyên.
	if ( is_wp_error( $error ) ) {
		foreach ( $saved_paths as $path ) {
			wp_delete_file( $path );
		}
		return $error;
	}

	ksort( $urls );

	// Chỉ cập nhật meta khi mọi file đã lưu xong (trước 1.7.8, lỗi ở bước cắt ảnh để lại meta trỏ vào file GIF gốc).
	update_user_meta( $user_id, 'iue_custom_avatar', esc_url_raw( $keep_original ? $url_orig : reset( $urls ) ) );
	update_user_meta( $user_id, 'iue_custom_avatar_sizes', array_map( 'esc_url_raw', $urls ) );

	// 1.7.6: xoá các file của avatar cũ để thư mục không phình mãi.
	if ( '' !== $previous_avatar
		&& init_plugin_suite_user_engine_avatar_prefix( $user_id, $previous_avatar ) !== $basename
	) {
		init_plugin_suite_user_engine_delete_avatar_files( $user_id, $previous_avatar );
	}

	$url_list = array_values( $urls );

	return array(
		'sizes'    => $keep_original ? array( 0 => esc_url_raw( $url_orig ) ) : array_map( 'esc_url_raw', $urls ),
		'url_orig' => $keep_original ? esc_url_raw( $url_orig ) : '',
		// Kept for code written before 1.7.8: smallest and second smallest size.
		'url_50'   => esc_url_raw( $url_list[0] ),
		'url_80'   => esc_url_raw( $url_list[1] ?? $url_list[0] ),
	);
}

/**
 * Public URL of a file saved in the uploads folder.
 *
 * @since 1.7.8
 *
 * @param string $path Absolute path of the file.
 * @return string URL.
 */
function init_plugin_suite_user_engine_avatar_path_to_url( $path ) {
	$upload_dir = wp_upload_dir();

	return $upload_dir['baseurl'] . str_replace( $upload_dir['basedir'], '', $path );
}

/**
 * Default avatar URLs of a user (Gravatar, or the local SVG), keyed by size.
 *
 * @since 1.7.8
 *
 * @param int $user_id User ID.
 * @return string[] Size => URL.
 */
function init_plugin_suite_user_engine_default_avatar_urls( $user_id ) {
	$urls = array();

	foreach ( init_plugin_suite_user_engine_get_avatar_sizes() as $px ) {
		$urls[ $px ] = esc_url_raw( get_avatar_url( $user_id, array( 'size' => $px ) ) );
	}

	return $urls;
}

/**
 * REST POST /avatar/remove: remove the custom avatar and go back to the default one.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_user_engine_api_remove_avatar( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- REST callback signature.
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return new WP_Error( 'unauthorized', 'Unauthorized', array( 'status' => 401 ) );
	}

	// Guard: preserve evidence when user is banned from avatar changes.
	$ban_val = get_user_meta( $user_id, 'iue_avatar_ban', true );
	if ( '' !== $ban_val && null !== $ban_val && '0' !== $ban_val && 0 !== $ban_val ) {
		return new WP_Error(
			'avatar_locked',
			__( 'Avatar removal is locked for review.', 'init-user-engine' ),
			array( 'status' => 423 ) // 423 Locked.
		);
	}

	/**
	 * Allow project-level override (e.g. moderators).
	 * Return false to block removal even if not banned.
	 */
	$can_remove = (bool) apply_filters( 'init_user_engine_can_remove_avatar', true, $user_id, $ban_val );
	if ( ! $can_remove ) {
		return new WP_Error(
			'forbidden_remove_avatar',
			__( 'You are not allowed to remove the avatar.', 'init-user-engine' ),
			array( 'status' => 403 )
		);
	}

	$avatar_url = get_user_meta( $user_id, 'iue_custom_avatar', true );

	if ( $avatar_url ) {
		// 1.7.6: xoá đủ các size + orig, chỉ trong thư mục avatar của plugin và đúng file của user này.
		init_plugin_suite_user_engine_delete_avatar_files( $user_id, $avatar_url );
	}

	delete_user_meta( $user_id, 'iue_custom_avatar' );
	delete_user_meta( $user_id, 'iue_custom_avatar_sizes' );

	return rest_ensure_response(
		array(
			'success' => true,
			'url'     => esc_url_raw( get_avatar_url( $user_id, array( 'size' => 50 ) ) ),
			'sizes'   => init_plugin_suite_user_engine_default_avatar_urls( $user_id ),
		)
	);
}

/**
 * REST GET /profile/me: data for the Edit Profile modal.
 *
 * @since 1.7.6 Also returns the field length limits and whether the current password is required.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_user_engine_api_get_profile( WP_REST_Request $request ) {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return new WP_Error( 'unauthorized', __( 'Unauthorized', 'init-user-engine' ), array( 'status' => 401 ) );
	}

	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return new WP_Error( 'unauthorized', __( 'Unauthorized', 'init-user-engine' ), array( 'status' => 401 ) );
	}

	$profile = array(
		'display_name'             => $user->display_name,
		// The bio may hold entities added by kses (& → &amp;): show the text the member typed.
		'bio'                      => wp_specialchars_decode( (string) get_user_meta( $user_id, 'description', true ), ENT_QUOTES ),
		'facebook'                 => (string) get_user_meta( $user_id, 'iue_facebook', true ),
		'twitter'                  => (string) get_user_meta( $user_id, 'iue_twitter', true ),
		'discord'                  => (string) get_user_meta( $user_id, 'iue_discord', true ),
		'website'                  => (string) get_user_meta( $user_id, 'iue_website', true ),
		'gender'                   => (string) get_user_meta( $user_id, 'iue_gender', true ),
		'dob'                      => (string) get_user_meta( $user_id, 'iue_dob', true ),

		// Display name change limit (days = 0 means no limit for this user).
		'display_name_limit'       => init_plugin_suite_user_engine_get_display_name_limit_data( $user_id ),

		// 1.7.6: maximum characters per field and password rules, for the form.
		'limits'                   => init_plugin_suite_user_engine_get_profile_field_limits(),
		'require_current_password' => init_plugin_suite_user_engine_requires_current_password( $user_id ),
	);

	return rest_ensure_response( $profile );
}

/**
 * REST POST /profile/update: save the Edit Profile modal.
 *
 * Every field is checked before anything is saved: a field that is too long,
 * a wrong link or a wrong current password returns an error and nothing is changed.
 *
 * @since 1.7.6 Length limits, strict validation, rate limit, current password for password changes.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_user_engine_api_update_profile( WP_REST_Request $request ) {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return new WP_Error( 'unauthorized', __( 'Unauthorized', 'init-user-engine' ), array( 'status' => 401 ) );
	}

	$user_info = get_userdata( $user_id );
	if ( ! $user_info ) {
		return new WP_Error( 'unauthorized', __( 'Unauthorized', 'init-user-engine' ), array( 'status' => 401 ) );
	}

	$rate = init_plugin_suite_user_engine_profile_rate_limit( $user_id );
	if ( is_wp_error( $rate ) ) {
		return $rate;
	}

	$data = $request->get_json_params();

	// A missing or broken JSON body must not wipe the profile.
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'invalid_param', __( 'Invalid profile data.', 'init-user-engine' ), array( 'status' => 400 ) );
	}

	// Read every field as a string (arrays / objects are refused).
	$fields = array( 'iue_hp', 'display_name', 'bio', 'new_password', 'current_password', 'facebook', 'twitter', 'discord', 'website', 'gender', 'dob' );
	$raw    = array();

	foreach ( $fields as $field ) {
		$value = init_plugin_suite_user_engine_profile_string_param( $data, $field );
		if ( is_wp_error( $value ) ) {
			return $value;
		}
		$raw[ $field ] = $value;
	}

	if ( '' !== trim( $raw['iue_hp'] ) ) {
		return new WP_Error( 'spam_detected', __( 'Spam detected.', 'init-user-engine' ), array( 'status' => 400 ) );
	}

	$limits = init_plugin_suite_user_engine_get_profile_field_limits();

	// ---- Date of birth ----
	$dob_raw = sanitize_text_field( $raw['dob'] );
	$dob     = '';

	if ( '' !== $dob_raw ) {
		$dob_date = DateTime::createFromFormat( '!Y-m-d', $dob_raw, wp_timezone() );

		// createFromFormat() "fixes" impossible dates (2025-02-30 → 2025-03-02), so compare with the input.
		if ( ! $dob_date || $dob_date->format( 'Y-m-d' ) !== $dob_raw ) {
			return new WP_Error(
				'invalid_dob',
				__( 'Please enter a valid date of birth.', 'init-user-engine' ),
				array(
					'status' => 400,
					'field'  => 'dob',
				)
			);
		}

		$today = new DateTime( 'today', wp_timezone() );
		if ( $dob_date > $today ) {
			return new WP_Error(
				'dob_in_future',
				__( 'Date of birth cannot be in the future.', 'init-user-engine' ),
				array(
					'status' => 400,
					'field'  => 'dob',
				)
			);
		}

		// Refuse dates more than 120 years ago (typing mistakes).
		$min_dob_date = ( clone $today )->modify( '-120 years' );
		if ( $dob_date < $min_dob_date ) {
			return new WP_Error(
				'dob_too_old',
				__( 'Please enter a valid date of birth.', 'init-user-engine' ),
				array(
					'status' => 400,
					'field'  => 'dob',
				)
			);
		}

		$dob = $dob_date->format( 'Y-m-d' );
	}

	// ---- Display name ----
	$display_name = init_plugin_suite_user_engine_normalize_display_name( $raw['display_name'] );

	// Empty after cleaning: fall back to the nickname, then the login.
	if ( '' === $display_name ) {
		$nickname     = init_plugin_suite_user_engine_normalize_display_name( (string) get_user_meta( $user_id, 'nickname', true ) );
		$display_name = '' !== $nickname ? $nickname : $user_info->user_login;
	}

	// Only a new name is checked, so an older, longer name never blocks saving the other fields.
	if ( (string) $user_info->display_name !== $display_name ) {
		$check = init_plugin_suite_user_engine_check_profile_length( $display_name, 'display_name', __( 'Display Name', 'init-user-engine' ), $limits['display_name'] );
		if ( is_wp_error( $check ) ) {
			return $check;
		}
	}

	// ---- Bio ----
	$bio   = init_plugin_suite_user_engine_normalize_bio( $raw['bio'] );
	$check = init_plugin_suite_user_engine_check_profile_length( $bio, 'bio', __( 'Bio', 'init-user-engine' ), $limits['bio'] );
	if ( is_wp_error( $check ) ) {
		return $check;
	}

	// ---- Discord ----
	$discord = init_plugin_suite_user_engine_normalize_profile_text( $raw['discord'] );
	$check   = init_plugin_suite_user_engine_check_profile_length( $discord, 'discord', 'Discord', $limits['discord'] );
	if ( is_wp_error( $check ) ) {
		return $check;
	}

	// ---- Links ----
	$urls       = array();
	$url_fields = array(
		'facebook' => 'Facebook',
		'twitter'  => 'Twitter',
		'website'  => __( 'Website', 'init-user-engine' ),
	);

	foreach ( $url_fields as $field => $label ) {
		$url = init_plugin_suite_user_engine_validate_profile_url( $raw[ $field ], $field, $label, $limits['url'] );
		if ( is_wp_error( $url ) ) {
			return $url;
		}
		$urls[ $field ] = $url;
	}

	// ---- Gender ----
	$gender = sanitize_key( $raw['gender'] );
	if ( ! in_array( $gender, init_plugin_suite_user_engine_profile_allowed_genders(), true ) ) {
		return new WP_Error(
			'invalid_gender',
			__( 'Please choose a valid gender.', 'init-user-engine' ),
			array(
				'status' => 400,
				'field'  => 'gender',
			)
		);
	}

	// ---- New password (checked now, saved last) ----
	$password = $raw['new_password'];

	if ( '' !== $password ) {
		$check = init_plugin_suite_user_engine_validate_new_password( $password, $user_info );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		if ( init_plugin_suite_user_engine_requires_current_password( $user_id ) ) {
			$check = init_plugin_suite_user_engine_verify_current_password( $user_info, $raw['current_password'] );
			if ( is_wp_error( $check ) ) {
				return $check;
			}
		}
	}

	// ---- Save display name + bio (wp_update_user runs core filters and the profile_update hook) ----
	// Keep the per-user lock from the check to the save, so two parallel requests cannot both pass.
	$display_name_changed     = ( (string) $user_info->display_name !== $display_name );
	$check_display_name_limit = $display_name_changed && init_plugin_suite_user_engine_display_name_limit_applies( $user_id );

	if ( $check_display_name_limit && ! init_plugin_suite_user_engine_lock_user( $user_id, 3 ) ) {
		return init_plugin_suite_user_engine_busy_error();
	}

	try {
		if ( $check_display_name_limit ) {
			$check = init_plugin_suite_user_engine_check_display_name_change( $user_id, $display_name );
			if ( is_wp_error( $check ) ) {
				return $check;
			}
		}

		// wp_update_user() expects slashed data.
		$updated = wp_update_user(
			array(
				'ID'           => $user_id,
				'display_name' => wp_slash( $display_name ),
				'description'  => wp_slash( $bio ),
			)
		);
	} finally {
		if ( $check_display_name_limit ) {
			init_plugin_suite_user_engine_unlock_user( $user_id );
		}
	}

	if ( is_wp_error( $updated ) ) {
		return new WP_Error( 'update_failed', __( 'Could not update profile.', 'init-user-engine' ), array( 'status' => 500 ) );
	}

	// Read back what was really saved (another filter may have changed it).
	clean_user_cache( $user_id );
	$saved_user   = get_userdata( $user_id );
	$display_name = $saved_user ? $saved_user->display_name : $display_name;

	// update_user_meta() unslashes its value: slash it so backslashes are kept.
	update_user_meta( $user_id, 'iue_facebook', wp_slash( $urls['facebook'] ) );
	update_user_meta( $user_id, 'iue_twitter', wp_slash( $urls['twitter'] ) );
	update_user_meta( $user_id, 'iue_discord', wp_slash( $discord ) );
	update_user_meta( $user_id, 'iue_website', wp_slash( $urls['website'] ) );
	update_user_meta( $user_id, 'iue_gender', $gender );
	update_user_meta( $user_id, 'iue_dob', $dob );

	$response = array(
		'display_name'     => $display_name,
		'bio'              => $bio,
		'password_changed' => false,
	);

	if ( '' !== $password ) {
		$nonce = init_plugin_suite_user_engine_change_own_password( $user_id, $password );
		if ( is_wp_error( $nonce ) ) {
			return $nonce;
		}

		$response['password_changed'] = true;
		$response['nonce']            = $nonce;
	}

	// Passwords are never passed to hooks.
	$hook_data = $data;
	unset( $hook_data['new_password'], $hook_data['current_password'] );

	/**
	 * Fires after a member saved the Edit Profile modal.
	 *
	 * @since 1.7.6 Passwords are removed from `$data`.
	 *
	 * @param int   $user_id User ID.
	 * @param array $data    Request body (without passwords).
	 */
	do_action( 'init_plugin_suite_user_engine_after_update_profile', $user_id, $hook_data );

	return rest_ensure_response(
		array(
			'success' => true,
			'data'    => $response,
		)
	);
}
