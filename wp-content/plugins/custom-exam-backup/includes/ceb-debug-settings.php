<?php
/**
 * Debug: Find the correct LearnDash hook
 * Only runs when CEB_DEBUG is defined and true in wp-config.php
 * File: includes/ceb-debug-settings.php
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( defined( 'CEB_DEBUG' ) && CEB_DEBUG ) {

    add_filter( 'get_post_metadata', function( $value, $post_id, $meta_key, $single ) {
        return $value;
    }, 10, 4 );

    add_filter( 'learndash_update_setting', function( $pre_update, $post_id, $setting_name, $value ) {
        return $pre_update;
    }, 10, 4 );

    add_action( 'learndash_settings_page_before_render', function( $post_id ) {
    }, 10, 1 );
}
