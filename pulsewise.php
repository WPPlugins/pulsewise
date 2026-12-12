<?php
/**
 * Plugin Name:       Pulsewise – Heartbeat API Control
 * Description:       Slow down or turn off the WordPress Heartbeat API separately on the dashboard, in the post editor and on the front end. Imports your Heartbeat Control settings.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Reloaded Plugins
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pulsewise
 * Domain Path:       /languages
 *
 * @package HeartbeatControlReloaded
 */

defined( 'ABSPATH' ) || exit;

define( 'HBCR_VERSION', '1.0.0' );
define( 'HBCR_FILE', __FILE__ );
define( 'HBCR_DIR', plugin_dir_path( __FILE__ ) );
define( 'HBCR_URL', plugin_dir_url( __FILE__ ) );

require_once HBCR_DIR . 'includes/class-heartbeat.php';
require_once HBCR_DIR . 'includes/class-stats.php';
require_once HBCR_DIR . 'includes/class-importer.php';

HeartbeatControlReloaded\Heartbeat::hooks();
HeartbeatControlReloaded\Stats::hooks();

register_activation_hook(
	__FILE__,
	static function () {
		HeartbeatControlReloaded\Importer::maybe_import();
	}
);

if ( is_admin() ) {
	require_once HBCR_DIR . 'includes/class-admin.php';
	HeartbeatControlReloaded\Admin::hooks();
}
