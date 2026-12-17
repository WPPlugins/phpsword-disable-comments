<?php
/**
 * Admin menu registration for Pk Disable Comments.
 *
 * @package Pk_Disable_Comments
 */

// Restrict direct access to the file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the top-level administrative menu page.
 */
function pkdc_add_toplevel_menu() {
	add_menu_page(
		__( 'Pk Disable Comments', 'phpsword-disable-comments' ),
		__( 'Pk Disable Comments', 'phpsword-disable-comments' ),
		'manage_options',
		'pk-disable-comments',
		'pkdc_display_dashboard_page',
		'dashicons-welcome-comments',
		null
	);
}
add_action( 'admin_menu', 'pkdc_add_toplevel_menu' );

/**
 * Adds a quick "Settings" link on the Plugins list screen.
 *
 * @param array $links Existing plugin action links.
 * @return array
 */
function pkdc_add_settings_action_link( $links ) {
	$settings_link = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'admin.php?page=pk-disable-comments' ) ),
		esc_html__( 'Settings', 'phpsword-disable-comments' )
	);

	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( PKDC_PLUGIN_FILE ), 'pkdc_add_settings_action_link' );
