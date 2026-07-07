<?php
/**
* The public-facing functionality of the plugin.
*
* @link elearningevolve.com
* @since 1.0.0
*
* @package Bigbluebuttonpro
* @subpackage Bigbluebuttonpro/public
*/

/**
* The public-facing functionality of the plugin.
*
* Defines the plugin name, version, and two examples hooks for how to
* enqueue the public-facing stylesheet and JavaScript.
*
* @package Bigbluebuttonpro
* @subpackage Bigbluebuttonpro/public
* @author eLearning evolve <info@elearningevolve.com>
*/

class Bigbluebuttonpro_Public {

/**
* The ID of this plugin.
*
* @since 1.0.0
* @access private
* @var string $plugin_name The ID of this plugin.
*/
private $plugin_name;

/**
* The version of this plugin.
*
* @since 1.0.0
* @access private
* @var string $version The current version of this plugin.
*/
private $version;

/**
* Initialize the class and set its properties.
*
* @since 1.0.0
* @param string $plugin_name The name of the plugin.
* @param string $version The version of this plugin.
*/
public function __construct( $plugin_name, $version ) {

$this->plugin_name = $plugin_name;
$this->version = $version;
}

/**
* Register essential shortcodes (always, even without valid license).
* Moderator login and room manage pages must work for users to access Pro features.
*/
/**
* If redirect URL still contains BBB join query params (e.g. `bbb_room_join`), strip the query
* so the room page renders normally (Join/Join Fullscreen buttons visible).
*
* @param string $url Redirect URL
* @return string
*/
private function bbb_strip_join_params_from_url( $url ) {
$url = esc_url_raw( $url );
$parts = wp_parse_url( $url );
if (
	empty( $parts['query'] )
	|| (
		false === stripos( (string) $parts['query'], 'bbb_room_join=' )
		&& false === stripos( (string) $parts['query'], 'rec_url=' )
		&& false === stripos( (string) $parts['query'], 'view-recording=' )
	)
) {
return $url;
}

$query_params = array();
parse_str( $parts['query'], $query_params );

// Remove only BBB join params so the room selector query (e.g. `bbb-room=...`) is preserved.
unset( $query_params['bbb_room_join'], $query_params['room_id'], $query_params['rec_url'], $query_params['view-recording'] );

$clean = '';
if ( ! empty( $parts['scheme'] ) ) {
$clean .= $parts['scheme'] . '://';
}
if ( ! empty( $parts['host'] ) ) {
$clean .= $parts['host'];
}
if ( ! empty( $parts['port'] ) ) {
$clean .= ':' . $parts['port'];
}
$clean .= isset( $parts['path'] ) ? $parts['path'] : '';

$new_query = http_build_query( $query_params );
if ( $new_query ) {
$clean .= '?' . $new_query;
}

return $clean;
}

public function register_moderator_login_shortcode() {
    return $this->register_moderator_login_shortcode_v2();
}

public function register_moderator_login_shortcode_v2() {
add_shortcode( 'bigbluebutton_moderator_login', array( $this, 'display_bigbluebutton_moderator_login' ) );
add_shortcode( 'bigbluebutton_room_manage', array( $this, 'display_bigbluebutton_room_manage' ) );
}

/**
* Register shortcodes
*/
public function register_shortcodes() {
add_shortcode( 'bigbluebutton_moderator_login', array( $this, 'display_bigbluebutton_moderator_login' ) );
add_shortcode( 'bigbluebutton_room_manage', array( $this, 'display_bigbluebutton_room_manage' ) );
}

/**
* Check module load capability
*/
public function frontend_module_load_check_permission() {
global $post;
$in_allowed_roles = Bigbluebuttonpro_Helper::is_current_user_in_allowed_roles();

if ( isset( $post->ID ) && get_option( 'bbb_pro_frontend_module_id' ) == $post->ID ) {
$needs_redirect = false;

if ( ! $in_allowed_roles ) {

// User trying to add a room?
if ( isset( $_GET['frontend_module_add_room'] ) ) {
if ( ! current_user_can( 'add_bbb_rooms' ) ) {
$needs_redirect = true;
}
}
// Otherwise, editing/viewing rooms?
elseif ( ! current_user_can( 'edit_bbb_rooms' ) ) {
$needs_redirect = true;
}
}

if ( $needs_redirect ) {
wp_redirect( Bigbluebuttonpro_Helper::frontend_module_login_link() );
exit();
}
}
}

/**
* Load frontend module CSS
*/
public function frontend_module_assets_load() {
Bigbluebuttonpro_Helper::load_frontend_module();
}

/**
* BBB frontend Room management view render
*/
public function display_bigbluebutton_room_manage( $atts = array(), $shortcode_content = '' ) {
$tokens_helper_class = class_exists( 'Bigbluebutton_Tokens_Helper' ) ? 'Bigbluebutton_Tokens_Helper' : ( class_exists( 'VCBBB_Tokens_Helper' ) ? 'VCBBB_Tokens_Helper' : '' );
if ( $tokens_helper_class && method_exists( $tokens_helper_class, 'can_display_room_on_page' ) && ! call_user_func( array( $tokens_helper_class, 'can_display_room_on_page' ) ) ) {
return $shortcode_content;
}

// If module assets not loaded already only then load them
if ( ! wp_style_is( 'bbb-pro-frontend-mod-adminlte', 'enqueued' ) ) {
Bigbluebuttonpro_Helper::load_frontend_module( true );
}

$module_link = Bigbluebuttonpro_Helper::frontend_module_redirect_link();
wp_nonce_field( 'bbb-mod-manage-view', 'bbb-mod-manage-view' );
$nav_active = '';

if ( isset( $_GET['frontend_module_add_room'] ) ) {
$mod_access = $rand = substr( md5( microtime() ), rand( 0, 26 ), 5 );
$viewer_access = $rand = substr( md5( microtime() ), rand( 0, 26 ), 5 );
$title = $content = $room_limit = $recordable = $wait_for_mod = $start_time = $pre_upload_presentation = '';
$nav_active = 'add';
$template = 'bigbluebuttonpro-public-mod-edit-module.php';
} elseif ( isset( $_GET['frontend_module_edit_room'] ) ) {
$post = get_post( sanitize_text_field( $_GET['frontend_module_edit_room'] ) );
$title = sanitize_text_field( $post->post_title );
$content = $post->post_content;
$room_limit = intval( get_post_meta( $post->ID, 'bbb-room-limit', true ) );
$mod_access = sanitize_text_field( get_post_meta( $post->ID, 'bbb-room-moderator-code', true ) );
$viewer_access = sanitize_text_field( get_post_meta( $post->ID, 'bbb-room-viewer-code', true ) );
$recordable = sanitize_text_field( get_post_meta( $post->ID, 'bbb-room-recordable', true ) );
$wait_for_mod = sanitize_text_field( get_post_meta( $post->ID, 'bbb-room-wait-for-moderator', true ) );
$start_time = sanitize_text_field( get_post_meta( $post->ID, 'bbb-start-time', true ) );
$pre_upload_presentation = sanitize_text_field( get_post_meta( $post->ID, 'bbb-room-pre-upload-presentation', true ) );

$template = 'bigbluebuttonpro-public-mod-edit-module.php';
} else {
$nav_active = 'manage';
$template = 'bigbluebuttonpro-public-mod-manage-module.php';

$args = array(
'post_type' => 'bbb-room',
'post_status' => 'publish',
'numberposts' => -1,
'orderby' => 'date',
);

// If user is not able to edit other rooms then show only their rooms to them
if ( ! current_user_can( 'edit_others_bbb_rooms' ) ) {
$args['author'] = get_current_user_id();
}

$rooms = get_posts(
$args
);

if ( ! $rooms ) {
//return $shortcode_content .= esc_html__( 'There are no rooms found', 'video-conferencing-with-bbb-pro' );
}
}

ob_start();
include_once BBB_PRO_PUBLIC_PARTIALS . sanitize_file_name( $template );
$view = ob_get_contents();
ob_end_clean();

return $shortcode_content . $view;
}

/**
* BBB frontend Room edit submit
*/
public function frontend_module_edit_submit() {
$module_link = Bigbluebuttonpro_Helper::frontend_module_redirect_link();
$post_arr['ID'] = sanitize_text_field( $_POST['post_id'] );
$post_arr['post_title'] = sanitize_text_field( $_POST['title'] );
$post_arr['post_content'] = ( isset( $_POST['content'] ) ? preg_replace( '#<script(.*?)>(.*?)</script>#is', '', $_POST['content'] ) : '' );
$post_arr['meta_input']['bbb-room-moderator-code'] = sanitize_text_field( ( isset( $_POST['mod_access'] ) ? $_POST['mod_access'] : '' ) );
$post_arr['meta_input']['bbb-room-viewer-code'] = sanitize_text_field( ( isset( $_POST['viewer_access'] ) ? $_POST['viewer_access'] : '' ) );
$post_arr['meta_input']['bbb-room-recordable'] = ( isset( $_POST['recordable'] ) && $_POST['recordable'] ? 'true' : 'false' );
$post_arr['meta_input']['bbb-room-wait-for-moderator'] = ( isset( $_POST['wait_for_mod'] ) && $_POST['wait_for_mod'] ? 'true' : 'false' );
$post_arr['meta_input']['bbb-room-pre-upload-presentation'] = ( isset( $_POST['pre_upload_presentation'] ) ? sanitize_text_field( $_POST['pre_upload_presentation'] ) : false );

if ( isset( $_POST['start_time'] ) ) {
$bbb_start_time = sanitize_text_field( $_POST['start_time'] );
if ( $bbb_start_time ) {
$dt = new DateTime( $bbb_start_time, new DateTimeZone( wp_timezone_string() ) );
$bbb_start_time = $dt->format( 'Y-m-d\TH:i' );
}
$post_arr['meta_input']['bbb-start-time'] = $bbb_start_time;
}

if ( isset( $_POST['room_limit'] ) ) {
$post_arr['meta_input']['bbb-room-limit'] = intval( $_POST['room_limit'] );
}

// Ensure neither code is empty.
if ( ! $post_arr['meta_input']['bbb-room-moderator-code'] ) {
$post_arr['meta_input']['bbb-room-moderator-code'] = VCBBB_Admin_Helper::generate_random_code();
}

if ( ! $post_arr['meta_input']['bbb-room-viewer-code'] ) {
$post_arr['meta_input']['bbb-room-viewer-code'] = VCBBB_Admin_Helper::generate_random_code();
}

// Ensure the Moderator Access Code is not the same as the Viewer Access Code.
if ( $post_arr['meta_input']['bbb-room-moderator-code'] === $post_arr['meta_input']['bbb-room-viewer-code'] ) {
$post_arr['meta_input']['bbb-room-viewer-code'] = $post_arr['meta_input']['bbb-room-moderator-code'] . VCBBB_Admin_Helper::generate_random_code( 3 );
}

/**
* Check if user allowed to edit BBB Rooms.
*/
if ( ! Bigbluebuttonpro_Helper::is_current_user_in_allowed_roles() ) {
if ( ! current_user_can( 'edit_bbb_rooms' ) ) {
Bigbluebuttonpro_Helper::redirect_with_msg(
$module_link,
array(
'frontend_module_edit_room' => $post_arr['ID'],
'bbb-error' => __( 'You are not allowed to edit BBB Rooms, contact the administrator for this permission.', 'video-conferencing-with-bbb-pro' ),
)
);
}
}

/**
* Check if user is editing a BBB room post type and nothing else
*/
$post = get_post( $post_arr['ID'] );
if ( ! isset( $post->post_type ) || 'bbb-room' != $post->post_type ) {
Bigbluebuttonpro_Helper::redirect_with_msg(
$module_link,
array(
'frontend_module_edit_room' => $post_arr['ID'],
'bbb-error' => __( 'This is not a valid BBB Room', 'video-conferencing-with-bbb-pro' ),
)
);
}

/**
* check if user allowed to edit this post.
*/
if ( ! Bigbluebuttonpro_Helper::is_current_user_in_allowed_roles() ) {
if ( ! current_user_can( 'edit_bbb_rooms', $post_arr['ID'] ) ) {
Bigbluebuttonpro_Helper::redirect_with_msg(
$module_link,
array(
'frontend_module_edit_room' => $post_arr['ID'],
'bbb-error' => __( 'Not allowed to edit other moderators room', 'video-conferencing-with-bbb-pro' ),
)
);
}
}

/**
* Update room details.
*/
$error_or_id = wp_update_post( $post_arr, true );
if ( is_wp_error( $error_or_id ) ) {
$error = $error_or_id->get_error_message();
Bigbluebuttonpro_Helper::redirect_with_msg(
$module_link,
array(
'frontend_module_edit_room' => $post_arr['ID'],
'bbb-error' => $error,
)
);
}

/**
* Room details updated successfully.
*/
Bigbluebuttonpro_Helper::redirect_with_msg(
$module_link,
array(
//'frontend_module_edit_room' => $post_arr['ID'],
'bbb-success-edit' => 1,
)
);
}

/**
* BBB frontend Room add submit
*/
public function frontend_module_add_submit() {
$module_link = Bigbluebuttonpro_Helper::frontend_module_redirect_link();
$post_arr['post_title'] = sanitize_text_field( $_POST['title'] );
$post_arr['post_author'] = intval( get_current_user_id() );
$post_arr['post_type'] = 'bbb-room';
$post_arr['post_status'] = 'publish';
$post_arr['post_content'] = ( isset( $_POST['content'] ) ? preg_replace( '#<script(.*?)>(.*?)</script>#is', '', $_POST['content'] ) : '' );
$post_arr['meta_input']['bbb-room-moderator-code'] = sanitize_text_field( ( isset( $_POST['mod_access'] ) ? $_POST['mod_access'] : '' ) );
$post_arr['meta_input']['bbb-room-viewer-code'] = sanitize_text_field( ( isset( $_POST['viewer_access'] ) ? $_POST['viewer_access'] : '' ) );
$post_arr['meta_input']['bbb-room-recordable'] = ( isset( $_POST['recordable'] ) && $_POST['recordable'] ? 'true' : 'false' );
$post_arr['meta_input']['bbb-room-wait-for-moderator'] = ( isset( $_POST['wait_for_mod'] ) && $_POST['wait_for_mod'] ? 'true' : 'false' );
$post_arr['meta_input']['bbb-room-pre-upload-presentation'] = ( isset( $_POST['pre_upload_presentation'] ) ? sanitize_text_field( $_POST['pre_upload_presentation'] ) : false );

if ( isset( $_POST['start_time'] ) ) {
$bbb_start_time = sanitize_text_field( $_POST['start_time'] );
if ( $bbb_start_time ) {
$dt = new DateTime( $bbb_start_time, new DateTimeZone( wp_timezone_string() ) );
$bbb_start_time = $dt->format( 'Y-m-d\TH:i' );
}
$post_arr['meta_input']['bbb-start-time'] = $bbb_start_time;
}

if ( isset( $_POST['room_limit'] ) ) {
$post_arr['meta_input']['bbb-room-limit'] = intval( $_POST['room_limit'] );
}

// Ensure neither code is empty.
if ( ! $post_arr['meta_input']['bbb-room-moderator-code'] ) {
$post_arr['meta_input']['bbb-room-moderator-code'] = VCBBB_Admin_Helper::generate_random_code();
}

if ( ! $post_arr['meta_input']['bbb-room-viewer-code'] ) {
$post_arr['meta_input']['bbb-room-viewer-code'] = VCBBB_Admin_Helper::generate_random_code();
}

// Ensure the Moderator Access Code is not the same as the Viewer Access Code.
if ( $post_arr['meta_input']['bbb-room-moderator-code'] === $post_arr['meta_input']['bbb-room-viewer-code'] ) {
$post_arr['meta_input']['bbb-room-viewer-code'] = $post_arr['meta_input']['bbb-room-moderator-code'] . VCBBB_Admin_Helper::generate_random_code( 3 );
}

/**
* Check if user allowed to edit BBB Rooms.
*/
if ( ! Bigbluebuttonpro_Helper::is_current_user_in_allowed_roles() ) {
if ( ! current_user_can( 'add_bbb_rooms' ) ) {
Bigbluebuttonpro_Helper::redirect_with_msg(
$module_link,
array(
'frontend_module_add_room' => null,
'bbb-error' => __( 'You are not allowed to add BBB rooms.', 'video-conferencing-with-bbb-pro' ),
)
);
}
}

/**
* Update room details.
*/
$error_or_id = wp_insert_post( $post_arr, true );
if ( is_wp_error( $error_or_id ) ) {
$error = $error_or_id->get_error_message();
Bigbluebuttonpro_Helper::redirect_with_msg(
$module_link,
array(
'frontend_module_add_room' => null,
'bbb-error' => $error,
)
);
}

$token = update_post_meta( $error_or_id, 'bbb-room-token', 'z' . esc_attr( $error_or_id ) );

/**
* Room details updated successfully.
*/
Bigbluebuttonpro_Helper::redirect_with_msg(
$module_link,
array(
//'frontend_module_edit_room' => $error_or_id,
'bbb-success-add' => 1,
)
);
}

/**
* Handles the submission of the frontend module forms (add and edit).
*
* This function checks the posted action and verifies the associated nonce
* before calling the appropriate handler for adding or editing a frontend module.
*
* @return void
*/
public function bbb_frontend_module_submit() {
// Handle Add Module form submission
if ( isset( $_POST['action'] ) && 'frontend_module_add' == $_POST['action'] && wp_verify_nonce( $_POST['bbb-frontend-mod-add'], 'bbb-frontend-mod-add' ) ) {
$this->frontend_module_add_submit();
}

// Handle Edit Module form submission
if ( isset( $_POST['action'] ) && 'frontend_module_edit' == $_POST['action'] && wp_verify_nonce( $_POST['bbb-frontend-mod-edit'], 'bbb-frontend-mod-edit' ) ) {
$this->frontend_module_edit_submit();
}
}

/**
* BBB frontend Room management edit check
*/
public function bbb_frontend_module_edit_meeting() {
if ( ! isset( $_GET['frontend_module_edit_room'] ) || isset( $_GET['bbb-error'] ) || isset( $_GET['bbb-success'] ) ) {
return;
}

// Permission checked by frontend_module_load_check_permission. Form submission has its own nonce.
}

/**
* BBB frontend Room management add check
*/
public function bbb_frontend_module_add_meeting() {
if ( ! isset( $_GET['frontend_module_add_room'] ) ) {
return;
}

$module_link = Bigbluebuttonpro_Helper::frontend_module_redirect_link();

/**
* Check if user allowed to edit BBB Rooms.
*/
if ( ! Bigbluebuttonpro_Helper::is_current_user_in_allowed_roles() ) {
if ( ! current_user_can( 'add_bbb_rooms' ) ) {
Bigbluebuttonpro_Helper::redirect_with_msg(
$module_link,
array(
'frontend_module_add_room' => null,
'bbb-error' => __( 'You are not allowed to add BBB rooms.', 'video-conferencing-with-bbb-pro' ),
)
);
}
}
}

/**
* Display moderator login form
*
* @since 2.0.0
*/
public function display_bigbluebutton_moderator_login( $atts = array(), $shortcode_content = '' ) {
$tokens_helper_class = class_exists( 'Bigbluebutton_Tokens_Helper' ) ? 'Bigbluebutton_Tokens_Helper' : ( class_exists( 'VCBBB_Tokens_Helper' ) ? 'VCBBB_Tokens_Helper' : '' );
if ( $tokens_helper_class && method_exists( $tokens_helper_class, 'can_display_room_on_page' ) && ! call_user_func( array( $tokens_helper_class, 'can_display_room_on_page' ) ) ) {
return $shortcode_content;
}

$label = __( 'Moderator Login', 'video-conferencing-with-bbb-pro' );
$redirect = Bigbluebuttonpro_Helper::frontend_module_login_link();

// If module assets not loaded already only then load them
if ( ! wp_style_is( 'bbb-pro-frontend-mod-adminlte', 'enqueued' ) ) {
Bigbluebuttonpro_Helper::load_frontend_module( true );
}

ob_start();
include_once BBB_PRO_PUBLIC_PARTIALS . 'bigbluebuttonpro-public-mod-login.php';
$form = ob_get_contents();
ob_end_clean();

return $shortcode_content . $form;
}

/**
* Mod login form submitted
*/
public function mod_login_form_submit() {
if (
! isset( $_POST['action'] ) || 'mod_login_form' != $_POST['action']
|| ! wp_verify_nonce( $_POST['bbb-pro-mod-login-form-nonce'], 'bbb-pro-mod-login-form-nonce' )
|| ! isset( $_POST['mod_login'] ) || ! isset( $_POST['mod_pass'] )
) {
exit();
}

$mod_login = sanitize_text_field( $_POST['mod_login'] );
	$mod_pass = isset( $_POST['mod_pass'] ) ? wp_unslash( (string) $_POST['mod_pass'] ) : '';
$mod_remember = ( isset( $_POST['mod_remember'] ) ? sanitize_text_field( $_POST['mod_remember'] ) : '' );
$current_url = esc_url_raw( wp_unslash( $_POST['current_url'] ) );

		// Always redirect back to the moderator login page on failure.
		$fallback_login_url = Bigbluebuttonpro_Helper::frontend_module_login_link();
		if ( ! wp_http_validate_url( $current_url ) ) {
			$current_url = $fallback_login_url;
		}



	// WordPress's wp_signon() expects `user_login` (username).
	// The UI allows entering username or email; convert email -> username when needed.
	$user_by_email = get_user_by( 'email', $mod_login );
	if ( $user_by_email && ! empty( $user_by_email->user_login ) ) {
		$mod_login = (string) $user_by_email->user_login;
	}
/**
* Perform moderator login.
* Avoid wp_signon() here because some sites globally redirect failed sign-ins
* to `?login=failed`, which hides plugin errors and breaks this shortcode flow.
*/
$user = get_user_by( 'login', $mod_login );
if ( ! $user ) {
	$user = get_user_by( 'email', $mod_login );
}

if ( ! $user || ! wp_check_password( $mod_pass, $user->data->user_pass, $user->ID ) ) {
	wp_safe_redirect(
		esc_url_raw(
			add_query_arg(
				'bbb-error',
				esc_html__( 'Invalid username/email or password.', 'video-conferencing-with-bbb-pro' ),
				$current_url
			)
		)
	);
	exit();
}

$remember = ! empty( $mod_remember );
wp_clear_auth_cookie();
wp_set_current_user( $user->ID );
wp_set_auth_cookie( $user->ID, $remember, is_ssl() );
do_action( 'wp_login', $user->user_login, $user );

/**
* capability check.
*/
if ( ! Bigbluebuttonpro_Helper::is_current_user_in_allowed_roles( $user->ID ) ) {
if ( ! user_can( $user->ID, 'edit_bbb_rooms' ) ) {
$error = __( 'Insufficient permission to edit rooms', 'video-conferencing-with-bbb-pro' );
wp_safe_redirect( esc_url_raw( add_query_arg( 'bbb-error', $error, $current_url ) ) );
exit;
}
}

$redirect = Bigbluebuttonpro_Helper::frontend_module_redirect_link();

wp_safe_redirect( $redirect );
exit();
}

public function bbb_check_room_limit() {
if ( ! isset( $_REQUEST['bbb_room_join'] ) || ! class_exists( 'EE_Bigbluebutton_Helper' ) ) {
return;
}

global $post;
if ( isset( $post->ID ) && $post->ID ) {
if ( ! function_exists( 'wp_get_current_user' ) ) {
include ABSPATH . 'wp-includes/pluggable.php';
}
if ( function_exists( 'wp_get_current_user' ) ) {
$user = wp_get_current_user();
}

$j_url = parse_url( esc_url_raw( base64_decode( $_REQUEST['bbb_room_join'] ) ) );

if ( ! isset( $j_url['query'] ) ) {
return;
}

parse_str( $j_url['query'], $params );

$post_id = intval( $post->ID );
$username = EE_Bigbluebutton_Helper::get_meeting_username( $user );
$return_url = esc_url_raw( get_permalink( $post->ID ) );
$room_limit_post = intval( get_post_meta( $post_id, 'bbb_pro_room_limit', true ) );
$room_limit_cpt = intval( get_post_meta( $params['roomId'], 'bbb-room-limit', true ) );
$room_limit_global = intval( get_option( 'bbb_pro_max_participants' ) );

EE_Bigbluebutton_Helper::check_room_limit( $params['roomId'], $username, $return_url, $room_limit_global, $room_limit_cpt, $room_limit_post );
}
}

/**
* Recoding URL display on frontend.
*/
public function bbb_recording_url_display( $url, $type ) {
// It's a download recording request so let it be a plain link
if ( 'presentation_video' == $type ) {
return $url;
}

//Don't open in same window if fullscreen
$bbb_pro_rec_fullscreen = get_option( 'bbb_pro_rec_fullscreen' );
if ( $bbb_pro_rec_fullscreen ) {
return $url;
}

$url = Bigbluebuttonpro_Helper::upgrade_insecure_requests( $url );

$url = Bigbluebuttonpro_Helper::prevent_from_mod_security_block( $url );

return add_query_arg( 'rec_url', base64_encode( $url ), get_permalink() );
}

/**
* On meeting end message display before page starts rendering.
*/
/**
* On meeting end message display before page starts rendering.
*/
public function before_page_display() {
if ( isset( $_GET['action'] ) && 'bbb_pro_meeting_end' === $_GET['action'] ) {
$bbb_pro_meeting_end_redirect = get_option( 'bbb_pro_meeting_end_redirect', '' );
$target = '';
if ( $bbb_pro_meeting_end_redirect && filter_var( $bbb_pro_meeting_end_redirect, FILTER_VALIDATE_URL ) !== false ) {
$target = esc_url_raw( $bbb_pro_meeting_end_redirect );
} elseif ( ! empty( $_GET['page_url'] ) ) {
$target = wp_validate_redirect(
esc_url_raw( wp_unslash( $_GET['page_url'] ) ),
home_url( '/' )
);
}

$target = $this->bbb_strip_join_params_from_url( $target );
if ( $target ) {
echo '<script type="text/javascript">window.top.location.href = ' . wp_json_encode( $target ) . ';</script>';
die;
}

// Fallback UX if we cannot determine a target URL.
$meeting_thankyou_message = get_option(
'bbb_pro_thankyou_msg',
'<h4><i>' . __( 'Thank you for attending', 'video-conferencing-with-bbb-pro' ) . ' ' . esc_html( $_GET['meeting_name'] ?? '' ) . '</i></h4>'
);

echo '<div class="bigbluebuttonpro-thankyou-wrap">'
. '<div class="bigbluebuttonpro-thankyou-msg">' 
. do_shortcode( $meeting_thankyou_message )
. '</div>'
. '</div>';
die;
}
}
/**
* Render BBB room screen on join.
*/
public function bbb_on_room_join( $room_id ) {

$room_join_url = Bigbluebuttonpro_Helper::reverse_mod_security_change( $_REQUEST['bbb_room_join'] );

$response = wp_remote_get(
esc_url_raw( $room_join_url ),
array(
'timeout' => 60,
)
);

if ( is_wp_error( $response ) ) {
Bigbluebuttonpro_Helper::reload_with_js();
}

$response = wp_remote_retrieve_body( $response );
$error = Bigbluebuttonpro_Helper::is_xml( $response );

if ( $error ) {
Bigbluebuttonpro_Helper::reload_with_js();
} else {
include BBB_PRO_PUBLIC_PARTIALS . 'bigbluebuttonpro-public-display.php';
}
}

/**
 * Serve recording iframe when ?rec_url= is present but the page has no join partial (e.g. [bigbluebutton_recordings] only).
 *
 * Pro wraps playback URLs with rec_url on the current permalink; the base plugin only fires vcbbb_recording_display
 * from bigbluebutton-join-display.php, which recordings-only pages never load.
 *
 * @since 1.0.0
 */
public function bbb_serve_recording_if_rec_url() {
	if ( is_admin() ) {
		return;
	}
	if ( empty( $_GET['rec_url'] ) ) {
		return;
	}
	$rec = wp_unslash( $_GET['rec_url'] );
	if ( '' === $rec ) {
		return;
	}
	$decoded_check = base64_decode( $rec, true );
	if ( false === $decoded_check || '' === trim( (string) $decoded_check ) ) {
		return;
	}
	$recording_url = Bigbluebuttonpro_Helper::reverse_mod_security_change( $rec );
	if ( ! preg_match( '#^https?://#i', trim( $recording_url ) ) ) {
		return;
	}
	nocache_headers();
	status_header( 200 );
	header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
	echo '<!DOCTYPE html><html><head><meta charset="utf-8"/><meta name="viewport" content="width=device-width, initial-scale=1"/>';
	echo '<title>' . esc_html__( 'Recording', 'video-conferencing-with-bbb-pro' ) . '</title>';
	echo '<style>html,body{height:100%;margin:0;padding:0;}.recording-container-wrap,.bbb-iframe-wrap{height:100%;min-height:100vh;}.recording-iframe,.bbb-iframe{width:100%;height:100%;min-height:100vh;border:0;display:block;}</style>';
	echo '</head><body>';
	$this->bbb_recording_display();
	echo '</body></html>';
	exit;
}

/**
* Render BBB recording screen on recording view.
*/
public function bbb_recording_display() {

$recording_url = Bigbluebuttonpro_Helper::reverse_mod_security_change( $_REQUEST['rec_url'] );

include BBB_PRO_PUBLIC_PARTIALS . 'bigbluebuttonpro-public-recording.php';
}

/**
* Render BBB countdown if start time set.
*/
public function bbb_countdown_display( $room_id, $start_time ) {
$dt = new DateTime( $start_time, new DateTimeZone( wp_timezone_string() ) );
$dt_now = new DateTime( 'now', new DateTimeZone( wp_timezone_string() ) );

if ( $dt_now >= $dt ) {
// Meeting should start now
return;
}

$start_time = $dt->format( 'Y-m-d\TH:i:sP' );

// Countdown timer always uses WordPress site timezone for consistency
// All users will see the same countdown regardless of their browser timezone
wp_register_script( 'bbb-pro-countdownjs', BBB_PRO_PUBLIC_JS . '/countdown.js', array( 'jquery' ), $this->version, true );
wp_localize_script(
'bbb-pro-countdownjs',
'bbb_pro',
array(
'room_id' => esc_attr( $room_id ),
)
);
wp_enqueue_script( 'bbb-pro-countdownjs' );
if ( is_rtl() ) {
wp_add_inline_style( $this->plugin_name, 'body ul.bbb-pro-countdown{ direction: ltr; }' );
}

include BBB_PRO_PUBLIC_PARTIALS . 'bigbluebuttonpro-public-countdown.php';
}

/**
* Process BBB join room URL.
*/
public function bbb_join_room_url( $join_url, $return_url, $room_id = 0 ) {

// If Join full screen set
if ( isset( $_GET['bbb_join_fullscreen'] ) && 1 == sanitize_text_field( $_GET['bbb_join_fullscreen'] ) ) {
return $join_url;
}

$join_url = Bigbluebuttonpro_Helper::upgrade_insecure_requests( $join_url );

$join_url = Bigbluebuttonpro_Helper::prevent_from_mod_security_block( $join_url );

$join_url = add_query_arg(
array(
'bbb_room_join' => base64_encode( $join_url ),
'room_id' => base64_encode( $room_id ),
),
$return_url
);

return $join_url;
}

/**
* Show additional buttons on BBB room join form.
*/
public function bbb_join_form_buttons( $access_as_moderator, $args = array() ) {
$bbb_pro_join_fullscreen = get_option( 'bbb_pro_join_fullscreen', 1 );
$join_full_screen_txt = __( 'Join Fullscreen', 'video-conferencing-with-bbb-pro' );
$url = add_query_arg( $args, get_permalink() );

if ( $access_as_moderator ) {
$join_full_screen_txt = __( 'Start Fullscreen', 'video-conferencing-with-bbb-pro' );
}

// If set from plugin settings then override all
if ( get_option( 'bbb_pro_join_fullscreen_text' ) ) {
$join_full_screen_txt = get_option( 'bbb_pro_join_fullscreen_text' );
}

if ( $bbb_pro_join_fullscreen ) :
?>
<a rel="noopener" href="javascript:void(0)" onclick='joinBBBRoomFromPage("<?php echo esc_url( $url ); ?>", 1, this)'>
<button type="button" class="bbb-button bbb-btn-join button button-primary">
<?php echo esc_attr( $join_full_screen_txt ); ?>
</button>
</a>
<?php
endif;
}

/**
* Add custom modifications before joining a BBB Room.
*/
public function bbb_join_room_params( $params ) {
$bbb_pro_room_background_color = sanitize_text_field( get_option( 'bbb_pro_room_background_color', BBB_PRO_ROOM_DEFAULT_BG ) );
$bbb_pro_is_show_presentation = sanitize_text_field( get_option( 'bbb_pro_is_show_presentation', false ) );
$bbb_pro_custom_css = trim( sanitize_text_field( get_option( 'bbb_pro_custom_css', false ) ) );

//If set to true from settings, the presentation area will not be displayed for users and mods.
if ( $bbb_pro_is_show_presentation ) {
$params['userdata-bbb_hide_presentation'] = $bbb_pro_is_show_presentation;
}

// Ensure BBB logout/leave returns to a clean room permalink (no bbb_room_join params).
if ( isset( $params['roomId'] ) ) {
$pro_room_id = absint( $params['roomId'] );

$logout_url_target = Bigbluebuttonpro_Helper::build_pro_meeting_logout_url(
$pro_room_id
);

// Special case for the shortcode [bigbluebutton_all_rooms] -> Join Here:
// redirect back to the same shortcode page (not the canonical room permalink).
if ( $this->is_all_rooms_shortcode_request() ) {
	$current_page = isset( $_REQUEST['current_page'] ) ? esc_url_raw( wp_unslash( $_REQUEST['current_page'] ) ) : '';
	if ( $current_page ) {
		$meeting_name = html_entity_decode( get_the_title( $pro_room_id ), ENT_QUOTES, get_bloginfo( 'charset' ) );
		$logout_param = array(
			'action'       => 'bbb_pro_meeting_end',
			'meeting_name' => sanitize_text_field( $meeting_name ),
			'page_url'     => $current_page,
		);
		$logout_url_target = esc_url_raw( add_query_arg( $logout_param, home_url( '/' ) ) );
	}
}

$params['logoutURL'] = $logout_url_target;

// Also set explicit end-redirect URLs for join flows.
$params['meta_endCallbackUrl'] = urlencode( esc_url_raw( $params['logoutURL'] ) );
$params['meetingEndedURL'] = urlencode( esc_url_raw( $params['logoutURL'] ) );
}

$arr_append = array(

//If set to false, the client will display the webcam sharing button (in effect disabling/enabling webcams)
//'userdata-bbb_enable_video' => false,

//If set to true, attendees will be not be able to join with a microphone as an option (does not apply to moderators)
//'userdata-bbb_force_listen_only' => true,

//the presentation area will be minimized when a user joins a meeting
//'userdata-bbb_auto_swap_layout' => true,

//the participants panel (and the chat panel) will not be displayed until opened
'userdata-bbb_show_participants_on_login' => false,

//the current user’s audio will be able to be muted/unmuted from the “parent” web page
//'userdata-bbb_outside_toggle_self_voice' => true,

//the recording functionality in the meeting will be able to be started/stopped from the “parent” web page
// 'userdata-bbb_outside_toggle_recording' => true,

//the user will not see a preview of their webcam before sharing it
//'userdata-bbb_skip_video_preview' => true,

//the client will start the process of sharing webcam (if any) automatically upon loading the client
'userdata-bbb_auto_share_webcam' => true,

//the user will not see the “echo test” prompt when sharing audio
'userdata-bbb_skip_check_audio' => true,

//the client will start the process of joining the audio bridge automatically upon loading the client
'userdata-bbb_auto_join_audio' => true,

//the client will not display the ask for feedback screen on logout
'userdata-bbb_ask_for_feedback_on_logout' => false,

// If set to true, new events related to the presentation will be pushed to viewers
'userdata-bbb_force_restore_presentation_on_new_events' => true,

// If set to true, the client will display the branding area in the upper left hand corner
'userdata-bbb_display_branding_area' => true,
);

// Check if running on local development environment
$site_host = wp_parse_url( site_url(), PHP_URL_HOST );
$is_local = in_array( $site_host, array( 'localhost', '127.0.0.1', '::1' ) ) || 
strpos( $site_host, '.local' ) !== false || 
strpos( $site_host, 'local.' ) !== false;

$shared_custom_style = ':root{--loader-bg:#000;}.overlay--1aTlbi{background-color:' . esc_attr( $bbb_pro_room_background_color ) . ' !important;} body{background-color:' . esc_attr( $bbb_pro_room_background_color ) . ' !important;} #layout, #Navbar, #ActionsBar{background-color:' . esc_attr( $bbb_pro_room_background_color ) . ' !important;} .branding--Z1T4eH0 > img {max-height: 7rem;} .branding--Z1T4eH0{padding: 0;} ' . esc_attr( $bbb_pro_custom_css );

// Always pass inline custom style so room UI color persists even if style URL fails to load.
$arr_append['userdata-bbb_custom_style'] = $shared_custom_style;

// On production sites, also pass external CSS file for larger style payloads.
if ( ! $is_local ) {
$arr_append['userdata-bbb_custom_style_url'] = BBB_PRO_PUBLIC_CSS . 'bbb-inner-window.css';
}

$params = array_merge( $params, $arr_append );

// Set room join params from settings
$bbb_pro_customize_join = get_option( 'bbb_pro_customize_join' );
if ( $bbb_pro_customize_join ) {
$join_params = explode( ';', $bbb_pro_customize_join );
if ( is_array( $join_params ) ) {
foreach ( $join_params as $join_param ) {
if ( $join_param ) {
$join_param = explode( '=', $join_param );
if ( is_array( $join_param ) && isset( $join_param[0] ) && isset( $join_param[1] ) ) {
$params[ trim( $join_param[0] ) ] = trim( $join_param[1] );
}
}
}
}
}

// Provide a filter to change join params
$params = apply_filters( 'virtual_classroom_pro_join_params', $params );

return $params;
}

/**
* Register the stylesheets for the public-facing side of the site.
*
* @since 1.0.0
*/
public function enqueue_styles() {
/**
* This function is provided for demonstration purposes only.
*
* An instance of this class should be passed to the run() function
* defined in Bigbluebuttonpro_Loader as all of the hooks are defined
* in that particular class.
*
* The Bigbluebuttonpro_Loader will then create the relationship
* between the defined hooks and the functions defined in this
* class.
*/

wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/bigbluebuttonpro-public.css', array(), $this->version, 'all' );
$bbb_pro_room_background_color = sanitize_text_field( get_option( 'bbb_pro_room_background_color', BBB_PRO_ROOM_DEFAULT_BG ) );

$custom_css = '
.bbb-iframe {
background-color: ' . esc_attr( $bbb_pro_room_background_color ) . ';
}';
wp_add_inline_style( $this->plugin_name, $custom_css );
}

/**
* Register the JavaScript for the public-facing side of the site.
*
* @since 1.0.0
*/
public function enqueue_scripts() {
/**
* This function is provided for demonstration purposes only.
*
* An instance of this class should be passed to the run() function
* defined in Bigbluebuttonpro_Loader as all of the hooks are defined
* in that particular class.
*
* The Bigbluebuttonpro_Loader will then create the relationship
* between the defined hooks and the functions defined in this
* class.
*/

wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/bigbluebuttonpro-public.js', array( 'jquery', 'wp-i18n' ), $this->version, true );
		wp_localize_script(
			$this->plugin_name,
			'bbb_pro_recording_ui',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'edit'     => __( 'Edit', 'video-conferencing-with-bbb-pro' ),
			)
		);

if ( isset( $_GET['view-recording'] ) && 1 == $_GET['view-recording'] ) {
wp_add_inline_script(
$this->plugin_name,
'window.addEventListener("load", function() {
const bbb_recording_block = document.getElementsByClassName("bbb-recording-display-block");
if ( typeof bbb_recording_block[0] != "undefined" && bbb_recording_block[0].length !== 0) {
bbb_recording_block[0].scrollIntoView({ behavior: "smooth", block: "end" });
} 
});'
);
}
}

/**
 * After the BBB iframe loads, remove the join-wrapper query params from the browser URL.
 *
 * BigBlueButton often leaves the top window on the wrapped URL (?bbb_room_join=...). The
 * meeting-end redirect runs inside the iframe, so the parent address bar never updates.
 * Replacing the state keeps the room selector (e.g. bbb-room=...) while restoring Join buttons.
 *
 * @since 2.0.0
 */
public function bbb_cleanup_join_query_after_iframe_load() {
if ( is_admin() ) {
return;
}
if ( ! isset( $_GET['bbb_room_join'] ) || ! isset( $_GET['room_id'] ) ) {
return;
}
if ( isset( $_GET['action'] ) && 'bbb_pro_meeting_end' === $_GET['action'] ) {
return;
}

$clean_url = remove_query_arg( array( 'bbb_room_join', 'room_id' ) );

?>
<script type="text/javascript">
(function() {
var cleanUrl = <?php echo wp_json_encode( $clean_url ); ?>;
function bbbProReplaceJoinUrl() {
if ( ! window.history || ! window.history.replaceState ) {
return;
}
try {
window.history.replaceState( null, '', cleanUrl );
} catch ( e ) {}
}
function bbbProHandleIframeLoad( el ) {
if ( ! el ) {
return;
}
// Keep the parent URL clean while meeting is active.
bbbProReplaceJoinUrl();

// When user clicks OK on BBB end screen, iframe usually lands on our internal
// meeting-end URL. Redirect the top window immediately so refresh is not required.
try {
var href = ( el.contentWindow && el.contentWindow.location ) ? el.contentWindow.location.href : '';
if ( href && ( href.indexOf( 'action=bbb_pro_meeting_end' ) !== -1 || href.indexOf( 'bbb_room_join=' ) !== -1 ) ) {
window.top.location.href = cleanUrl;
}
} catch ( e ) {
// Cross-origin iframe while BBB is open; ignore.
}
}
function bbbProBindIframe( el ) {
if ( ! el ) {
return;
}
el.addEventListener( 'load', function() {
bbbProHandleIframeLoad( el );
} );
}
var iframe = document.querySelector( '.bbb-iframe-wrap iframe, iframe.bbb-iframe' );
if ( iframe ) {
bbbProBindIframe( iframe );
} else if ( document.readyState === 'loading' ) {
document.addEventListener( 'DOMContentLoaded', function() {
bbbProBindIframe( document.querySelector( '.bbb-iframe-wrap iframe, iframe.bbb-iframe' ) );
} );
} else {
bbbProBindIframe( document.querySelector( '.bbb-iframe-wrap iframe, iframe.bbb-iframe' ) );
}
// Footer can run after iframe has already loaded once.
setTimeout( bbbProReplaceJoinUrl, 800 );
})();
</script>
<?php
}

/**
* BBB meeting end redirect URL
*
* @since 2.0.0
*/
public function bbb_meeting_end_redirect() {
if ( ! isset( $_GET['action'] ) || 'bbb_pro_meeting_end' !== $_GET['action'] ) {
return;
}

$target = '';
$bbb_pro_meeting_end_redirect = get_option( 'bbb_pro_meeting_end_redirect', '' );
if ( $bbb_pro_meeting_end_redirect && filter_var( $bbb_pro_meeting_end_redirect, FILTER_VALIDATE_URL ) !== false ) {
$target = esc_url_raw( $bbb_pro_meeting_end_redirect );
} elseif ( ! empty( $_GET['page_url'] ) ) {
$target = wp_validate_redirect(
esc_url_raw( wp_unslash( $_GET['page_url'] ) ),
home_url( '/' )
);
}

$target = $this->bbb_strip_join_params_from_url( $target );
if ( $target ) {
	$target = esc_url_raw( $target );
	// Force top-window navigation so meeting-end callbacks loaded in iframes
	// return users to the shortcode page instead of rendering inside the frame.
	echo '<!doctype html><html><head><meta charset="utf-8">'
		. '<meta http-equiv="refresh" content="0;url=' . esc_url( $target ) . '">'
		. '</head><body>'
		. '<script>(function(){try{window.top.location.href=' . wp_json_encode( $target ) . ';}catch(e){} window.location.href=' . wp_json_encode( $target ) . ';})();</script>'
		. '<noscript><a href="' . esc_url( $target ) . '">' . esc_html__( 'Continue', 'video-conferencing-with-bbb-pro' ) . '</a></noscript>'
		. '</body></html>';
	exit;
}
}
/**
* Logout user on frontend mofule logout action
*
* @since 2.0.0
*/
public function bbb_logout_user() {
if ( isset( $_GET['frontend_module_logout'] ) && wp_verify_nonce( $_GET['frontend_module_logout'], 'frontend_module_logout' ) ) {
wp_logout();
}
}

/**
* Alter the user capability for BBB permissions
*
* @since 2.0.0
*/
public function bbb_user_has_this_cap( $user_can, $type ) {
if ( is_user_logged_in() ) {
return $user_can;
}

// bbb_pro_nonloggedin_user_access_code settings to remove access code for non logged-in users
if ( 1 == get_option( 'bbb_pro_nonloggedin_user_access_code' ) && 'join_as_viewer_bbb_room' == $type ) {
return true;
}

if ( 1 == get_option( 'bbb_pro_nonloggedin_user_access_code' ) && 'join_with_access_code_bbb_room' == $type ) {
return false;
}

return $user_can;
}

/**
* Detect join requests coming from [bigbluebutton_all_rooms] pages.
*
* @return bool
*/
private function is_all_rooms_shortcode_request() {
$action = isset( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';
if ( 'join_room' !== $action ) {
return false;
}

$current_page = isset( $_REQUEST['current_page'] ) ? esc_url_raw( wp_unslash( $_REQUEST['current_page'] ) ) : '';
if ( '' === $current_page ) {
return false;
}

$post_id = url_to_postid( $current_page );
if ( ! $post_id ) {
$parsed = wp_parse_url( $current_page );
if ( ! empty( $parsed['query'] ) ) {
$query = array();
parse_str( (string) $parsed['query'], $query );
if ( isset( $query['page_id'] ) ) {
$post_id = absint( $query['page_id'] );
}
}
}

if ( ! $post_id ) {
return false;
}

$post = get_post( $post_id );
if ( ! $post || empty( $post->post_content ) ) {
return false;
}

return false !== strpos( (string) $post->post_content, '[bigbluebutton_all_rooms' );
}

/**
* Blockify theme may call DOMElement::getAttribute() on a missing root node when core/post-terms
* markup is empty or not a div/ul wrapper. This runs at priority 5 before Blockify (10).
*
* @param string $html Block HTML from core.
* @param array $block Parsed block.
* @return string
*/
public function bbb_blockify_post_terms_workaround( $html, $block ) {
if ( ! is_string( $html ) ) {
return '<div class="wp-block-post-terms"></div>';
}
$html = trim( $html );
if ( '' === $html ) {
return '<div class="wp-block-post-terms"></div>';
}
// Blockify expects a div or ul as the first element; wrap other fragments.
if ( ! preg_match( '/^<\s*(div|ul)\b/i', $html ) ) {
return '<div class="wp-block-post-terms">' . $html . '</div>';
}
return $html;
}

/**
* Adds custom CSS for the inner window and saves it to a CSS file.
*
* This function checks if the custom CSS has already been added. If not, it generates
* the necessary CSS based on the options stored in the database, writes the CSS to a file,
* and marks the CSS as added to prevent duplication.
*
* @return void
*/
public function add_inner_window_css() {
$bbb_pro_custom_css = trim( sanitize_textarea_field( get_option( 'bbb_pro_custom_css', '' ) ) );

// Retrieve and sanitize options from the database
$bbb_pro_room_background_color = sanitize_text_field( get_option( 'bbb_pro_room_background_color', BBB_PRO_ROOM_DEFAULT_BG ) );

// Check if the CSS has already been added to avoid duplication
if ( get_option( 'bbb_pro_background_changed_check' ) == $bbb_pro_room_background_color
&& get_option( 'bbb_pro_inner_window_css_added_4_6_0' ) == $bbb_pro_custom_css ) {
return;
}

// Remove the old option checker no longer needed
delete_option( 'bbb_pro_inner_window_css_added' );

// Construct the custom CSS
$custom_css = ':root{--loader-bg:#000;} 
body, .overlay--1aTlbi, #layout, #Navbar, #ActionsBar{background-color:' . esc_attr( $bbb_pro_room_background_color ) . ' !important;} 
.branding--Z1T4eH0 > img {max-height: 7rem;} 
.branding--Z1T4eH0{padding: 0;}
';

// Append any additional custom CSS if provided
if ( $bbb_pro_custom_css ) {
$custom_css .= esc_html( $bbb_pro_custom_css );
}

// Define the path to the CSS file
$css_file_path = BBB_PRO_PUBLIC_CSS_PATH . 'bbb-inner-window.css';
$css_dir_path = BBB_PRO_PUBLIC_CSS_PATH;

// Check if file exists and is writable, or if directory is writable (to create the file)
$can_write = false;
if ( file_exists( $css_file_path ) ) {
$can_write = is_writable( $css_file_path );
} else {
// File doesn't exist, check if directory is writable so we can create it
$can_write = is_writable( $css_dir_path );
}

if ( $can_write ) {
// Write the custom CSS to the file (creates file if it doesn't exist)
if ( file_put_contents( $css_file_path, sanitize_text_field( $custom_css ) ) === false ) {
// Handle the error (e.g., log it) if the file write fails
error_log( 'Failed to write custom CSS to ' . $css_file_path );
} else {
// Update the option to mark the CSS as added
update_option( 'bbb_pro_inner_window_css_added_4_6_0', $bbb_pro_custom_css, false );
update_option( 'bbb_pro_background_changed_check', $bbb_pro_room_background_color, false );
}
} else {
// Handle the error (e.g., log it) if the file write fails
error_log( 'File missing or does not have permission to write ' . $css_file_path . ' (Directory writable: ' . ( is_writable( $css_dir_path ) ? 'yes' : 'no' ) . ')' );
}
}
}

