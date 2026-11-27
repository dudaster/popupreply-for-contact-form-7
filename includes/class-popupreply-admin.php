<?php
/**
 * Admin notices and plugin list integration.
 *
 * @package PopupReply
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Surfaces admin notices and a Settings shortcut on the Plugins screen.
 */
class PopupReply_Admin {

	/**
	 * Settings component.
	 *
	 * @var PopupReply_Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param PopupReply_Settings $settings Settings component.
	 */
	public function __construct( PopupReply_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register admin hooks.
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'cf7_missing_notice' ) );
		add_filter( 'plugin_action_links_' . POPUPREPLY_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Warn when no supported form plugin (CF7 or Elementor Pro) is active.
	 */
	public function cf7_missing_notice() {
		if ( PopupReply_Plugin::has_supported_form_plugin() ) {
			return;
		}
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'settings_page_popupreply' ), true ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'PopupReply needs Contact Form 7 or Elementor Pro to be installed and active before popups can appear.', 'contact-form-7-response-colorbox-popup' );
		echo '</p></div>';
	}

	/**
	 * Add a Settings link to the plugin row.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url           = admin_url( 'options-general.php?page=' . PopupReply_Settings::PAGE_SLUG );
		$settings_link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'contact-form-7-response-colorbox-popup' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}
}
