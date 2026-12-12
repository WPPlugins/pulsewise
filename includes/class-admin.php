<?php
/**
 * Settings page (Settings > Pulsewise).
 *
 * @package HeartbeatControlReloaded
 */

namespace HeartbeatControlReloaded;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
class Admin {

	const SLUG = 'pulsewise';

	/**
	 * Hook suffix of the settings page.
	 *
	 * @var string
	 */
	private static $hook = 'settings_page_' . self::SLUG;

	/**
	 * Register hooks.
	 */
	public static function hooks() {
		add_filter( 'plugin_action_links_' . plugin_basename( HBCR_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_init', array( __CLASS__, 'admin_init' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Settings registration, late import.
	 */
	public static function admin_init() {
		register_setting(
			'hbcr_settings_group',
			Heartbeat::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Heartbeat::class, 'sanitize' ),
				'default'           => Heartbeat::defaults(),
			)
		);
		Importer::maybe_import();
	}

	/**
	 * Menu entry under Settings.
	 */
	public static function menu() {
		add_options_page(
			__( 'Pulsewise', 'pulsewise' ),
			__( 'Pulsewise', 'pulsewise' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Stylesheet, on our page only.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public static function assets( $hook ) {
		if ( self::$hook === $hook ) {
			wp_enqueue_style( 'hbcr-admin', HBCR_URL . 'assets/admin.css', array(), HBCR_VERSION );
			wp_enqueue_script( 'hbcr-admin', HBCR_URL . 'assets/admin.js', array(), HBCR_VERSION, array( 'in_footer' => true ) );
		}
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'options-general.php?page=' . self::SLUG ) ), esc_html__( 'Settings', 'pulsewise' ) ) );
		return $links;
	}

	/**
	 * Page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap hbcr-wrap">
			<h1><?php esc_html_e( 'Pulsewise', 'pulsewise' ); ?></h1>
			<?php self::render_settings_tab(); ?>
		</div>
		<?php
	}

	/**
	 * Counter and the three zones.
	 */
	private static function render_settings_tab() {
		$settings = Heartbeat::settings();
		$total    = Stats::total();

		if ( get_option( 'hbcr_imported' ) ) {
			delete_option( 'hbcr_imported' );
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Your Heartbeat Control settings were imported. Check them below, then deactivate Heartbeat Control.', 'pulsewise' ) . '</p></div>';
		}
		if ( Importer::source_active() ) {
			printf(
				'<div class="notice notice-warning inline"><p>%s <a href="%s">%s</a></p></div>',
				esc_html__( 'Heartbeat Control is still active. Both plugins change Heartbeat, which gives unpredictable results.', 'pulsewise' ),
				esc_url( admin_url( 'plugins.php' ) ),
				esc_html__( 'Deactivate it on the Plugins screen.', 'pulsewise' )
			);
		}
		?>
		<section class="hbcr-counter" aria-labelledby="hbcr-counter-label">
			<p class="hbcr-counter-number"><?php echo esc_html( number_format_i18n( $total ) ); ?></p>
			<p class="hbcr-counter-label" id="hbcr-counter-label"><?php esc_html_e( 'Heartbeat calls avoided over the last 7 days', 'pulsewise' ); ?></p>
			<p class="description"><?php esc_html_e( 'Estimated on this site from the time your slowed or turned-off screens stay open, compared with the WordPress default of one call every 60 seconds. Nothing leaves your site.', 'pulsewise' ); ?></p>
		</section>

		<form method="post" action="options.php">
			<?php settings_fields( 'hbcr_settings_group' ); ?>
			<h2 class="hbcr-section-title"><?php esc_html_e( 'Where Heartbeat runs', 'pulsewise' ); ?></h2>
			<p class="hbcr-section-intro"><?php esc_html_e( 'By default, WordPress sends one request every 60 seconds from each open tab. Choose what happens in each part of your site.', 'pulsewise' ); ?></p>
			<div class="hbcr-zones">
				<?php foreach ( self::zone_labels() as $zone => $labels ) : ?>
					<?php
					$rule = $settings[ $zone ];
					$name = Heartbeat::OPTION . '[' . $zone . ']';
					$id   = 'hbcr-' . $zone;
					?>
					<fieldset class="hbcr-zone" data-mode="<?php echo esc_attr( $rule['mode'] ); ?>" aria-describedby="<?php echo esc_attr( $id . '-desc' ); ?>">
						<legend class="hbcr-zone-title">
							<span class="dashicons <?php echo esc_attr( $labels['icon'] ); ?>" aria-hidden="true"></span>
							<?php echo esc_html( $labels['title'] ); ?>
						</legend>
						<p class="hbcr-zone-desc" id="<?php echo esc_attr( $id . '-desc' ); ?>"><?php echo esc_html( $labels['desc'] ); ?></p>

						<div class="hbcr-seg">
							<?php foreach ( self::mode_labels() as $mode => $mode_label ) : ?>
								<input type="radio" class="hbcr-seg-input" id="<?php echo esc_attr( $id . '-' . $mode ); ?>" name="<?php echo esc_attr( $name . '[mode]' ); ?>" value="<?php echo esc_attr( $mode ); ?>" <?php checked( $rule['mode'], $mode ); ?>>
								<label class="hbcr-seg-label" for="<?php echo esc_attr( $id . '-' . $mode ); ?>"><?php echo esc_html( $mode_label ); ?></label>
							<?php endforeach; ?>
						</div>

						<div class="hbcr-interval" data-show="slow">
							<label for="<?php echo esc_attr( $id . '-interval' ); ?>"><?php esc_html_e( 'One call every', 'pulsewise' ); ?></label>
							<input type="number" class="small-text hbcr-interval-input" id="<?php echo esc_attr( $id . '-interval' ); ?>" name="<?php echo esc_attr( $name . '[interval]' ); ?>" value="<?php echo esc_attr( $rule['interval'] ); ?>" min="<?php echo esc_attr( Heartbeat::MIN_INTERVAL ); ?>" max="<?php echo esc_attr( Heartbeat::MAX_INTERVAL ); ?>" step="1">
							<span><?php esc_html_e( 'seconds (15 to 300)', 'pulsewise' ); ?></span>
						</div>

						<p class="hbcr-effect" aria-live="polite"
							data-tpl-default="<?php esc_attr_e( 'WordPress default: 60 requests per hour for each open tab.', 'pulsewise' ); ?>"
							data-tpl-slow="<?php /* translators: %s: requests per hour. */ esc_attr_e( '%s requests per hour for each open tab, instead of 60.', 'pulsewise' ); ?>"
							data-tpl-off="<?php esc_attr_e( 'No requests at all.', 'pulsewise' ); ?>"
						><?php echo esc_html( self::effect( $rule ) ); ?></p>

						<?php if ( ! empty( $labels['warn_off'] ) ) : ?>
							<p class="hbcr-warn" data-show="off">
								<span class="dashicons dashicons-warning" aria-hidden="true"></span>
								<?php echo esc_html( $labels['warn_off'] ); ?>
							</p>
						<?php endif; ?>
					</fieldset>
				<?php endforeach; ?>
			</div>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * Labels of the three choices.
	 *
	 * @return array
	 */
	private static function mode_labels() {
		return array(
			'default' => __( 'Leave as is', 'pulsewise' ),
			'slow'    => __( 'Slow down', 'pulsewise' ),
			'off'     => __( 'Turn off', 'pulsewise' ),
		);
	}

	/**
	 * One-line effect of a rule, in requests per hour (also rebuilt live by admin.js).
	 *
	 * @param array $rule Zone rule.
	 * @return string
	 */
	private static function effect( array $rule ) {
		if ( 'off' === $rule['mode'] ) {
			return __( 'No requests at all.', 'pulsewise' );
		}
		if ( 'slow' === $rule['mode'] ) {
			return sprintf(
				/* translators: %s: requests per hour. */
				__( '%s requests per hour for each open tab, instead of 60.', 'pulsewise' ),
				number_format_i18n( 3600 / $rule['interval'], 3600 % $rule['interval'] ? 1 : 0 )
			);
		}
		return __( 'WordPress default: 60 requests per hour for each open tab.', 'pulsewise' );
	}

	/**
	 * Zone titles and descriptions.
	 *
	 * @return array
	 */
	private static function zone_labels() {
		return array(
			'dashboard' => array(
				'title' => __( 'Dashboard', 'pulsewise' ),
				'icon'  => 'dashicons-dashboard',
				'desc'  => __( 'Every admin screen except the post editor.', 'pulsewise' ),
			),
			'editor'    => array(
				'title'    => __( 'Post editor', 'pulsewise' ),
				'icon'     => 'dashicons-edit',
				'desc'     => __( 'Editing a post or a page. Heartbeat warns you when someone else edits the same post and keeps your session alive.', 'pulsewise' ),
				'warn_off' => __( 'Turned off, nobody is warned when two people edit the same post. If several people write on this site, slow it down instead.', 'pulsewise' ),
			),
			'frontend'  => array(
				'title' => __( 'Front end', 'pulsewise' ),
				'icon'  => 'dashicons-admin-site-alt3',
				'desc'  => __( 'Your public site. Heartbeat runs there only when a theme or a plugin asks for it.', 'pulsewise' ),
			),
		);
	}
}
