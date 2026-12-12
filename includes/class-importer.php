<?php
/**
 * One-time import of the settings of Heartbeat Control (by WP Rocket).
 *
 * @package HeartbeatControlReloaded
 */

namespace HeartbeatControlReloaded;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the "heartbeat_control_settings" option (Heartbeat Control 2.x format).
 */
class Importer {

	const SOURCE_OPTION = 'heartbeat_control_settings';
	const SOURCE_PLUGIN = 'heartbeat-control/heartbeat-control.php';

	/**
	 * Import when our settings do not exist yet and Heartbeat Control left settings.
	 *
	 * Runs on activation and on admin_init, so it also catches Heartbeat Control
	 * being installed later, as long as our settings were never saved.
	 *
	 * @return bool True when settings were imported.
	 */
	public static function maybe_import() {
		// Explicit default: register_setting()'s default would otherwise hide a missing option.
		if ( null !== get_option( Heartbeat::OPTION, null ) ) {
			return false;
		}

		$source = get_option( self::SOURCE_OPTION );
		$mapped = self::map( $source );
		if ( null === $mapped ) {
			return false;
		}

		add_option( Heartbeat::OPTION, $mapped );
		update_option( 'hbcr_imported', time(), false );
		return true;
	}

	/**
	 * Map Heartbeat Control 2.x settings to ours.
	 *
	 * Source shape: [ 'rules_dash' => [ [ 'heartbeat_control_behavior' => 'allow|modify|disable',
	 * 'heartbeat_control_frequency' => '15'..'300' ] ], 'rules_editor' => ..., 'rules_front' => ... ].
	 * Older 1.x shapes are migrated by Heartbeat Control itself when it runs, so they are ignored.
	 *
	 * @param mixed $source Option value.
	 * @return array|null Our settings, or null when there is nothing usable.
	 */
	public static function map( $source ) {
		if ( ! is_array( $source ) ) {
			return null;
		}

		$zones    = array(
			'rules_dash'   => 'dashboard',
			'rules_editor' => 'editor',
			'rules_front'  => 'frontend',
		);
		$modes    = array(
			'allow'   => 'default',
			'modify'  => 'slow',
			'disable' => 'off',
		);
		$settings = Heartbeat::defaults();
		$found    = false;

		foreach ( $zones as $key => $zone ) {
			if ( empty( $source[ $key ] ) || ! is_array( $source[ $key ] ) ) {
				continue;
			}
			$rule     = reset( $source[ $key ] );
			$behavior = is_array( $rule ) && isset( $rule['heartbeat_control_behavior'] ) ? $rule['heartbeat_control_behavior'] : '';
			if ( ! isset( $modes[ $behavior ] ) ) {
				continue;
			}
			$settings[ $zone ] = array(
				'mode'     => $modes[ $behavior ],
				// Heartbeat Control stores 0 for "allow" and "disable": keep our default there.
				'interval' => 'modify' === $behavior && ! empty( $rule['heartbeat_control_frequency'] ) ? (int) $rule['heartbeat_control_frequency'] : 120,
			);
			$found             = true;
		}

		return $found ? Heartbeat::sanitize( $settings ) : null;
	}

	/**
	 * Whether Heartbeat Control is still active next to us.
	 *
	 * @return bool
	 */
	public static function source_active() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( self::SOURCE_PLUGIN );
	}
}
