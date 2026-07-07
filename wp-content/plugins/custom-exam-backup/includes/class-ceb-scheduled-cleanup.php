<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom Exam Builder - Scheduled Cleanup
 *
 * Automatically deletes custom exam courses/lessons/quizzes that are older
 * than the configured TTL (default: 24 hours). This handles cases where:
 *   - The user closes the browser tab
 *   - The user leaves the tab idle for a long time
 *   - The session expires before navigation-based deletion fires
 *   - The user loses internet connection mid-exam
 *
 * HOW TO ACTIVATE:
 *   Require this file from your main plugin file:
 *   require_once __DIR__ . '/class-ceb-scheduled-cleanup.php';
 *   Then call: CEB_Scheduled_Cleanup::register();
 */
class CEB_Scheduled_Cleanup {

    /**
     * How old (in seconds) a custom exam must be before it is eligible
     * for deletion. Default: 24 hours.
     *
     * Override via the filter: 'ceb_exam_ttl_seconds'
     */
    const DEFAULT_TTL_SECONDS = 86400; // 24 hours

    /**
     * The WP-Cron hook name.
     */
    const CRON_HOOK = 'ceb_cleanup_stale_exams';

    /**
     * The WP-Cron schedule name we register.
     * Runs every hour (production).
     */
    const CRON_SCHEDULE = 'ceb_hourly';

    // ----------------------------------------------------------------
    // Bootstrap
    // ----------------------------------------------------------------

    /**
     * Call once from your main plugin file (after plugins_loaded or on init).
     */
    public static function register() {
        add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_schedule' ) );

        if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
            wp_schedule_event( time(), self::CRON_SCHEDULE, self::CRON_HOOK );
        }

        // Bind the cron hook to our cleanup method
        add_action( self::CRON_HOOK, array( __CLASS__, 'run_cleanup' ) );

        

       
    }

    /**
     * Remove cron event on plugin deactivation.
     */
    public static function deactivate() {
        $timestamp = wp_next_scheduled( self::CRON_HOOK );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, self::CRON_HOOK );
        }
        wp_clear_scheduled_hook( self::CRON_HOOK );
    }

    /**
     * Register hourly interval for CEB cleanup.
     */
    public static function add_cron_schedule( $schedules ) {
        if ( ! isset( $schedules[ self::CRON_SCHEDULE ] ) ) {
            $schedules[ self::CRON_SCHEDULE ] = array(
                'interval' => HOUR_IN_SECONDS,
                'display'  => __( 'Hourly (CEB Cleanup)', 'ceb' ),
            );
        }
        return $schedules;
    }

    // ----------------------------------------------------------------
    // Main Cleanup Logic
    // ----------------------------------------------------------------

    /**
     * Main cron callback.
     * Finds all custom exam courses older than the TTL and deletes them
     * along with their child lessons and quizzes.
     */
    public static function run_cleanup() {
        $ttl = (int) apply_filters( 'ceb_exam_ttl_seconds', self::DEFAULT_TTL_SECONDS );
        $cutoff = gmdate( 'Y-m-d H:i:s', time() - $ttl );

        // Find all custom exam courses older than the cutoff date.
        // We identify them by the '_ceb_custom_exam' post meta key.
        $stale_courses = get_posts( array(
            'post_type'      => 'sfwd-courses',
            'post_status'    => array( 'publish', 'private', 'draft' ),
            'posts_per_page' => 200,
            'date_query'     => array(
                array(
                    'column' => 'post_date_gmt',
                    'before' => $cutoff,
                ),
            ),
            'meta_query'     => array(
                array(
                    'key'     => '_ceb_custom_exam',
                    'value'   => '1',
                    'compare' => '=',
                ),
            ),
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ) );

        if ( empty( $stale_courses ) ) {
            return;
        }

        $deleted_courses  = 0;
        $deleted_lessons  = 0;
        $deleted_quizzes  = 0;

        foreach ( $stale_courses as $course_id ) {
            $result = self::delete_exam_hierarchy( $course_id );
            $deleted_courses  += $result['courses'];
            $deleted_lessons  += $result['lessons'];
            $deleted_quizzes  += $result['quizzes'];
        }

    }

    // ----------------------------------------------------------------
    // Hierarchy Deletion
    // ----------------------------------------------------------------

    /**
     * Deletes a custom exam course and all its associated lessons and quizzes.
     *
     * @param  int   $course_id
     * @return array Counts of deleted items.
     */
    private static function delete_exam_hierarchy( $course_id ) {
        global $wpdb;

        $counts = array( 'courses' => 0, 'lessons' => 0, 'quizzes' => 0 );

        // ---- 1. Collect all lessons linked to this course ----

        // Via post_parent (structural relationship)
        $lessons_by_parent = $wpdb->get_col( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts}
             WHERE post_type = 'sfwd-lessons'
             AND post_parent = %d
             AND post_status != 'trash'",
            $course_id
        ) );

        // Via course_id postmeta (LearnDash primary link)
        $lessons_by_meta = $wpdb->get_col( $wpdb->prepare(
            "SELECT p.ID FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
             WHERE p.post_type = 'sfwd-lessons'
             AND p.post_status != 'trash'
             AND pm.meta_key = 'course_id'
             AND pm.meta_value = %d",
            $course_id
        ) );

        // Via _ld_course postmeta (newer LearnDash versions)
        $lessons_by_ld_meta = $wpdb->get_col( $wpdb->prepare(
            "SELECT p.ID FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
             WHERE p.post_type = 'sfwd-lessons'
             AND p.post_status != 'trash'
             AND pm.meta_key = '_ld_course'
             AND pm.meta_value = %d",
            $course_id
        ) );

        $lessons = array_filter( array_unique( array_merge(
            $lessons_by_parent,
            $lessons_by_meta,
            $lessons_by_ld_meta
        )         ) );

        // ---- 2. For each lesson, collect and delete its quizzes ----

        foreach ( $lessons as $lesson_id ) {
            $quizzes = self::get_quizzes_for_lesson( $lesson_id );

            foreach ( $quizzes as $quiz_id ) {
                if ( self::delete_quiz_or_post( $quiz_id ) ) {
                    $counts['quizzes']++;
                }
            }

            if ( self::safe_delete_post( $lesson_id, 'sfwd-lessons' ) ) {
                $counts['lessons']++;
            }
        }

        // ---- 3. Delete any quizzes attached directly to the course ----

        $course_quizzes = self::get_quizzes_for_course( $course_id );

        foreach ( $course_quizzes as $quiz_id ) {
            if ( self::delete_quiz_or_post( $quiz_id ) ) {
                $counts['quizzes']++;
            }
        }

        // ---- 4. Clean up user meta pointing to this course ----
        // If any user still has _ceb_custom_course_id pointing here, clear it.
        $wpdb->delete(
            $wpdb->usermeta,
            array( 'meta_key' => '_ceb_custom_course_id', 'meta_value' => $course_id ),
            array( '%s', '%d' )
        );

        // ---- 5. Delete the course itself ----
        if ( self::safe_delete_post( $course_id, 'sfwd-courses' ) ) {
            $counts['courses']++;
        }

        return $counts;
    }

    // ----------------------------------------------------------------
    // Internal Helpers
    // ----------------------------------------------------------------

    /**
     * Returns all quiz IDs associated with a given lesson.
     *
     * @param  int   $lesson_id
     * @return int[]
     */
    private static function get_quizzes_for_lesson( $lesson_id ) {
        global $wpdb;

        $by_parent = $wpdb->get_col( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts}
             WHERE post_type = 'sfwd-quiz'
             AND post_parent = %d
             AND post_status != 'trash'",
            $lesson_id
        ) );

        $by_meta = $wpdb->get_col( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta}
             WHERE meta_key = 'lesson_id'
             AND meta_value = %d",
            $lesson_id
        ) );

        return array_map( 'intval', array_unique( array_merge( $by_parent, $by_meta ) ) );
    }

    /**
     * Returns quiz IDs directly associated with a course (not via a lesson).
     *
     * @param  int   $course_id
     * @return int[]
     */
    private static function get_quizzes_for_course( $course_id ) {
        global $wpdb;

        $by_parent = $wpdb->get_col( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts}
             WHERE post_type = 'sfwd-quiz'
             AND post_parent = %d
             AND post_status != 'trash'",
            $course_id
        ) );

        $by_meta = $wpdb->get_col( $wpdb->prepare(
            "SELECT p.ID FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
             WHERE p.post_type = 'sfwd-quiz'
             AND p.post_status != 'trash'
             AND pm.meta_key = 'course_id'
             AND pm.meta_value = %d",
            $course_id
        ) );

        $by_ld_meta = $wpdb->get_col( $wpdb->prepare(
            "SELECT p.ID FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
             WHERE p.post_type = 'sfwd-quiz'
             AND p.post_status != 'trash'
             AND pm.meta_key = '_ld_course'
             AND pm.meta_value = %d",
            $course_id
        ) );

        return array_map( 'intval', array_unique( array_merge( $by_parent, $by_meta, $by_ld_meta ) ) );
    }

    /**
     * For CEB custom exam quizzes: delete ProQuiz data + post. Otherwise safe_delete_post.
     *
     * @param  int $quiz_id
     * @return bool
     */
    private static function delete_quiz_or_post( $quiz_id ) {
        $quiz_id = (int) $quiz_id;
        if ( ! $quiz_id ) {
            return false;
        }
        if ( get_post_type( $quiz_id ) !== 'sfwd-quiz' ) {
            return false;
        }
        if ( get_post_meta( $quiz_id, '_ceb_custom_exam', true ) ) {
            $result = CEB_Quiz_Creator::delete_quiz_completely( $quiz_id );
            return (bool) $result;
        }
        return self::safe_delete_post( $quiz_id, 'sfwd-quiz' );
    }

    /**
     * Verifies the post type before permanently deleting a post.
     * Returns true on success, false if the post doesn't exist or is the wrong type.
     *
     * @param  int    $post_id
     * @param  string $expected_type
     * @return bool
     */
    private static function safe_delete_post( $post_id, $expected_type ) {
        $post_id = (int) $post_id;

        if ( ! $post_id ) {
            return false;
        }

        $actual_type = get_post_type( $post_id );
        if ( ! $actual_type || $actual_type !== $expected_type ) {
            return false;
        }

        $result = wp_delete_post( $post_id, true ); // true = bypass trash

        if ( $result ) {
            return true;
        }

        return false;
    }
}