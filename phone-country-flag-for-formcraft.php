<?php
/**
 * Plugin Name:       Phone Country Flag for FormCraft
 * Plugin URI:        https://wordpress.org/plugins/phone-country-flag-for-formcraft/
 * Description:       Adds an international country flag dropdown, auto-detects visitor country codes, and validates phone numbers in FormCraft forms.
 * Version:           1.0.0
 * Requires at least: 5.6
 * Requires PHP:      7.4
 * Author:            Parth Kanani
 * Author URI:        https://profiles.wordpress.org/kananiparth1326/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       phone-country-flag-for-formcraft
 * Domain Path:       /languages
 *
 * @package           Phone_Country_Flag_For_FormCraft
 */

defined( 'ABSPATH' ) || exit;

// Plugin version and constants.
define( 'PCFF_VERSION', '1.0.0' );
define( 'PCFF_ITI_VERSION', '29.5.11' );
define( 'PCFF_PLUGIN_FILE', __FILE__ );
define( 'PCFF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PCFF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PCFF_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Legacy aliases for backward compatibility.
if ( ! defined( 'FCPF_VERSION' ) ) {
	define( 'FCPF_VERSION', PCFF_VERSION );
	define( 'FCPF_ITI_VERSION', PCFF_ITI_VERSION );
	define( 'FCPF_PLUGIN_FILE', PCFF_PLUGIN_FILE );
	define( 'FCPF_PLUGIN_DIR', PCFF_PLUGIN_DIR );
	define( 'FCPF_PLUGIN_URL', PCFF_PLUGIN_URL );
	define( 'FCPF_PLUGIN_BASENAME', PCFF_PLUGIN_BASENAME );
}

// Include core classes.
require_once PCFF_PLUGIN_DIR . 'includes/class-phone-country-flag.php';
require_once PCFF_PLUGIN_DIR . 'includes/class-phone-country-flag-admin.php';
require_once PCFF_PLUGIN_DIR . 'includes/class-phone-country-flag-frontend.php';

/**
 * Plugin activation hook.
 */
function pcff_activate_plugin() {
	$defaults = PCFF_Phone_Flag::get_default_options();
	$existing = get_option( 'pcff_options', null );

	if ( null === $existing ) {
		// Migrate from legacy options if available.
		$legacy = get_option( 'fcpf_options', array() );
		if ( ! empty( $legacy ) && is_array( $legacy ) ) {
			update_option( 'pcff_options', wp_parse_args( $legacy, $defaults ) );
		} else {
			update_option( 'pcff_options', $defaults );
		}
	}
}
register_activation_hook( __FILE__, 'pcff_activate_plugin' );

/**
 * Initialize the plugin.
 */
function pcff_run_plugin() {
	PCFF_Phone_Flag::instance();
}
add_action( 'plugins_loaded', 'pcff_run_plugin' );
