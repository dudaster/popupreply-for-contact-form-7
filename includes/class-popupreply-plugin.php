<?php
/**
 * Core bootstrap for PopupReply for Contact Form 7 and Elementor Forms.
 *
 * @package PopupReply
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin controller. Wires components together and owns shared keys.
 */
class PopupReply_Plugin {

	/**
	 * Option name holding the global settings array.
	 */
	const OPTION_KEY = 'popupreply_settings';

	/**
	 * Post meta key holding the per-form settings array.
	 */
	const META_KEY = '_popupreply_cf7_settings';

	/**
	 * Option name storing the installed plugin version (for safe upgrades).
	 */
	const VERSION_OPTION = 'popupreply_version';

	/**
	 * Singleton instance.
	 *
	 * @var PopupReply_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings component.
	 *
	 * @var PopupReply_Settings
	 */
	private $settings;

	/**
	 * Boot (or return) the single plugin instance.
	 *
	 * @return PopupReply_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Wire up plugin components.
	 */
	private function __construct() {
		$this->maybe_upgrade();

		$this->settings = new PopupReply_Settings();
		$this->settings->register();

		$admin = new PopupReply_Admin( $this->settings );
		$admin->register();

		// Each form-plugin integration only loads when that plugin exists.
		if ( self::is_cf7_active() ) {
			$cf7 = new PopupReply_CF7_Integration( $this->settings );
			$cf7->register();
		}

		if ( self::is_elementor_pro_active() ) {
			$elementor = new PopupReply_Elementor_Integration();
			$elementor->register();
		}

		if ( self::has_supported_form_plugin() ) {
			$assets = new PopupReply_Assets( $this->settings );
			$assets->register();
		}

		// Translations load automatically for .org-hosted plugins (WP 4.6+),
		// so load_plugin_textdomain() is intentionally not called here.
	}

	/**
	 * Whether Contact Form 7 is available in this request.
	 *
	 * @return bool
	 */
	public static function is_cf7_active() {
		return defined( 'WPCF7_VERSION' ) || class_exists( 'WPCF7' );
	}

	/**
	 * Whether Elementor Pro (which provides the Form widget) is available.
	 *
	 * @return bool
	 */
	public static function is_elementor_pro_active() {
		return defined( 'ELEMENTOR_PRO_VERSION' );
	}

	/**
	 * Whether at least one supported form plugin is available.
	 *
	 * @return bool
	 */
	public static function has_supported_form_plugin() {
		return self::is_cf7_active() || self::is_elementor_pro_active();
	}

	/**
	 * Activation callback.
	 *
	 * Unlike the legacy plugin this never calls die() and never deletes
	 * legacy data: existing installs must keep working after the update.
	 */
	public static function activate() {
		if ( false === get_option( self::VERSION_OPTION ) ) {
			add_option( self::VERSION_OPTION, POPUPREPLY_VERSION );
		}
	}

	/**
	 * Keep the stored version in sync and run one-off data migrations.
	 * Existing user-defined settings are never overwritten.
	 */
	private function maybe_upgrade() {
		$stored = get_option( self::VERSION_OPTION );
		if ( POPUPREPLY_VERSION === $stored ) {
			return;
		}

		// 2.1.0 adds popups for Elementor Pro forms. Sites upgrading from an
		// older version keep their current front-end behaviour until the owner
		// opts in under Settings > PopupReply; fresh installs get the new
		// default (on).
		if ( false === $stored || version_compare( (string) $stored, '2.1.0', '<' ) ) {
			$settings = get_option( self::OPTION_KEY, array() );
			if ( ! is_array( $settings ) ) {
				$settings = array();
			}
			if ( ! array_key_exists( 'elementor_forms', $settings ) ) {
				$settings['elementor_forms'] = false;
				update_option( self::OPTION_KEY, $settings );
			}
		}

		update_option( self::VERSION_OPTION, POPUPREPLY_VERSION );
	}
}
