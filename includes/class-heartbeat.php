<?php
/**
 * Applies the Heartbeat rule of the current zone.
 *
 * @package HeartbeatControlReloaded
 */

namespace HeartbeatControlReloaded;

defined( 'ABSPATH' ) || exit;

/**
 * Three zones (dashboard, editor, front end), three modes (default, slow, off).
 */
class Heartbeat {

	const OPTION       = 'hbcr_settings';
	const MIN_INTERVAL = 15;
	const MAX_INTERVAL = 300;

	/**
	 * WordPress core default interval, in seconds.
	 */
	const CORE_INTERVAL = 60;

	/**
	 * Zone keys.
	 *
	 * @return string[]
	 */
	public static function zones() {
		return array( 'dashboard', 'editor', 'frontend' );
	}

	/**
	 * Default settings: WordPress behaviour everywhere.
	 *
	 * @return array
	 */
	public static function defaults() {
		$rule = array(
			'mode'     => 'default',
			'interval' => 120,
		);
		return array_fill_keys( self::zones(), $rule );
	}

	/**
	 * Clean a settings array. Used as the register_setting() sanitize callback
	 * and when importing from Heartbeat Control.
	 *
	 * @param mixed $input Raw settings.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$clean = self::defaults();
		foreach ( self::zones() as $zone ) {
			if ( empty( $input[ $zone ] ) || ! is_array( $input[ $zone ] ) ) {
				continue;
			}
			$mode     = isset( $input[ $zone ]['mode'] ) ? sanitize_key( $input[ $zone ]['mode'] ) : 'default';
			$interval = isset( $input[ $zone ]['interval'] ) ? absint( $input[ $zone ]['interval'] ) : 120;

			$clean[ $zone ] = array(
				'mode'     => in_array( $mode, array( 'default', 'slow', 'off' ), true ) ? $mode : 'default',
				'interval' => min( self::MAX_INTERVAL, max( self::MIN_INTERVAL, $interval ) ),
			);
		}
		return $clean;
	}

	/**
	 * Saved settings.
	 *
	 * @return array
	 */
	public static function settings() {
		return self::sanitize( get_option( self::OPTION, array() ) );
	}

	/**
	 * Zone of the current request.
	 *
	 * @return string
	 */
	public static function current_zone() {
		if ( ! is_admin() ) {
			return 'frontend';
		}
		global $pagenow;
		return in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) ? 'editor' : 'dashboard';
	}

	/**
	 * Rule of the current zone.
	 *
	 * @return array{mode:string,interval:int}
	 */
	public static function current_rule() {
		$settings = self::settings();
		$zone     = self::current_zone();

		/**
		 * Filters the Heartbeat rule applied to the current request.
		 *
		 * Runs early (when scripts are registered), so the current screen object
		 * may not exist yet; $pagenow and the current user are available.
		 *
		 * @param array  $rule Rule of the zone: mode (default, slow, off) and interval in seconds.
		 * @param string $zone dashboard, editor or frontend.
		 */
		$rule  = apply_filters( 'hbcr_rule', $settings[ $zone ], $zone );
		$clean = self::sanitize( array( $zone => $rule ) );
		return $clean[ $zone ];
	}

	/**
	 * Register hooks.
	 */
	public static function hooks() {
		add_filter( 'heartbeat_settings', array( __CLASS__, 'filter_settings' ), 99 );
		add_action( 'wp_default_scripts', array( __CLASS__, 'maybe_stub' ), 20 );
	}

	/**
	 * Slow mode: set the interval and forbid anything faster.
	 *
	 * @param array $settings Heartbeat settings passed to heartbeat.js.
	 * @return array
	 */
	public static function filter_settings( $settings ) {
		$rule = self::current_rule();
		if ( 'slow' === $rule['mode'] ) {
			$settings['interval']        = $rule['interval'];
			$settings['minimalInterval'] = $rule['interval'];
		}
		return $settings;
	}

	/**
	 * Off mode: replace heartbeat.js with a no-op stub under the same handle.
	 *
	 * Deregistering the script would also drop every script that depends on it
	 * (autosave, wp-auth-check) and trigger "missing dependency" notices.
	 * The stub keeps them loading and sends no request.
	 *
	 * @param \WP_Scripts $scripts Script registry.
	 */
	public static function maybe_stub( $scripts ) {
		$rule = self::current_rule();
		if ( 'off' !== $rule['mode'] || ! isset( $scripts->registered['heartbeat'] ) ) {
			return;
		}

		$deps = $scripts->registered['heartbeat']->deps;
		$scripts->remove( 'heartbeat' );
		$scripts->add( 'heartbeat', false, $deps, HBCR_VERSION, 1 );
		$scripts->add_inline_script(
			'heartbeat',
			'window.wp=window.wp||{};wp.heartbeat={hasFocus:function(){return true},connectNow:function(){},disableSuspend:function(){},interval:function(){return 0},hasConnectionError:function(){return false},enqueue:function(){return false},isQueued:function(){return false},dequeue:function(){},getQueuedItem:function(){}};'
		);
	}
}
