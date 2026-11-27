<?php
/**
 * Plugin Name:       PopupReply for Contact Form 7 and Elementor Forms
 * Plugin URI:        https://wordpress.org/plugins/contact-form-7-response-colorbox-popup/
 * Description:       Show Contact Form 7 and Elementor Pro form success, error, spam and validation messages in a clean, accessible popup modal.
 * Version:           2.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            dudaster
 * Author URI:        https://profiles.wordpress.org/dudaster/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       contact-form-7-response-colorbox-popup
 * Domain Path:       /languages
 *
 * @package PopupReply
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'POPUPREPLY_VERSION', '2.1.0' );
define( 'POPUPREPLY_FILE', __FILE__ );
define( 'POPUPREPLY_DIR', plugin_dir_path( __FILE__ ) );
define( 'POPUPREPLY_URL', plugin_dir_url( __FILE__ ) );
define( 'POPUPREPLY_BASENAME', plugin_basename( __FILE__ ) );

require_once POPUPREPLY_DIR . 'includes/class-popupreply-plugin.php';
require_once POPUPREPLY_DIR . 'includes/class-popupreply-settings.php';
require_once POPUPREPLY_DIR . 'includes/class-popupreply-assets.php';
require_once POPUPREPLY_DIR . 'includes/class-popupreply-cf7-integration.php';
require_once POPUPREPLY_DIR . 'includes/class-popupreply-elementor-integration.php';
require_once POPUPREPLY_DIR . 'includes/class-popupreply-admin.php';

register_activation_hook( __FILE__, array( 'PopupReply_Plugin', 'activate' ) );

add_action( 'plugins_loaded', array( 'PopupReply_Plugin', 'instance' ) );
