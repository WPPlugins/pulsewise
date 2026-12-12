<?php
/**
 * Local counter of Heartbeat calls avoided over the last 7 days.
 *
 * How it counts, without sending anything anywhere:
 * 1. On pages where Heartbeat would run and the zone is slowed or off, a tiny
 *    inline script adds up the seconds the page stays visible, per zone, in a
 *    first-party cookie (logged-in users only).
 * 2. On a later request, once at least 5 minutes are collected, PHP converts
 *    those seconds into avoided calls (versus the 60-second core default),
 *    adds them to today's total in an option and clears the cookie.
 *
 * @package HeartbeatControlReloaded
 */

namespace HeartbeatControlReloaded;

defined( 'ABSPATH' ) || exit;

/**
 * Visible-time tracker and 7-day counter.
 */
class Stats {

	const OPTION     = 'hbcr_stats';
	const COOKIE     = 'hbcr_visible';
	const FLUSH_FROM = 300;
	const DAYS       = 7;

	/**
	 * Zone key => one-letter cookie code.
	 *
	 * @var string[]
	 */
	private static $codes = array(
		'dashboard' => 'd',
		'editor'    => 'e',
		'frontend'  => 'f',
	);

	/**
	 * Register hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 1 );
		add_action( 'admin_print_footer_scripts', array( __CLASS__, 'print_tracker' ), 20 );
		add_action( 'wp_print_footer_scripts', array( __CLASS__, 'print_tracker' ), 20 );
	}

	/**
	 * Print the tracker when Heartbeat (or its stub) was printed on a slowed or off zone.
	 */
	public static function print_tracker() {
		if ( ! is_user_logged_in() || ! wp_script_is( 'heartbeat', 'done' ) ) {
			return;
		}
		$zone = Heartbeat::current_zone();
		$rule = Heartbeat::current_rule();
		if ( 'default' === $rule['mode'] ) {
			return;
		}

		$js = '(function(){var z=' . wp_json_encode( self::$codes[ $zone ] ) . ',n="' . self::COOKIE . '",s=0,t=document.visibilityState==="visible"?Date.now():0;'
			. 'function save(){if(t){s+=(Date.now()-t)/1000;t=0;}if(s<1){return;}var m=document.cookie.match(new RegExp("(?:^|; )"+n+"=([^;]*)")),c={d:0,e:0,f:0};'
			. 'if(m){m[1].replace(/([def])(\d+)/g,function(a,k,v){c[k]=+v;});}c[z]+=Math.round(s);s=0;'
			. 'document.cookie=n+"=d"+c.d+"e"+c.e+"f"+c.f+";path=/;max-age=2592000;SameSite=Lax"+(location.protocol==="https:"?";Secure":"");}'
			. 'document.addEventListener("visibilitychange",function(){if(document.visibilityState==="visible"){t=Date.now();}else{save();}});'
			. 'window.addEventListener("pagehide",save);})();';

		wp_print_inline_script_tag( $js, array( 'id' => 'hbcr-tracker' ) );
	}

	/**
	 * Convert collected seconds into avoided calls once enough time is collected.
	 */
	public static function maybe_flush() {
		if ( empty( $_COOKIE[ self::COOKIE ] ) || ! is_user_logged_in() ) {
			return;
		}

		$raw     = sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) );
		$seconds = self::parse( $raw );
		if ( array_sum( $seconds ) < self::FLUSH_FROM ) {
			return;
		}

		self::add( self::avoided( $seconds, Heartbeat::settings() ) );

		if ( ! headers_sent() ) {
			setcookie( self::COOKIE, '', time() - HOUR_IN_SECONDS, '/', '', is_ssl(), false );
		}
		unset( $_COOKIE[ self::COOKIE ] );
	}

	/**
	 * Parse the cookie value "d120e30f0" into seconds per zone.
	 *
	 * @param string $raw Cookie value.
	 * @return array<string,int>
	 */
	public static function parse( $raw ) {
		$seconds = array_fill_keys( array_keys( self::$codes ), 0 );
		$zones   = array_flip( self::$codes );
		if ( preg_match_all( '/([def])(\d{1,9})/', (string) $raw, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				// A single page cannot report more than a week of visible time.
				$seconds[ $zones[ $match[1] ] ] = min( (int) $match[2], WEEK_IN_SECONDS );
			}
		}
		return $seconds;
	}

	/**
	 * Calls avoided compared with the core default interval.
	 *
	 * @param array $seconds  Visible seconds per zone.
	 * @param array $settings Heartbeat settings.
	 * @return float
	 */
	public static function avoided( array $seconds, array $settings ) {
		$total = 0.0;
		foreach ( $seconds as $zone => $secs ) {
			$rule    = isset( $settings[ $zone ] ) ? $settings[ $zone ] : array( 'mode' => 'default' );
			$default = $secs / Heartbeat::CORE_INTERVAL;
			if ( 'off' === $rule['mode'] ) {
				$total += $default;
			} elseif ( 'slow' === $rule['mode'] ) {
				// An interval shorter than the default avoids nothing; never count it as negative.
				$total += max( 0, $default - $secs / $rule['interval'] );
			}
		}
		return $total;
	}

	/**
	 * Add avoided calls to today's bucket and drop buckets older than 7 days.
	 *
	 * @param float $calls Avoided calls.
	 */
	private static function add( $calls ) {
		$days  = self::days();
		$today = gmdate( 'Y-m-d' );

		$days[ $today ] = ( isset( $days[ $today ] ) ? $days[ $today ] : 0 ) + $calls;
		update_option( self::OPTION, $days, false );
	}

	/**
	 * Buckets of the last 7 days, oldest dropped.
	 *
	 * @return array<string,float>
	 */
	private static function days() {
		$days   = get_option( self::OPTION, array() );
		$days   = is_array( $days ) ? $days : array();
		$oldest = gmdate( 'Y-m-d', time() - ( self::DAYS - 1 ) * DAY_IN_SECONDS );
		foreach ( array_keys( $days ) as $day ) {
			if ( $day < $oldest ) {
				unset( $days[ $day ] );
			}
		}
		return $days;
	}

	/**
	 * Avoided calls over the last 7 days.
	 *
	 * @return int
	 */
	public static function total() {
		return (int) round( array_sum( self::days() ) );
	}
}
