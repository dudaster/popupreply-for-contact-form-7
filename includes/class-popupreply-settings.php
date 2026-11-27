<?php
/**
 * Global settings: storage, registration, admin page, sanitization.
 *
 * @package PopupReply
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Owns the global `popupreply_settings` option and its admin screen.
 */
class PopupReply_Settings {

	/**
	 * Settings page slug (Settings > PopupReply).
	 */
	const PAGE_SLUG = 'popupreply';

	/**
	 * Settings API option group.
	 */
	const GROUP = 'popupreply_settings_group';

	/**
	 * Hook up the admin menu and the Settings API registration.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
	}

	/**
	 * Default values for every global option.
	 *
	 * @return array
	 */
	public function defaults() {
		return array(
			'enabled'                => true,
			'elementor_forms'        => true,
			'show_for'               => 'all',
			'show_original_response' => true,
			'close_on_esc'           => true,
			'close_on_overlay'       => true,
			'show_close_button'      => true,
			'auto_close'             => false,
			'auto_close_delay'       => 5,
			'popup_size'             => 'medium',
			'popup_style'            => 'clean',
			'disable_css'            => false,
			'debug_mode'             => false,
		);
	}

	/**
	 * Current settings, merged over the defaults.
	 *
	 * @return array
	 */
	public function get() {
		$stored = get_option( PopupReply_Plugin::OPTION_KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return wp_parse_args( $stored, $this->defaults() );
	}

	/**
	 * Register the Settings > PopupReply page.
	 */
	public function add_menu() {
		add_options_page(
			__( 'PopupReply', 'contact-form-7-response-colorbox-popup' ),
			__( 'PopupReply', 'contact-form-7-response-colorbox-popup' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register the option with the Settings API (handles nonce + capability).
	 */
	public function register_setting() {
		register_setting(
			self::GROUP,
			PopupReply_Plugin::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => $this->defaults(),
			)
		);
	}

	/**
	 * Sanitize submitted settings against a strict whitelist.
	 *
	 * @param mixed $input Raw submitted value.
	 * @return array
	 */
	public function sanitize( $input ) {
		$defaults = $this->defaults();
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$show_for = isset( $input['show_for'] ) ? sanitize_key( $input['show_for'] ) : $defaults['show_for'];
		if ( ! in_array( $show_for, array( 'all', 'success', 'errors' ), true ) ) {
			$show_for = $defaults['show_for'];
		}

		$size = isset( $input['popup_size'] ) ? sanitize_key( $input['popup_size'] ) : $defaults['popup_size'];
		if ( ! in_array( $size, array( 'small', 'medium', 'large' ), true ) ) {
			$size = $defaults['popup_size'];
		}

		$style = isset( $input['popup_style'] ) ? sanitize_key( $input['popup_style'] ) : $defaults['popup_style'];
		if ( ! in_array( $style, array( 'clean', 'rounded', 'minimal', 'system' ), true ) ) {
			$style = $defaults['popup_style'];
		}

		$delay = isset( $input['auto_close_delay'] ) ? absint( $input['auto_close_delay'] ) : $defaults['auto_close_delay'];
		$delay = max( 1, min( 60, $delay ) );

		return array(
			'enabled'                => ! empty( $input['enabled'] ),
			'elementor_forms'        => ! empty( $input['elementor_forms'] ),
			'show_for'               => $show_for,
			'show_original_response' => ! empty( $input['show_original_response'] ),
			'close_on_esc'           => ! empty( $input['close_on_esc'] ),
			'close_on_overlay'       => ! empty( $input['close_on_overlay'] ),
			'show_close_button'      => ! empty( $input['show_close_button'] ),
			'auto_close'             => ! empty( $input['auto_close'] ),
			'auto_close_delay'       => $delay,
			'popup_size'             => $size,
			'popup_style'            => $style,
			'disable_css'            => ! empty( $input['disable_css'] ),
			'debug_mode'             => ! empty( $input['debug_mode'] ),
		);
	}

	/**
	 * Render the settings page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = $this->get();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'PopupReply for Contact Form 7 and Elementor Forms', 'contact-form-7-response-colorbox-popup' ); ?></h1>

			<?php if ( ! PopupReply_Plugin::has_supported_form_plugin() ) : ?>
				<div class="notice notice-warning inline">
					<p><?php echo esc_html__( 'Neither Contact Form 7 nor Elementor Pro is active. Settings are saved, but popups will not appear until one of them is installed and active.', 'contact-form-7-response-colorbox-popup' ); ?></p>
				</div>
			<?php endif; ?>

			<form action="options.php" method="post">
				<?php settings_fields( self::GROUP ); ?>
				<table class="form-table" role="presentation">
					<tbody>
						<?php
						$this->row_checkbox( $o, 'enabled', __( 'Enable PopupReply', 'contact-form-7-response-colorbox-popup' ) );
						$this->row_checkbox(
							$o,
							'elementor_forms',
							__( 'Elementor Pro forms', 'contact-form-7-response-colorbox-popup' ),
							PopupReply_Plugin::is_elementor_pro_active()
								? __( 'Also show Elementor Pro Form widget responses in the popup. Forms that already use the Popup or Redirect action after submit keep their own success behaviour.', 'contact-form-7-response-colorbox-popup' )
								: __( 'Elementor Pro is not active, so this setting has no effect yet.', 'contact-form-7-response-colorbox-popup' )
						);
						$this->row_select(
							$o,
							'show_for',
							__( 'Show popup for', 'contact-form-7-response-colorbox-popup' ),
							array(
								'all'     => __( 'All responses', 'contact-form-7-response-colorbox-popup' ),
								'success' => __( 'Success only', 'contact-form-7-response-colorbox-popup' ),
								'errors'  => __( 'Errors only', 'contact-form-7-response-colorbox-popup' ),
							)
						);
						$this->row_checkbox( $o, 'show_original_response', __( 'Keep the original response visible under the form', 'contact-form-7-response-colorbox-popup' ) );
						$this->row_checkbox( $o, 'close_on_esc', __( 'Close on ESC key', 'contact-form-7-response-colorbox-popup' ) );
						$this->row_checkbox( $o, 'close_on_overlay', __( 'Close on overlay click', 'contact-form-7-response-colorbox-popup' ) );
						$this->row_checkbox( $o, 'show_close_button', __( 'Show close button', 'contact-form-7-response-colorbox-popup' ) );
						$this->row_checkbox( $o, 'auto_close', __( 'Auto-close popup', 'contact-form-7-response-colorbox-popup' ) );
						$this->row_number( $o, 'auto_close_delay', __( 'Auto-close delay (seconds)', 'contact-form-7-response-colorbox-popup' ), 1, 60 );
						$this->row_select(
							$o,
							'popup_size',
							__( 'Popup size', 'contact-form-7-response-colorbox-popup' ),
							array(
								'small'  => __( 'Small', 'contact-form-7-response-colorbox-popup' ),
								'medium' => __( 'Medium', 'contact-form-7-response-colorbox-popup' ),
								'large'  => __( 'Large', 'contact-form-7-response-colorbox-popup' ),
							)
						);
						$this->row_select(
							$o,
							'popup_style',
							__( 'Popup style', 'contact-form-7-response-colorbox-popup' ),
							array(
								'clean'   => __( 'Clean', 'contact-form-7-response-colorbox-popup' ),
								'rounded' => __( 'Rounded', 'contact-form-7-response-colorbox-popup' ),
								'minimal' => __( 'Minimal', 'contact-form-7-response-colorbox-popup' ),
								'system'  => __( 'System', 'contact-form-7-response-colorbox-popup' ),
							)
						);
						$this->row_checkbox( $o, 'disable_css', __( 'Disable plugin CSS', 'contact-form-7-response-colorbox-popup' ) );
						$this->row_checkbox( $o, 'debug_mode', __( 'Debug mode (browser console logging)', 'contact-form-7-response-colorbox-popup' ) );
						?>
					</tbody>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Build the `name` attribute for a settings field.
	 *
	 * @param string $key Option key.
	 * @return string
	 */
	private function field_name( $key ) {
		return PopupReply_Plugin::OPTION_KEY . '[' . $key . ']';
	}

	/**
	 * Render a checkbox row.
	 *
	 * @param array  $o           Current settings.
	 * @param string $key         Option key.
	 * @param string $label       Field label.
	 * @param string $description Optional help text shown under the checkbox.
	 */
	private function row_checkbox( $o, $key, $label, $description = '' ) {
		?>
		<tr>
			<th scope="row"><?php echo esc_html( $label ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( $this->field_name( $key ) ); ?>" value="1" <?php checked( ! empty( $o[ $key ] ) ); ?> />
					<?php echo esc_html__( 'Enabled', 'contact-form-7-response-colorbox-popup' ); ?>
				</label>
				<?php if ( '' !== $description ) : ?>
					<p class="description"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render a select row.
	 *
	 * @param array  $o       Current settings.
	 * @param string $key     Option key.
	 * @param string $label   Field label.
	 * @param array  $choices value => label pairs.
	 */
	private function row_select( $o, $key, $label, $choices ) {
		$current = isset( $o[ $key ] ) ? $o[ $key ] : '';
		?>
		<tr>
			<th scope="row"><label for="popupreply-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<select id="popupreply-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $this->field_name( $key ) ); ?>">
					<?php foreach ( $choices as $value => $text ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $text ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render a number row.
	 *
	 * @param array  $o     Current settings.
	 * @param string $key   Option key.
	 * @param string $label Field label.
	 * @param int    $min   Minimum value.
	 * @param int    $max   Maximum value.
	 */
	private function row_number( $o, $key, $label, $min, $max ) {
		$current = isset( $o[ $key ] ) ? (int) $o[ $key ] : 0;
		?>
		<tr>
			<th scope="row"><label for="popupreply-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<input type="number" id="popupreply-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $this->field_name( $key ) ); ?>" value="<?php echo esc_attr( (string) $current ); ?>" min="<?php echo esc_attr( (string) $min ); ?>" max="<?php echo esc_attr( (string) $max ); ?>" step="1" class="small-text" />
			</td>
		</tr>
		<?php
	}
}
