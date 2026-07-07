<?php

/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              elearningevolve.com
 * @since             1.0.0
 * @package           Bigbluebuttonpro
 *
 * @wordpress-plugin
 * Plugin Name:       Virtual Classroom for WordPress Pro
 * Plugin URI:        https://elearningevolve.com/products/wp-virtual-classroom/
 * Description:       Turns your WordPress site into an interactive Virtual Classroom using BigBlueButton
 * Version:           6.0.0
 * Author:            eLearning evolve
 * Author URI:        https://elearningevolve.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       video-conferencing-with-bbb-pro
 * Domain Path:       /languages
 * Requires Plugins: video-conferencing-with-bbb

 */
// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

$plugin_version = '6.0.0';
$plugin_name    = 'Virtual Classroom for WordPress Pro';
$plugin_uri     = 'https://elearningevolve.com/products/wp-virtual-classroom/';

$eevolve_constants = array(
	'BBB_PRO_VERSION'          => esc_html( $plugin_version ),
	'BBB_PRO_PLUGIN_NAME'      => esc_html( $plugin_name ),
	'BBB_PRO_STORE_URL'        => esc_html( $plugin_uri ),
	'BBB_PRO_PUBLIC_PARTIALS'  => plugin_dir_path( __FILE__ ) . 'public/partials/',
	'BBB_PRO_PUBLIC_JS'        => plugin_dir_url( __FILE__ ) . 'public/js/',
	'BBB_PRO_PUBLIC_CSS'       => plugin_dir_url( __FILE__ ) . 'public/css/',
	'BBB_PRO_PUBLIC_CSS_PATH'  => plugin_dir_path( __FILE__ ) . 'public/css/',
	'BBB_PRO_PUBLIC'           => plugin_dir_url( __FILE__ ) . 'public/',
	'BBB_PRO_ADMIN_PARTIALS'   => plugin_dir_path( __FILE__ ) . 'admin/partials/',
	'BBB_PRO_ITEM_ID'          => 48371,
	// 'BBB_PRO_DEFAULT_ENDPOINT' => 'https://test.bymond.live/bigbluebutton/',
	// 'BBB_PRO_DEFAULT_SALT'     => 'jcBmHVuxJcd1LFvMQrI179uiDqpXrnNGKbNjYl0uCM',
	'BBB_PRO_DEFAULT_ENDPOINT' => 'https://biggerbluebutton.com/bigbluebutton/adeel/',
	'BBB_PRO_DEFAULT_SALT'     => 'WiPnqTo2adzr4C8XKZlWXaWp9RtIgYB1zEyTgJjgaBs',
	'BBB_PRO_ROOM_DEFAULT_BG'  => '#06172a',
	// 'BBB_PRO_ELEARNING_TEST_SITE' => ( site_url() == 'https://elearning-demo.s3-tastewp.com' ? true : false ),
);

foreach ( $eevolve_constants as $constant => $value ) {
	if ( ! defined( $constant ) ) {
		define( $constant, $value );
	}
}

add_action( 'admin_notices', 'bigbluebuttonpro_admin_notice_hosting_guide' );
// Throw an Alert to tell the Admin why to review hosting guide
function bigbluebuttonpro_admin_notice_hosting_guide() {

	if ( isset( $_GET['endpoint-url-note-dismiss'] ) ) {
		update_option( 'endpoint-url-note-dismiss', 1, false );
	}

	if ( ! get_option( 'endpoint-url-note-dismiss' ) ) {
		echo '<div class="error notice is-dismissible"><p>'
			. sprintf(
				/* translators: %1$s: HTML link to Endpoint URL settings. */
				__( '<strong>Virtual Classroom for WordPress:</strong> Please review the new %1$s requirement before you start any of your BBB Rooms.', 'video-conferencing-with-bbb-pro' ),
				'<strong><a rel="noopener" href="' . esc_url( admin_url( 'admin.php?endpoint-url-note-dismiss=1&page=bbb-room-server-settings#endpoint-url-note' ) ) . '">Endpoint URL</a></strong>'
			)
			. '</p></div>';
	}
}

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-bigbluebuttonpro-activator.php
 */
function activate_bigbluebuttonpro() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-bigbluebuttonpro-activator.php';
	Bigbluebuttonpro_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-bigbluebuttonpro-deactivator.php
 */
function deactivate_bigbluebuttonpro() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-bigbluebuttonpro-deactivator.php';
	Bigbluebuttonpro_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_bigbluebuttonpro' );
register_deactivation_hook( __FILE__, 'deactivate_bigbluebuttonpro' );

/**
	* The core plugin class that is used to define internationalization,
	* admin-specific hooks, and public-facing site hooks.
	*/
require plugin_dir_path( __FILE__ ) . 'includes/class-bigbluebuttonpro.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function run_bigbluebuttonpro() {

	$plugin = new Bigbluebuttonpro();
	$plugin->run();
}

// If Parent Plugin is NOT active
add_action( 'admin_init', 'bigbluebuttonpro_deactivate' );
add_action( 'admin_notices', 'bigbluebuttonpro_admin_notice' );

// Deactivate the Child Plugin
function bigbluebuttonpro_deactivate() {
	if ( ! current_user_can( 'activate_plugins' ) || class_exists( 'VideoConferencingWithBBB' ) ) {
		return;
	}

	deactivate_plugins( plugin_basename( __FILE__ ) );
}

// Throw an Alert to tell the Admin why it didn't activate
function bigbluebuttonpro_admin_notice() {
	if ( ! current_user_can( 'activate_plugins' ) || class_exists( 'VideoConferencingWithBBB' ) ) {
		return;
	}

	$dpa_child_plugin  = esc_html__( 'Virtual Classroom for WordPress Pro', 'video-conferencing-with-bbb-pro' );
	$dpa_parent_plugin = esc_html__( 'Video Conferencing with BBB', 'video-conferencing-with-bbb-pro' );

	echo '<div class="error"><p>'
		. sprintf(
			/* translators: %1$s: Child plugin name. %2$s: Parent plugin name. */
			__( '%1$s requires %2$s to be activated. Please first install and activate it.', 'video-conferencing-with-bbb-pro' ),
			'<strong>' . esc_html( $dpa_child_plugin ) . '</strong>',
			'<strong><a target="_blank" rel="noopener" href="https://wordpress.org/plugins/video-conferencing-with-bbb/">' . esc_html( $dpa_parent_plugin ) . '</a></strong>'
		)
		. '</p></div>';

	if ( isset( $_GET['activate'] ) ) {
		unset( $_GET['activate'] );
	}
}



/**
 * Ensure parent/base BBB helper classes are available for Pro compatibility.
 * Supports both legacy class names and newer VCBBB_* names.
 */
function bbb_pro_register_parent_class_compat() {
	$helper_files = array(
		WP_PLUGIN_DIR . '/video-conferencing-with-bbb/public/helpers/class-bigbluebutton-display-helper.php',
		WP_PLUGIN_DIR . '/video-conferencing-with-bbb/public/helpers/class-bigbluebutton-permissions-helper.php',
		WP_PLUGIN_DIR . '/video-conferencing-with-bbb/public/helpers/class-bigbluebutton-tokens-helper.php',
		WP_PLUGIN_DIR . '/video-conferencing-with-bbb-Error/public/helpers/class-bigbluebutton-display-helper.php',
		WP_PLUGIN_DIR . '/video-conferencing-with-bbb-Error/public/helpers/class-bigbluebutton-permissions-helper.php',
		WP_PLUGIN_DIR . '/video-conferencing-with-bbb-Error/public/helpers/class-bigbluebutton-tokens-helper.php',
	);

	foreach ( $helper_files as $helper_file ) {
		if ( file_exists( $helper_file ) ) {
			require_once $helper_file;
		}
	}

	if ( class_exists( 'VCBBB_Display_Helper' ) && ! class_exists( 'Bigbluebutton_Display_Helper' ) ) {
		class_alias( 'VCBBB_Display_Helper', 'Bigbluebutton_Display_Helper' );
	}

	if ( class_exists( 'VCBBB_Permissions_Helper' ) && ! class_exists( 'BigBlueButton_Permissions_Helper' ) ) {
		class_alias( 'VCBBB_Permissions_Helper', 'BigBlueButton_Permissions_Helper' );
	}

	if ( class_exists( 'VCBBB_Tokens_Helper' ) && ! class_exists( 'Bigbluebutton_Tokens_Helper' ) ) {
		class_alias( 'VCBBB_Tokens_Helper', 'Bigbluebutton_Tokens_Helper' );
	}
}

add_action( 'init', 'bigbluebuttonpro_check_prereq' );
function bigbluebuttonpro_check_prereq() {
	if ( ! function_exists( 'wp_get_current_user' ) ) {
		include ABSPATH . 'wp-includes/pluggable.php';
	}

	bbb_pro_register_parent_class_compat();
	run_bigbluebuttonpro();

	if ( is_admin() && ! Bigbluebuttonpro_Helper::is_envato_upload() ) {
		if ( ! class_exists( 'BBB_PRO_SL_Plugin_Updater' ) ) {
			// load our custom updater
			require_once __DIR__ . '/BBB_PRO_SL_Plugin_Updater.php';
		}

		$DuqB9MQDBNJ25Xva = trim( get_option( 'bbb_pro_license_key_' . BBB_PRO_ITEM_ID ) );

		// setup the updater
		if ( class_exists( 'BBB_PRO_SL_Plugin_Updater' ) ) {
			new bbb_pro_SL_Plugin_Updater(
				BBB_PRO_STORE_URL,
				__FILE__,
				array(
					'version' => BBB_PRO_VERSION,
					'license' => $DuqB9MQDBNJ25Xva,
					'item_id' => BBB_PRO_ITEM_ID,
					'author'  => 'Adeel Raza',
					'url'     => home_url(),
				)
			);
		}
	}
}
