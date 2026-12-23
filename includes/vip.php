<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Check if user is VIP
function init_plugin_suite_user_engine_is_vip( $user_id = 0 ) {
	$user_id = $user_id ?: get_current_user_id();
	if ( ! $user_id ) return false;

	$expire = (int) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_vip_expire', 0 );
	return $expire > current_time( 'timestamp' );
}

// Get VIP expiry timestamp
function init_plugin_suite_user_engine_get_vip_expiry( $user_id = 0 ) {
	$user_id = $user_id ?: get_current_user_id();
	return (int) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_vip_expire', 0 );
}

// Add VIP days to a user
function init_plugin_suite_user_engine_add_vip_days( $user_id, $days ) {
	$current_expiry = init_plugin_suite_user_engine_get_vip_expiry( $user_id );
	$new_expiry = max( current_time( 'timestamp' ), $current_expiry ) + ( $days * DAY_IN_SECONDS );
	init_plugin_suite_user_engine_update_meta( $user_id, 'iue_vip_expire', $new_expiry );
	return $new_expiry;
}

/**
 * Whether new VIP purchases/activations are globally disabled by admin.
 *
 * @return bool
 */
function init_plugin_suite_user_engine_is_vip_purchase_disabled() {
	$options = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, [] );
	return ! empty( $options['vip_disable_purchase'] );
}

/**
 * Whether VIP stacking (extending an already-active VIP) is disabled by admin.
 * When enabled, a user must wait until their current VIP expires before
 * they can purchase/activate VIP again.
 *
 * @return bool
 */
function init_plugin_suite_user_engine_is_vip_stacking_disabled() {
	$options = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, [] );
	return ! empty( $options['vip_disable_stacking'] );
}

/**
 * Central guard to call before granting/extending VIP via ANY entry point
 * (coin/cash purchase, VIP code redemption, manual admin grant, etc.).
 *
 * @param int $user_id
 * @return true|WP_Error
 */
function init_plugin_suite_user_engine_check_vip_activation_allowed( $user_id ) {
	if ( init_plugin_suite_user_engine_is_vip_purchase_disabled() ) {
		return new WP_Error(
			'vip_purchase_disabled',
			__( 'VIP activation is currently disabled.', 'init-user-engine' ),
			[ 'status' => 403 ]
		);
	}

	if (
		init_plugin_suite_user_engine_is_vip_stacking_disabled()
		&& init_plugin_suite_user_engine_is_vip( $user_id )
	) {
		return new WP_Error(
			'vip_stacking_disabled',
			__( 'You already have an active VIP membership. Please wait until it expires before activating again.', 'init-user-engine' ),
			[ 'status' => 400 ]
		);
	}

	return true;
}

/**
 * Prices of the VIP packages, exactly as shown to members.
 *
 * Used by the VIP window, by the purchase itself and by apps, so the price shown is always
 * the price charged. Before 1.8.9 a site that had never saved its settings showed the default
 * prices but refused the purchase, and prices changed by the filters were only shown.
 *
 * @since 1.8.9
 *
 * @param string $currency 'coin' or 'cash'.
 * @return int[] Package ID (1-6) => price. 0 means the package is not sold in this currency.
 */
function init_plugin_suite_user_engine_get_vip_prices( $currency = 'coin' ) {
	$options  = (array) get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
	$is_cash  = 'cash' === $currency;
	$prefix   = $is_cash ? 'vip_cash_price_' : 'vip_price_';
	$defaults = $is_cash
		? array_fill( 1, 6, 0 )
		: array(
			1 => 7000,
			2 => 30000,
			3 => 90000,
			4 => 180000,
			5 => 360000,
			6 => 999999,
		);

	$prices = array();
	foreach ( $defaults as $id => $default ) {
		$prices[ $prefix . $id ] = absint( $options[ $prefix . $id ] ?? $default );
	}

	/** These filters are documented in init-user-engine.php */
	$prices = $is_cash
		? (array) apply_filters( 'init_plugin_suite_user_engine_vip_cash_prices', $prices )
		: (array) apply_filters( 'init_plugin_suite_user_engine_vip_prices', $prices );

	$out = array();
	foreach ( array_keys( $defaults ) as $id ) {
		$out[ $id ] = absint( $prices[ $prefix . $id ] ?? 0 );
	}
	return $out;
}

/**
 * Days of each VIP package.
 *
 * @since 1.8.9
 *
 * @return int[] Package ID => days. 99999 means lifetime.
 */
function init_plugin_suite_user_engine_get_vip_package_days() {
	return array(
		1 => 7,
		2 => 30,
		3 => 90,
		4 => 180,
		5 => 360,
		6 => 99999, // Lifetime.
	);
}

/**
 * VIP packages on sale, for apps and custom screens.
 *
 * @since 1.8.9
 *
 * @return array[] Each: id, days, lifetime, coin (price or 0), cash (price or 0).
 */
function init_plugin_suite_user_engine_get_vip_packages() {
	$options = (array) get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
	$allowed = $options['vip_payment_currency'] ?? 'coin';
	$coin    = 'cash' === $allowed ? array() : init_plugin_suite_user_engine_get_vip_prices( 'coin' );
	$cash    = 'coin' === $allowed ? array() : init_plugin_suite_user_engine_get_vip_prices( 'cash' );
	$out     = array();

	foreach ( init_plugin_suite_user_engine_get_vip_package_days() as $id => $days ) {
		$prices = array(
			'coin' => $coin[ $id ] ?? 0,
			'cash' => $cash[ $id ] ?? 0,
		);
		if ( $prices['coin'] + $prices['cash'] > 0 ) {
			$out[] = array(
				'id'       => $id,
				'days'     => $days,
				'lifetime' => $days >= 9999,
			) + $prices;
		}
	}
	return $out;
}

/**
 * Purchase a VIP package (supports coin / cash / both).
 *
 * @since 1.6.8 Runs under the per-user lock and charges atomically, so parallel
 *              requests can no longer buy several packages with one balance.
 *
 * @param int    $user_id    User ID.
 * @param int    $package_id Package ID (1-6).
 * @param string $currency   'coin' or 'cash'.
 * @return true|WP_Error
 */
function init_plugin_suite_user_engine_purchase_vip( $user_id, $package_id, $currency = 'coin' ) {
	if ( ! init_plugin_suite_user_engine_lock_user( $user_id, 5 ) ) {
		return init_plugin_suite_user_engine_busy_error();
	}

	try {
		return init_plugin_suite_user_engine_do_purchase_vip( $user_id, $package_id, $currency );
	} finally {
		init_plugin_suite_user_engine_unlock_user( $user_id );
	}
}

/**
 * Purchase a VIP package. Must run while holding the per-user lock.
 *
 * @since 1.6.8 Split out of init_plugin_suite_user_engine_purchase_vip().
 *
 * @param int    $user_id    User ID.
 * @param int    $package_id Package ID (1-6).
 * @param string $currency   'coin' or 'cash'.
 * @return true|WP_Error
 */
function init_plugin_suite_user_engine_do_purchase_vip( $user_id, $package_id, $currency = 'coin' ) {
	$vip_days = init_plugin_suite_user_engine_get_vip_package_days();

	if ( ! isset( $vip_days[ $package_id ] ) ) {
		return new WP_Error( 'invalid_package', __( 'Invalid VIP package.', 'init-user-engine' ) );
	}

	$activation_check = init_plugin_suite_user_engine_check_vip_activation_allowed( $user_id );
	if ( is_wp_error( $activation_check ) ) {
		return $activation_check;
	}

	$options          = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, [] );
	$allowed_currency = $options['vip_payment_currency'] ?? 'coin';

	// Validate currency against global setting.
	if ( $allowed_currency === 'coin' && $currency !== 'coin' ) {
		// translators: %s is the coin label (e.g., Coin, Xu).
		return new WP_Error( 'invalid_currency', sprintf( __( 'VIP can only be purchased with %s.', 'init-user-engine' ), init_plugin_suite_user_engine_get_coin_label() ), [ 'status' => 400 ] );
	}
	if ( $allowed_currency === 'cash' && $currency !== 'cash' ) {
		// translators: %s is the cash label (e.g., Cash, Kim cương).
		return new WP_Error( 'invalid_currency', sprintf( __( 'VIP can only be purchased with %s.', 'init-user-engine' ), init_plugin_suite_user_engine_get_cash_label() ), [ 'status' => 400 ] );
	}
	if ( $allowed_currency === 'both' && ! in_array( $currency, [ 'coin', 'cash' ], true ) ) {
		return new WP_Error( 'invalid_currency', __( 'Invalid currency selected.', 'init-user-engine' ), [ 'status' => 400 ] );
	}

	// Get price (1.8.9: the same price the member was shown).
	$price = init_plugin_suite_user_engine_get_vip_prices( 'cash' === $currency ? 'cash' : 'coin' )[ $package_id ];

	if ( $price < 1 ) {
		return new WP_Error( 'vip_disabled', __( 'This VIP package is disabled.', 'init-user-engine' ) );
	}

	// Charge atomically: nothing is taken unless the whole price is available at this instant.
	$charged = init_plugin_suite_user_engine_wallet_change( $user_id, 'cash' === $currency ? 'cash' : 'coin', -$price );
	if ( is_wp_error( $charged ) ) {
		return $charged;
	}
	init_plugin_suite_user_engine_log_transaction( $user_id, 'cash' === $currency ? 'cash' : 'coin', $price, 'vip_package_' . $package_id, 'deduct' );

	// Extend VIP.
	init_plugin_suite_user_engine_add_vip_days( $user_id, $vip_days[ $package_id ] );

	// Save VIP log.
	$log   = (array) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_vip_log', [] );
	$log[] = [
		'package'  => $package_id,
		'days'     => $vip_days[ $package_id ],
		'currency' => $currency,
		$currency  => $price,
		'time'     => current_time( 'timestamp' ),
	];

	if ( count( $log ) > 50 ) {
		$log = array_slice( $log, -50 );
	}

	init_plugin_suite_user_engine_update_meta( $user_id, 'iue_vip_log', $log );

	$currency_label = $currency === 'cash'
		? init_plugin_suite_user_engine_get_cash_label()
		: init_plugin_suite_user_engine_get_coin_label();

	$content = sprintf(
		// translators: %1$s = days/lifetime, %2$s = formatted price, %3$s = currency label.
		__( 'You have successfully purchased VIP for %1$s days using %2$s %3$s. Enjoy your exclusive benefits!', 'init-user-engine' ),
		$vip_days[ $package_id ] >= 9999 ? __( 'lifetime', 'init-user-engine' ) : number_format_i18n( $vip_days[ $package_id ] ),
		number_format_i18n( $price ),
		$currency_label
	);

	init_plugin_suite_user_engine_send_inbox(
		$user_id,
		__( 'VIP Purchase Successful', 'init-user-engine' ),
		$content,
		'vip'
	);

	do_action(
		'init_plugin_suite_user_engine_vip_purchased',
		$user_id,
		$package_id,
		[
			'days'       => $vip_days[ $package_id ],
			'currency'   => $currency,
			$currency    => $price,
			'new_expiry' => init_plugin_suite_user_engine_get_vip_expiry( $user_id ),
		]
	);

	return true;
}

// Get user's VIP purchase log
function init_plugin_suite_user_engine_get_vip_log( $user_id = 0 ) {
	$user_id = $user_id ?: get_current_user_id();
	$log = init_plugin_suite_user_engine_get_meta( $user_id, 'iue_vip_log', [] );
	return is_array( $log ) ? $log : [];
}

function init_plugin_suite_user_engine_api_purchase_vip( WP_REST_Request $request ) {
	$user_id    = get_current_user_id();
	$package_id = absint( $request->get_param( 'package_id' ) );
	$currency   = sanitize_text_field( $request->get_param( 'currency' ) ?: 'coin' );

	if ( ! $user_id ) {
		return new WP_Error( 'unauthorized', __( 'You must be logged in to purchase VIP.', 'init-user-engine' ), [ 'status' => 401 ] );
	}

	if ( ! $package_id || $package_id < 1 || $package_id > 6 ) {
		return new WP_Error( 'invalid_package', __( 'Invalid VIP package selected.', 'init-user-engine' ), [ 'status' => 400 ] );
	}

	$result = init_plugin_suite_user_engine_purchase_vip( $user_id, $package_id, $currency );

	if ( is_wp_error( $result ) ) {
		return $result;
	}

	$new_expiry = init_plugin_suite_user_engine_get_vip_expiry( $user_id );

	return rest_ensure_response( [
		'success'     => true,
		'new_expiry'  => $new_expiry,
		'is_vip'      => true,
		'package_id'  => $package_id,
		'currency'    => $currency,
		'balances'   => init_plugin_suite_user_engine_get_balances( $user_id ), // 1.6.9: đồng bộ số dư ngay.
	] );
}

/**
 * Get all ACTIVE VIP users (not expired)
 *
 * @param string $return 'ids' (default) or 'objects'
 * @return array
 */
function init_plugin_suite_user_engine_get_active_vip_users( $return = 'ids' ) {
    $now = current_time( 'timestamp' );

    $fields = ($return === 'objects') ? 'all' : 'ids';

    $query = new WP_User_Query( [
        'fields' => $fields,
        'number' => -1, // lấy hết
        // Không cần tổng số dòng: bỏ SQL_CALC_FOUND_ROWS + query FOUND_ROWS() thừa.
        'count_total' => false,
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
        'meta_query' => [
            [
                'key'     => 'iue_vip_expire',
                'value'   => $now,
                'compare' => '>',
                'type'    => 'NUMERIC',
            ],
        ],
        'orderby' => 'meta_value_num',
        'order'   => 'DESC',
    ] );

    $results = $query->get_results();

    if ( $return === 'objects' ) {
        return is_array( $results ) ? $results : [];
    }

    // đảm bảo mảng số nguyên
    return array_map( 'intval', is_array( $results ) ? $results : [] );
}

/**
 * (Optional) Đếm nhanh số VIP còn hạn
 */
function init_plugin_suite_user_engine_count_active_vip_users() {
    $now = current_time( 'timestamp' );
    $q = new WP_User_Query( [
        'fields' => 'ID',
        'number' => 1,
        'count_total' => true,
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
        'meta_query' => [
            [
                'key'     => 'iue_vip_expire',
                'value'   => $now,
                'compare' => '>',
                'type'    => 'NUMERIC',
            ],
        ],
    ] );
    return (int) $q->get_total();
}

/**
 * Add VIP-related classes to body
 */
add_filter( 'body_class', 'init_plugin_suite_user_engine_add_vip_body_class' );
function init_plugin_suite_user_engine_add_vip_body_class( $classes ) {

	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return $classes;
	}

	$expire = (int) init_plugin_suite_user_engine_get_meta(
		$user_id,
		'iue_vip_expire',
		0
	);

	if ( ! $expire ) {
		return $classes; // chưa từng VIP
	}

	$now = current_time( 'timestamp' );

	if ( $expire > $now ) {

		// Đang là VIP
		$classes[] = 'iue-vip';

		/**
		 * Threshold (seconds) để coi là "sắp hết hạn"
		 * Mặc định: 1 ngày
		 */
		$expire_soon_threshold = (int) apply_filters(
			'init_plugin_suite_user_engine_vip_expire_soon_threshold',
			DAY_IN_SECONDS,
			$user_id,
			$expire
		);

		if ( ( $expire - $now ) <= $expire_soon_threshold ) {
			$classes[] = 'iue-expire-soon';
		}

	} else {
		// Từng là VIP nhưng đã hết hạn
		$classes[] = 'iue-vip-expired';
	}

	/**
	 * Allow other developers to add/remove body classes related to IUE VIP
	 *
	 * @param array $classes
	 * @param int   $user_id
	 * @param int   $expire
	 */
	return apply_filters(
		'init_plugin_suite_user_engine_body_vip_classes',
		$classes,
		$user_id,
		$expire
	);
}
