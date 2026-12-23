<?php
/**
 * Read-only check-in state of a member, for apps, widgets and themes.
 *
 * Checking in and claiming the reward still go through POST /checkin and POST /claim-reward
 * (or their callbacks), which run under the per-user lock.
 *
 * @package Init_User_Engine
 * @since   1.8.9
 */

defined( 'ABSPATH' ) || exit;

/**
 * Minutes a member must stay after checking in before the online reward can be claimed.
 *
 * @since 1.8.9
 *
 * @param int $user_id User ID.
 * @return int
 */
function init_plugin_suite_user_engine_get_online_minutes( $user_id ) {
	$user_id  = absint( $user_id );
	$settings = (array) get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
	$minutes  = isset( $settings['online_minutes'] ) ? absint( $settings['online_minutes'] ) : 10;
	$is_vip   = init_plugin_suite_user_engine_is_vip( $user_id );

	if ( $is_vip ) {
		$minutes = max( 1, (int) ceil( $minutes / 2 ) );
	}

	/** This filter is documented in includes/rest-api.php */
	return absint( apply_filters( 'init_plugin_suite_user_engine_online_minutes', $minutes, $user_id, $is_vip ) );
}

/**
 * Everything a screen needs to show the daily check-in. Changes nothing.
 *
 * @since 1.8.9
 *
 * @param int $user_id User ID.
 * @return array {
 *     @type bool       $checked_in Checked in today.
 *     @type int        $streak     Current streak. 0 when it was broken and cannot be kept.
 *     @type int        $total      Check-ins of all time.
 *     @type array|null $restore    Offer to keep a broken streak, see init_plugin_suite_user_engine_get_streak_restore_offer().
 *     @type bool       $rewarded   The online reward of today was claimed.
 *     @type int        $wait       Seconds until the online reward can be claimed. 0 when it is ready, or before checking in.
 *     @type int        $minutes    Minutes to stay before the online reward.
 *     @type array      $rewards    `checkin` and `online`, each with coin, exp and cash.
 * }
 */
function init_plugin_suite_user_engine_get_checkin_status( $user_id ) {
	$user_id    = absint( $user_id );
	$settings   = (array) get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
	$today      = init_plugin_suite_user_engine_today();
	$yesterday  = wp_date( 'Y-m-d', time() - DAY_IN_SECONDS );
	$last       = (string) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_last', '' );
	$checked_in = $last === $today;
	$restore    = $checked_in ? null : init_plugin_suite_user_engine_get_streak_restore_offer( $user_id );
	$streak     = (int) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_streak', 0 );
	$rewarded   = $checked_in && (bool) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_rewarded', false );
	$wait       = 0;

	if ( ! $checked_in && $last !== $yesterday && ! $restore ) {
		$streak = 0;
	}

	if ( $checked_in && ! $rewarded ) {
		// Saved with the clock of the site, like in POST /checkin.
		$ready_at = (int) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_claim_after_timestamp', 0 );
		$wait     = max( 0, $ready_at - current_time( 'timestamp' ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- Must match the saved clock.
	}

	return array(
		'checked_in' => $checked_in,
		'streak'     => $streak,
		'total'      => (int) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_total', 0 ),
		'restore'    => $restore,
		'rewarded'   => $rewarded,
		'wait'       => $wait,
		'minutes'    => init_plugin_suite_user_engine_get_online_minutes( $user_id ),
		'rewards'    => array(
			'checkin' => init_plugin_suite_user_engine_daily_task_setting_rewards(
				$settings,
				'checkin',
				array(
					'coin' => 10,
					'exp'  => 50,
				)
			),
			'online'  => init_plugin_suite_user_engine_daily_task_setting_rewards(
				$settings,
				'online',
				array(
					'coin' => 100,
					'exp'  => 50,
				)
			),
		),
	);
}
