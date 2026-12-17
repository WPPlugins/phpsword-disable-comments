<?php
/**
 * Plugin Name:       Pk Disable Comments
 * Plugin URI:        https://pkplugins.com/wordress-disable-comments/
 * Description:       Completely disable comments, trackbacks, and pingbacks across your WordPress website or selectively for specific post types.
 * Version:           2.1
 * Requires at least: 5.2
 * Tested up to:      7.2
 * Requires PHP:      7.4
 * Author:            Pradnyankur Nikam
 * Author URI:        https://pkplugins.com/
 * Text Domain:       phpsword-disable-comments
 * Domain Path:       /languages
 * License:           GPL v3 or later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package Pk_Disable_Comments
 */

// Restrict direct access to the file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'PKDC_VERSION' ) ) {
	define( 'PKDC_VERSION', '2.1' );
}

if ( ! defined( 'PKDC_PLUGIN_FILE' ) ) {
	define( 'PKDC_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'PKDC_PLUGIN_DIR' ) ) {
	define( 'PKDC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'PKDC_PLUGIN_URL' ) ) {
	define( 'PKDC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

// Include core plugin class.
require_once PKDC_PLUGIN_DIR . 'includes/class-pk-disable-comments.php';

/**
 * Plugin activation callback.
 */
function pkdc_on_activation() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	if ( false === get_option( PK_Disable_Comments::OPTION_NAME ) ) {
		$migrated = PK_Disable_Comments::migrate_legacy_options();
		if ( null === $migrated ) {
			add_option( PK_Disable_Comments::OPTION_NAME, PK_Disable_Comments::get_default_options() );
		}
	}
}
register_activation_hook( __FILE__, 'pkdc_on_activation' );

/**
 * Plugin deactivation callback.
 */
function pkdc_on_deactivation() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
}
register_deactivation_hook( __FILE__, 'pkdc_on_deactivation' );

// Initialize the main plugin instance.
$GLOBALS['pkdc'] = new PK_Disable_Comments();

// Load admin area files only in the WordPress admin dashboard.
if ( is_admin() ) {
	require_once PKDC_PLUGIN_DIR . 'admin/admin-menu.php';
	require_once PKDC_PLUGIN_DIR . 'admin/more-plugins.php';
	require_once PKDC_PLUGIN_DIR . 'admin/dashboard-page.php';
}
