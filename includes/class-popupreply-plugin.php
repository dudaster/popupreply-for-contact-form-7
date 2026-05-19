<?php
/**
 * Core bootstrap for PopupReply for Contact Form 7.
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

		// Frontend and CF7 editor integration only make sense when CF7 exists.
		if ( self::is_cf7_active() ) {
			$cf7 = new PopupReply_CF7_Integration( $this->settings );
			$cf7->register();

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
	 * Keep the stored version in sync. Reserved for future data migrations;
	 * it intentionally never touches user-defined settings.
	 */
	private function maybe_upgrade() {
		$stored = get_option( self::VERSION_OPTION );
		if ( POPUPREPLY_VERSION !== $stored ) {
			update_option( self::VERSION_OPTION, POPUPREPLY_VERSION );
		}
	}
}
