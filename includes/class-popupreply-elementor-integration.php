<?php
/**
 * Elementor Pro integration: marks Form widgets for the frontend script.
 *
 * The popup itself is driven entirely by the frontend script, which watches
 * for the response message Elementor Pro appends to the form. This class only
 * adds hints that can be known server-side.
 *
 * @package PopupReply
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks into Elementor Pro Form widget rendering.
 */
class PopupReply_Elementor_Integration {

	/**
	 * Register Elementor frontend hooks.
	 */
	public function register() {
		add_action( 'elementor/frontend/widget/before_render', array( $this, 'flag_form_widget' ) );
	}

	/**
	 * Mark Form widgets whose own "Actions After Submit" already handle a
	 * successful submission, so PopupReply skips its success popup there:
	 * Elementor's Popup action would show a second popup, and the Redirect
	 * action would tear ours down a moment after it opens.
	 *
	 * The attribute is added regardless of PopupReply's own settings, so the
	 * markup stays correct even when Elementor serves the widget from its
	 * element cache after the settings change.
	 *
	 * @param object $widget Elementor widget being rendered.
	 */
	public function flag_form_widget( $widget ) {
		if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) || 'form' !== $widget->get_name() ) {
			return;
		}

		$actions = $widget->get_settings( 'submit_actions' );
		if ( ! is_array( $actions ) ) {
			return;
		}

		/**
		 * Filter the Elementor "Actions After Submit" that already give the
		 * visitor success feedback, making PopupReply's success popup redundant.
		 *
		 * @param string[] $success_actions Action names.
		 * @param object   $widget          The Form widget.
		 */
		$success_actions = (array) apply_filters( 'popupreply_elementor_success_actions', array( 'popup', 'redirect' ), $widget );

		if ( array_intersect( $success_actions, $actions ) ) {
			$widget->add_render_attribute( '_wrapper', 'data-popupreply-skip-success', '1' );
		}
	}
}
