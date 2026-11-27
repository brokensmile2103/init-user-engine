<?php
/**
 * Daily tasks (1.8.0).
 *
 * Besides the auto tasks (check-in, online reward) members get claimable tasks:
 * each one has a target ("post 3 comments"), a progress counter that resets every
 * day and a reward the member claims from the Daily Tasks modal. When every task
 * is done, an optional bonus can be claimed too.
 *
 * Themes and plugins add their own tasks:
 *
 *     add_filter( 'init_plugin_suite_user_engine_daily_task_definitions', function ( $tasks ) {
 *         $tasks['read_chapters'] = [
 *             'title'       => 'Read 5 chapters',
 *             'description' => 'Any 5 different chapters.',
 *             'target'      => 5,
 *             'rewards'     => [ 'coin' => 20, 'exp' => 30 ],
 *             'icon'        => 'book',
 *         ];
 *         return $tasks;
 *     } );
 *
 *     // When it happens (an object ID counts once per day):
 *     do_action( 'init_plugin_suite_user_engine_daily_task_progress', $user_id, 'read_chapters', 1, $chapter_id );
 *
 * Progress is kept in one user meta (iue_daily_tasks) that is overwritten when
 * the day changes, so nothing piles up.
 *
 * @package Init_User_Engine
 * @since   1.8.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** User meta that stores today's progress. */
const INIT_PLUGIN_SUITE_IUE_DAILY_TASKS_META = 'iue_daily_tasks';

/**
 * Whether claimable daily tasks are on.
 *
 * @since 1.8.0
 *
 * @return bool
 */
function init_plugin_suite_user_engine_daily_tasks_enabled() {
	$options = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );

	/**
	 * Filters whether claimable daily tasks are on.
	 *
	 * @since 1.8.0
	 *
	 * @param bool $enabled Value of the "Enable Claimable Tasks" setting.
	 */
	return (bool) apply_filters( 'init_plugin_suite_user_engine_daily_tasks_enabled', ! empty( $options['daily_tasks_enabled'] ) );
}

/**
 * Icon names the Daily Tasks modal can draw. Unknown names fall back to "task".
 *
 * @since 1.8.0
 *
 * @return string[]
 */
function init_plugin_suite_user_engine_daily_task_icons() {
	return array( 'task', 'chat', 'book', 'star', 'heart', 'gift', 'fire', 'clock', 'user', 'coin', 'eye', 'trophy', 'bookmark', 'share', 'pen', 'paw', 'dice', 'check' );
}

/**
 * Tasks registered with init_plugin_suite_user_engine_register_daily_task().
 *
 * @since 1.8.0
 * @access private
 *
 * @return array
 */
function &init_plugin_suite_user_engine_daily_task_registry() {
	static $registry = array();
	return $registry;
}

/**
 * Register a claimable daily task. Call it on or before "init".
 *
 * Same arguments as one entry of the init_plugin_suite_user_engine_daily_task_definitions filter.
 *
 * @since 1.8.0
 *
 * @param string $key  Task key (sanitize_key).
 * @param array  $args Task arguments.
 * @return void
 */
function init_plugin_suite_user_engine_register_daily_task( $key, array $args ) {
	$key = sanitize_key( $key );
	if ( '' === $key ) {
		return;
	}

	$registry         = &init_plugin_suite_user_engine_daily_task_registry();
	$registry[ $key ] = $args;

	init_plugin_suite_user_engine_get_daily_task_definitions( true );
}

/**
 * Rewards read from the settings for one built-in task.
 *
 * @since 1.8.0
 * @access private
 *
 * @param array  $options  Plugin settings.
 * @param string $prefix   Setting prefix, e.g. "task_comment".
 * @param array  $defaults Default coin/exp/cash.
 * @return array
 */
function init_plugin_suite_user_engine_daily_task_setting_rewards( $options, $prefix, $defaults ) {
	$rewards = array();
	foreach ( array( 'coin', 'exp', 'cash' ) as $type ) {
		$rewards[ $type ] = absint( $options[ $prefix . '_' . $type ] ?? ( $defaults[ $type ] ?? 0 ) );
	}
	return $rewards;
}

/**
 * Claimable task definitions, normalized and sorted.
 *
 * Each entry: key, title, description, target, rewards {coin, exp, cash}, icon,
 * order, url, vip_only, bonus (counts toward the all-done bonus).
 *
 * @since 1.8.0
 *
 * @param bool $refresh Rebuild instead of using the copy cached for this request.
 * @return array Keyed by task key.
 */
function init_plugin_suite_user_engine_get_daily_task_definitions( $refresh = false ) {
	static $cache = null;

	if ( null !== $cache && ! $refresh ) {
		return $cache;
	}

	// Titles are translated, so do not build (and cache) before translations load.
	if ( ! did_action( 'init' ) ) {
		return array();
	}

	$options = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
	$tasks   = array();

	$comment_target = absint( $options['task_comment_target'] ?? 3 );
	if ( $comment_target > 0 ) {
		$tasks['comment'] = array(
			'title'       => sprintf(
				/* translators: %d: number of comments. */
				_n( 'Post %d comment', 'Post %d comments', $comment_target, 'init-user-engine' ),
				$comment_target
			),
			'description' => __( 'Join the discussion anywhere on the site.', 'init-user-engine' ),
			'target'      => $comment_target,
			'rewards'     => init_plugin_suite_user_engine_daily_task_setting_rewards( $options, 'task_comment', array( 'coin' => 10, 'exp' => 20 ) ),
			'icon'        => 'chat',
			'order'       => 30,
		);
	}

	$read_target = absint( $options['task_read_target'] ?? 0 );
	if ( $read_target > 0 ) {
		$tasks['read_posts'] = array(
			'title'       => sprintf(
				/* translators: %d: number of posts. */
				_n( 'Read %d post', 'Read %d different posts', $read_target, 'init-user-engine' ),
				$read_target
			),
			'description' => __( 'Open posts you have not read today.', 'init-user-engine' ),
			'target'      => $read_target,
			'rewards'     => init_plugin_suite_user_engine_daily_task_setting_rewards( $options, 'task_read', array( 'coin' => 10, 'exp' => 20 ) ),
			'icon'        => 'book',
			'order'       => 40,
		);
	}

	$tasks = array_merge( $tasks, init_plugin_suite_user_engine_daily_task_registry() );

	/**
	 * Filters the claimable daily tasks.
	 *
	 * @since 1.8.0
	 *
	 * @param array $tasks Keyed by task key. Each task:
	 *     @type string $title       Required. Shown in the list.
	 *     @type string $description Optional. One short line under the title.
	 *     @type int    $target      How many times it must happen today. Default 1.
	 *     @type array  $rewards     { coin, exp, cash } paid when claimed. VIP bonus applies to coin/cash.
	 *     @type string $icon        One of init_plugin_suite_user_engine_daily_task_icons(). Default "task".
	 *     @type int    $order       Sort order. Built-in tasks use 30-40. Default 50.
	 *     @type string $url         Optional link for a "Go" button while the task is not done.
	 *     @type bool   $vip_only    Only VIP members see and progress it. Default false.
	 *     @type bool   $bonus       Counts toward the all-done bonus. Default true.
	 */
	$tasks = apply_filters( 'init_plugin_suite_user_engine_daily_task_definitions', $tasks );

	$icons    = init_plugin_suite_user_engine_daily_task_icons();
	$reserved = array( 'checkin', 'online_reward', 'all_done' );
	$out      = array();

	foreach ( (array) $tasks as $key => $task ) {
		if ( ! is_array( $task ) ) {
			continue;
		}

		$key = sanitize_key( is_string( $key ) ? $key : ( $task['key'] ?? '' ) );
		if ( '' === $key || in_array( $key, $reserved, true ) ) {
			continue;
		}

		$rewards = array();
		foreach ( array( 'coin', 'exp', 'cash' ) as $type ) {
			$rewards[ $type ] = absint( $task['rewards'][ $type ] ?? 0 );
		}

		$icon = sanitize_key( $task['icon'] ?? 'task' );

		$out[ $key ] = array(
			'key'         => $key,
			'title'       => wp_strip_all_tags( (string) ( $task['title'] ?? $key ) ),
			'description' => wp_strip_all_tags( (string) ( $task['description'] ?? '' ) ),
			'target'      => max( 1, absint( $task['target'] ?? 1 ) ),
			'rewards'     => $rewards,
			'icon'        => in_array( $icon, $icons, true ) ? $icon : 'task',
			'order'       => (int) ( $task['order'] ?? 50 ),
			'url'         => esc_url_raw( (string) ( $task['url'] ?? '' ) ),
			'vip_only'    => ! empty( $task['vip_only'] ),
			'bonus'       => ! array_key_exists( 'bonus', $task ) || ! empty( $task['bonus'] ),
		);
	}

	$position = array_flip( array_keys( $out ) );
	uasort(
		$out,
		function ( $a, $b ) use ( $position ) {
			if ( $a['order'] === $b['order'] ) {
				return $position[ $a['key'] ] <=> $position[ $b['key'] ];
			}
			return $a['order'] <=> $b['order'];
		}
	);

	$cache = $out;
	return $out;
}

/**
 * Rewards of the all-done bonus.
 *
 * @since 1.8.0
 *
 * @return array { coin, exp, cash }
 */
function init_plugin_suite_user_engine_daily_bonus_rewards() {
	$options = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );

	/**
	 * Filters the all-done bonus. Return all zeros to turn it off.
	 *
	 * @since 1.8.0
	 *
	 * @param array $rewards { coin, exp, cash } from the settings.
	 */
	$rewards = (array) apply_filters(
		'init_plugin_suite_user_engine_daily_bonus_rewards',
		init_plugin_suite_user_engine_daily_task_setting_rewards( $options, 'daily_bonus', array() )
	);

	return array(
		'coin' => absint( $rewards['coin'] ?? 0 ),
		'exp'  => absint( $rewards['exp'] ?? 0 ),
		'cash' => absint( $rewards['cash'] ?? 0 ),
	);
}

/**
 * Today's progress of a user.
 *
 * @since 1.8.0
 *
 * @param int $user_id User ID.
 * @return array { d: date, p: progress by key, o: counted object IDs by key, c: claimed keys }
 */
function init_plugin_suite_user_engine_get_daily_task_state( $user_id ) {
	$today = init_plugin_suite_user_engine_today();
	$raw   = get_user_meta( (int) $user_id, INIT_PLUGIN_SUITE_IUE_DAILY_TASKS_META, true );

	if ( ! is_array( $raw ) || ( $raw['d'] ?? '' ) !== $today ) {
		return array(
			'd' => $today,
			'p' => array(),
			'o' => array(),
			'c' => array(),
		);
	}

	return array(
		'd' => $today,
		'p' => array_map( 'absint', (array) ( $raw['p'] ?? array() ) ),
		'o' => (array) ( $raw['o'] ?? array() ),
		'c' => (array) ( $raw['c'] ?? array() ),
	);
}

/**
 * Save today's progress of a user.
 *
 * @since 1.8.0
 * @access private
 *
 * @param int   $user_id User ID.
 * @param array $state   State from init_plugin_suite_user_engine_get_daily_task_state().
 * @return void
 */
function init_plugin_suite_user_engine_save_daily_task_state( $user_id, array $state ) {
	update_user_meta( (int) $user_id, INIT_PLUGIN_SUITE_IUE_DAILY_TASKS_META, $state );
}

/**
 * Whether a user can see and progress a task.
 *
 * @since 1.8.0
 *
 * @param int   $user_id User ID.
 * @param array $task    Normalized task.
 * @return bool
 */
function init_plugin_suite_user_engine_daily_task_available( $user_id, array $task ) {
	$available = empty( $task['vip_only'] ) || init_plugin_suite_user_engine_is_vip( $user_id );

	/**
	 * Filters whether a user can see and progress a claimable task.
	 *
	 * @since 1.8.0
	 *
	 * @param bool  $available Whether the task is available.
	 * @param int   $user_id   User ID.
	 * @param array $task      Normalized task.
	 */
	return (bool) apply_filters( 'init_plugin_suite_user_engine_daily_task_available', $available, (int) $user_id, $task );
}

/**
 * Add progress to a claimable task for today.
 *
 * Also hooked to the action of the same name, so callers do not need function_exists():
 * do_action( 'init_plugin_suite_user_engine_daily_task_progress', $user_id, $key, $amount, $object_id ).
 *
 * @since 1.8.0
 *
 * @param int        $user_id   User ID.
 * @param string     $key       Task key.
 * @param int        $amount    Steps to add. Default 1.
 * @param int|string $object_id Optional. When given, the same object counts only once per day (e.g. a post ID).
 * @return int|false New progress, or false when the task is unknown, off or not available.
 */
function init_plugin_suite_user_engine_daily_task_progress( $user_id, $key, $amount = 1, $object_id = 0 ) {
	$user_id   = absint( $user_id );
	$key       = sanitize_key( $key );
	$amount    = absint( $amount );
	$object_id = is_scalar( $object_id ) ? substr( sanitize_key( (string) $object_id ), 0, 40 ) : '';

	if ( ! $user_id || ! $amount || '' === $key ) {
		return false;
	}

	if ( '0' === $object_id ) {
		$object_id = '';
	}

	if ( ! init_plugin_suite_user_engine_daily_tasks_enabled() ) {
		return false;
	}

	$tasks = init_plugin_suite_user_engine_get_daily_task_definitions();
	if ( ! isset( $tasks[ $key ] ) || ! init_plugin_suite_user_engine_daily_task_available( $user_id, $tasks[ $key ] ) ) {
		return false;
	}

	$task   = $tasks[ $key ];
	$target = $task['target'];

	// Cheap exit without the lock: done already, or this object was counted.
	$state = init_plugin_suite_user_engine_get_daily_task_state( $user_id );
	if ( ( $state['p'][ $key ] ?? 0 ) >= $target ) {
		return (int) $state['p'][ $key ];
	}
	if ( '' !== $object_id && in_array( $object_id, (array) ( $state['o'][ $key ] ?? array() ), true ) ) {
		return (int) ( $state['p'][ $key ] ?? 0 );
	}

	// Parallel requests must not drop a step. When the lock is busy, go on without it.
	$locked = init_plugin_suite_user_engine_lock_user( $user_id, 2 );

	try {
		$state   = init_plugin_suite_user_engine_get_daily_task_state( $user_id );
		$current = (int) ( $state['p'][ $key ] ?? 0 );

		if ( $current >= $target ) {
			return $current;
		}

		if ( '' !== $object_id ) {
			$seen = array_values( (array) ( $state['o'][ $key ] ?? array() ) );
			if ( in_array( $object_id, $seen, true ) ) {
				return $current;
			}
			$seen[]              = $object_id;
			$state['o'][ $key ] = array_slice( $seen, -$target );
		}

		$new                = min( $target, $current + $amount );
		$state['p'][ $key ] = $new;

		init_plugin_suite_user_engine_save_daily_task_state( $user_id, $state );
	} finally {
		if ( $locked ) {
			init_plugin_suite_user_engine_unlock_user( $user_id );
		}
	}

	/**
	 * Fires after progress was added to a daily task.
	 *
	 * @since 1.8.0
	 *
	 * @param int    $user_id User ID.
	 * @param string $key     Task key.
	 * @param int    $new     New progress.
	 * @param array  $task    Normalized task.
	 */
	do_action( 'init_plugin_suite_user_engine_daily_task_progressed', $user_id, $key, $new, $task );

	if ( $new >= $target ) {
		/**
		 * Fires when a daily task reaches its target (it can now be claimed).
		 *
		 * @since 1.8.0
		 *
		 * @param int    $user_id User ID.
		 * @param string $key     Task key.
		 * @param array  $task    Normalized task.
		 */
		do_action( 'init_plugin_suite_user_engine_daily_task_completed', $user_id, $key, $task );
	}

	return $new;
}

/**
 * Action wrapper of init_plugin_suite_user_engine_daily_task_progress().
 *
 * @since 1.8.0
 *
 * @param int        $user_id   User ID.
 * @param string     $key       Task key.
 * @param int        $amount    Steps to add.
 * @param int|string $object_id Optional object counted once per day.
 * @return void
 */
function init_plugin_suite_user_engine_daily_task_progress_action( $user_id, $key, $amount = 1, $object_id = 0 ) {
	init_plugin_suite_user_engine_daily_task_progress( $user_id, $key, $amount, $object_id );
}
add_action( 'init_plugin_suite_user_engine_daily_task_progress', 'init_plugin_suite_user_engine_daily_task_progress_action', 10, 4 );

/**
 * Whether the check-in and online auto tasks are done today.
 *
 * @since 1.8.0
 * @access private
 *
 * @param int $user_id User ID.
 * @return array { checkin: bool, online_reward: bool }
 */
function init_plugin_suite_user_engine_daily_auto_status( $user_id ) {
	$today    = init_plugin_suite_user_engine_today();
	$last     = init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_last', '' );
	$rewarded = (bool) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_rewarded', false );

	return array(
		'checkin'       => $last === $today,
		'online_reward' => $last === $today && $rewarded,
	);
}

/**
 * Status of the claimable tasks and the bonus for a user.
 *
 * @since 1.8.0
 *
 * @param int        $user_id User ID.
 * @param array|null $state   Optional state, read when null.
 * @return array {
 *     @type array $tasks Keyed by key: task + progress, status (pending|claimable|claimed).
 *     @type array $bonus Null when off, else: rewards, done, required, status.
 * }
 */
function init_plugin_suite_user_engine_daily_task_overview( $user_id, $state = null ) {
	$result = array(
		'tasks' => array(),
		'bonus' => null,
	);

	if ( ! init_plugin_suite_user_engine_daily_tasks_enabled() ) {
		return $result;
	}

	$state = is_array( $state ) ? $state : init_plugin_suite_user_engine_get_daily_task_state( $user_id );
	$auto  = init_plugin_suite_user_engine_daily_auto_status( $user_id );

	$required = array( 'checkin', 'online_reward' );
	$done     = array_keys( array_filter( $auto ) );

	foreach ( init_plugin_suite_user_engine_get_daily_task_definitions() as $key => $task ) {
		if ( ! init_plugin_suite_user_engine_daily_task_available( $user_id, $task ) ) {
			continue;
		}

		$progress = min( $task['target'], (int) ( $state['p'][ $key ] ?? 0 ) );
		$claimed  = ! empty( $state['c'][ $key ] );

		if ( $claimed ) {
			$status = 'claimed';
		} elseif ( $progress >= $task['target'] ) {
			$status = 'claimable';
		} else {
			$status = 'pending';
		}

		$task['progress']       = $progress;
		$task['status']         = $status;
		$result['tasks'][ $key ] = $task;

		if ( $task['bonus'] ) {
			$required[] = $key;
			if ( $claimed ) {
				$done[] = $key;
			}
		}
	}

	$rewards = init_plugin_suite_user_engine_daily_bonus_rewards();

	/**
	 * Filters the task keys the all-done bonus waits for.
	 *
	 * @since 1.8.0
	 *
	 * @param string[] $required Keys. Auto tasks are "checkin" and "online_reward".
	 * @param int      $user_id  User ID.
	 */
	$required = array_values( array_unique( (array) apply_filters( 'init_plugin_suite_user_engine_daily_bonus_tasks', $required, (int) $user_id ) ) );

	if ( array_sum( $rewards ) > 0 && ! empty( $required ) ) {
		$done_count = count( array_intersect( $required, $done ) );
		$total      = count( $required );

		if ( ! empty( $state['c']['all_done'] ) ) {
			$status = 'claimed';
		} elseif ( $done_count >= $total ) {
			$status = 'claimable';
		} else {
			$status = 'pending';
		}

		$result['bonus'] = array(
			'key'      => 'all_done',
			'rewards'  => $rewards,
			'progress' => $done_count,
			'target'   => $total,
			'status'   => $status,
		);
	}

	return $result;
}

/**
 * Number of rewards a user can claim right now (menu badge).
 *
 * @since 1.8.0
 *
 * @param int $user_id User ID.
 * @return int
 */
function init_plugin_suite_user_engine_count_claimable_daily_tasks( $user_id ) {
	$overview = init_plugin_suite_user_engine_daily_task_overview( $user_id );
	$count    = 0;

	foreach ( $overview['tasks'] as $task ) {
		if ( 'claimable' === $task['status'] ) {
			++$count;
		}
	}

	if ( $overview['bonus'] && 'claimable' === $overview['bonus']['status'] ) {
		++$count;
	}

	return $count;
}

/**
 * Pay one reward set.
 *
 * @since 1.8.0
 * @access private
 *
 * @param int    $user_id User ID.
 * @param array  $rewards { coin, exp, cash }.
 * @param string $source  Log source.
 * @return array|null EXP data from init_plugin_suite_user_engine_add_exp(), null when no EXP.
 */
function init_plugin_suite_user_engine_daily_task_pay( $user_id, array $rewards, $source ) {
	$exp_data = null;

	if ( ! empty( $rewards['exp'] ) ) {
		$exp_data = init_plugin_suite_user_engine_add_exp( $user_id, (int) $rewards['exp'] );
		init_plugin_suite_user_engine_log_exp( $user_id, (int) $rewards['exp'], $source, 'add' );
	}

	if ( ! empty( $rewards['coin'] ) ) {
		init_plugin_suite_user_engine_add_coin( $user_id, (int) $rewards['coin'] );
		init_plugin_suite_user_engine_log_transaction( $user_id, 'coin', (int) $rewards['coin'], $source, 'add' );
	}

	if ( ! empty( $rewards['cash'] ) ) {
		init_plugin_suite_user_engine_add_cash( $user_id, (int) $rewards['cash'] );
		init_plugin_suite_user_engine_log_transaction( $user_id, 'cash', (int) $rewards['cash'], $source, 'add' );
	}

	return $exp_data;
}

/**
 * Claim one task, the bonus ("all_done") or everything claimable ("all").
 *
 * @since 1.8.0
 *
 * @param int    $user_id User ID.
 * @param string $key     Task key, "all_done" or "all".
 * @return array|WP_Error { claimed: string[], rewards: {coin, exp, cash}, exp_data: array|null }
 */
function init_plugin_suite_user_engine_claim_daily_task( $user_id, $key ) {
	$user_id = absint( $user_id );
	$key     = sanitize_key( $key );

	if ( ! $user_id || '' === $key ) {
		return new WP_Error( 'invalid_task', __( 'Unknown task.', 'init-user-engine' ), array( 'status' => 400 ) );
	}

	if ( ! init_plugin_suite_user_engine_daily_tasks_enabled() ) {
		return new WP_Error( 'tasks_disabled', __( 'Daily tasks are turned off.', 'init-user-engine' ), array( 'status' => 403 ) );
	}

	if ( ! init_plugin_suite_user_engine_lock_user( $user_id, 3 ) ) {
		return init_plugin_suite_user_engine_busy_error();
	}

	$claimed  = array();
	$totals   = array( 'coin' => 0, 'exp' => 0, 'cash' => 0 );
	$exp_data = null;
	$events   = array();

	try {
		// Read again under the lock: a parallel claim may have just finished.
		$state    = init_plugin_suite_user_engine_get_daily_task_state( $user_id );
		$overview = init_plugin_suite_user_engine_daily_task_overview( $user_id, $state );
		$pay      = array();

		foreach ( $overview['tasks'] as $task_key => $task ) {
			if ( 'claimable' === $task['status'] && ( 'all' === $key || $task_key === $key ) ) {
				$pay[ $task_key ] = $task;
			}
		}

		// The bonus becomes claimable once the tasks claimed above are counted.
		if ( $overview['bonus'] && ( 'all' === $key || 'all_done' === $key ) ) {
			$preview = $state;
			foreach ( array_keys( $pay ) as $task_key ) {
				$preview['c'][ $task_key ] = 1;
			}
			$after = init_plugin_suite_user_engine_daily_task_overview( $user_id, $preview );
			if ( $after['bonus'] && 'claimable' === $after['bonus']['status'] ) {
				$pay['all_done'] = array(
					'key'     => 'all_done',
					'rewards' => $after['bonus']['rewards'],
				);
			}
		}

		if ( empty( $pay ) ) {
			return new WP_Error( 'nothing_to_claim', __( 'This task is not ready to claim yet.', 'init-user-engine' ), array( 'status' => 409 ) );
		}

		foreach ( array_keys( $pay ) as $task_key ) {
			$state['c'][ $task_key ] = 1;
		}
		init_plugin_suite_user_engine_save_daily_task_state( $user_id, $state );

		foreach ( $pay as $task_key => $task ) {
			/**
			 * Filters the rewards paid when a daily task (or the "all_done" bonus) is claimed.
			 *
			 * @since 1.8.0
			 *
			 * @param array  $rewards { coin, exp, cash }.
			 * @param int    $user_id User ID.
			 * @param string $key     Task key.
			 * @param array  $task    Task data.
			 */
			$rewards = (array) apply_filters( 'init_plugin_suite_user_engine_daily_task_rewards', $task['rewards'], $user_id, $task_key, $task );
			$rewards = array(
				'coin' => absint( $rewards['coin'] ?? 0 ),
				'exp'  => absint( $rewards['exp'] ?? 0 ),
				'cash' => absint( $rewards['cash'] ?? 0 ),
			);

			$data = init_plugin_suite_user_engine_daily_task_pay( $user_id, $rewards, 'all_done' === $task_key ? 'daily_bonus' : 'daily_task' );
			if ( null !== $data ) {
				if ( null !== $exp_data ) {
					$data['level_up_count'] = (int) ( $data['level_up_count'] ?? 0 ) + (int) ( $exp_data['level_up_count'] ?? 0 );
				}
				$exp_data = $data;
			}

			foreach ( $totals as $type => $amount ) {
				$totals[ $type ] = $amount + $rewards[ $type ];
			}

			$claimed[]  = $task_key;
			$events[]   = array( $task_key, $rewards );
		}
	} finally {
		init_plugin_suite_user_engine_unlock_user( $user_id );
	}

	foreach ( $events as $event ) {
		/**
		 * Fires after a daily task (or the "all_done" bonus) was claimed and paid.
		 *
		 * @since 1.8.0
		 *
		 * @param int    $user_id User ID.
		 * @param string $key     Task key.
		 * @param array  $rewards { coin, exp, cash } paid (before the VIP bonus).
		 */
		do_action( 'init_plugin_suite_user_engine_daily_task_claimed', $user_id, $event[0], $event[1] );
	}

	return array(
		'claimed'  => $claimed,
		'rewards'  => $totals,
		'exp_data' => $exp_data,
	);
}

/**
 * Full list for the Daily Tasks modal: auto tasks, legacy tasks, claimable tasks, bonus.
 *
 * Keeps the fields of 1.7.x (title, completed, reward) for old front-ends.
 *
 * @since 1.8.0
 *
 * @param int $user_id User ID.
 * @return array[]
 */
function init_plugin_suite_user_engine_build_daily_task_list( $user_id ) {
	$today    = init_plugin_suite_user_engine_today();
	$settings = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );

	$reward_set = function ( $prefix, $defaults ) use ( $settings ) {
		return init_plugin_suite_user_engine_daily_task_setting_rewards( $settings, $prefix, $defaults );
	};

	$checkin = $reward_set( 'checkin', array( 'coin' => 10, 'exp' => 50 ) );
	$online  = $reward_set( 'online', array( 'coin' => 100, 'exp' => 50 ) );
	$minutes = absint( $settings['online_minutes'] ?? 10 );

	$tasks = array(
		array(
			'key'         => 'checkin',
			'title'       => __( 'Check in today', 'init-user-engine' ),
			'description' => __( 'Tap Check In on your dashboard.', 'init-user-engine' ),
			'icon'        => 'fire',
			'rewards'     => $checkin,
			'reward'      => array( 'type' => 'coin', 'amount' => $checkin['coin'] ),
			'check'       => function ( $user_id ) use ( $today ) {
				return init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_last', '' ) === $today;
			},
		),
		array(
			'key'         => 'online_reward',
			'title'       => __( 'Stay active today', 'init-user-engine' ),
			'description' => sprintf(
				/* translators: %d: minutes. */
				_n( 'Stay online for %d minute after checking in.', 'Stay online for %d minutes after checking in.', max( 1, $minutes ), 'init-user-engine' ),
				max( 1, $minutes )
			),
			'icon'        => 'clock',
			'rewards'     => $online,
			'reward'      => array( 'type' => 'coin', 'amount' => $online['coin'] ),
			'check'       => function ( $user_id ) use ( $today ) {
				$last     = init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_last', '' );
				$rewarded = (bool) init_plugin_suite_user_engine_get_meta( $user_id, 'iue_checkin_rewarded', false );
				return ( $last === $today && $rewarded );
			},
		),
	);

	// One-off actions logged today (unchanged from 1.7.x: only listed once they happened).
	$log_sources = array(
		'update_profile' => array( __( 'Update your profile today', 'init-user-engine' ), 'user' ),
		'comment_post'   => array( __( 'Post a comment today', 'init-user-engine' ), 'chat' ),
		'referral'       => array( __( 'Invite a friend', 'init-user-engine' ), 'heart' ),
		'publish_post'   => array( __( 'Publish your first post', 'init-user-engine' ), 'pen' ),
	);

	// With claimable tasks on, the comment task replaces the old "Post a comment today" line.
	$overview = init_plugin_suite_user_engine_daily_task_overview( $user_id );
	if ( isset( $overview['tasks']['comment'] ) ) {
		unset( $log_sources['comment_post'] );
	}

	$log = init_plugin_suite_user_engine_get_transaction_log( $user_id );

	foreach ( $log_sources as $source => $info ) {
		$total_amount = 0;
		$type         = null;

		foreach ( (array) $log as $e ) {
			if ( ! is_array( $e ) || ! isset( $e['source'], $e['change'], $e['time'], $e['amount'] ) ) {
				continue;
			}
			if ( $e['source'] !== $source || 'add' !== $e['change'] || substr( $e['time'], 0, 10 ) !== $today ) {
				continue;
			}
			$total_amount += absint( $e['amount'] );
			$type          = $e['type'] ?? $type;
		}

		if ( $total_amount > 0 && $type ) {
			$tasks[] = array(
				'key'     => $source,
				'title'   => $info[0],
				'icon'    => $info[1],
				'reward'  => array(
					'type'   => $type,
					'amount' => $total_amount,
				),
				'check'   => '__return_true',
			);
		}
	}

	/**
	 * Filters the auto tasks (1.7.x API). Each task: key, title, reward {type, amount}, check (callable).
	 *
	 * For tasks with progress and a reward to claim, use
	 * init_plugin_suite_user_engine_daily_task_definitions instead.
	 *
	 * @param array $tasks   Tasks.
	 * @param int   $user_id User ID.
	 */
	$tasks = apply_filters( 'init_plugin_suite_user_engine_daily_tasks', $tasks, $user_id );

	$output = array();

	foreach ( (array) $tasks as $task ) {
		if ( ! is_array( $task ) ) {
			continue;
		}

		$completed = false;
		$check     = $task['check'] ?? null;

		if ( is_callable( $check ) ) {
			try {
				$ref       = is_array( $check ) ? new ReflectionMethod( $check[0], $check[1] ) : new ReflectionFunction( $check );
				$completed = $ref->getNumberOfParameters() > 0 ? call_user_func( $check, $user_id ) : call_user_func( $check );
			} catch ( Throwable $e ) {
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( '[IUE] Failed to execute task check callback: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				}
			}
		}

		$reward  = $task['reward'] ?? array( 'type' => 'coin', 'amount' => 0 );
		$rewards = $task['rewards'] ?? array(
			'coin' => 'cash' === ( $reward['type'] ?? 'coin' ) ? 0 : absint( $reward['amount'] ?? 0 ),
			'exp'  => 0,
			'cash' => 'cash' === ( $reward['type'] ?? 'coin' ) ? absint( $reward['amount'] ?? 0 ) : 0,
		);

		$output[] = array(
			'key'         => sanitize_key( $task['key'] ?? '' ),
			'title'       => wp_strip_all_tags( (string) ( $task['title'] ?? __( 'Untitled task', 'init-user-engine' ) ) ),
			'description' => wp_strip_all_tags( (string) ( $task['description'] ?? '' ) ),
			'icon'        => sanitize_key( $task['icon'] ?? 'task' ),
			'mode'        => 'auto',
			'completed'   => (bool) $completed,
			'status'      => $completed ? 'done' : 'pending',
			'progress'    => $completed ? 1 : 0,
			'target'      => 1,
			'reward'      => $reward,
			'rewards'     => array_map( 'absint', (array) $rewards ),
			'url'         => '',
		);
	}

	foreach ( $overview['tasks'] as $task ) {
		$output[] = array(
			'key'         => $task['key'],
			'title'       => $task['title'],
			'description' => $task['description'],
			'icon'        => $task['icon'],
			'mode'        => 'claim',
			'completed'   => 'pending' !== $task['status'],
			'status'      => $task['status'],
			'progress'    => $task['progress'],
			'target'      => $task['target'],
			'reward'      => array(
				'type'   => $task['rewards']['coin'] > 0 || $task['rewards']['cash'] <= 0 ? 'coin' : 'cash',
				'amount' => $task['rewards']['coin'] > 0 || $task['rewards']['cash'] <= 0 ? $task['rewards']['coin'] : $task['rewards']['cash'],
			),
			'rewards'     => $task['rewards'],
			'url'         => $task['url'],
			'vip_only'    => $task['vip_only'],
		);
	}

	if ( $overview['bonus'] ) {
		$bonus    = $overview['bonus'];
		$output[] = array(
			'key'         => 'all_done',
			'title'       => __( 'Complete all daily tasks', 'init-user-engine' ),
			'description' => __( 'Bonus reward for finishing every task today.', 'init-user-engine' ),
			'icon'        => 'trophy',
			'mode'        => 'bonus',
			'completed'   => 'pending' !== $bonus['status'],
			'status'      => $bonus['status'],
			'progress'    => $bonus['progress'],
			'target'      => $bonus['target'],
			'reward'      => array( 'type' => 'coin', 'amount' => $bonus['rewards']['coin'] ),
			'rewards'     => $bonus['rewards'],
			'url'         => '',
		);
	}

	/**
	 * Filters the final Daily Tasks list sent to the browser.
	 *
	 * @since 1.8.0
	 *
	 * @param array[] $output  Items.
	 * @param int     $user_id User ID.
	 */
	return (array) apply_filters( 'init_plugin_suite_user_engine_daily_task_list', $output, $user_id );
}

/**
 * REST GET /daily-tasks.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_user_engine_api_get_daily_tasks( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return new WP_Error( 'unauthorized', 'Unauthorized', array( 'status' => 401 ) );
	}

	return rest_ensure_response( init_plugin_suite_user_engine_build_daily_task_list( $user_id ) );
}

/**
 * REST POST /daily-tasks/claim { key }.
 *
 * @since 1.8.0
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_user_engine_api_claim_daily_task( WP_REST_Request $request ) {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return new WP_Error( 'unauthorized', 'Unauthorized', array( 'status' => 401 ) );
	}

	$result = init_plugin_suite_user_engine_claim_daily_task( $user_id, (string) $request->get_param( 'key' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}

	$exp = $result['exp_data'];

	return rest_ensure_response(
		array(
			'status'         => 'claimed',
			'claimed'        => $result['claimed'],
			'rewards'        => $result['rewards'],
			'coin'           => init_plugin_suite_user_engine_get_coin( $user_id ),
			'cash'           => init_plugin_suite_user_engine_get_cash( $user_id ),
			'level'          => $exp ? (int) $exp['current_level'] : (int) init_plugin_suite_user_engine_get_level( $user_id ),
			'level_up_count' => $exp ? (int) ( $exp['level_up_count'] ?? 0 ) : 0,
			'claimable'      => init_plugin_suite_user_engine_count_claimable_daily_tasks( $user_id ),
			'tasks'          => init_plugin_suite_user_engine_build_daily_task_list( $user_id ),
		)
	);
}

/**
 * Register POST /daily-tasks/claim.
 *
 * @since 1.8.0
 *
 * @return void
 */
function init_plugin_suite_user_engine_register_daily_task_routes() {
	register_rest_route(
		INIT_PLUGIN_SUITE_IUE_NAMESPACE,
		'/daily-tasks/claim',
		array(
			'methods'             => 'POST',
			'callback'            => 'init_plugin_suite_user_engine_api_claim_daily_task',
			'permission_callback' => 'is_user_logged_in',
			'args'                => array(
				'key' => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_key',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'init_plugin_suite_user_engine_register_daily_task_routes' );

// -----------------------------------------------------------------------------
// Built-in progress
// -----------------------------------------------------------------------------

/**
 * Comment task: count comments of logged-in members (not spam, not pings).
 *
 * @since 1.8.0
 *
 * @param int        $comment_id Comment ID.
 * @param WP_Comment $comment    Comment.
 * @return void
 */
function init_plugin_suite_user_engine_daily_task_track_comment( $comment_id, $comment ) {
	$user_id = (int) ( $comment->user_id ?? 0 );
	if ( $user_id <= 0 ) {
		return;
	}

	if ( in_array( (string) ( $comment->comment_type ?? '' ), array( 'pingback', 'trackback' ), true ) ) {
		return;
	}

	if ( ! in_array( (string) ( $comment->comment_approved ?? '' ), array( '0', '1' ), true ) ) {
		return;
	}

	init_plugin_suite_user_engine_daily_task_progress( $user_id, 'comment', 1, (int) $comment_id );
}
add_action( 'wp_insert_comment', 'init_plugin_suite_user_engine_daily_task_track_comment', 20, 2 );

/**
 * Read task: count different singular posts a member opens today.
 *
 * @since 1.8.0
 *
 * @return void
 */
function init_plugin_suite_user_engine_daily_task_track_read() {
	if ( ! is_user_logged_in() || ! is_singular() || is_preview() ) {
		return;
	}

	$options = get_option( INIT_PLUGIN_SUITE_IUE_OPTION, array() );
	if ( absint( $options['task_read_target'] ?? 0 ) <= 0 ) {
		return;
	}

	/**
	 * Filters the post types the "Read posts" task counts.
	 *
	 * @since 1.8.0
	 *
	 * @param string[] $post_types Default array( 'post' ).
	 */
	$post_types = (array) apply_filters( 'init_plugin_suite_user_engine_daily_task_read_post_types', array( 'post' ) );

	if ( ! is_singular( $post_types ) ) {
		return;
	}

	init_plugin_suite_user_engine_daily_task_progress( get_current_user_id(), 'read_posts', 1, (int) get_queried_object_id() );
}
add_action( 'template_redirect', 'init_plugin_suite_user_engine_daily_task_track_read', 20 );

/**
 * Log labels for daily task rewards.
 *
 * @since 1.8.0
 *
 * @param string $message Formatted message.
 * @param array  $entry   Log entry.
 * @param string $source  Source.
 * @return string
 */
function init_plugin_suite_user_engine_daily_task_log_message( $message, $entry, $source ) {
	if ( 'daily_task' === $source ) {
		return __( 'Daily task reward', 'init-user-engine' );
	}
	if ( 'daily_bonus' === $source ) {
		return __( 'Bonus for completing all daily tasks', 'init-user-engine' );
	}
	return $message;
}
add_filter( 'init_plugin_suite_user_engine_format_log_message', 'init_plugin_suite_user_engine_daily_task_log_message', 10, 3 );

/**
 * EXP log labels for daily task rewards.
 *
 * @since 1.8.0
 *
 * @param string $label  Label.
 * @param string $source Source.
 * @return string
 */
function init_plugin_suite_user_engine_daily_task_exp_label( $label, $source ) {
	if ( 'daily_task' === $source ) {
		return __( 'EXP from a daily task', 'init-user-engine' );
	}
	if ( 'daily_bonus' === $source ) {
		return __( 'EXP bonus for completing all daily tasks', 'init-user-engine' );
	}
	return $label;
}
add_filter( 'init_plugin_suite_user_engine_exp_log_label', 'init_plugin_suite_user_engine_daily_task_exp_label', 10, 2 );
