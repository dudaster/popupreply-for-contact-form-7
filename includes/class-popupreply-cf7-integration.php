<?php
/**
 * Contact Form 7 integration: editor panel, per-form meta, frontend hand-off.
 *
 * @package PopupReply
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a PopupReply panel to each CF7 form and exposes per-form settings.
 */
class PopupReply_CF7_Integration {

	/**
	 * Settings component.
	 *
	 * @var PopupReply_Settings
	 */
	private $settings;

	/**
	 * IDs of CF7 forms rendered in the current request.
	 *
	 * @var array<int,bool>
	 */
	private $rendered = array();

	/**
	 * Constructor.
	 *
	 * @param PopupReply_Settings $settings Settings component.
	 */
	public function __construct( PopupReply_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Hook into the CF7 editor and the frontend form rendering.
	 */
	public function register() {
		add_filter( 'wpcf7_editor_panels', array( $this, 'add_panel' ) );
		add_action( 'wpcf7_save_contact_form', array( $this, 'save_panel' ) );
		add_filter( 'wpcf7_form_elements', array( $this, 'note_rendered_form' ) );
		add_action( 'wp_footer', array( $this, 'print_form_settings' ), 5 );
	}

	/**
	 * Default per-form settings.
	 *
	 * @return array
	 */
	public function meta_defaults() {
		return array(
			'mode'                    => 'global',
			'custom_success_title'    => '',
			'custom_error_title'      => '',
			'custom_validation_title' => '',
			'custom_spam_title'       => '',
			'custom_success_message'  => '',
			'custom_css_class'        => '',
		);
	}

	/**
	 * Read per-form settings, merged over the defaults.
	 *
	 * @param int $form_id CF7 form post ID.
	 * @return array
	 */
	public function get_form_settings( $form_id ) {
		$meta = get_post_meta( (int) $form_id, PopupReply_Plugin::META_KEY, true );
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}
		return wp_parse_args( $meta, $this->meta_defaults() );
	}

	/**
	 * Register the PopupReply tab in the CF7 form editor.
	 *
	 * @param array $panels Existing editor panels.
	 * @return array
	 */
	public function add_panel( $panels ) {
		$panels['popupreply-panel'] = array(
			'title'    => __( 'PopupReply', 'contact-form-7-response-colorbox-popup' ),
			'callback' => array( $this, 'render_panel' ),
		);
		return $panels;
	}

	/**
	 * Render the PopupReply editor panel.
	 *
	 * @param WPCF7_ContactForm $contact_form Current CF7 form.
	 */
	public function render_panel( $contact_form ) {
		$form_id = ( is_object( $contact_form ) && method_exists( $contact_form, 'id' ) ) ? (int) $contact_form->id() : 0;
		$s       = $this->get_form_settings( $form_id );

		wp_nonce_field( 'popupreply_cf7_save', 'popupreply_cf7_nonce' );

		$modes = array(
			'global'   => __( 'Use global settings', 'contact-form-7-response-colorbox-popup' ),
			'disabled' => __( 'Disable PopupReply for this form', 'contact-form-7-response-colorbox-popup' ),
			'success'  => __( 'Enable only for success messages', 'contact-form-7-response-colorbox-popup' ),
			'all'      => __( 'Enable for all response messages', 'contact-form-7-response-colorbox-popup' ),
		);
		?>
		<h2><?php echo esc_html__( 'PopupReply', 'contact-form-7-response-colorbox-popup' ); ?></h2>
		<p class="description"><?php echo esc_html__( 'Override the global PopupReply behaviour for this form. Leave fields empty to fall back to the defaults.', 'contact-form-7-response-colorbox-popup' ); ?></p>
		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th scope="row"><label for="popupreply-mode"><?php echo esc_html__( 'Behaviour', 'contact-form-7-response-colorbox-popup' ); ?></label></th>
					<td>
						<select id="popupreply-mode" name="popupreply[mode]">
							<?php foreach ( $modes as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s['mode'], $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<?php
				$this->panel_text( 'custom_success_title', __( 'Custom success title', 'contact-form-7-response-colorbox-popup' ), $s['custom_success_title'] );
				$this->panel_text( 'custom_error_title', __( 'Custom error title', 'contact-form-7-response-colorbox-popup' ), $s['custom_error_title'] );
				$this->panel_text( 'custom_validation_title', __( 'Custom validation title', 'contact-form-7-response-colorbox-popup' ), $s['custom_validation_title'] );
				$this->panel_text( 'custom_spam_title', __( 'Custom spam title', 'contact-form-7-response-colorbox-popup' ), $s['custom_spam_title'] );
				?>
				<tr>
					<th scope="row"><label for="popupreply-custom-success-message"><?php echo esc_html__( 'Custom success message override', 'contact-form-7-response-colorbox-popup' ); ?></label></th>
					<td>
						<textarea id="popupreply-custom-success-message" name="popupreply[custom_success_message]" rows="3" class="large-text"><?php echo esc_textarea( $s['custom_success_message'] ); ?></textarea>
						<p class="description"><?php echo esc_html__( 'When set, this replaces the Contact Form 7 success message inside the popup.', 'contact-form-7-response-colorbox-popup' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="popupreply-custom-css-class"><?php echo esc_html__( 'Custom CSS class', 'contact-form-7-response-colorbox-popup' ); ?></label></th>
					<td>
						<input type="text" id="popupreply-custom-css-class" name="popupreply[custom_css_class]" value="<?php echo esc_attr( $s['custom_css_class'] ); ?>" class="regular-text" />
						<p class="description"><?php echo esc_html__( 'Added to the popup element for this form only.', 'contact-form-7-response-colorbox-popup' ); ?></p>
					</td>
				</tr>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Render a single text-input row in the editor panel.
	 *
	 * @param string $key   Field key under `popupreply[...]`.
	 * @param string $label Field label.
	 * @param string $value Current value.
	 */
	private function panel_text( $key, $label, $value ) {
		$id = 'popupreply-' . str_replace( '_', '-', $key );
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( 'popupreply[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
			</td>
		</tr>
		<?php
	}

	/**
	 * Persist the per-form settings when a CF7 form is saved.
	 *
	 * @param WPCF7_ContactForm $contact_form Saved CF7 form.
	 */
	public function save_panel( $contact_form ) {
		$form_id = ( is_object( $contact_form ) && method_exists( $contact_form, 'id' ) ) ? (int) $contact_form->id() : 0;
		if ( ! $form_id ) {
			return;
		}
		if ( ! current_user_can( 'wpcf7_edit_contact_form', $form_id ) ) {
			return;
		}
		if ( ! isset( $_POST['popupreply_cf7_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['popupreply_cf7_nonce'] ) ), 'popupreply_cf7_save' ) ) {
			return;
		}

		$raw = ( isset( $_POST['popupreply'] ) && is_array( $_POST['popupreply'] ) )
			? wp_unslash( $_POST['popupreply'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field sanitized below.
			: array();

		$mode = isset( $raw['mode'] ) ? sanitize_key( $raw['mode'] ) : 'global';
		if ( ! in_array( $mode, array( 'global', 'disabled', 'success', 'all' ), true ) ) {
			$mode = 'global';
		}

		$clean = array(
			'mode'                    => $mode,
			'custom_success_title'    => isset( $raw['custom_success_title'] ) ? sanitize_text_field( $raw['custom_success_title'] ) : '',
			'custom_error_title'      => isset( $raw['custom_error_title'] ) ? sanitize_text_field( $raw['custom_error_title'] ) : '',
			'custom_validation_title' => isset( $raw['custom_validation_title'] ) ? sanitize_text_field( $raw['custom_validation_title'] ) : '',
			'custom_spam_title'       => isset( $raw['custom_spam_title'] ) ? sanitize_text_field( $raw['custom_spam_title'] ) : '',
			'custom_success_message'  => isset( $raw['custom_success_message'] ) ? sanitize_textarea_field( $raw['custom_success_message'] ) : '',
			'custom_css_class'        => isset( $raw['custom_css_class'] ) ? $this->sanitize_class_list( $raw['custom_css_class'] ) : '',
		);

		update_post_meta( $form_id, PopupReply_Plugin::META_KEY, $clean );
	}

	/**
	 * Sanitize a space-separated list of CSS classes.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private function sanitize_class_list( $value ) {
		$parts = preg_split( '/\s+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY );
		if ( ! is_array( $parts ) ) {
			return '';
		}
		$parts = array_map( 'sanitize_html_class', $parts );
		return implode( ' ', array_filter( $parts ) );
	}

	/**
	 * Record each CF7 form rendered on the page. Returns content unchanged.
	 *
	 * @param string $content Form HTML.
	 * @return string
	 */
	public function note_rendered_form( $content ) {
		if ( function_exists( 'wpcf7_get_current_contact_form' ) ) {
			$cf = wpcf7_get_current_contact_form();
			if ( $cf && method_exists( $cf, 'id' ) ) {
				$this->rendered[ (int) $cf->id() ] = true;
			}
		}
		return $content;
	}

	/**
	 * Inject the per-form settings for the forms present on this page.
	 */
	public function print_form_settings() {
		if ( empty( $this->rendered ) ) {
			return;
		}
		if ( ! wp_script_is( PopupReply_Assets::HANDLE, 'enqueued' ) ) {
			return;
		}

		$data = array();
		foreach ( array_keys( $this->rendered ) as $form_id ) {
			$data[ $form_id ] = $this->get_form_settings( $form_id );
		}

		wp_add_inline_script(
			PopupReply_Assets::HANDLE,
			'window.PopupReplyData=window.PopupReplyData||{};window.PopupReplyData.forms=' . wp_json_encode( $data ) . ';',
			'before'
		);
	}
}
