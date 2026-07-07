<?php

/**
 * Fired when the plugin is uninstalled.
 *
 * When populating this file, consider the following flow
 * of control:
 *
 * - This method should be static
 * - Check if the $_REQUEST content actually is the plugin name
 * - Run an admin referrer check to make sure it goes through authentication
 * - Verify the output of $_GET makes sense
 * - Repeat with other user roles. Best directly by using the links/query string parameters.
 * - Repeat things for multisite. Once for a single site in the network, once sitewide.
 *
 * This file may be updated more in future version of the Boilerplate; however, this is the
 * general skeleton and outline for how the file should work.
 *
 * For more information, see the following discussion:
 * https://github.com/tommcfarlin/WordPress-Plugin-Boilerplate/pull/123#issuecomment-28541913
 *
 * @link       elearningevolve.com
 * @since      1.0.0
 *
 * @package    Bigbluebuttonpro
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$login_page = get_option( 'bbb_pro_moderator_login_id' );
if ( $login_page ) {
	wp_delete_post( $login_page );
}

$module_page = get_option( 'bbb_pro_frontend_module_id' );
if ( $module_page ) {
	wp_delete_post( $module_page );
}

delete_option( 'bbb_pro_join_here_text' );
delete_option( 'bbb_pro_join_fullscreen_text' );
delete_option( 'bbb_pro_logo' );
delete_option( 'bbb_pro_welcome_msg' );
delete_option( 'bbb_pro_customize_join' );
delete_option( 'bbb_pro_customize_create' );
delete_option( 'bbb_pro_pre_upload_presentation' );
delete_option( 'bbb_pro_meeting_end_redirect' );
delete_option( 'bbb_pro_nonloggedin_user_access_code' );
delete_option( 'bbb_pro_room_background_color' );
delete_option( 'bbb_pro_custom_css' );
delete_option( 'bbb_pro_is_show_presentation' );
delete_option( 'bbb_pro_thankyou_msg' );
delete_option( 'bbb_pro_join_fullscreen' );
delete_option( 'bbb_pro_rec_fullscreen' );
delete_option( 'bbb_pro_join_web_iframe' );
delete_option( 'bbb_pro_max_participants' );
delete_option( 'bbb_pro_license' );
delete_option( 'bbb_pro_license_expire' );
delete_option( 'bbb_pro_license_key_48371' );
delete_option( 'bbb_pro_frontend_module_id' );
delete_option( 'bbb_pro_moderator_login_id' );
delete_option( 'bbb_pro_next_cloud_url' );

// Remove cronjob
$timestamp = wp_next_scheduled( 'bbb_pro_main_cron_sync_data_hook' );
wp_unschedule_event( $timestamp, 'bbb_pro_main_cron_sync_data_hook' );
