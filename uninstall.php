<?php
/**
 * Uninstall routine for Pk Disable Comments.
 *
 * Removes saved plugin options when the plugin is deleted from WordPress.
 *
 * @package Pk_Disable_Comments
 */

// Exit if uninstall is not called by WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete current and legacy v1.x plugin options.
delete_option( 'pkdc_options' );
delete_option( 'PhpswDCOptions' );
