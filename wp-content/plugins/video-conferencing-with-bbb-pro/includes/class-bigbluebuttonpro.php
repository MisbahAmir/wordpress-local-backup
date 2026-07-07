<?php

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       elearningevolve.com
 * @since      1.0.0
 *
 * @package    Bigbluebuttonpro
 * @subpackage Bigbluebuttonpro/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Bigbluebuttonpro
 * @subpackage Bigbluebuttonpro/includes
 * @author     eLearning evolve <info@elearningevolve.com>
 */
class Bigbluebuttonpro {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Bigbluebuttonpro_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		if ( defined( 'BBB_PRO_VERSION' ) ) {
			$this->version = BBB_PRO_VERSION;
		} else {
			$this->version = '1.0.0';
		}
		$this->plugin_name = 'bigbluebuttonpro';

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - Bigbluebuttonpro_Loader. Orchestrates the hooks of the plugin.
	 * - Bigbluebuttonpro_i18n. Defines internationalization functionality.
	 * - Bigbluebuttonpro_Admin. Defines all hooks for the admin area.
	 * - Bigbluebuttonpro_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {

		/**
		 * The class for all helper functions
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-bigbluebuttonpro-helper.php';

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-bigbluebuttonpro-loader.php';

		/**
		 * The class responsible for defining internationalization functionality
		 * of the plugin.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-bigbluebuttonpro-i18n.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-bigbluebuttonpro-admin.php';

		/**
		 * The class responsible for defining all actions that occur in the public-facing
		 * side of the site.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'public/class-bigbluebuttonpro-public.php';

		$this->loader = new Bigbluebuttonpro_Loader();
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the Bigbluebuttonpro_i18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale() {

		$plugin_i18n = new Bigbluebuttonpro_i18n();

		$this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {

		$plugin_admin = new Bigbluebuttonpro_Admin( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );

		$this->loader->add_action( 'admin_init', $plugin_admin, 'bbb_pro_activate_license' );
		$this->loader->add_action( 'admin_init', $plugin_admin, 'bbb_pro_deactivate_license' );
		// Free plugin 2.5.x uses vcbbb_* actions; hook both for compatibility.
		$this->loader->add_action( 'vcbbb_setup_tab_content', $plugin_admin, 'bbb_setup_tab_content' );
		$this->loader->add_action( 'bbb_setup_tab_content', $plugin_admin, 'bbb_setup_tab_content' );

		// Pro room meta boxes (Start Time, Pre-upload, Room Limit) - always show when Pro is active.
		$this->loader->add_action( 'add_meta_boxes', $plugin_admin, 'bbb_room_register_meta_box' );
		$this->loader->add_action( 'vcbbb_room_save_meta', $plugin_admin, 'bbb_room_save_meta' );
		$this->loader->add_action( 'bbb_room_save_meta', $plugin_admin, 'bbb_room_save_meta' );

		// Room Config and Room UI tabs - always show when Pro is active so saved settings are visible.
		$this->loader->add_action( 'vcbbb_settings_tab_nav', $plugin_admin, 'bbb_settings_tab_nav' );
		$this->loader->add_action( 'bbb_settings_tab_nav', $plugin_admin, 'bbb_settings_tab_nav' );
		$this->loader->add_action( 'vcbbb_settings_tab_content', $plugin_admin, 'bbb_settings_tab_content' );
		$this->loader->add_action( 'bbb_settings_tab_content', $plugin_admin, 'bbb_settings_tab_content' );
		$this->loader->add_action( 'vcbbb_settings_form_save', $plugin_admin, 'bbb_settings_form_save' );
		$this->loader->add_action( 'bbb_settings_form_save', $plugin_admin, 'bbb_settings_form_save' );

		// Create room params - must run before license check so Start Meeting works.
		$this->loader->add_filter( 'vcbbb_create_room_params', $plugin_admin, 'bbb_create_room_params' );
		$this->loader->add_filter( 'bbb_create_room_params', $plugin_admin, 'bbb_create_room_params' );

		if ( ! self::bbb_pro_is_valid_license() ) {
			return;
		}
		$this->loader->add_filter( 'bbb_room_server_settings_display', $plugin_admin, 'bbb_room_server_settings_display' );
		$this->loader->add_filter( 'bbb_room_default_server_notice', $plugin_admin, 'bbb_room_default_server_notice' );
		$this->loader->add_action( 'wp_loaded', $plugin_admin, 'register_shortcodes' );
		$this->loader->add_action( 'admin_init', $plugin_admin, 'add_moderator_role' );

		// Schedule the Cron for weekly
		if ( ! wp_next_scheduled( 'bbb_pro_main_cron_sync_data_hook' ) ) {
			wp_schedule_event( time() + ( MINUTE_IN_SECONDS * 2 ), 'weekly', 'bbb_pro_main_cron_sync_data_hook' );
		}
		$this->loader->add_action( 'bbb_pro_main_cron_sync_data_hook', $plugin_admin, 'bbb_pro_main_cron_sync_data_execute' );
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {

		$plugin_public = new Bigbluebuttonpro_Public( $this->get_plugin_name(), $this->get_version() );

		// Always register moderator login shortcode and form handler (needed even without valid license).
		$this->loader->add_action( 'wp_loaded', $plugin_public, 'register_shortcodes' );
		$this->loader->add_action( 'admin_post_mod_login_form', $plugin_public, 'mod_login_form_submit' );
		$this->loader->add_action( 'admin_post_nopriv_mod_login_form', $plugin_public, 'mod_login_form_submit' );
		$this->loader->add_action( 'wp_loaded', $plugin_public, 'bbb_frontend_module_edit_meeting', 100 );
		$this->loader->add_action( 'wp_loaded', $plugin_public, 'bbb_frontend_module_add_meeting', 100 );

		// Free plugin 2.5.x uses vcbbb_* actions for View Room page - hook both for compatibility.
		$this->loader->add_action( 'vcbbb_countdown_display', $plugin_public, 'bbb_countdown_display', 10, 2 );
		$this->loader->add_action( 'vcbbb_on_room_join', $plugin_public, 'bbb_on_room_join' );
		$this->loader->add_action( 'vcbbb_recording_display', $plugin_public, 'bbb_recording_display' );
		$this->loader->add_action( 'template_redirect', $plugin_public, 'bbb_serve_recording_if_rec_url', 0 );
		$this->loader->add_action( 'vcbbb_join_form_buttons', $plugin_public, 'bbb_join_form_buttons', 10, 2 );

		// Blockify core/post-terms can fatal on null DOM node; run before theme filter (priority 10).
		$this->loader->add_filter( 'render_block_core/post-terms', $plugin_public, 'bbb_blockify_post_terms_workaround', 5, 2 );

		if ( ! self::bbb_pro_is_valid_license() ) {
			return;
		}

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
		$this->loader->add_filter( 'wp_print_scripts', $plugin_public, 'before_page_display' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
		$this->loader->add_action( 'wp_footer', $plugin_public, 'bbb_cleanup_join_query_after_iframe_load', 20 );
		$this->loader->add_action( 'bbb_on_room_join', $plugin_public, 'bbb_on_room_join' );
		$this->loader->add_action( 'bbb_join_form_buttons', $plugin_public, 'bbb_join_form_buttons', 10, 2 );
		$this->loader->add_action( 'bbb_recording_display', $plugin_public, 'bbb_recording_display' );
		$this->loader->add_action( 'bbb_countdown_display', $plugin_public, 'bbb_countdown_display', 10, 2 );
		$this->loader->add_action( 'wp', $plugin_public, 'bbb_check_room_limit' );
		$this->loader->add_action( 'wp_head', $plugin_public, 'frontend_module_assets_load' );
		$this->loader->add_action( 'template_redirect', $plugin_public, 'frontend_module_load_check_permission' );
		$this->loader->add_action( 'wp_loaded', $plugin_public, 'register_shortcodes' );
		$this->loader->add_action( 'wp_loaded', $plugin_public, 'bbb_logout_user' );
		$this->loader->add_action( 'wp_loaded', $plugin_public, 'bbb_meeting_end_redirect', 0 );
		$this->loader->add_action( 'wp_loaded', $plugin_public, 'bbb_frontend_module_submit' );

		$this->loader->add_filter( 'bbb_join_room_params', $plugin_public, 'bbb_join_room_params' );
		$this->loader->add_filter( 'bbb_join_room_url', $plugin_public, 'bbb_join_room_url', 10, 3 );
		// Free plugin 3.x applies vcbbb_join_room_* only; without these, same-page join never runs.
		$this->loader->add_filter( 'vcbbb_join_room_params', $plugin_public, 'bbb_join_room_params' );
		$this->loader->add_filter( 'vcbbb_join_room_url', $plugin_public, 'bbb_join_room_url', 10, 3 );
		$this->loader->add_filter( 'bbb_recording_url_display', $plugin_public, 'bbb_recording_url_display', 10, 2 );
		$this->loader->add_filter( 'vcbbb_recording_url_display', $plugin_public, 'bbb_recording_url_display', 10, 2 );
		$this->loader->add_filter( 'bbb_user_has_this_cap', $plugin_public, 'bbb_user_has_this_cap', 10, 2 );
		$this->loader->add_filter( 'vcbbb_user_has_this_cap', $plugin_public, 'bbb_user_has_this_cap', 10, 2 );

		$this->loader->add_action( 'wp_loaded', $plugin_public, 'add_inner_window_css' );
	}

	/**
	 * License check
	 */
	public static function bbb_pro_is_valid_license() {
		if ( Bigbluebuttonpro_Helper::is_envato_upload() ) {
			return true;
		}

		if ( is_multisite() && ! is_main_site() ) {
			$status = get_blog_option( get_main_site_id(), 'bbb_pro_license' );
			if ( 'valid' == $status ) {
				return true;
			}
		}

		$status = get_option( 'bbb_pro_license' );

		return 'valid' == $status;
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    Bigbluebuttonpro_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}
}
