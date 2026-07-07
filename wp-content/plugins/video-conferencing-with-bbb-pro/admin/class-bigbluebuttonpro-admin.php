<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       elearningevolve.com
 * @since      1.0.0
 *
 * @package    Bigbluebuttonpro
 * @subpackage Bigbluebuttonpro/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Bigbluebuttonpro
 * @subpackage Bigbluebuttonpro/admin
 * @author     eLearning evolve <info@elearningevolve.com>
 */
class Bigbluebuttonpro_Admin {




	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of this plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register shortcodes
	 */
	public function register_shortcodes() {
		add_shortcode( 'bigbluebutton_all_rooms', array( $this, 'display_bigbluebutton_all_rooms_shortcode' ) );
	}

	/**
	 * Add Moderator Role
	 */
	public function add_moderator_role() {
		if ( get_role( 'bbb-moderator' ) === null ) {
			add_role(
				'bbb-moderator',
				__( 'BBB Moderator' ),
				array(
					'create_recordable_bbb_room' => true,
					'delete_bbb_rooms'           => true,
					'delete_published_bbb_rooms' => true,
					'edit_bbb_rooms'             => true,
					'edit_published_bbb_rooms'   => true,
					'join_as_moderator_bbb_room' => true,
					'manage_bbb_room_recordings' => true,
					'publish_bbb_rooms'          => true,
					'add_bbb_rooms'              => true,
				)
			);
		}
	}

	/**
	 * Handle all rooms shortcode attributes.
	 *
	 * @since   3.0.0
	 *
	 * @param   Array  $atts       Parameters in the shortcode.
	 * @param   String $content    Content of the shortcode.
	 *
	 * @return  String $content    Content of the shortcode with rooms and recordings.
	 */
	public function display_bigbluebutton_all_rooms_shortcode( $atts = array(), $content = '' ) {
		global $pagenow, $post;
		$post_id = ( isset( $post->ID ) ? $post->ID : 0 );
		$author  = (int) get_the_author_meta( 'ID' );

		$tokens_helper_class = class_exists( 'Bigbluebutton_Tokens_Helper' ) ? 'Bigbluebutton_Tokens_Helper' : ( class_exists( 'VCBBB_Tokens_Helper' ) ? 'VCBBB_Tokens_Helper' : '' );
		if ( ( $tokens_helper_class && method_exists( $tokens_helper_class, 'can_display_room_on_page' ) && ! call_user_func( array( $tokens_helper_class, 'can_display_room_on_page' ) ) ) || ! defined( 'VIDEO_CONF_WITH_BBB_PUBLIC_PATH' ) ) {
			return $content;
		}

		if ( ! class_exists( 'Bigbluebutton_Display_Helper' ) && ! class_exists( 'VCBBB_Display_Helper' ) ) {
			$display_helper_candidates = array(
				WP_PLUGIN_DIR . '/video-conferencing-with-bbb/public/helpers/class-bigbluebutton-display-helper.php',
				WP_PLUGIN_DIR . '/video-conferencing-with-bbb/public/class-bigbluebutton-display-helper.php',
				WP_PLUGIN_DIR . '/video-conferencing-with-bbb/includes/class-bigbluebutton-display-helper.php',
				WP_PLUGIN_DIR . '/video-conferencing-with-bbb-Error/public/helpers/class-bigbluebutton-display-helper.php',
				WP_PLUGIN_DIR . '/video-conferencing-with-bbb-Error/public/class-bigbluebutton-display-helper.php',
				WP_PLUGIN_DIR . '/video-conferencing-with-bbb-Error/includes/class-bigbluebutton-display-helper.php',
			);

			foreach ( $display_helper_candidates as $display_helper_file ) {
				if ( file_exists( $display_helper_file ) ) {
					require_once $display_helper_file;
				}
			}
		}

		if ( ! class_exists( 'BigBlueButton_Permissions_Helper' ) && ! class_exists( 'VCBBB_Permissions_Helper' ) ) {
			$permissions_helper_candidates = array(
				WP_PLUGIN_DIR . '/video-conferencing-with-bbb/public/helpers/class-bigbluebutton-permissions-helper.php',
				WP_PLUGIN_DIR . '/video-conferencing-with-bbb/public/class-bigbluebutton-permissions-helper.php',
				WP_PLUGIN_DIR . '/video-conferencing-with-bbb/includes/class-bigbluebutton-permissions-helper.php',
				WP_PLUGIN_DIR . '/video-conferencing-with-bbb-Error/public/helpers/class-bigbluebutton-permissions-helper.php',
				WP_PLUGIN_DIR . '/video-conferencing-with-bbb-Error/public/class-bigbluebutton-permissions-helper.php',
				WP_PLUGIN_DIR . '/video-conferencing-with-bbb-Error/includes/class-bigbluebutton-permissions-helper.php',
			);

			foreach ( $permissions_helper_candidates as $permissions_helper_file ) {
				if ( file_exists( $permissions_helper_file ) ) {
					require_once $permissions_helper_file;
				}
			}
		}

		// Parent room API validates this specific nonce action on join_room requests.
		$meta_nonce = wp_create_nonce( 'vcbbb_join_room_meta_nonce' );

		$permissions_helper_class = class_exists( 'BigBlueButton_Permissions_Helper' ) ? 'BigBlueButton_Permissions_Helper' : ( class_exists( 'VCBBB_Permissions_Helper' ) ? 'VCBBB_Permissions_Helper' : '' );
		if ( $permissions_helper_class && method_exists( $permissions_helper_class, 'user_has_bbb_cap' ) ) {
			$access_using_code   = call_user_func( array( $permissions_helper_class, 'user_has_bbb_cap' ), 'join_with_access_code_bbb_room' );
			$access_as_moderator = call_user_func( array( $permissions_helper_class, 'user_has_bbb_cap' ), 'join_as_moderator_bbb_room' );
			$access_as_viewer    = call_user_func( array( $permissions_helper_class, 'user_has_bbb_cap' ), 'join_as_viewer_bbb_room' );
		} else {
			$access_using_code   = false;
			$access_as_moderator = is_user_logged_in() && current_user_can( 'edit_posts' );
			$access_as_viewer    = true;
		}
		$cpt_rooms           = get_posts(
			array(
				'post_type'   => 'bbb-room',
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby'     => 'menu_order',
			)
		);

		$display_helper_class = class_exists( 'Bigbluebutton_Display_Helper' ) ? 'Bigbluebutton_Display_Helper' : ( class_exists( 'VCBBB_Display_Helper' ) ? 'VCBBB_Display_Helper' : '' );
		if ( ! $display_helper_class ) {
			return $this->render_all_rooms_shortcode_fallback( $content, $cpt_rooms );
		}

		$display_helper = new $display_helper_class( plugin_dir_path( VIDEO_CONF_WITH_BBB_PUBLIC_PATH ) );
		if ( ! $cpt_rooms ) {
			return $content .= '<p>' . esc_html__( 'There are no rooms available at the moment.', 'video-conferencing-with-bbb-pro' ) . '</p>';
		}

		foreach ( $cpt_rooms as $room ) {
			$rooms[] = (object) array(
				'room_id'   => $room->ID,
				'room_name' => $room->post_title,
			);

			if ( isset( $_REQUEST['bbb_room_join'] ) && $room->ID == base64_decode( $_REQUEST['room_id'] ) ) {
				$join_room_request = $_REQUEST['bbb_room_join'];
			}
		}

		if ( count( $rooms ) > 0 ) {
			if ( ! $access_as_moderator ) {
				$access_as_moderator = ( get_current_user_id() == get_post( $rooms[0]->room_id )->post_author );
			}
			$selected_room = $rooms[0]->room_id;
			if ( isset( $_REQUEST['room_id'] ) ) {
				$selected_room = $_REQUEST['room_id'];
			}

			// If on join BBB window page and room already selected
			if ( isset( $join_room_request ) ) {
				$room_args = esc_url_raw( base64_decode( $join_room_request ) );
				parse_str( $room_args, $room_arg );
				if ( isset( $room_arg['roomId'] ) ) {
					$selected_room = intval( $room_arg['roomId'] );
				}
			}

			$join_form = $display_helper->get_join_form_as_string( $selected_room, $meta_nonce, $access_as_moderator, $access_as_viewer, $access_using_code );
			if ( count( $rooms ) > 1 ) {
				$join_form = $this->bbb_render_room_dropdown_wrapper( $rooms, $selected_room, $join_form );
			}
			$content .= $join_form;
		} else {
			$content .= '<p>' . esc_html__( 'There are no rooms available at the moment.', 'video-conferencing-with-bbb-pro' ) . '</p>';
		}

		return $content;
	}

	/**
	 * Fallback renderer for [bigbluebutton_all_rooms] when base display helper class is unavailable.
	 *
	 * @param string $content Existing shortcode content.
	 * @param array  $cpt_rooms Room posts fetched in main shortcode method.
	 * @return string
	 */

	/**
	 * Render room dropdown + join form without stripping required input fields.
	 *
	 * @param array  $rooms         Available rooms.
	 * @param int    $selected_room Currently selected room id.
	 * @param string $html_form     Join form html.
	 * @return string
	 */
	private function bbb_render_room_dropdown_wrapper( $rooms, $selected_room, $html_form ) {
		if ( empty( $rooms ) || ! is_array( $rooms ) ) {
			return (string) $html_form;
		}

		$dropdown  = '<div class="bbb-join-form-block bbb-room-selection-block">';
		$dropdown .= '<label id="bbb-room-selection" class="bbb-join-room-label">' . esc_html__( 'Select Room', 'video-conferencing-with-bbb-pro' ) . '</label>';
		$dropdown .= '<select aria-labelledby="bbb-room-selection" class="bbb-room-selection bbb-join-room-input">';

		foreach ( $rooms as $room ) {
			$room_id   = isset( $room->room_id ) ? absint( $room->room_id ) : 0;
			$room_name = isset( $room->room_name ) ? (string) $room->room_name : '';
			$dropdown .= '<option id="' . esc_attr( $room_id ) . '" value="' . esc_attr( $room_id ) . '" ' . selected( $selected_room, $room_id, false ) . '>' . esc_html( $room_name ) . '</option>';
		}

		$dropdown .= '</select>';
		$dropdown .= (string) $html_form;
		$dropdown .= '</div>';

		return $dropdown;
	}

	private function render_all_rooms_shortcode_fallback( $content, $cpt_rooms ) {
		if ( empty( $cpt_rooms ) || ! is_array( $cpt_rooms ) ) {
			return $content . '<p>' . esc_html__( 'There are no rooms available at the moment.', 'video-conferencing-with-bbb-pro' ) . '</p>';
		}

		$rooms         = array();
		$selected_room = 0;

		foreach ( $cpt_rooms as $room ) {
			$rooms[] = (object) array(
				'room_id'   => (int) $room->ID,
				'room_name' => (string) $room->post_title,
			);
		}

		if ( empty( $rooms ) ) {
			return $content . '<p>' . esc_html__( 'There are no rooms available at the moment.', 'video-conferencing-with-bbb-pro' ) . '</p>';
		}

		$selected_room = (int) $rooms[0]->room_id;
		if ( isset( $_REQUEST['room_id'] ) ) {
			$selected_room = absint( wp_unslash( $_REQUEST['room_id'] ) );
		}

		$room_ids = wp_list_pluck( $rooms, 'room_id' );
		if ( ! in_array( $selected_room, $room_ids, true ) ) {
			$selected_room = (int) $rooms[0]->room_id;
		}

		$content .= '<div class="bbb-pro-room-selector-fallback">';
		$content .= '<form class="bbb-pro-room-selector-form" method="get">';
		$content .= '<label for="bbb-pro-room-id">' . esc_html__( 'Select Room', 'video-conferencing-with-bbb-pro' ) . '</label> ';
		$content .= '<select id="bbb-pro-room-id" name="room_id" onchange="this.form.submit()">';

		foreach ( $rooms as $room_item ) {
			$content .= '<option value="' . esc_attr( $room_item->room_id ) . '" ' . selected( $selected_room, $room_item->room_id, false ) . '>' . esc_html( $room_item->room_name ) . '</option>';
		}

		$content .= '</select>';

		if ( isset( $_GET['pagename'] ) ) {
			$content .= '<input type="hidden" name="pagename" value="' . esc_attr( sanitize_text_field( wp_unslash( $_GET['pagename'] ) ) ) . '">';
		}
		if ( isset( $_GET['page_id'] ) ) {
			$content .= '<input type="hidden" name="page_id" value="' . esc_attr( absint( $_GET['page_id'] ) ) . '">';
		}
		$content .= '</form>';
		$content .= '</div>';

		if ( shortcode_exists( 'bigbluebutton' ) ) {
			$token = get_post_meta( $selected_room, 'bbb-room-token', true );
			if ( empty( $token ) ) {
				$token = 'z' . $selected_room;
			}

			$content .= do_shortcode( '[bigbluebutton token="' . sanitize_text_field( $token ) . '"]' );
			return $content;
		}

		$content .= '<p>' . esc_html__( 'Room view helper is unavailable. Please activate the base BBB plugin.', 'video-conferencing-with-bbb-pro' ) . '</p>';
		return $content;
	}

	/**
	 * On save room meta
	 */
	public function bbb_room_save_meta( $post_id ) {
		if (
			isset( $_POST['bbb-start-time'] ) && $_POST['bbb-room-start-time-nonce']
			&& wp_verify_nonce( $_POST['bbb-room-start-time-nonce'], 'bbb-room-start-time-nonce' )
		) {

			$bbb_start_time = sanitize_text_field( $_POST['bbb-start-time'] );
			if ( $bbb_start_time ) {
				$dt             = new DateTime( $bbb_start_time, new DateTimeZone( wp_timezone_string() ) );
				$bbb_start_time = $dt->format( 'Y-m-d\TH:i' );
			}
			update_post_meta( $post_id, 'bbb-start-time', $bbb_start_time );
		}

		if (
			isset( $_POST['bbb-pre-upload-presentation'] ) && $_POST['bbb-pre-upload-presentation-nonce']
			&& wp_verify_nonce( $_POST['bbb-pre-upload-presentation-nonce'], 'bbb-pre-upload-presentation-nonce' )
		) {

			$presentation = sanitize_text_field( $_POST['bbb-pre-upload-presentation'] );
			update_post_meta( $post_id, 'bbb-room-pre-upload-presentation', $presentation );
		}

		if (
			isset( $_POST['bbb-room-limit'] ) && $_POST['bbb-room-limit-nonce']
			&& wp_verify_nonce( $_POST['bbb-room-limit-nonce'], 'bbb-room-limit-nonce' )
		) {

			$room_limit = sanitize_text_field( $_POST['bbb-room-limit'] );
			update_post_meta( $post_id, 'bbb-room-limit', $room_limit );
		}
	}

	/**
	 * Adds new meta boxes in room type.
	 */
	public function bbb_room_register_meta_box() {
		add_meta_box( 'bbb-start-time', __( 'Start Time', 'video-conferencing-with-bbb-pro' ), array( $this, 'display_start_time_metabox' ), 'bbb-room' );
		add_meta_box( 'bbb-room-pre-upload-presentation', __( 'Pre-upload presentation (overrides Settings -> Room Config presentation link)', 'video-conferencing-with-bbb-pro' ), array( $this, 'display_pre_upload_presentation' ), 'bbb-room' );

		if ( current_user_can( 'can_limit_user_in_bbb_rooms' ) ) {
			add_meta_box( 'bbb-room-limit', __( 'Room Limit (overrides Settings -> Room Config Room limit)', 'video-conferencing-with-bbb-pro' ), array( $this, 'display_room_limit' ), 'bbb-room' );
			add_meta_box( 'bbb-room-limit-shortcode', __( 'Shortcode with Room Limit', 'video-conferencing-with-bbb-pro' ), array( $this, 'display_room_limit_shortcode' ), 'bbb-room', 'side', 'high' );
		}
	}

	/**
	 * Display Room Date/Time metabox.
	 *
	 * @since   3.0.0
	 *
	 * @param   Object $object     The object that has the room ID.
	 */
	public function display_start_time_metabox( $object ) {
		$date_time_label = __( 'Start Time', 'video-conferencing-with-bbb-pro' );
		$date_time_name  = 'bbb-start-time';
		$date_time       = '';
		$existing_value  = get_post_meta( $object->ID, 'bbb-start-time', true );

		wp_nonce_field( 'bbb-room-start-time-nonce', 'bbb-room-start-time-nonce' );

		include_once BBB_PRO_ADMIN_PARTIALS . 'bigbluebuttonpro-admin-metabox.php';
	}

	/**
	 * Display Pre-upload presentation metabox.
	 *
	 * @since   3.0.0
	 *
	 * @param   Object $object     The object that has the room ID.
	 */
	public function display_pre_upload_presentation( $object ) {
		$entry_pre_upload_presentation_label = __( 'Presentation PDF link', 'video-conferencing-with-bbb-pro' );
		$default_msg                         = __( 'Place an uploaded PDF file link e.g.:', 'video-conferencing-with-bbb-pro' );
		$default_url                         = __( 'https://pdfobject.com/pdf/sample.pdf', 'video-conferencing-with-bbb-pro' );
		$entry_pre_upload_presentation_name  = 'bbb-pre-upload-presentation';
		$existing_value                      = get_post_meta( $object->ID, 'bbb-room-pre-upload-presentation', true );

		wp_nonce_field( 'bbb-pre-upload-presentation-nonce', 'bbb-pre-upload-presentation-nonce' );

		include_once 'partials/bigbluebutton-pre-upload-presentation-metabox-display.php';
	}

	/**
	 * Display Room Limit metabox.
	 *
	 * @since   3.0.0
	 *
	 * @param   Object $object     The object that has the room ID.
	 */
	public function display_room_limit( $object ) {
		$label          = __( 'Room Limit', 'video-conferencing-with-bbb-pro' );
		$default_msg    = __( 'Set a max participant room limit for this particular room e.g: 10', 'video-conferencing-with-bbb-pro' );
		$name           = 'bbb-room-limit';
		$existing_value = get_post_meta( $object->ID, 'bbb-room-limit', true );

		wp_nonce_field( 'bbb-room-limit-nonce', 'bbb-room-limit-nonce' );

		include_once 'partials/bigbluebutton-room-limit-metabox-display.php';
	}

	/**
	 * Display Room Limit Shortcode metabox.
	 *
	 * @since   3.0.0
	 *
	 * @param   Object $object     The object that has the room ID.
	 */
	public function display_room_limit_shortcode( $object ) {
		$default_msg   = __( 'BBB Room shortcode with a set room limit. The limit set in the shortcode takes precedence over global & room level limit.', 'video-conferencing-with-bbb-pro' );
		$default_msg_2 = __( 'Replace the sample room_limit=50 with your preferred limit value or leave empty to apply the room level limit.', 'video-conferencing-with-bbb-pro' );

		if ( metadata_exists( 'post', $object->ID, 'bbb-room-token' ) ) {
			$token = get_post_meta( $object->ID, 'bbb-room-token', true );
		} else {
			$token = 'z' . $object->ID;
		}

		include_once 'partials/bigbluebutton-room-limit-shortcode-display.php';
	}

	/**
	 * Change default BBB server notice to partner server.
	 */
	public function bbb_room_default_server_notice() {

		?>
		<h4>
			<strong class="bbb-hosting-notice">Endpoint URL & Secret:</strong> <strong>Important Note: </strong>The default credentials provided with the plugin should not be used on your production site for live classes. Please <a href="https://biggerbluebutton.com/plans" target="_blank" rel="noopener">register your own account</a> with this third-party hosting provider below to host classes and recordings on your BBB hosting account.
			<p><strong class="bbb-hosting-notice">Important:</strong> Review the <a rel="noopener" href="https://elearningevolve.com/blog/hosting-virtual-classroom-for-wordpress" target="_blank">hosting guide</a> before joining the virtual classroom</p>
		</h4>

		<?php
		// return wp_kses(
		// __( 'Pro Default server settings 1. Pro Default server settings 2.', 'video-conferencing-with-bbb-pro' ),
		// array(
		// 'a'      => array(
		// 'href'   => array(),
		// 'title'  => array(),
		// 'target' => array(),
		// 'rel'    => array(),
		// ),
		// 'strong' => array(
		// 'class' => array(),
		// ),
		// 'h4'     => array(
		// 'class' => array(),
		// ),
		// 'p'      => array(
		// 'class' => array(),
		// ),
		// )
		// );
	}

	/**
	 * Change default BBB server to partner server.
	 */
	public function bbb_room_server_settings_display( $settings ) {
		$settings = is_array( $settings ) ? $settings : array();

		$bbb_url  = isset( $settings['bbb_url'] ) ? trim( (string) $settings['bbb_url'] ) : '';
		$bbb_salt = isset( $settings['bbb_salt'] ) ? trim( (string) $settings['bbb_salt'] ) : '';

		if ( '' === $bbb_url ) {
			$bbb_url = trim( (string) get_option( 'bigbluebutton_url', '' ) );
		}
		if ( '' === $bbb_url && isset( $settings['vcbbb_url'] ) ) {
			$bbb_url = trim( (string) $settings['vcbbb_url'] );
		}
		if ( '' === $bbb_url ) {
			$bbb_url = BBB_PRO_DEFAULT_ENDPOINT;
		}

		if ( '' === $bbb_salt ) {
			$bbb_salt = trim( (string) get_option( 'bigbluebutton_salt', '' ) );
		}
		if ( '' === $bbb_salt && isset( $settings['vcbbb_salt'] ) ) {
			$bbb_salt = trim( (string) $settings['vcbbb_salt'] );
		}
		if ( '' === $bbb_salt ) {
			$bbb_salt = BBB_PRO_DEFAULT_SALT;
		}

		$bbb_url = trailingslashit( $bbb_url );

		$settings['bbb_url']          = $bbb_url;
		$settings['bbb_salt']         = $bbb_salt;
		$settings['vcbbb_url']        = isset( $settings['vcbbb_url'] ) && trim( (string) $settings['vcbbb_url'] ) !== '' ? trim( (string) $settings['vcbbb_url'] ) : $bbb_url;
		$settings['vcbbb_salt']       = isset( $settings['vcbbb_salt'] ) && trim( (string) $settings['vcbbb_salt'] ) !== '' ? trim( (string) $settings['vcbbb_salt'] ) : $bbb_salt;
		$settings['bbb_default_url']  = BBB_PRO_DEFAULT_ENDPOINT;
		$settings['bbb_default_salt'] = BBB_PRO_DEFAULT_SALT;

		if ( BBB_PRO_DEFAULT_ENDPOINT === $settings['bbb_url'] && ! defined( 'BBB_PRO_DEFAULT_ENDPOINT_IS_SET' ) ) {
			define( 'BBB_PRO_DEFAULT_ENDPOINT_IS_SET', 1 );
		}

		return $settings;
	}


	/**
	 * Show Pro tab nav in settings.
	 */
	public function bbb_settings_tab_nav( $tab ) {
		?>
		<a href="?page=bbb-room-server-settings&tab=ui" class="nav-tab 
			<?php
			if ( 'ui' === $tab ) :
				?>
				nav-tab-active
			<?php endif; ?>">
			<?php esc_html_e( 'Room UI', 'video-conferencing-with-bbb-pro' ); ?>
		</a>
		<a href="?page=bbb-room-server-settings&tab=config" class="nav-tab 
			<?php
			if ( 'config' === $tab ) :
				?>
				nav-tab-active
			<?php endif; ?>">
			<?php esc_html_e( 'Room Config', 'video-conferencing-with-bbb-pro' ); ?>
		</a>
		<!-- <a href="?page=bbb-room-server-settings&tab=nextcloud" class="nav-tab 
			<?php
			if ( 'nextcloud' === $tab ) :
				?>
				nav-tab-active
			<?php endif; ?>">
			<?php esc_html_e( 'Nextcloud', 'video-conferencing-with-bbb-pro' ); ?>
		</a> -->
		<?php
	}

	/**
	 * Show Pro tab content in settings.
	 */
	public function bbb_settings_tab_content() {
		// Get the active tab from the $_GET param
		$default_tab                          = null;
		$tab                                  = isset( $_GET['tab'] ) ? $_GET['tab'] : $default_tab;
		$bbb_pro_join_fullscreen              = get_option( 'bbb_pro_join_fullscreen', 1 );
		$bbb_pro_rec_fullscreen               = get_option( 'bbb_pro_rec_fullscreen', 0 );
		$bbb_pro_join_web_iframe              = get_option( 'bbb_pro_join_web_iframe', 1 );
		$bbb_pro_join_here_text               = get_option( 'bbb_pro_join_here_text', __( 'Join Here', 'video-conferencing-with-bbb-pro' ) );
		$bbb_pro_join_fullscreen_text         = get_option( 'bbb_pro_join_fullscreen_text', __( 'Join Fullscreen', 'video-conferencing-with-bbb-pro' ) );
		$bbb_pro_logo                         = get_option( 'bbb_pro_logo' );
		$bbb_pro_welcome_msg                  = get_option( 'bbb_pro_welcome_msg', __( 'Welcome to <b>%%CONFNAME%%</b>!', 'video-conferencing-with-bbb-pro' ) );
		$bbb_pro_thankyou_msg                 = get_option( 'bbb_pro_thankyou_msg', __( 'Thank you for attending this meeting!', 'video-conferencing-with-bbb-pro' ) );
		$bbb_pro_max_participants             = get_option( 'bbb_pro_max_participants', '' );
		$bbb_pro_pre_upload_presentation      = get_option( 'bbb_pro_pre_upload_presentation', '' );
		$bbb_pro_meeting_end_redirect         = get_option( 'bbb_pro_meeting_end_redirect', '' );
		$bbb_pro_room_background_color        = get_option( 'bbb_pro_room_background_color', BBB_PRO_ROOM_DEFAULT_BG );
		$bbb_pro_custom_css                   = get_option( 'bbb_pro_custom_css' );
		$bbb_pro_is_show_presentation         = get_option( 'bbb_pro_is_show_presentation', false );
		$bbb_pro_nonloggedin_user_access_code = get_option( 'bbb_pro_nonloggedin_user_access_code', 0 );
		$bbb_pro_customize_join               = get_option( 'bbb_pro_customize_join', '' );
		$bbb_pro_customize_create             = get_option( 'bbb_pro_customize_create', '' );

		include_once BBB_PRO_ADMIN_PARTIALS . 'bigbluebuttonpro-admin-settings.php';
	}

	/**
	 * Show Pro tab content in settings -> setup.
	 */
	public function bbb_setup_tab_content() {
		$tab              = 'setup';
		$license          = get_option( 'bbb_pro_license_key_' . BBB_PRO_ITEM_ID );
		$status           = get_option( 'bbb_pro_license' );
		$expires_at       = get_option( 'bbb_pro_license_expire' );
		$eu6y5Tg26PTrYCkh = get_transient( 'bbb_pro_license_eu6y5Tg26PTrYCkh' );

		if ( $expires_at ) {
			if ( time() > strtotime( $expires_at ) ) {
				update_option( 'bbb_pro_license', 'expired', false );
			}
		}

		include_once BBB_PRO_ADMIN_PARTIALS . 'bigbluebuttonpro-admin-settings.php';
	}

	/**
	 * Show Pro tab content in settings.
	 */
	public function bbb_settings_form_save() {
		if ( isset( $_GET['tab'] ) && 'ui' === $_GET['tab'] ) {
			$bbb_pro_join_fullscreen       = filter_input( INPUT_POST, 'bbb_pro_join_fullscreen' );
			$bbb_pro_rec_fullscreen        = filter_input( INPUT_POST, 'bbb_pro_rec_fullscreen' );
			$bbb_pro_join_here_text        = filter_input( INPUT_POST, 'bbb_pro_join_here_text' );
			$bbb_pro_join_fullscreen_text  = filter_input( INPUT_POST, 'bbb_pro_join_fullscreen_text' );
			$bbb_pro_join_web_iframe       = filter_input( INPUT_POST, 'bbb_pro_join_web_iframe' );
			$bbb_pro_welcome_msg           = filter_input( INPUT_POST, 'bbb_pro_welcome_msg' );
			$bbb_pro_thankyou_msg          = filter_input( INPUT_POST, 'bbb_pro_thankyou_msg' );
			$bbb_pro_room_background_color = filter_input( INPUT_POST, 'bbb_pro_room_background_color' );
			$bbb_pro_custom_css            = filter_input( INPUT_POST, 'bbb_pro_custom_css' );
			$bbb_pro_is_show_presentation  = filter_input( INPUT_POST, 'bbb_pro_is_show_presentation' );

			update_option( 'bbb_pro_join_fullscreen', $bbb_pro_join_fullscreen, false );
			update_option( 'bbb_pro_rec_fullscreen', $bbb_pro_rec_fullscreen, false );
			update_option( 'bbb_pro_join_here_text', $bbb_pro_join_here_text, false );
			update_option( 'bbb_pro_join_fullscreen_text', $bbb_pro_join_fullscreen_text, false );
			update_option( 'bbb_pro_join_web_iframe', $bbb_pro_join_web_iframe, false );
			update_option( 'bbb_pro_welcome_msg', $bbb_pro_welcome_msg, false );
			update_option( 'bbb_pro_thankyou_msg', $bbb_pro_thankyou_msg, false );
			update_option( 'bbb_pro_room_background_color', $bbb_pro_room_background_color, false );
			update_option( 'bbb_pro_custom_css', $bbb_pro_custom_css, false );
			update_option( 'bbb_pro_is_show_presentation', $bbb_pro_is_show_presentation, false );

			if ( isset( $_FILES['bbb_pro_logo'] ) && $_FILES['bbb_pro_logo']['name'] ) {
				$bbb_pro_logo = $_FILES['bbb_pro_logo'];
				if ( ! function_exists( 'wp_handle_upload' ) ) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
				}

				$bbb_pro_logo = wp_handle_upload( $bbb_pro_logo, array( 'test_form' => false ) );

				if ( $bbb_pro_logo && ! isset( $bbb_pro_logo['error'] ) ) {
					update_option( 'bbb_pro_logo', esc_url_raw( $bbb_pro_logo['url'] ), false );
				} else {
					echo $bbb_pro_logo['error'];
				}
			}
		}
		if ( isset( $_GET['tab'] ) && 'config' === $_GET['tab'] ) {
			$bbb_pro_max_participants             = filter_input( INPUT_POST, 'bbb_pro_max_participants' );
			$bbb_pro_pre_upload_presentation      = filter_input( INPUT_POST, 'bbb_pro_pre_upload_presentation' );
			$bbb_pro_meeting_end_redirect         = filter_input( INPUT_POST, 'bbb_pro_meeting_end_redirect' );
			$bbb_pro_nonloggedin_user_access_code = filter_input( INPUT_POST, 'bbb_pro_nonloggedin_user_access_code' );
			$bbb_pro_customize_join               = isset( $_POST['bbb_pro_customize_join'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bbb_pro_customize_join'] ) ) : null;
			$bbb_pro_customize_create             = isset( $_POST['bbb_pro_customize_create'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bbb_pro_customize_create'] ) ) : null;

			// Break each param into a new line
				// Only update customize options when fields were in the form (avoid overwriting saved values).
				if ( null !== $bbb_pro_customize_join ) {
					$bbb_pro_customize_join   = str_replace( 'userdata-userdata-', 'userdata-', str_replace( ';', ";\n", preg_replace( '/\\s+/', '', $bbb_pro_customize_join ) ) );
					update_option( 'bbb_pro_customize_join', $bbb_pro_customize_join, false );
				}
				if ( null !== $bbb_pro_customize_create ) {
					$bbb_pro_customize_create = str_replace( ';', ";\n", preg_replace( '/\\s+/', '', $bbb_pro_customize_create ) );
					update_option( 'bbb_pro_customize_create', $bbb_pro_customize_create, false );
				}
			update_option( 'bbb_pro_max_participants', $bbb_pro_max_participants, false );
			update_option( 'bbb_pro_pre_upload_presentation', $bbb_pro_pre_upload_presentation, false );
			update_option( 'bbb_pro_meeting_end_redirect', $bbb_pro_meeting_end_redirect, false );
			update_option( 'bbb_pro_nonloggedin_user_access_code', $bbb_pro_nonloggedin_user_access_code, false );
		}
	}

	/**
	 * Add custom modifications before creating a BBB Room.
	 */
	public function bbb_create_room_params( $params ) {
		global $post;
		$bbb_pro_meeting_end_redirect = sanitize_url( get_option( 'bbb_pro_meeting_end_redirect' ) );

		// if ($bbb_pro_next_cloud_url) {
		// $params['uploadExternalUrl']         = esc_url_raw($bbb_pro_next_cloud_url);
		// $params['uploadExternalDescription'] = __('Navigate to NextCloud and select the file you would like to see in the BigBlueButton session.', 'video-conferencing-with-bbb-pro');
		// }
		// $params['lockSettingsLockOnJoinConfigurable'] = true;
		// $params['lockSettingsDisableCam'] = true;
		// $params['autoStartRecording']         = false;

		// Enable support to open room in iFrame window by default
		$params['allowRequestsWithoutSession'] = 'true';

		// Ensure meeting end always redirects to a clean room page.
		// If a custom redirect URL is set, use it; otherwise fallback to our internal
		// `bbb_pro_meeting_end` endpoint, which then strips any leftover `bbb_room_join` params
		// before redirecting to the canonical room permalink.
		$bbb_pro_meeting_end_target = (
			$bbb_pro_meeting_end_redirect && filter_var( $bbb_pro_meeting_end_redirect, FILTER_VALIDATE_URL ) !== false
		) ? $bbb_pro_meeting_end_redirect : Bigbluebuttonpro_Helper::build_pro_meeting_logout_url(
			absint( $params['rid'] ),
			isset( $params['name'] ) ? $params['name'] : ''
		);

		$params['meta_endCallbackUrl'] = urlencode( esc_url_raw( $bbb_pro_meeting_end_target ) );
		$params['meetingEndedURL']     = urlencode( esc_url_raw( $bbb_pro_meeting_end_target ) );

		// Set Logout URL to redirect to the meeting page after meeting end/leave (BBB 3.x also reads logoutURL on join).
		$params['logoutURL'] = Bigbluebuttonpro_Helper::build_pro_meeting_logout_url(
			absint( $params['rid'] ),
			isset( $params['name'] ) ? $params['name'] : ''
		);

		// set logo by user or default elearning
		// Use plugin icon on local development to avoid CORS errors with loopback addresses
		$logo_url = esc_url_raw( get_option( 'bbb_pro_logo', 'https://elearningevolve.com/wp-content/uploads/2019/06/logo.png' ) );
		$site_host = wp_parse_url( site_url(), PHP_URL_HOST );
		
		// Check if site is running on localhost/local domain
		$is_local = in_array( $site_host, array( 'localhost', '127.0.0.1', '::1' ) ) || 
		            strpos( $site_host, '.local' ) !== false || 
		            strpos( $site_host, 'local.' ) !== false;
		
		// Use plugin's icon as dummy logo on local development to avoid CORS issues
		if ( $is_local ) {
			$params['logo'] = plugin_dir_url( dirname( __FILE__ ) ) . 'public/icon-128x128.png';
		} else {
			$params['logo'] = $logo_url;
		}

		// Set default BBB Room color
		$params['bannerColor'] = sanitize_text_field( get_option( 'bbb_pro_room_background_color', BBB_PRO_ROOM_DEFAULT_BG ) );

		// Set custom welcome message if set by user
		$params['welcome'] = sanitize_text_field(
			get_option(
				'bbb_pro_welcome_msg',
				__( 'Welcome to %%CONFNAME%%!', 'video-conferencing-with-bbb-pro' )
			)
		);

		// set max participants
		$room_limit_global = get_option( 'bbb_pro_max_participants' );
		$room_limit_cpt    = intval( get_post_meta( $params['rid'], 'bbb-room-limit', true ) );
		$room_limit_post   = 0;

		if ( isset( $_POST['post_id'] ) && $params['rid'] !== $_POST['post_id'] ) {
			$room_limit_post = get_post_meta( $_POST['post_id'], 'bbb_pro_room_limit', true );
		} elseif ( isset( $post->ID ) && $params['rid'] !== $post->ID ) {
			$room_limit_post = get_post_meta( $post->ID, 'bbb_pro_room_limit', true );
		}

		if ( $room_limit_global || $room_limit_post || $room_limit_cpt ) {
			// If cpt limit set then ignore global limit
			if ( $room_limit_cpt ) {
				$room_limit_global = $room_limit_cpt;
			}

			// If post limit set then ignore cpt limit
			if ( $room_limit_post ) {
				$room_limit_global = $room_limit_post;
			}
		}

		if ( $room_limit_global ) {
			$params['maxParticipants'] = intval( $room_limit_global ) + 1; // Keep atleast one partc space incase of disconnection issues
		}

		// pre upload presentation
		$params['presentation'] = get_post_meta( $params['rid'], 'bbb-room-pre-upload-presentation', true );

		// Do not update meeting ID which is causing older recordings to be lost
		if ( ! $params['meetingID'] ) {
			$meeting_id          = sha1( home_url() . VCBBB_Admin_Helper::generate_random_code( 12 ) );
			$params['meetingID'] = rawurlencode( $meeting_id );
			update_post_meta( $params['rid'], 'bbb-room-meeting-id', $meeting_id );
		}

		// Set room create params from settings
		$bbb_pro_customize_create = get_option( 'bbb_pro_customize_create' );
		if ( $bbb_pro_customize_create ) {
			$create_params = explode( ';', $bbb_pro_customize_create );
			if ( is_array( $create_params ) ) {
				foreach ( $create_params as $create_param ) {
					if ( $create_param ) {
						$create_param = explode( '=', $create_param );
						if ( is_array( $create_param ) && isset( $create_param[0] ) && isset( $create_param[1] ) ) {
							$params[ trim( $create_param[0] ) ] = trim( $create_param[1] );
						}
					}
				}
			}
		}

		return $params;
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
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

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/bigbluebuttonpro-admin.css', array(), $this->version, 'all' );
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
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
		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/bigbluebuttonpro-admin.js', array( 'jquery', 'wp-i18n' ), $this->version, false );
	}

	public function bbb_pro_activate_license() {
		if ( isset( $_POST['bbb_pro_license_activate'] ) ) {
			if ( ! check_admin_referer( 'bbb_pro_license_nonce', 'bbb_pro_license_nonce' ) ) {
				return;
			}
			$NNk66RxkVMu7qzR32bNnaGwnpz = false;
			$license                    = sanitize_text_field( trim( $_POST['bbb_pro_license_key'] ) );

			if ( is_multisite() && is_main_site() ) {
				$NNk66RxkVMu7qzR32bNnaGwnpz = true;
			}

			$api_params = array(
				'edd_action'   => 'activate_license',
				'license'      => $license,
				'item_id'      => BBB_PRO_ITEM_ID,
				'url'          => home_url(),
				'is_multisite' => $NNk66RxkVMu7qzR32bNnaGwnpz,
			);

			$response = wp_remote_get(
				add_query_arg( $api_params, BBB_PRO_STORE_URL ),
				array(
					'timeout' => 60,
				)
			);

			if ( is_wp_error( $response ) ) {
				return false;
			}

			$y3ZheMh2StEwYYWG = json_decode( wp_remote_retrieve_body( $response ) );

			if ( ! isset( $y3ZheMh2StEwYYWG->license ) || $y3ZheMh2StEwYYWG->license != 'valid' ) {
				if ( isset( $y3ZheMh2StEwYYWG->error ) ) {
					$error = 'Error validating license key <strong> ' . $license . '</strong>, it is ' . $y3ZheMh2StEwYYWG->error . '.';
				} else {
					$error = 'Error validating license key <strong> ' . $license . '</strong>, it is either invalid or already used the maximum number of times.';
				}
				set_transient( 'bbb_pro_license_eu6y5Tg26PTrYCkh', $error );
			} else {
				delete_transient( 'bbb_pro_license_eu6y5Tg26PTrYCkh' );
				update_option( 'bbb_pro_license', $y3ZheMh2StEwYYWG->license, false );
				update_option( 'bbb_pro_license_key_' . BBB_PRO_ITEM_ID, $license, false );

				if ( $y3ZheMh2StEwYYWG->expires ) {
					update_option( 'bbb_pro_license_expire', $y3ZheMh2StEwYYWG->expires, false );
				}
			}
		}
	}

	public function bbb_pro_deactivate_license() {
		// listen for our activate button to be clicked
		if ( isset( $_POST['bbb_pro_license_deactivate'] ) ) {

			if ( ! check_admin_referer( 'bbb_pro_license_nonce', 'bbb_pro_license_nonce' ) ) {
				return;
			}

			$license = sanitize_text_field( trim( get_option( 'bbb_pro_license_key_' . BBB_PRO_ITEM_ID ) ) );

			$api_params = array(
				'edd_action' => 'deactivate_license',
				'license'    => $license,
				'item_id'    => BBB_PRO_ITEM_ID,
			);

			$response = wp_remote_get(
				add_query_arg( $api_params, BBB_PRO_STORE_URL ),
				array(
					'timeout' => 60,
				)
			);

			if ( is_wp_error( $response ) ) {
				return false;
			}

			delete_option( 'bbb_pro_license' );
			delete_transient( 'bbb_pro_license_eu6y5Tg26PTrYCkh' );
		}
	}

	public function bbb_pro_main_cron_sync_data_execute() {
		if ( Bigbluebuttonpro_Helper::is_envato_upload() ) {
			return;
		}

		if ( ! defined( 'DOING_CRON' ) || 'valid' != get_option( 'bbb_pro_license' ) ) {
			return;
		}

		delete_transient( 'bbb_pro_license_eu6y5Tg26PTrYCkh' );
		delete_option( 'bbb_pro_license_expire' );
		$NNk66RxkVMu7qzR32bNnaGwnpz = false;
		$license                    = sanitize_text_field( get_option( 'bbb_pro_license_key_' . BBB_PRO_ITEM_ID ) );

		if ( get_transient( 'bbb_pro_license_eu6y5Tg26PTrYCkh' ) || get_option( 'bbb_pro_license_expire' ) || ! $license ) {
			return;
		}

		if ( is_multisite() && is_main_site() ) {
			$NNk66RxkVMu7qzR32bNnaGwnpz = true;
		}

		$api_params = array(
			'edd_action'   => 'check_license',
			'license'      => $license,
			'item_id'      => BBB_PRO_ITEM_ID,
			'url'          => home_url(),
			'is_multisite' => $NNk66RxkVMu7qzR32bNnaGwnpz,
		);

		$response = wp_remote_get(
			add_query_arg( $api_params, BBB_PRO_STORE_URL ),
			array(
				'timeout' => 60,
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$y3ZheMh2StEwYYWG = json_decode( wp_remote_retrieve_body( $response ) );

		if ( ! isset( $y3ZheMh2StEwYYWG->license ) || $y3ZheMh2StEwYYWG->license != 'valid' ) {
			if ( isset( $y3ZheMh2StEwYYWG->error ) ) {
				$error = 'Error validating license key <strong> ' . $license . '</strong>, it is ' . $y3ZheMh2StEwYYWG->error . '.';
			} else {
				$error = 'Error validating license key <strong> ' . $license . '</strong>, it is either invalid or already used the maximum number of times.';
			}
			set_transient( 'bbb_pro_license_eu6y5Tg26PTrYCkh', $error );
		} else {
			delete_transient( 'bbb_pro_license_eu6y5Tg26PTrYCkh' );
		}

		if ( isset( $y3ZheMh2StEwYYWG->license ) ) {
			update_option( 'bbb_pro_license', $y3ZheMh2StEwYYWG->license, false );
		}

		if ( $y3ZheMh2StEwYYWG->expires ) {
			update_option( 'bbb_pro_license_expire', $y3ZheMh2StEwYYWG->expires, false );
		}
	}}
