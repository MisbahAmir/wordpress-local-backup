<?php

/**
 * Register all helpers
 *
 * @link       elearningevolve.com
 * @since      1.0.0
 *
 * @package    Bigbluebuttonpro
 * @subpackage Bigbluebuttonpro/includes
 */
class Bigbluebuttonpro_Helper {

	/**
	 * Check if the current user has any of the allowed roles.
	 *
	 * @param array $allowed_roles Array of allowed user role slugs.
	 * @return bool True if user has any allowed role, false otherwise.
	 */
	public static function is_current_user_in_allowed_roles( $user_id = 0 ) {
		$allowed_roles = apply_filters(
			'bbb_moderator_user_roles',
			array( 'administrator', 'bbb-moderator', 'ld-instructor', 'wdm_instructor', 'group_leader' )
		);

		if ( $user_id ) {
			$current_user = get_userdata( $user_id );
		} else {
			$current_user = wp_get_current_user();
		}

		if ( empty( $current_user->roles ) || empty( $allowed_roles ) ) {
			return false;
		}

		return (bool) array_intersect( $allowed_roles, (array) $current_user->roles );
	}

	/**
	 * Reload page with JS
	 */
	public static function reload_with_js() {
		global $wp;
		$url = home_url( $wp->request );

		wp_register_script( 'dummy-handle-header', '' );
		wp_enqueue_script( 'dummy-handle-header' );

		wp_add_inline_script(
			'dummy-handle-header',
			"
			(function() {
				window.location = '" . esc_url_raw( $url ) . "';
			})();
			"
		);
	}
	/**
	 * WordPress URL BigBlueButton should open after meeting end/leave (includes bbb_pro_meeting_end + page_url).
	 *
	 * @param int    $room_id      bbb-room post ID.
	 * @param string $meeting_name Meeting title for thank-you text (optional).
	 * @return string
	 */
	public static function build_pro_meeting_logout_url( $room_id, $meeting_name = '' ) {
		$room_id = absint( $room_id );
		if ( ! $room_id ) {
			return '';
		}
		if ( '' === $meeting_name ) {
			$meeting_name = html_entity_decode( get_the_title( $room_id ), ENT_QUOTES, get_bloginfo( 'charset' ) );
		}
		$bbb_pro_meeting_end_redirect = sanitize_url( get_option( 'bbb_pro_meeting_end_redirect', '' ) );

		$logout_param = array(
			'action'       => 'bbb_pro_meeting_end',
			'meeting_name' => sanitize_text_field( $meeting_name ),
		);

		// Always use the canonical room permalink. Some join flows keep join params like `bbb_room_join` in
		// the URL; if those survive into logoutURL, the room page auto-renders an ended BBB iframe and hides
		// the Join/Join Fullscreen buttons.
		$logout_param['page_url'] = esc_url_raw( get_permalink( $room_id ) );

		if ( $bbb_pro_meeting_end_redirect && filter_var( $bbb_pro_meeting_end_redirect, FILTER_VALIDATE_URL ) !== false ) {
			$logout_param['page_url'] = esc_url_raw( $bbb_pro_meeting_end_redirect );
		}

		return esc_url_raw( add_query_arg( $logout_param, home_url( '/' ) ) );
	}

	/**
	 * Check if a string is XML
	 */
	public static function is_xml( $value ) {
		try {
			$prev = libxml_use_internal_errors( true );

			$doc    = simplexml_load_string( $value );
			$errors = libxml_get_errors();

			libxml_clear_errors();
			libxml_use_internal_errors( $prev );

			return false !== $doc && empty( $errors );
		} catch ( Exception $e ) {

		}
	}

	public static function get_response( $url, $method = 'get', $arr_params = null ) {

		$result = self::check_presentation_uploaded( $url, $arr_params );

		return $result;
	}

	public static function is_envato_upload() {
		return false;
	}

	public static function check_presentation_uploaded( $url, $arr_params = null ) {
		$bbb_pro_pre_upload_presentation = get_option( 'bbb_pro_pre_upload_presentation', '' );
		$room_presentation = ( is_array( $arr_params ) && isset( $arr_params['presentation'] ) ) ? $arr_params['presentation'] : '';

		if ( ! $room_presentation && $bbb_pro_pre_upload_presentation ) {
			$set_presentation = $bbb_pro_pre_upload_presentation;
		} elseif ( ! $bbb_pro_pre_upload_presentation && $room_presentation ) {
			$set_presentation = $room_presentation;
		} elseif ( $room_presentation && $bbb_pro_pre_upload_presentation ) {
			$set_presentation = $room_presentation;
		}

		if ( ! isset( $set_presentation ) ) {
			return false;
		}

		$payload = self::get_presentation_as_xml( $set_presentation );
		$headers = array(
			'Content-type'   => 'application/xml',
			'Content-length' => mb_strlen( $payload ),
		);

		$result = wp_remote_post(
			esc_url_raw( $url ),
			array(
				'method'  => 'POST',
				'headers' => $headers,
				'body'    => $payload,
				'timeout' => 90,
			)
		);

		return $result;
	}

	public static function get_presentation_as_xml( $url ) {
		$xml    = new SimpleXMLElement( '<?xml version="1.0" encoding="UTF-8"?><modules/>' );
		$module = $xml->addChild( 'module' );
		$module->addAttribute( 'name', 'presentation' );
		$presentation = $module->addChild( 'document' );
		$presentation->addAttribute( 'url', esc_url_raw( $url ) );

		// Testing Dev
		// $presentation = $module->addChild( 'document' );
		// $presentation->addAttribute( 'url', esc_url_raw( 'https://elearningevolve.com/wp-content/uploads/2022/04/sample-pdf.pdf' ) );
		// Testing Dev

		return $xml->asXML();
	}

	public static function load_frontend_module( $via_shortcode = false ) {
		$current_url  = get_permalink();
		$current_path = trim( parse_url( $current_url, PHP_URL_PATH ), '/' );

		// load module only on module page or via shortcode
		if ( $current_path != 'bbb-rooms-manage' && ! $via_shortcode ) {
			return;
		}
		
		// Change logout URL to module login page when frontend module loaded
		add_filter(
			'logout_url',
			function ( $logout_url, $redirect ) {
				return esc_url_raw( wp_nonce_url( Bigbluebuttonpro_Helper::frontend_module_login_link(), 'frontend_module_logout', 'frontend_module_logout' ) );
			},
			10,
			2
		);

		wp_register_style( 'bbb-pro-frontend-mod-googlefont', 'https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback', array(), BBB_PRO_VERSION );
		wp_register_style( 'bbb-pro-frontend-mod-fontawesome', BBB_PRO_PUBLIC_CSS . 'fontawesome.css', array(), BBB_PRO_VERSION );
		wp_register_style( 'bbb-pro-frontend-mod-bootstrap', BBB_PRO_PUBLIC . 'frontend_module/css/bootstrap-prefix.css', array(), BBB_PRO_VERSION );
		wp_register_style( 'bbb-pro-frontend-mod-datatables', BBB_PRO_PUBLIC . 'frontend_module/css/dataTables.bootstrap4.min.css', array(), BBB_PRO_VERSION );
		wp_register_style( 'bbb-pro-frontend-mod-responsive', BBB_PRO_PUBLIC . 'frontend_module/css/responsive.bootstrap4.min.css', array(), BBB_PRO_VERSION );
		wp_register_style( 'bbb-pro-frontend-mod-buttons', BBB_PRO_PUBLIC . 'frontend_module/css/buttons.bootstrap4.min.css', array(), BBB_PRO_VERSION );
		wp_register_style( 'bbb-pro-frontend-mod-adminlte', 'https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css', array(), BBB_PRO_VERSION );
		wp_register_style( 'bbb-pro-frontend-mod-summernote', BBB_PRO_PUBLIC . 'frontend_module/css/summernote-bs4.min.css', array(), BBB_PRO_VERSION );

		wp_enqueue_style( 'bbb-pro-frontend-mod-googlefont' );
		wp_enqueue_style( 'bbb-pro-frontend-mod-fontawesome' );
		wp_enqueue_style( 'bbb-pro-frontend-mod-bootstrap' );
		wp_enqueue_style( 'bbb-pro-frontend-mod-datatables' );
		wp_enqueue_style( 'bbb-pro-frontend-mod-responsive' );
		wp_enqueue_style( 'bbb-pro-frontend-mod-buttons' );
		wp_enqueue_style( 'bbb-pro-frontend-mod-adminlte' );
		wp_enqueue_style( 'bbb-pro-frontend-mod-summernote' );

		wp_register_script( 'bbb-pro-frontend-mod-adminlte', 'https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js', array( 'jquery' ), BBB_PRO_VERSION, true );
		wp_register_script( 'bbb-pro-frontend-mod-bootstrap', BBB_PRO_PUBLIC . 'frontend_module/js/bootstrap.bundle.js', array( 'jquery' ), BBB_PRO_VERSION, true );
		wp_register_script( 'bbb-pro-frontend-mod-dataTables', BBB_PRO_PUBLIC . 'frontend_module/js/jquery.dataTables.min.js', array( 'jquery' ), BBB_PRO_VERSION, true );
		wp_register_script( 'bbb-pro-frontend-mod-dataTables-bootstrap4', BBB_PRO_PUBLIC . 'frontend_module/js/dataTables.bootstrap4.min.js', array( 'jquery' ), BBB_PRO_VERSION, true );
		wp_register_script( 'bbb-pro-frontend-mod-dataTables-responsive', BBB_PRO_PUBLIC . 'frontend_module/js/dataTables.responsive.min.js', array( 'jquery' ), BBB_PRO_VERSION, true );
		wp_register_script( 'bbb-pro-frontend-mod-dataTables-buttons', BBB_PRO_PUBLIC . 'frontend_module/js/dataTables.buttons.min.js', array( 'jquery' ), BBB_PRO_VERSION, true );
		wp_register_script( 'bbb-pro-frontend-mod-responsive-bootstrap4', BBB_PRO_PUBLIC . 'frontend_module/js/responsive.bootstrap4.min.js', array( 'jquery' ), BBB_PRO_VERSION, true );
		wp_register_script( 'bbb-pro-frontend-mod-buttons-bootstrap4', BBB_PRO_PUBLIC . 'frontend_module/js/buttons.bootstrap4.min.js', array( 'jquery' ), BBB_PRO_VERSION, true );
		wp_register_script( 'bbb-pro-frontend-mod-summernote', BBB_PRO_PUBLIC . 'frontend_module/js/summernote-bs4.min.js', array( 'jquery' ), BBB_PRO_VERSION, true );

		wp_enqueue_script( 'bbb-pro-frontend-mod-bootstrap' );
		wp_enqueue_script( 'bbb-pro-frontend-mod-dataTables' );
		wp_enqueue_script( 'bbb-pro-frontend-mod-dataTables-bootstrap4' );
		wp_enqueue_script( 'bbb-pro-frontend-mod-dataTables-responsive' );
		wp_enqueue_script( 'bbb-pro-frontend-mod-responsive-bootstrap4' );
		wp_enqueue_script( 'bbb-pro-frontend-mod-dataTables-buttons' );
		wp_enqueue_script( 'bbb-pro-frontend-mod-buttons-bootstrap4' );
		wp_enqueue_script( 'bbb-pro-frontend-mod-adminlte' );
		wp_enqueue_script( 'bbb-pro-frontend-mod-summernote' );

		wp_enqueue_script(
			'bigbluebuttonpro',
			BBB_PRO_PUBLIC_JS . 'bigbluebuttonpro-public.js',
			array( 'jquery', 'wp-i18n' ),
			BBB_PRO_VERSION,
			true
		);
		wp_add_inline_script(
			'bbb-pro-frontend-mod-summernote',
			'jQuery(".bbb-room-table").each(function () {
				if (!jQuery.fn.dataTable.isDataTable(this)) {
					jQuery(this).DataTable({
						"paging": true,
						"lengthChange": false,
						"searching": true,
						"ordering": true,
						"columnDefs": [{
							"orderable": false,
							"targets": "no-sort"
						}],
						"info": true,
						"autoWidth": false,
						"responsive": true,
						"order": []
					});
				}
			});
			
			jQuery("#summernote").summernote({
				height: 200
			});'
		);
	}

	public static function frontend_module_redirect_link() {
		$page_id = sanitize_text_field( get_option( 'bbb_pro_frontend_module_id' ) );

		if ( empty( $page_id ) || ! get_post( $page_id ) ) {
			global $post;
			if ( isset( $post->ID ) && 'bbb-room' !== get_post_type( $post->ID ) ) {
				return esc_url_raw( get_permalink( $post->ID ) );
			}
			return esc_url_raw( home_url( '/' ) );
		}

		return esc_url_raw( get_permalink( $page_id ) );
	}

	public static function frontend_module_login_link() {
		$page_id = sanitize_text_field( get_option( 'bbb_pro_moderator_login_id' ) );

		return esc_url_raw( get_permalink( $page_id ) );
	}

	public static function redirect_with_msg( $url, $args = array() ) {
		if ( wp_http_validate_url( $url ) ) {
			$error = esc_html__( 'Not allowed to edit other moderators room', 'video-conferencing-with-bbb-pro' );
			wp_safe_redirect(
				esc_url_raw(
					add_query_arg(
						$args,
						$url
					)
				)
			);
		}
		exit;
	}

	public static function upgrade_insecure_requests( $target_url = '' ) {
		$url = parse_url( get_site_url() );

		// if site is not https then no need to update the request
		if ( $url['scheme'] != 'https' ) {
			return $target_url;
		}

		$url = parse_url( $target_url );

		// if request not https then no upgrade the request
		if ( isset( $url['scheme'] ) && $url['scheme'] != 'https' ) {
			return str_replace( 'http://', 'https://', $target_url );
		}

		return $target_url;
	}

	/**
	 * ":" is not allowed in mod security as a GET parameter and is blocked
	 */
	public static function prevent_from_mod_security_block( $target_url = '' ) {
		return str_replace(
			array( 'https://', 'http://' ),
			array( 'https//', 'http//' ),
			$target_url
		);
	}

	/**
	 * ":" reapply change to URL for normal usage
	 */
	public static function reverse_mod_security_change( $target_url = '' ) {
		return str_replace(
			array( 'https//', 'http//' ),
			array( 'https://', 'http://' ),
			trim( base64_decode( $target_url ) )
		);
		
	}
}
