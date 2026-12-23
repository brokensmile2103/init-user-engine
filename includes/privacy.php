<?php
/**
 * Personal data export and erasure (Tools → Export Personal Data / Erase Personal Data).
 *
 * Export: account and progress, profile, VIP purchases, Coin/Cash history, EXP history,
 * inbox, and gift / VIP codes the member used or was given.
 *
 * Erase (each part can be changed with the 'init_plugin_suite_user_engine_privacy_erase_mode' filter):
 * - Deleted: profile fields, uploaded avatar, "invited by", VIP purchase list, inbox, EXP history.
 * - Anonymized: Coin/Cash history (kept without the member so site totals stay right) and the
 *   name saved with each code redemption (the member ID is kept so a code cannot be used twice).
 * - Kept: Coin, Cash, EXP, level, VIP time and check-in / reward progress, so the account keeps
 *   working, and account restrictions (blocked, avatar uploads banned). Deleting the account removes them.
 *
 * @package Init_User_Engine
 * @since   1.8.3
 */

defined( 'ABSPATH' ) || exit;

// ==========================
// Helpers
// ==========================

/**
 * Rows exported per page of a history (Coin/Cash, EXP, inbox).
 *
 * @since 1.8.3
 *
 * @return int
 */
function init_plugin_suite_user_engine_privacy_per_page() {
	/**
	 * Filters the rows exported per page of a history.
	 *
	 * @since 1.8.3
	 *
	 * @param int $per_page Default 500.
	 */
	return max( 50, min( 5000, (int) apply_filters( 'init_plugin_suite_user_engine_privacy_per_page', 500 ) ) );
}

/**
 * User ID of an email address, or 0.
 *
 * @since 1.8.3
 *
 * @param string $email_address Email address of the request.
 * @return int
 */
function init_plugin_suite_user_engine_privacy_user_id( $email_address ) {
	$user = get_user_by( 'email', (string) $email_address );
	return $user ? (int) $user->ID : 0;
}

/**
 * Write the log rows still waiting in the write-behind buffer, so the export or the erasure sees them.
 *
 * @since 1.8.3
 *
 * @return bool False when rows are still waiting.
 */
function init_plugin_suite_user_engine_privacy_flush_buffer() {
	if ( ! function_exists( 'init_plugin_suite_user_engine_write_behind_pending' ) || init_plugin_suite_user_engine_write_behind_pending() <= 0 ) {
		return true;
	}

	init_plugin_suite_user_engine_write_behind_flush( 10 );

	return init_plugin_suite_user_engine_write_behind_pending() <= 0;
}

/**
 * Date and time of a timestamp saved with current_time( 'timestamp' ) (site time).
 *
 * @since 1.8.3
 *
 * @param int $timestamp Timestamp with the site offset.
 * @return string
 */
function init_plugin_suite_user_engine_privacy_local_date( $timestamp ) {
	return date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $timestamp );
}

/**
 * Date and time of a real Unix timestamp (time()).
 *
 * @since 1.8.3
 *
 * @param int $timestamp Unix timestamp.
 * @return string
 */
function init_plugin_suite_user_engine_privacy_unix_date( $timestamp ) {
	return (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $timestamp );
}

/**
 * Date and time of a DATETIME column saved in site time.
 *
 * @since 1.8.3
 *
 * @param string $datetime Y-m-d H:i:s.
 * @return string
 */
function init_plugin_suite_user_engine_privacy_mysql_date( $datetime ) {
	return (string) mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (string) $datetime );
}

/**
 * Keep only the name / value pairs that have a value.
 *
 * @since 1.8.3
 *
 * @param array $pairs Label => value.
 * @return array[] Items of an export group.
 */
function init_plugin_suite_user_engine_privacy_pairs( array $pairs ) {
	$data = array();
	foreach ( $pairs as $name => $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' !== $value ) {
			$data[] = array(
				'name'  => (string) $name,
				'value' => $value,
			);
		}
	}
	return $data;
}

/**
 * Rows of one member in one of the plugin tables, oldest first.
 *
 * @since 1.8.3
 *
 * @param string $table   Full table name (from the plugin's own helpers).
 * @param string $columns Comma separated column list (fixed by the caller).
 * @param int    $user_id User ID.
 * @param int    $page    Page, from 1.
 * @return array[]
 */
function init_plugin_suite_user_engine_privacy_rows( $table, $columns, $user_id, $page ) {
	global $wpdb;

	$per_page = init_plugin_suite_user_engine_privacy_per_page();
	$offset   = ( max( 1, (int) $page ) - 1 ) * $per_page;

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table and columns are fixed by this file.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Admin export, one page at a time.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT {$columns} FROM {$table} WHERE user_id = %d ORDER BY id ASC LIMIT %d OFFSET %d",
			$user_id,
			$per_page,
			$offset
		),
		ARRAY_A
	);
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	return is_array( $rows ) ? $rows : array();
}

/**
 * Codes (gift or VIP) whose redemption list holds a member.
 *
 * @since 1.8.3
 *
 * @param string $table   Full table name.
 * @param int    $user_id User ID.
 * @return array[] Rows with an extra 'used_by' list (the member's entries only) and 'metadata_array'.
 */
function init_plugin_suite_user_engine_privacy_code_rows( $table, $user_id ) {
	global $wpdb;

	$user_id = (int) $user_id;
	$like    = '%' . $wpdb->esc_like( '"user_id":' . $user_id ) . '%';

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is fixed by this file.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Admin export / erasure.
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE metadata LIKE %s ORDER BY id ASC", $like ), ARRAY_A );
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$out = array();
	foreach ( (array) $rows as $row ) {
		$meta = json_decode( (string) $row['metadata'], true );
		if ( ! is_array( $meta ) || empty( $meta['used_by'] ) || ! is_array( $meta['used_by'] ) ) {
			continue;
		}

		$mine = array();
		foreach ( $meta['used_by'] as $entry ) {
			if ( is_array( $entry ) && (int) ( isset( $entry['user_id'] ) ? $entry['user_id'] : 0 ) === $user_id ) {
				$mine[] = $entry;
			}
		}

		if ( $mine ) {
			$row['used_by']        = $mine;
			$row['metadata_array'] = $meta;
			$out[]                 = $row;
		}
	}

	return $out;
}

// ==========================
// Exporters
// ==========================

add_filter( 'wp_privacy_personal_data_exporters', 'init_plugin_suite_user_engine_register_privacy_exporters' );

/**
 * Register the exporters.
 *
 * @since 1.8.3
 *
 * @param array $exporters Exporters.
 * @return array
 */
function init_plugin_suite_user_engine_register_privacy_exporters( $exporters ) {
	$exporters['init-user-engine-account']      = array(
		'exporter_friendly_name' => __( 'Init User Engine: account, profile and VIP', 'init-user-engine' ),
		'callback'               => 'init_plugin_suite_user_engine_privacy_export_account',
	);
	$exporters['init-user-engine-transactions'] = array(
		'exporter_friendly_name' => __( 'Init User Engine: Coin and Cash history', 'init-user-engine' ),
		'callback'               => 'init_plugin_suite_user_engine_privacy_export_transactions',
	);
	$exporters['init-user-engine-exp']          = array(
		'exporter_friendly_name' => __( 'Init User Engine: EXP history', 'init-user-engine' ),
		'callback'               => 'init_plugin_suite_user_engine_privacy_export_exp',
	);
	$exporters['init-user-engine-inbox']        = array(
		'exporter_friendly_name' => __( 'Init User Engine: inbox', 'init-user-engine' ),
		'callback'               => 'init_plugin_suite_user_engine_privacy_export_inbox',
	);
	$exporters['init-user-engine-codes']        = array(
		'exporter_friendly_name' => __( 'Init User Engine: gift and VIP codes', 'init-user-engine' ),
		'callback'               => 'init_plugin_suite_user_engine_privacy_export_codes',
	);

	return $exporters;
}

/**
 * Export account, progress, profile and VIP purchases (user meta, one page).
 *
 * @since 1.8.3
 *
 * @param string $email_address Email address.
 * @param int    $page          Page.
 * @return array
 */
function init_plugin_suite_user_engine_privacy_export_account( $email_address, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Signature of WordPress exporters.
	$user_id = init_plugin_suite_user_engine_privacy_user_id( $email_address );
	if ( ! $user_id ) {
		return array(
			'data' => array(),
			'done' => true,
		);
	}

	$meta  = static function ( $key ) use ( $user_id ) {
		return get_user_meta( $user_id, $key, true );
	};
	$items = array();

	// Account & progress.
	$vip_expire  = (int) $meta( 'iue_vip_expire' );
	$referrer_id = absint( $meta( 'iue_referred_by' ) );
	$referrer    = $referrer_id ? get_userdata( $referrer_id ) : false;
	$block       = $meta( 'iue_blocked' );
	$renamed     = (int) $meta( 'iue_display_name_changed_at' );

	$account = init_plugin_suite_user_engine_privacy_pairs(
		array(
			init_plugin_suite_user_engine_get_coin_label() => number_format_i18n( (int) $meta( 'iue_coin' ) ),
			init_plugin_suite_user_engine_get_cash_label() => number_format_i18n( (int) $meta( 'iue_cash' ) ),
			__( 'EXP', 'init-user-engine' )                => number_format_i18n( (int) $meta( 'iue_exp' ) ),
			__( 'Level', 'init-user-engine' )              => (int) $meta( 'iue_level' ) > 0 ? (int) $meta( 'iue_level' ) : '',
			__( 'VIP until', 'init-user-engine' )          => $vip_expire > 0 ? init_plugin_suite_user_engine_privacy_local_date( $vip_expire ) : '',
			__( 'Check-in streak', 'init-user-engine' )    => (int) $meta( 'iue_checkin_streak' ) > 0 ? (int) $meta( 'iue_checkin_streak' ) : '',
			__( 'Total check-ins', 'init-user-engine' )    => (int) $meta( 'iue_checkin_total' ) > 0 ? (int) $meta( 'iue_checkin_total' ) : '',
			__( 'Last check-in', 'init-user-engine' )      => is_scalar( $meta( 'iue_checkin_last' ) ) ? $meta( 'iue_checkin_last' ) : '',
			__( 'Last daily login bonus', 'init-user-engine' ) => is_scalar( $meta( 'iue_last_login_bonus' ) ) ? $meta( 'iue_last_login_bonus' ) : '',
			__( 'Invited by', 'init-user-engine' )         => $referrer ? $referrer->display_name : '',
			__( 'Display name last changed', 'init-user-engine' ) => $renamed > 0 ? init_plugin_suite_user_engine_privacy_unix_date( $renamed ) : '',
			__( 'Account blocked since', 'init-user-engine' ) => ( is_array( $block ) && ! empty( $block['time'] ) ) ? init_plugin_suite_user_engine_privacy_unix_date( (int) $block['time'] ) : '',
			__( 'Avatar uploads blocked', 'init-user-engine' ) => $meta( 'iue_avatar_ban' ) ? __( 'Yes', 'init-user-engine' ) : '',
		)
	);
	if ( $account ) {
		$items[] = array(
			'group_id'    => 'init-user-engine-account',
			'group_label' => __( 'Account and progress', 'init-user-engine' ),
			'item_id'     => 'iue-account-' . $user_id,
			'data'        => $account,
		);
	}

	// Profile.
	$avatar  = $meta( 'iue_custom_avatar' );
	$profile = init_plugin_suite_user_engine_privacy_pairs(
		array(
			__( 'Birthday', 'init-user-engine' )        => $meta( 'iue_dob' ),
			__( 'Gender', 'init-user-engine' )          => $meta( 'iue_gender' ),
			__( 'Website', 'init-user-engine' )         => $meta( 'iue_website' ),
			__( 'Facebook', 'init-user-engine' )        => $meta( 'iue_facebook' ),
			__( 'X (Twitter)', 'init-user-engine' )     => $meta( 'iue_twitter' ),
			__( 'Discord', 'init-user-engine' )         => $meta( 'iue_discord' ),
			__( 'Uploaded avatar', 'init-user-engine' ) => is_string( $avatar ) ? esc_url_raw( $avatar ) : '',
		)
	);
	if ( $profile ) {
		$items[] = array(
			'group_id'    => 'init-user-engine-profile',
			'group_label' => __( 'Profile', 'init-user-engine' ),
			'item_id'     => 'iue-profile-' . $user_id,
			'data'        => $profile,
		);
	}

	// VIP purchases.
	$vip_log = $meta( 'iue_vip_log' );
	foreach ( is_array( $vip_log ) ? $vip_log : array() as $i => $entry ) {
		if ( ! is_array( $entry ) ) {
			continue;
		}
		$currency = ( isset( $entry['currency'] ) && 'cash' === $entry['currency'] ) ? 'cash' : 'coin';
		$days     = isset( $entry['days'] ) ? (int) $entry['days'] : 0;
		$data     = init_plugin_suite_user_engine_privacy_pairs(
			array(
				__( 'Date', 'init-user-engine' )  => ! empty( $entry['time'] ) ? init_plugin_suite_user_engine_privacy_local_date( (int) $entry['time'] ) : '',
				__( 'Days', 'init-user-engine' )  => $days >= 9999 ? __( 'Lifetime', 'init-user-engine' ) : number_format_i18n( $days ),
				__( 'Price', 'init-user-engine' ) => isset( $entry[ $currency ] ) ? number_format_i18n( (int) $entry[ $currency ] ) . ' ' . ( 'cash' === $currency ? init_plugin_suite_user_engine_get_cash_label() : init_plugin_suite_user_engine_get_coin_label() ) : '',
			)
		);
		if ( $data ) {
			$items[] = array(
				'group_id'    => 'init-user-engine-vip',
				'group_label' => __( 'VIP purchases', 'init-user-engine' ),
				'item_id'     => 'iue-vip-' . $user_id . '-' . (int) $i,
				'data'        => $data,
			);
		}
	}

	return array(
		'data' => $items,
		'done' => true,
	);
}

/**
 * Export Coin/Cash history.
 *
 * @since 1.8.3
 *
 * @param string $email_address Email address.
 * @param int    $page          Page.
 * @return array
 */
function init_plugin_suite_user_engine_privacy_export_transactions( $email_address, $page = 1 ) {
	$user_id = init_plugin_suite_user_engine_privacy_user_id( $email_address );
	if ( ! $user_id ) {
		return array(
			'data' => array(),
			'done' => true,
		);
	}

	if ( 1 === (int) $page ) {
		init_plugin_suite_user_engine_privacy_flush_buffer();
	}

	$rows  = init_plugin_suite_user_engine_privacy_rows( init_plugin_suite_user_engine_txn_table(), 'id, type, amount, original_amount, change_type, source, vip_bonus, bonus_percent, logged_at', $user_id, $page );
	$items = array();

	foreach ( $rows as $row ) {
		$is_cash = 'cash' === $row['type'];
		$amount  = (int) $row['amount'];
		$orig    = (int) $row['original_amount'];

		$items[] = array(
			'group_id'    => 'init-user-engine-transactions',
			'group_label' => __( 'Coin and Cash history', 'init-user-engine' ),
			'item_id'     => 'iue-txn-' . (int) $row['id'],
			'data'        => init_plugin_suite_user_engine_privacy_pairs(
				array(
					__( 'Date', 'init-user-engine' )      => init_plugin_suite_user_engine_privacy_mysql_date( $row['logged_at'] ),
					__( 'Currency', 'init-user-engine' )  => $is_cash ? init_plugin_suite_user_engine_get_cash_label() : init_plugin_suite_user_engine_get_coin_label(),
					__( 'Amount', 'init-user-engine' )    => ( 'deduct' === $row['change_type'] ? '-' : '+' ) . number_format_i18n( abs( $amount ) ),
					__( 'Before VIP bonus', 'init-user-engine' ) => ( $row['vip_bonus'] && $orig && $orig !== $amount ) ? number_format_i18n( abs( $orig ) ) : '',
					__( 'VIP bonus', 'init-user-engine' ) => ( $row['vip_bonus'] && (int) $row['bonus_percent'] > 0 ) ? (int) $row['bonus_percent'] . '%' : '',
					__( 'Source', 'init-user-engine' )    => ucfirst( str_replace( '_', ' ', (string) $row['source'] ) ),
				)
			),
		);
	}

	return array(
		'data' => $items,
		'done' => count( $rows ) < init_plugin_suite_user_engine_privacy_per_page(),
	);
}

/**
 * Export EXP history.
 *
 * @since 1.8.3
 *
 * @param string $email_address Email address.
 * @param int    $page          Page.
 * @return array
 */
function init_plugin_suite_user_engine_privacy_export_exp( $email_address, $page = 1 ) {
	$user_id = init_plugin_suite_user_engine_privacy_user_id( $email_address );
	if ( ! $user_id ) {
		return array(
			'data' => array(),
			'done' => true,
		);
	}

	if ( 1 === (int) $page ) {
		init_plugin_suite_user_engine_privacy_flush_buffer();
	}

	$rows  = init_plugin_suite_user_engine_privacy_rows( init_plugin_suite_user_engine_exp_table(), 'id, amount, change_type, source, vip_bonus, logged_at', $user_id, $page );
	$items = array();

	foreach ( $rows as $row ) {
		$entry = array(
			'amount'    => (int) $row['amount'],
			'type'      => (string) $row['change_type'],
			'source'    => (string) $row['source'],
			'vip_bonus' => (bool) $row['vip_bonus'],
			'time'      => (string) $row['logged_at'],
		);

		$items[] = array(
			'group_id'    => 'init-user-engine-exp',
			'group_label' => __( 'EXP history', 'init-user-engine' ),
			'item_id'     => 'iue-exp-' . (int) $row['id'],
			'data'        => init_plugin_suite_user_engine_privacy_pairs(
				array(
					__( 'Date', 'init-user-engine' )      => init_plugin_suite_user_engine_privacy_mysql_date( $row['logged_at'] ),
					__( 'EXP', 'init-user-engine' )       => ( 'deduct' === $row['change_type'] ? '-' : '+' ) . number_format_i18n( abs( (int) $row['amount'] ) ),
					__( 'Source', 'init-user-engine' )    => init_plugin_suite_user_engine_format_exp_log( $entry ),
					__( 'VIP bonus', 'init-user-engine' ) => $row['vip_bonus'] ? __( 'Yes', 'init-user-engine' ) : '',
				)
			),
		);
	}

	return array(
		'data' => $items,
		'done' => count( $rows ) < init_plugin_suite_user_engine_privacy_per_page(),
	);
}

/**
 * Export inbox messages.
 *
 * @since 1.8.3
 *
 * @param string $email_address Email address.
 * @param int    $page          Page.
 * @return array
 */
function init_plugin_suite_user_engine_privacy_export_inbox( $email_address, $page = 1 ) {
	$user_id = init_plugin_suite_user_engine_privacy_user_id( $email_address );
	if ( ! $user_id ) {
		return array(
			'data' => array(),
			'done' => true,
		);
	}

	$rows  = init_plugin_suite_user_engine_privacy_rows( init_plugin_suite_user_engine_get_inbox_table(), 'id, title, content, type, status, link, created_at', $user_id, $page );
	$items = array();

	foreach ( $rows as $row ) {
		$items[] = array(
			'group_id'    => 'init-user-engine-inbox',
			'group_label' => __( 'Inbox', 'init-user-engine' ),
			'item_id'     => 'iue-inbox-' . (int) $row['id'],
			'data'        => init_plugin_suite_user_engine_privacy_pairs(
				array(
					__( 'Date', 'init-user-engine' )    => init_plugin_suite_user_engine_privacy_local_date( (int) $row['created_at'] ),
					__( 'Title', 'init-user-engine' )   => wp_strip_all_tags( (string) $row['title'] ),
					__( 'Message', 'init-user-engine' ) => wp_strip_all_tags( (string) $row['content'] ),
					__( 'Type', 'init-user-engine' )    => (string) $row['type'],
					__( 'Status', 'init-user-engine' )  => 'read' === $row['status'] ? __( 'Read', 'init-user-engine' ) : __( 'Unread', 'init-user-engine' ),
					__( 'Link', 'init-user-engine' )    => $row['link'] ? esc_url_raw( (string) $row['link'] ) : '',
				)
			),
		);
	}

	return array(
		'data' => $items,
		'done' => count( $rows ) < init_plugin_suite_user_engine_privacy_per_page(),
	);
}

/**
 * Export gift and VIP codes the member used or was given.
 *
 * @since 1.8.3
 *
 * @param string $email_address Email address.
 * @param int    $page          Page.
 * @return array
 */
function init_plugin_suite_user_engine_privacy_export_codes( $email_address, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Signature of WordPress exporters.
	global $wpdb;

	$user_id = init_plugin_suite_user_engine_privacy_user_id( $email_address );
	if ( ! $user_id ) {
		return array(
			'data' => array(),
			'done' => true,
		);
	}

	$items  = array();
	$tables = array(
		'redeem' => $wpdb->prefix . 'init_user_engine_redeem_codes',
		'vip'    => $wpdb->prefix . 'init_user_engine_vip_codes',
	);

	foreach ( $tables as $kind => $table ) {
		$kind_label = 'vip' === $kind ? __( 'VIP code', 'init-user-engine' ) : __( 'Gift code', 'init-user-engine' );

		$reward = static function ( $row ) use ( $kind ) {
			if ( 'vip' === $kind ) {
				/* translators: %s: number of VIP days. */
				return sprintf( __( '%s VIP days', 'init-user-engine' ), number_format_i18n( (int) $row['vip_days'] ) );
			}
			$parts = array();
			if ( (int) $row['coin_amount'] > 0 ) {
				$parts[] = number_format_i18n( (int) $row['coin_amount'] ) . ' ' . init_plugin_suite_user_engine_get_coin_label();
			}
			if ( (int) $row['cash_amount'] > 0 ) {
				$parts[] = number_format_i18n( (int) $row['cash_amount'] ) . ' ' . init_plugin_suite_user_engine_get_cash_label();
			}
			return implode( ', ', $parts );
		};

		// Codes used.
		foreach ( init_plugin_suite_user_engine_privacy_code_rows( $table, $user_id ) as $row ) {
			foreach ( $row['used_by'] as $n => $entry ) {
				$items[] = array(
					'group_id'    => 'init-user-engine-codes',
					'group_label' => __( 'Gift and VIP codes', 'init-user-engine' ),
					'item_id'     => 'iue-code-' . $kind . '-' . (int) $row['id'] . '-' . (int) $n,
					'data'        => init_plugin_suite_user_engine_privacy_pairs(
						array(
							__( 'Code', 'init-user-engine' )    => (string) $row['code'],
							__( 'Type', 'init-user-engine' )    => $kind_label,
							__( 'Reward', 'init-user-engine' )  => $reward( $row ),
							__( 'Used on', 'init-user-engine' ) => ! empty( $entry['used_at'] ) ? init_plugin_suite_user_engine_privacy_unix_date( (int) $entry['used_at'] ) : '',
						)
					),
				);
			}
		}

		// Codes given to the member only.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is fixed by this file.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin export.
		$locked = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_lock = %d ORDER BY id ASC", $user_id ), ARRAY_A );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		foreach ( (array) $locked as $row ) {
			$items[] = array(
				'group_id'    => 'init-user-engine-codes',
				'group_label' => __( 'Gift and VIP codes', 'init-user-engine' ),
				'item_id'     => 'iue-code-' . $kind . '-given-' . (int) $row['id'],
				'data'        => init_plugin_suite_user_engine_privacy_pairs(
					array(
						__( 'Code', 'init-user-engine' )   => (string) $row['code'],
						__( 'Type', 'init-user-engine' )   => $kind_label,
						__( 'Reward', 'init-user-engine' ) => $reward( $row ),
						__( 'Given to', 'init-user-engine' ) => __( 'This member only', 'init-user-engine' ),
						__( 'Status', 'init-user-engine' ) => (string) $row['status'],
						__( 'Valid until', 'init-user-engine' ) => ! empty( $row['valid_to'] ) ? init_plugin_suite_user_engine_privacy_unix_date( (int) $row['valid_to'] ) : '',
					)
				),
			);
		}
	}

	return array(
		'data' => $items,
		'done' => true,
	);
}

// ==========================
// Eraser
// ==========================

add_filter( 'wp_privacy_personal_data_erasers', 'init_plugin_suite_user_engine_register_privacy_eraser' );

/**
 * Register the eraser.
 *
 * @since 1.8.3
 *
 * @param array $erasers Erasers.
 * @return array
 */
function init_plugin_suite_user_engine_register_privacy_eraser( $erasers ) {
	$erasers['init-user-engine'] = array(
		'eraser_friendly_name' => __( 'Init User Engine', 'init-user-engine' ),
		'callback'             => 'init_plugin_suite_user_engine_privacy_erase',
	);
	return $erasers;
}

/**
 * How one part of the member's data is erased.
 *
 * Parts: profile, avatar, referral, vip_log, inbox, exp_log (delete | retain), transactions
 * (anonymize | delete | retain), code_usage (anonymize | retain), progress and restrictions
 * (retain | delete).
 *
 * @since 1.8.3
 *
 * @param string $part Part name.
 * @return string
 */
function init_plugin_suite_user_engine_privacy_erase_mode( $part ) {
	$defaults = array(
		'profile'      => 'delete',
		'avatar'       => 'delete',
		'referral'     => 'delete',
		'vip_log'      => 'delete',
		'inbox'        => 'delete',
		'exp_log'      => 'delete',
		'transactions' => 'anonymize',
		'code_usage'   => 'anonymize',
		'progress'     => 'retain',
		'restrictions' => 'retain',
	);
	$allowed  = array(
		'transactions' => array( 'anonymize', 'delete', 'retain' ),
		'code_usage'   => array( 'anonymize', 'retain' ),
	);

	if ( ! isset( $defaults[ $part ] ) ) {
		return 'retain';
	}

	/**
	 * Filters how one part of a member's data is erased by Tools → Erase Personal Data.
	 *
	 * @since 1.8.3
	 *
	 * @param string $mode Default mode of the part.
	 * @param string $part profile, avatar, referral, vip_log, inbox, exp_log, transactions, code_usage, progress or restrictions.
	 */
	$mode = (string) apply_filters( 'init_plugin_suite_user_engine_privacy_erase_mode', $defaults[ $part ], $part );
	$ok   = isset( $allowed[ $part ] ) ? $allowed[ $part ] : array( 'delete', 'retain' );

	return in_array( $mode, $ok, true ) ? $mode : $defaults[ $part ];
}

/**
 * User meta keys of each part.
 *
 * @since 1.8.3
 *
 * @return array<string, string[]>
 */
function init_plugin_suite_user_engine_privacy_meta_keys() {
	return array(
		'profile'      => array( 'iue_dob', 'iue_gender', 'iue_website', 'iue_facebook', 'iue_twitter', 'iue_discord' ),
		'avatar'       => array( 'iue_custom_avatar', 'iue_custom_avatar_sizes' ),
		'referral'     => array( 'iue_referred_by' ),
		'vip_log'      => array( 'iue_vip_log' ),
		'progress'     => array(
			'iue_coin',
			'iue_cash',
			'iue_exp',
			'iue_level',
			'iue_vip_expire',
			'iue_checkin_last',
			'iue_checkin_rewarded',
			'iue_checkin_streak',
			'iue_checkin_total',
			'iue_last_login_bonus',
			'iue_claim_after_timestamp',
			'iue_daily_tasks',
			'iue_comment_awarded_count',
			'iue_comment_anchor',
			'iue_profile_bonus_given',
			'iue_display_name_changed_at',
		),
		'restrictions' => array( 'iue_blocked', 'iue_avatar_ban' ),
	);
}

/**
 * Erase the member's data.
 *
 * @since 1.8.3
 *
 * @param string $email_address Email address.
 * @param int    $page          Page.
 * @return array
 */
function init_plugin_suite_user_engine_privacy_erase( $email_address, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Signature of WordPress erasers.
	global $wpdb;

	$out = array(
		'items_removed'  => false,
		'items_retained' => false,
		'messages'       => array(),
		'done'           => true,
	);

	$user_id = init_plugin_suite_user_engine_privacy_user_id( $email_address );
	if ( ! $user_id ) {
		return $out;
	}

	// Rows still in the write-behind buffer would be written after the erasure.
	if ( ! init_plugin_suite_user_engine_privacy_flush_buffer() ) {
		$out['items_retained'] = true;
		$out['messages'][]     = __( 'Some Coin, Cash or EXP history was still waiting to be saved. Run the erasure again in a few minutes to remove it too.', 'init-user-engine' );
	}

	$meta_keys = init_plugin_suite_user_engine_privacy_meta_keys();
	$retained  = array();

	// User meta parts.
	foreach ( $meta_keys as $part => $keys ) {
		$has = false;
		foreach ( $keys as $key ) {
			if ( metadata_exists( 'user', $user_id, $key ) ) {
				$has = true;
				break;
			}
		}
		if ( ! $has ) {
			continue;
		}

		if ( 'retain' === init_plugin_suite_user_engine_privacy_erase_mode( $part ) ) {
			$retained[] = $part;
			continue;
		}

		foreach ( $keys as $key ) {
			if ( delete_user_meta( $user_id, $key ) ) {
				$out['items_removed'] = true;
			}
		}
	}

	// Avatar files: found by name, so files of older uploads are removed too.
	if ( 'delete' === init_plugin_suite_user_engine_privacy_erase_mode( 'avatar' ) && function_exists( 'init_plugin_suite_user_engine_delete_all_avatar_files' ) ) {
		if ( init_plugin_suite_user_engine_delete_all_avatar_files( $user_id ) > 0 ) {
			$out['items_removed'] = true;
		}
	}

	// Inbox and EXP history.
	$histories = array(
		'inbox'   => array( init_plugin_suite_user_engine_get_inbox_table(), 'init_plugin_suite_user_engine_delete_all_inbox' ),
		'exp_log' => array( init_plugin_suite_user_engine_exp_table(), 'init_plugin_suite_user_engine_delete_exp_log_by_user' ),
	);
	foreach ( $histories as $part => $history ) {
		if ( 'delete' === init_plugin_suite_user_engine_privacy_erase_mode( $part ) ) {
			if ( call_user_func( $history[1], $user_id ) ) {
				$out['items_removed'] = true;
			}
			continue;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin table, admin erasure.
		if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$history[0]} WHERE user_id = %d", $user_id ) ) > 0 ) {
			$retained[] = $part;
		}
	}

	// Coin/Cash history.
	$txn = init_plugin_suite_user_engine_privacy_erase_transactions( $user_id );
	if ( $txn > 0 ) {
		$out['items_removed'] = true;
	} elseif ( $txn < 0 ) {
		$out['items_retained'] = true;
		$out['messages'][]     = __( 'Coin and Cash history was kept by the site settings.', 'init-user-engine' );
	}

	// Code redemptions.
	$codes = init_plugin_suite_user_engine_privacy_anonymize_code_usage( $user_id );
	if ( $codes > 0 ) {
		$out['items_removed']  = true;
		$out['items_retained'] = true;
		$out['messages'][]     = __( 'Gift and VIP code redemptions keep only the member ID, so the same code cannot be used twice.', 'init-user-engine' );
	} elseif ( $codes < 0 ) {
		$out['items_retained'] = true;
		$out['messages'][]     = __( 'Gift and VIP code redemptions were kept by the site settings.', 'init-user-engine' );
	}

	// Messages for kept parts.
	if ( $retained ) {
		$out['items_retained'] = true;
	}
	if ( in_array( 'progress', $retained, true ) ) {
		$out['messages'][] = __( 'Coin, Cash, EXP, level, VIP time and check-in progress were kept so the account keeps working. Delete the account to remove them.', 'init-user-engine' );
	}
	if ( in_array( 'restrictions', $retained, true ) ) {
		$out['messages'][] = __( 'Account restrictions (blocked account, avatar uploads banned) were kept.', 'init-user-engine' );
	}
	$labels = array(
		'profile'  => __( 'Profile', 'init-user-engine' ),
		'avatar'   => __( 'Uploaded avatar', 'init-user-engine' ),
		'referral' => __( 'Invited by', 'init-user-engine' ),
		'vip_log'  => __( 'VIP purchases', 'init-user-engine' ),
		'inbox'    => __( 'Inbox', 'init-user-engine' ),
		'exp_log'  => __( 'EXP history', 'init-user-engine' ),
	);
	foreach ( array_diff( $retained, array( 'progress', 'restrictions' ) ) as $part ) {
		/* translators: %s: name of the data, e.g. "Inbox". */
		$out['messages'][] = sprintf( __( '%s: kept by the site settings.', 'init-user-engine' ), isset( $labels[ $part ] ) ? $labels[ $part ] : $part );
	}

	/**
	 * Fires after Init User Engine erased a member's data.
	 *
	 * @since 1.8.3
	 *
	 * @param int   $user_id User ID.
	 * @param array $out     Result returned to WordPress.
	 */
	do_action( 'init_plugin_suite_user_engine_personal_data_erased', $user_id, $out );

	return $out;
}

/**
 * Anonymize, delete or keep the Coin/Cash history of a member.
 *
 * @since 1.8.3
 *
 * @param int $user_id User ID.
 * @return int Rows changed, -1 when rows were kept, 0 when there were none.
 */
function init_plugin_suite_user_engine_privacy_erase_transactions( $user_id ) {
	global $wpdb;

	$table = init_plugin_suite_user_engine_txn_table();
	$mode  = init_plugin_suite_user_engine_privacy_erase_mode( 'transactions' );

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is fixed by the plugin.
	if ( 'retain' === $mode ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Admin erasure.
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE user_id = %d", $user_id ) );
		return $count > 0 ? -1 : 0;
	}

	if ( 'delete' === $mode ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Admin erasure.
		$changed = $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE user_id = %d", $user_id ) );
	} else {
		// User ID 0: totals of the site stay right, the rows no longer point to anyone.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Admin erasure.
		$changed = $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET user_id = 0 WHERE user_id = %d", $user_id ) );
	}
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	if ( $changed ) {
		init_plugin_suite_user_engine_invalidate_txn_cache( $user_id );
	}

	return (int) $changed;
}

/**
 * Remove the login and display name saved with each code a member redeemed.
 *
 * The member ID stays, so the same code cannot be used twice.
 *
 * @since 1.8.3
 *
 * @param int  $user_id User ID.
 * @param bool $force   Ignore the erase mode (used when the account is deleted).
 * @return int Redemptions anonymized, -1 when they were kept, 0 when there were none.
 */
function init_plugin_suite_user_engine_privacy_anonymize_code_usage( $user_id, $force = false ) {
	global $wpdb;

	$user_id = (int) $user_id;
	if ( $user_id <= 0 ) {
		return 0;
	}

	$keep    = ! $force && 'retain' === init_plugin_suite_user_engine_privacy_erase_mode( 'code_usage' );
	$changed = 0;
	$found   = false;

	foreach ( array( 'init_user_engine_redeem_codes', 'init_user_engine_vip_codes' ) as $name ) {
		$table = $wpdb->prefix . $name;

		foreach ( init_plugin_suite_user_engine_privacy_code_rows( $table, $user_id ) as $row ) {
			$meta  = $row['metadata_array'];
			$dirty = false;

			foreach ( $meta['used_by'] as $i => $entry ) {
				if ( ! is_array( $entry ) || (int) ( isset( $entry['user_id'] ) ? $entry['user_id'] : 0 ) !== $user_id ) {
					continue;
				}
				if ( '' === (string) ( isset( $entry['username'] ) ? $entry['username'] : '' ) && '' === (string) ( isset( $entry['display_name'] ) ? $entry['display_name'] : '' ) ) {
					continue;
				}
				$found = true;
				if ( $keep ) {
					continue;
				}
				$meta['used_by'][ $i ]['username']     = '';
				$meta['used_by'][ $i ]['display_name'] = '';
				$dirty                                 = true;
				++$changed;
			}

			if ( $dirty ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin erasure.
				$wpdb->update(
					$table,
					array( 'metadata' => wp_json_encode( $meta ) ),
					array( 'id' => (int) $row['id'] ),
					array( '%s' ),
					array( '%d' )
				);
			}
		}
	}

	if ( $keep && $found ) {
		return -1;
	}

	return $changed;
}

// Deleted accounts: also clear the names saved with code redemptions.
add_action( 'init_plugin_suite_user_engine_user_data_purged', 'init_plugin_suite_user_engine_privacy_anonymize_deleted_user' );

/**
 * Anonymize code redemptions of a deleted account.
 *
 * @since 1.8.3
 *
 * @param int $user_id User ID.
 * @return void
 */
function init_plugin_suite_user_engine_privacy_anonymize_deleted_user( $user_id ) {
	// Multisite: the user may only have been removed from this site.
	if ( get_userdata( (int) $user_id ) ) {
		return;
	}
	init_plugin_suite_user_engine_privacy_anonymize_code_usage( (int) $user_id, true );
}

// ==========================
// Privacy policy
// ==========================

add_action( 'admin_init', 'init_plugin_suite_user_engine_privacy_policy_content' );

/**
 * Suggested text for the site's privacy policy (Settings → Privacy → Policy Guide).
 *
 * @since 1.8.3
 *
 * @return void
 */
function init_plugin_suite_user_engine_privacy_policy_content() {
	if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
		return;
	}

	$content  = '<p class="privacy-policy-tutorial">' . esc_html__( 'Init User Engine stores the following data about logged-in members. Adjust the text to match the features you use.', 'init-user-engine' ) . '</p>';
	$content .= '<p>' . esc_html__( 'When you have an account, we store your Coin and Cash balance and history, EXP and level, VIP time and purchases, daily check-ins and rewards, the messages in your inbox, gift and VIP codes you used, who invited you, and the profile details you add (birthday, gender, website, social profiles and uploaded avatar).', 'init-user-engine' ) . '</p>';
	$content .= '<p>' . esc_html__( 'You can ask us to export or erase this data. When it is erased, your profile details, avatar, inbox and EXP history are deleted, and your Coin and Cash history is kept without your name. Your balance, level and VIP time stay with your account until the account is deleted.', 'init-user-engine' ) . '</p>';

	wp_add_privacy_policy_content( 'Init User Engine', wp_kses_post( $content ) );
}

// ==========================
// Privacy consent on the register form
// ==========================

/**
 * The published Privacy Policy page (Settings → Privacy) to agree to before registering.
 *
 * @since 1.8.4
 *
 * @return array{url:string,title:string}|null Null when there is no published page or the checkbox is turned off.
 */
function init_plugin_suite_user_engine_register_privacy_policy() {
	$page_id = (int) get_option( 'wp_page_for_privacy_policy' );
	$policy  = null;

	if ( $page_id ) {
		// 1.8.9: the register form is on every page a visitor opens. The address and title of the page are
		// kept in an autoloaded option, so visitors no longer cost a database query for them.
		$cache = get_option( 'iue_privacy_page_cache' );
		$key   = md5( $page_id . '|' . home_url( '/' ) . '|' . get_option( 'permalink_structure' ) . '|' . determine_locale() );

		if ( ! is_array( $cache ) || ! isset( $cache[ $key ] ) ) {
			$cache = is_array( $cache ) && count( $cache ) < 20 ? $cache : array();
			$url   = get_privacy_policy_url();

			$cache[ $key ] = '' === $url ? array() : array(
				'url'   => $url,
				'title' => trim( wp_strip_all_tags( get_the_title( $page_id ) ) ),
			);
			update_option( 'iue_privacy_page_cache', $cache, true );
		}

		if ( ! empty( $cache[ $key ]['url'] ) ) {
			$policy = $cache[ $key ];
			if ( '' === $policy['title'] ) {
				$policy['title'] = __( 'Privacy Policy', 'init-user-engine' );
			}
		}
	}

	/**
	 * Filters the Privacy Policy the member must agree to before registering.
	 * Return null to hide the checkbox (and stop requiring it).
	 *
	 * @since 1.8.4
	 *
	 * @param array|null $policy `url` and `title` of the page, or null.
	 */
	$policy = apply_filters( 'init_plugin_suite_user_engine_register_privacy_policy', $policy );

	if ( ! is_array( $policy ) || empty( $policy['url'] ) ) {
		return null;
	}

	return [
		'url'   => (string) $policy['url'],
		'title' => isset( $policy['title'] ) && '' !== (string) $policy['title'] ? (string) $policy['title'] : __( 'Privacy Policy', 'init-user-engine' ),
	];
}

/**
 * Forget the saved address and title when a page changes.
 *
 * @since 1.8.9
 *
 * @param int $post_id Post ID.
 * @return void
 */
function init_plugin_suite_user_engine_forget_privacy_page( $post_id = 0 ) {
	if ( $post_id && 'page' !== get_post_type( $post_id ) ) {
		return;
	}
	if ( false !== get_option( 'iue_privacy_page_cache' ) ) {
		delete_option( 'iue_privacy_page_cache' );
	}
}
add_action( 'clean_post_cache', 'init_plugin_suite_user_engine_forget_privacy_page' );
add_action( 'update_option_wp_page_for_privacy_policy', 'init_plugin_suite_user_engine_forget_privacy_page', 10, 0 );

/**
 * Label of the consent checkbox, with the link to the policy page (HTML, escaped).
 *
 * @since 1.8.4
 *
 * @param array $policy From init_plugin_suite_user_engine_register_privacy_policy().
 * @return string
 */
function init_plugin_suite_user_engine_register_privacy_label( $policy ) {
	$link = sprintf(
		'<a href="%1$s" target="_blank" rel="noopener">%2$s</a>',
		esc_url( $policy['url'] ),
		esc_html( $policy['title'] )
	);

	/* translators: %s: link to the Privacy Policy page. */
	return sprintf( esc_html__( 'I have read and agree to the %s', 'init-user-engine' ), $link );
}

/**
 * Prints the consent checkbox on the register form (templates/register-form.php).
 * Prints nothing when the site has no published Privacy Policy page.
 *
 * @since 1.8.4
 *
 * @return void
 */
function init_plugin_suite_user_engine_register_privacy_field() {
	$policy = init_plugin_suite_user_engine_register_privacy_policy();
	if ( ! $policy ) {
		return;
	}
	?>
	<p class="iue-form-group iue-register-privacy">
		<label for="iue_register_privacy">
			<input type="checkbox" name="privacy_consent" id="iue_register_privacy" value="1" required>
			<span><?php echo init_plugin_suite_user_engine_register_privacy_label( $policy ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built. ?></span>
		</label>
	</p>
	<?php
}
