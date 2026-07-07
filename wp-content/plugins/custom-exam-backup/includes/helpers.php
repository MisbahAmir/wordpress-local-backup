<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ==================================================
 * CENTRAL CACHE CLEAR — CEB
 * ==================================================
 */
function ceb_clear_all_exam_cache() {
	global $wpdb;

	$wpdb->query(
		"DELETE FROM {$wpdb->options}
		 WHERE option_name LIKE '_transient_ceb_%'
		    OR option_name LIKE '_transient_timeout_ceb_%'"
	);
}

/**
 * ==================================================
 * LEARNDASH BUILDER (AJAX) — REQUIRED
 * ==================================================
 */
function ceb_clear_cache_on_learndash_builder() {
	ceb_clear_all_exam_cache();
}

/**
 * Fired when questions are added/removed via LearnDash Builder
 */
add_action( 'wp_ajax_learndash_builder_quiz_update', 'ceb_clear_cache_on_learndash_builder' );
add_action( 'wp_ajax_learndash_builder_exam_update', 'ceb_clear_cache_on_learndash_builder' );
add_action( 'wp_ajax_learndash_builder_question_update', 'ceb_clear_cache_on_learndash_builder' );

/**
 * ==================================================
 * CLASSIC UI FALLBACKS
 * ==================================================
 */
add_action(
	'save_post_sfwd-question',
	function ( $post_id ) {

		if (
			defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ||
			wp_is_post_revision( $post_id )
		) {
			return;
		}

		ceb_clear_all_exam_cache();
	},
	20
);

/**
 * ==================================================
 * ACCESS-BASED INVALIDATION
 * ==================================================
 */

// Group access changes
add_action( 'learndash_update_group_access', 'ceb_clear_all_exam_cache', 10, 4 );
add_action( 'learndash_group_course_access_updated', 'ceb_clear_all_exam_cache', 10, 3 );
add_action( 'learndash_update_course_access', 'ceb_clear_all_exam_cache', 10, 4 );
