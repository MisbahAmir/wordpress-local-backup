<?php

/**
 * Fired during plugin activation
 *
 * @link       elearningevolve.com
 * @since      1.0.0
 *
 * @package    Bigbluebuttonpro
 * @subpackage Bigbluebuttonpro/includes
 */

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    Bigbluebuttonpro
 * @subpackage Bigbluebuttonpro/includes
 * @author     eLearning evolve <info@elearningevolve.com>
 */
class Bigbluebuttonpro_Activator {

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 *
	 * @since    1.0.0
	 */
	public static function activate() {
		/**
		 * Register frontend module
		 */
		if ( current_user_can( 'manage_options' ) && ! get_option( 'bbb_pro_frontend_module_id' ) ) {
			$new_page = array(
				'comment_status' => 'close',
				'ping_status'    => 'close',
				'post_author'    => (int) get_current_user_id(),
				'post_title'     => ucwords( __( 'BBB Moderator Login', 'video-conferencing-with-bbb-pro' ) ),
				'post_name'      => strtolower( str_replace( ' ', '-', trim( __( 'BBB Moderator Login', 'video-conferencing-with-bbb-pro' ) ) ) ),
				'post_status'    => 'publish',
				'post_content'   => '[bigbluebutton_moderator_login]',
				'post_type'      => 'page',
			);

			$mod_login_page_id = wp_insert_post( $new_page );

			$new_page = array(
				'comment_status' => 'close',
				'ping_status'    => 'close',
				'post_author'    => (int) get_current_user_id(),
				'post_title'     => ucwords( __( 'BBB Rooms Manage', 'video-conferencing-with-bbb-pro' ) ),
				'post_name'      => strtolower( str_replace( ' ', '-', trim( __( 'BBB Rooms Manage', 'video-conferencing-with-bbb-pro' ) ) ) ),
				'post_status'    => 'publish',
				'post_content'   => '[bigbluebutton_room_manage]',
				'post_type'      => 'page',
			);

			$post_id = wp_insert_post( $new_page );

			update_option( 'bbb_pro_moderator_login_id', sanitize_text_field( $mod_login_page_id ), false );
			update_option( 'bbb_pro_frontend_module_id', sanitize_text_field( $post_id ), false );
		}
	}

}
