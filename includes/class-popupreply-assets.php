<?php
/**
 * Frontend asset loading and JS configuration hand-off.
 *
 * @package PopupReply
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues the modal script/style and localizes the global configuration.
 */
class PopupReply_Assets {

	/**
	 * Shared script/style handle. Referenced by the CF7 integration when it
	 * appends per-form settings as an inline script.
	 */
	const HANDLE = 'popupreply-modal';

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
	 * Register the frontend enqueue hook.
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue the modal assets and localize configuration.
	 */
	public function enqueue() {
		$opts = $this->settings->get();

		if ( empty( $opts['enabled'] ) ) {
			return;
		}

		// Nothing to listen to: CF7 is absent and Elementor forms are off.
		if ( ! PopupReply_Plugin::is_cf7_active() && ! $this->elementor_forms_enabled( $opts ) ) {
			return;
		}

		/**
		 * Filter whether PopupReply assets load on the current request.
		 *
		 * Defaults to true whenever the plugin is enabled and a supported form
		 * plugin is active, which keeps shortcodes, blocks, Elementor-injected
		 * forms and forms inside Elementor popups working.
		 * Site owners can return false to scope loading more tightly.
		 *
		 * @param bool $load Whether to load the assets.
		 */
		if ( ! apply_filters( 'popupreply_should_load_assets', true ) ) {
			return;
		}

		wp_enqueue_script(
			self::HANDLE,
			POPUPREPLY_URL . 'assets/js/popupreply-modal.js',
			array(),
			POPUPREPLY_VERSION,
			true
		);

		if ( empty( $opts['disable_css'] ) ) {
			wp_enqueue_style(
				self::HANDLE,
				POPUPREPLY_URL . 'assets/css/popupreply-modal.css',
				array(),
				POPUPREPLY_VERSION
			);
		}

		wp_localize_script( self::HANDLE, 'PopupReplyData', $this->localized_data( $opts ) );
	}

	/**
	 * Whether popups for Elementor Pro forms are active on this site.
	 *
	 * @param array $opts Global settings.
	 * @return bool
	 */
	private function elementor_forms_enabled( $opts ) {
		return ! empty( $opts['elementor_forms'] ) && PopupReply_Plugin::is_elementor_pro_active();
	}

	/**
	 * Build the configuration object handed to the frontend script.
	 *
	 * The `forms` key starts empty; the CF7 integration fills it in with the
	 * settings of the forms actually rendered on the page.
	 *
	 * @param array $opts Global settings.
	 * @return array
	 */
	private function localized_data( $opts ) {
		return array(
			'global' => array(
				'enabled'                => (bool) $opts['enabled'],
				'elementor_forms'        => $this->elementor_forms_enabled( $opts ),
				'show_for'               => $opts['show_for'],
				'show_original_response' => (bool) $opts['show_original_response'],
				'close_on_esc'           => (bool) $opts['close_on_esc'],
				'close_on_overlay'       => (bool) $opts['close_on_overlay'],
				'show_close_button'      => (bool) $opts['show_close_button'],
				'auto_close'             => (bool) $opts['auto_close'],
				'auto_close_delay'       => (int) $opts['auto_close_delay'],
				'popup_size'             => $opts['popup_size'],
				'popup_style'            => $opts['popup_style'],
				'debug_mode'             => (bool) $opts['debug_mode'],
			),
			'forms'  => array(),
			'i18n'   => array(
				'title_success'    => __( 'Message sent', 'contact-form-7-response-colorbox-popup' ),
				'title_validation' => __( 'Please check the form', 'contact-form-7-response-colorbox-popup' ),
				'title_error'      => __( 'Message could not be sent', 'contact-form-7-response-colorbox-popup' ),
				'title_warning'    => __( 'Message blocked', 'contact-form-7-response-colorbox-popup' ),
				'close'            => __( 'Close', 'contact-form-7-response-colorbox-popup' ),
			),
		);
	}
}
