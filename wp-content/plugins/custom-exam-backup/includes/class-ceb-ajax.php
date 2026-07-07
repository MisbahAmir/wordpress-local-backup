<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom Exam Builder AJAX Handler
 * Handles question filtering, quiz creation, and URL-based auto-deletion
 */
class CEB_Ajax {

    public function __construct() {

        // AJAX handlers
        add_action( 'wp_ajax_ceb_filter_questions', array( $this, 'filter_questions' ) );
        add_action( 'wp_ajax_ceb_clone_question', array( $this, 'clone_question' ) );
        add_action( 'wp_ajax_ceb_get_questions', array( $this, 'get_questions' ) );
        // URL-based deletion system
        add_action( 'template_redirect', array( $this, 'check_url_based_deletion' ), 0 );
        
        // Original deletion system hooks
        add_action( 'learndash_quiz_completed', array( $this, 'mark_quiz_for_deletion' ), 20 );
        add_action( 'template_redirect', array( $this, 'check_quiz_deletion' ), 1 );
    }

    /**
     * ============================================
     * AJAX HANDLER: Filter Questions
     * ============================================
     */
    public function filter_questions() {
        check_ajax_referer( 'ceb_nonce', 'nonce' );

        $user_id = get_current_user_id();
        if ( ! $user_id ) {
            wp_send_json_error();
        }

        $pool_filters = isset( $_POST['pool'] ) ? (array) $_POST['pool'] : array();

        $cat_filters = array(
            'top'    => isset( $_POST['top'] ) ? (array) $_POST['top'] : array(),
            'middle' => isset( $_POST['middle'] ) ? (array) $_POST['middle'] : array(),
            'bottom' => isset( $_POST['bottom'] ) ? (array) $_POST['bottom'] : array(),
        );

        if ( empty( $pool_filters ) && empty( $cat_filters ) ) {
            $question_ids = CEB_Question_Bank::get_user_questions( $user_id );
        
            $stats      = ceb_build_pool_stats_from_question_ids(
                                $user_id,
                                $question_ids
                            );
            $categories = ceb_build_category_counters( $user_id );
        
            wp_send_json_success( array(
                'stats'      => $stats,
                'categories' => $categories,
            ) );
        }

        $data_cache_key = 'ceb_question_data_' . absint( $user_id );
        $cached         = get_transient( $data_cache_key );

        if ( false === $cached || ! is_array( $cached ) ) {
            $question_ids = CEB_Question_Bank::get_user_questions( $user_id );

            $status_map = CEB_Question_Stats::get_user_question_status(
                $user_id,
                $question_ids
            );

            $normalized = array();
            foreach ( $question_ids as $qid ) {
                $normalized[] = CEB_Category_Filters::normalize_question( $qid );
            }

            $cached = array(
                'status_map' => $status_map,
                'normalized' => $normalized,
            );

            set_transient( $data_cache_key, $cached, 10 * MINUTE_IN_SECONDS );
        }

        $normalized = isset( $cached['normalized'] ) && is_array( $cached['normalized'] )
            ? $cached['normalized']
            : array();

        $status_map = isset( $cached['status_map'] ) && is_array( $cached['status_map'] )
            ? $cached['status_map']
            : array();

        $has_category_filter =
            ! empty( $cat_filters['top'] ) ||
            ! empty( $cat_filters['middle'] ) ||
            ! empty( $cat_filters['bottom'] );

        if ( $has_category_filter ) {
            $normalized = CEB_Category_Filters::apply_filters(
                array_values( $normalized ),
                $cat_filters
            );
        }

        $question_ids = wp_list_pluck( $normalized, 'id' );

        $filtered_question_ids = $question_ids;

        if ( ! empty( $pool_filters ) && ! in_array( 'all', $pool_filters, true ) ) {
            $states = ceb_get_question_current_states( $user_id, $filtered_question_ids );

            $filtered_question_ids = array_filter(
                $filtered_question_ids,
                function ( $qid ) use ( $states, $pool_filters ) {
                    $status = $states[ $qid ] ?? 'unused';
                    return in_array( $status, $pool_filters, true );
                }
            );

            $filtered_question_ids = array_values( $filtered_question_ids );
        }

        $all_categories = ceb_build_category_counters( $user_id );

        if ( isset( $_POST['total'] ) ) {
            if ( ! empty( $pool_filters ) && ! in_array( 'all', $pool_filters, true ) ) {
                $states = ceb_get_question_current_states( $user_id, $question_ids );

                $question_ids = array_filter( $question_ids, function ( $qid ) use ( $states, $pool_filters ) {
                    $status = $states[ $qid ] ?? 'unused';
                    return in_array( $status, $pool_filters, true );
                });

                $question_ids = array_values( $question_ids );
            }
            $total = absint( $_POST['total'] );

            if ( $total <= 0 ) {
                wp_send_json_error( 'Invalid question count' );
            }

            if ( $total > 0 && count( $question_ids ) > $total ) {
                // shuffle( $question_ids );
                $question_ids = array_slice( $question_ids, 0, $total );
            }
            
            delete_transient( 'ceb_question_data_' . $user_id );

            require_once __DIR__ . '/class-ceb-quiz-creator.php';

            $quiz_url = CEB_Quiz_Creator::create_quiz(
                $question_ids,
                array(
                    'review_mode' => ! empty( $_POST['review_mode'] ),
                    'timed'       => ! empty( $_POST['timed'] ),
                    'time_limit'  => absint( $_POST['time_limit'] ?? 0 ),
                )
            );

            if ( is_wp_error( $quiz_url ) ) {
                wp_send_json_error( $quiz_url->get_error_message() );
            }

            wp_send_json_success( array(
                'redirect' => $quiz_url,
            ) );
        }

        $filtered_normalized = array_filter(
            $normalized,
            function ( $q ) use ( $filtered_question_ids ) {
                return in_array( $q['id'], $filtered_question_ids, true );
            }
        );
        
        $filtered_categories = ceb_build_categories_from_questions( $filtered_normalized );

        foreach ( array( 'top', 'middle', 'bottom' ) as $level ) {
            foreach ( $all_categories[$level] as $name => $count ) {
                $all_categories[$level][$name] =
                    $filtered_categories[$level][$name] ?? 0;
            }
        }

        wp_send_json_success( array(
            'question_ids'   => $question_ids,
            'count'          => count( $filtered_question_ids  ),
            'estimated_time' => ceil( count( $question_ids ) * 1.5 ),
            'categories'     => $all_categories,
            'stats'          => ceb_build_pool_stats_from_question_ids(
                                    $user_id,
                                    $question_ids
                                ),
        ) );
    }

    public function get_questions() {
        check_ajax_referer( 'ceb_nonce', 'nonce' );
    
        $user_id = get_current_user_id();
        if ( ! $user_id ) {
            wp_send_json_error( 'User not logged in' );
        }
    
        $questions = $this->get_user_questions( $user_id );
        wp_send_json_success( $questions );
    }



    /**
     * ============================================
     * AJAX HANDLER: Clone Question
     * ============================================
     */
    public function clone_question() {
        check_ajax_referer( 'ceb_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( 'User not logged in' );
        }

        $question_id = isset( $_POST['question_id'] ) ? absint( $_POST['question_id'] ) : 0;

        if ( ! $question_id ) {
            wp_send_json_error( 'Invalid question id' );
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'You are not allowed to clone this question' );
        }

        $source_post = get_post( $question_id );
        if ( ! $source_post || 'sfwd-question' !== $source_post->post_type ) {
            wp_send_json_error( 'Source question not found' );
        }

        $source_pro_id = (int) get_post_meta( $question_id, 'question_pro_id', true );
        if ( ! $source_pro_id ) {
            $source_pro_id = (int) get_post_meta( $question_id, '_question_pro_id', true );
        }
        if ( ! $source_pro_id ) {
            wp_send_json_error( 'Source question is missing ProQuiz mapping' );
        }

        global $wpdb;
        $pro_table = $wpdb->prefix . 'wp_pro_quiz_question';
        $pro_row   = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$pro_table} WHERE id = %d", $source_pro_id ),
            ARRAY_A
        );

        if ( ! $pro_row ) {
            wp_send_json_error( 'Source ProQuiz row not found' );
        }

        $new_title   = trim( $source_post->post_title ) . ' (Clone)';
        $new_post_id = wp_insert_post( array(
            'post_title'     => $new_title,
            'post_content'   => $source_post->post_content,
            'post_excerpt'   => $source_post->post_excerpt,
            'post_status'    => 'publish',
            'post_type'      => 'sfwd-question',
            'post_author'    => get_current_user_id(),
            'menu_order'     => (int) $source_post->menu_order,
            'post_parent'    => (int) $source_post->post_parent,
            'comment_status' => $source_post->comment_status,
            'ping_status'    => $source_post->ping_status,
        ) );

        if ( is_wp_error( $new_post_id ) ) {
            wp_send_json_error( 'Failed to create cloned question post' );
        }

        $skip_meta_keys = array(
            'question_pro_id',
            '_question_pro_id',
            'quiz_id',
            '_quiz_id',
            'quiz_pro_id',
            '_quiz_pro_id',
            'ld_quiz_id',
            '_ld_quiz_id',
            'ld_quiz',
            '_ld_quiz',
        );

        $all_meta = get_post_meta( $question_id );
        foreach ( $all_meta as $meta_key => $meta_values ) {
            if ( in_array( $meta_key, $skip_meta_keys, true ) ) {
                continue;
            }

            // Some LearnDash/ProQuiz relation keys are dynamic (for example: ld_quiz_123).
            if ( preg_match( '/^_?ld_quiz_\d+$/', (string) $meta_key ) ) {
                continue;
            }

            foreach ( $meta_values as $meta_value ) {
                add_post_meta( $new_post_id, $meta_key, maybe_unserialize( $meta_value ) );
            }
        }

        $source_pro_quiz_id = isset( $pro_row['quiz_id'] ) ? (int) $pro_row['quiz_id'] : 0;

  

        $new_pro_row            = $pro_row;
        unset( $new_pro_row['id'] );
        $new_pro_row['quiz_id'] = 0;
        $new_pro_row['title']   = $new_title;

        // Explicitly preserve score fields for versions that rely on these values.
        foreach ( array( 'points', 'answer_points_activated', 'answer_data', 'show_points_in_box' ) as $score_key ) {
            if ( array_key_exists( $score_key, $pro_row ) ) {
                $new_pro_row[ $score_key ] = $pro_row[ $score_key ];
            }
        }

        $inserted = $wpdb->insert( $pro_table, $new_pro_row );
        if ( ! $inserted ) {
            wp_delete_post( $new_post_id, true );
            wp_send_json_error( 'Failed to create cloned ProQuiz row' );
        }

        $new_pro_id = (int) $wpdb->insert_id;

        // Verify critical score fields copied correctly; repair if mismatch is detected.
        $inserted_row = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$pro_table} WHERE id = %d", $new_pro_id ),
            ARRAY_A
        );
        if ( is_array( $inserted_row ) ) {
            $repair = array();
            foreach ( array( 'points', 'answer_points_activated', 'answer_data', 'show_points_in_box' ) as $score_key ) {
                if ( array_key_exists( $score_key, $pro_row ) && array_key_exists( $score_key, $inserted_row ) ) {
                    if ( (string) $inserted_row[ $score_key ] !== (string) $pro_row[ $score_key ] ) {
                        $repair[ $score_key ] = $pro_row[ $score_key ];
                    }
                }
            }
            if ( ! empty( $repair ) ) {
                $wpdb->update( $pro_table, $repair, array( 'id' => $new_pro_id ) );
            }
        }

        update_post_meta( $new_post_id, 'question_pro_id', $new_pro_id );
        update_post_meta( $new_post_id, '_question_pro_id', $new_pro_id );
        update_post_meta( $new_post_id, '_ceb_cloned_from_question_id', $question_id );

        

        // LearnDash stores WP question post ID => ProQuiz question ID in quiz meta (same pattern as CEB_Quiz_Creator).

        wp_send_json_success( array(
            'id'    => $new_post_id,
            'title' => get_the_title( $new_post_id ),
        ) );
    }

    /**
     * ============================================
     * URL-BASED DELETION: Check for Navigation Away
     * ============================================
     */
    public function check_url_based_deletion() {
        if ( ! is_user_logged_in() ) {
            return;
        }
        
        $current_user_id = get_current_user_id();
        $current_url = $_SERVER['REQUEST_URI'] ?? '';
        $referer = wp_get_referer();
        
        // Check if the REFERER (previous page) was a custom exam
        if ( $referer && $this->is_custom_exam_url( $referer, $current_user_id ) ) {
            
            // Extract course slug from referer
            $course_slug = $this->extract_course_slug_from_url( $referer );
            
            if ( $course_slug ) {
                
                // Find the course by slug
                $course = get_page_by_path( $course_slug, OBJECT, 'sfwd-courses' );
                
                if ( $course ) {
                    $course_id = $course->ID;
                    
                    // Verify this is the user's custom exam
                    if ( $this->verify_user_ownership( $course_id, $current_user_id ) ) {

                        global $wpdb;
                        $attempted = (int) $wpdb->get_var( $wpdb->prepare(
                            "SELECT COUNT(*) FROM {$wpdb->prefix}learndash_user_activity
                             WHERE user_id = %d AND course_id = %d AND activity_type = 'quiz'",
                            $current_user_id,
                            $course_id
                        ) );

                        if ( $attempted > 0 ) {
                            $this->delete_custom_exam_hierarchy( $course_id );
                        }
                    }
                }
            }
        }
    }

    /**
     * ============================================
     * ORIGINAL DELETION: Mark Quiz for Deletion
     * ============================================
     */
    public function mark_quiz_for_deletion( $data ) {
        if ( empty( $data['quiz']->ID ) || empty( $data['user']->ID ) ) {
            return;
        }

        $quiz_id = (int) $data['quiz']->ID;
        $user_id = (int) $data['user']->ID;

        // Check if it's a custom exam - meta is on the course, so walk up the hierarchy
        $is_custom = get_post_meta( $quiz_id, '_ceb_custom_exam', true );

        if ( ! $is_custom ) {
            $lesson_id = (int) get_post_field( 'post_parent', $quiz_id );
            if ( ! $lesson_id ) {
                $lesson_id = (int) get_post_meta( $quiz_id, 'lesson_id', true );
            }
            $course_id = $lesson_id ? (int) get_post_field( 'post_parent', $lesson_id ) : 0;
            if ( ! $course_id ) {
                $course_id = (int) get_post_meta( $quiz_id, 'course_id', true );
            }
            if ( $course_id ) {
                $is_custom = get_post_meta( $course_id, '_ceb_custom_exam', true );
            }
        }

        if ( ! $is_custom ) {
            return;
        }

        // Store quiz ID for deletion
        update_user_meta( $user_id, '_ceb_exam_pending_delete', $quiz_id );
    }

    /**
     * ============================================
     * ORIGINAL DELETION: Check Quiz Deletion
     * ============================================
     */
    public function check_quiz_deletion() {
        if ( ! is_user_logged_in() ) {
            return;
        }

        $user_id = get_current_user_id();
        $quiz_id = (int) get_user_meta( $user_id, '_ceb_exam_pending_delete', true );

        if ( ! $quiz_id ) {
            return;
        }

        // Still on the quiz page - don't delete yet
        if ( is_singular( 'sfwd-quiz' ) && get_the_ID() === $quiz_id ) {
            return;
        }

        // On the custom exam course page (e.g. LearnDash redirected here after quiz) -
        // preserve the flag so check_url_based_deletion can fire when user navigates away.
        if ( is_singular( 'sfwd-courses' ) ) {
            $current_slug = get_post_field( 'post_name', get_the_ID() );
            if ( strpos( $current_slug, 'custom-exams-user-' ) === 0 ) {
                return;
            }
        }

        // User has navigated somewhere else entirely - clear flag and delete full hierarchy
        delete_user_meta( $user_id, '_ceb_exam_pending_delete' );

        if ( ! get_post( $quiz_id ) ) {
            return;
        }

        // Walk up from quiz to resolve the course, then delete the full hierarchy
        $lesson_id = (int) get_post_field( 'post_parent', $quiz_id );
        if ( ! $lesson_id ) {
            $lesson_id = (int) get_post_meta( $quiz_id, 'lesson_id', true );
        }
        $course_id = $lesson_id ? (int) get_post_field( 'post_parent', $lesson_id ) : 0;
        if ( ! $course_id ) {
            $course_id = (int) get_post_meta( $quiz_id, 'course_id', true );
        }
        if ( ! $course_id && $lesson_id ) {
            $course_id = (int) get_post_meta( $lesson_id, 'course_id', true );
        }

        if ( $course_id && get_post_meta( $course_id, '_ceb_custom_exam', true ) ) {
            $this->delete_custom_exam_hierarchy( $course_id );
        }
       
    }

    /**
     * ============================================
     * HELPER: Check if URL matches custom exam pattern
     * ============================================
     */
    private function is_custom_exam_url( $url, $user_id ) {
        
        $pattern = '/\/courses\/custom-exams-user-' . preg_quote( $user_id, '/' ) . '(?:-\d+)?\//';
        $matches = preg_match( $pattern, $url );
        
        return $matches === 1;
    }

    /**
     * ============================================
     * HELPER: Extract course slug from URL
     * ============================================
     */
    private function extract_course_slug_from_url( $url ) {
        // Extract: custom-exams-user-{USER_ID} or custom-exams-user-{USER_ID}-{NUMBER}
        if ( preg_match( '/\/courses\/(custom-exams-user-\d+(?:-\d+)?)\//', $url, $matches ) ) {
            return $matches[1];
        }
        return null;
    }

    /**
     * ============================================
     * HELPER: Verify course ownership
     * ============================================
     */
    private function verify_user_ownership( $course_id, $user_id ) {
        $course_slug = get_post_field( 'post_name', $course_id );
        $pattern = '/^custom-exams-user-' . preg_quote( $user_id, '/' ) . '(?:-\d+)?$/';
        $is_owner = preg_match( $pattern, $course_slug ) === 1;
        
        return $is_owner;
    }

    /**
     * HELPER: Delete custom exam hierarchy
     */
    private function delete_custom_exam_hierarchy( $course_id ) {
            global $wpdb;
            
            // Get all lessons for this course
            // Method 1: lessons whose post_parent is the course
            $lessons_by_parent = $wpdb->get_col( $wpdb->prepare( "
                SELECT ID FROM {$wpdb->posts}
                WHERE post_type = 'sfwd-lessons'
                AND post_parent = %d
                AND post_status != 'trash'
            ", $course_id ) );

            // Method 2: lessons linked via 'course_id' postmeta (primary LearnDash relationship)
            $lessons_by_meta = $wpdb->get_col( $wpdb->prepare( "
                SELECT p.ID FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
                WHERE p.post_type = 'sfwd-lessons'
                AND p.post_status != 'trash'
                AND pm.meta_key = 'course_id'
                AND pm.meta_value = %d
            ", $course_id ) );

            // Method 3: lessons linked via '_ld_course' postmeta (newer LearnDash versions)
            $lessons_by_ld_meta = $wpdb->get_col( $wpdb->prepare( "
                SELECT p.ID FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
                WHERE p.post_type = 'sfwd-lessons'
                AND p.post_status != 'trash'
                AND pm.meta_key = '_ld_course'
                AND pm.meta_value = %d
            ", $course_id ) );

            $lessons = array_filter( array_unique( array_merge( $lessons_by_parent, $lessons_by_meta, $lessons_by_ld_meta ) ) );
            
            foreach ( $lessons as $lesson_id ) {
                // Method 1: Get quizzes by post_parent
                $quizzes_by_parent = $wpdb->get_col( $wpdb->prepare( "
                    SELECT ID FROM {$wpdb->posts}
                    WHERE post_type = 'sfwd-quiz'
                    AND post_parent = %d
                    AND post_status != 'trash'
                ", $lesson_id ) );
                
                // Method 2: Get quizzes by meta relationship
                $quizzes_by_meta = $wpdb->get_col( $wpdb->prepare( "
                    SELECT post_id FROM {$wpdb->postmeta}
                    WHERE meta_key = 'lesson_id'
                    AND meta_value = %d
                ", $lesson_id ) );
                
                // Method 3: Get quizzes by ld_lesson meta
                $quizzes_by_ld_meta = $wpdb->get_col( $wpdb->prepare( "
                    SELECT post_id FROM {$wpdb->postmeta}
                    WHERE meta_key = 'ld_lesson_%d'
                    AND meta_value = %d
                ", $lesson_id, $lesson_id ) );
                
                // Merge all quiz IDs and remove duplicates
                $quizzes = array_unique( array_merge( $quizzes_by_parent, $quizzes_by_meta, $quizzes_by_ld_meta ) );
                
                // Delete all quizzes (CEB custom exams: remove ProQuiz data first to avoid orphans)
                foreach ( $quizzes as $quiz_id ) {
                    if ( get_post_type( $quiz_id ) !== 'sfwd-quiz' ) {
                        continue;
                    }
                    if ( get_post_meta( $quiz_id, '_ceb_custom_exam', true ) ) {
                        $result = CEB_Quiz_Creator::delete_quiz_completely( (int) $quiz_id );
                    } else {
                        $result = wp_delete_post( $quiz_id, true );
                    }
                }
                
                // Delete the lesson
                wp_delete_post( $lesson_id, true );
            }
            
            // Also check for quizzes directly associated with the course (not through lessons)
            $course_quizzes_by_parent = $wpdb->get_col( $wpdb->prepare( "
                SELECT ID FROM {$wpdb->posts}
                WHERE post_type = 'sfwd-quiz'
                AND post_parent = %d
                AND post_status != 'trash'
            ", $course_id ) );
            
            $course_quizzes_by_meta = $wpdb->get_col( $wpdb->prepare( "
                SELECT post_id FROM {$wpdb->postmeta}
                WHERE meta_key = 'course_id'
                AND meta_value = %d
            ", $course_id ) );
            
            $course_quizzes_by_ld_meta = $wpdb->get_col( $wpdb->prepare( "
                SELECT post_id FROM {$wpdb->postmeta}
                WHERE meta_key = '_ld_course'
                AND meta_value = %d
            ", $course_id ) );
            
            $course_quizzes = array_unique( array_merge( $course_quizzes_by_parent, $course_quizzes_by_meta, $course_quizzes_by_ld_meta ) );
            
            foreach ( $course_quizzes as $quiz_id ) {
                if ( get_post_type( $quiz_id ) !== 'sfwd-quiz' ) {
                    continue;
                }
                if ( get_post_meta( $quiz_id, '_ceb_custom_exam', true ) ) {
                    $result = CEB_Quiz_Creator::delete_quiz_completely( (int) $quiz_id );
                } else {
                    $result = wp_delete_post( $quiz_id, true );
                }
            }
            
            // Delete the course
            wp_delete_post( $course_id, true );
        }

    /**
     * ============================================
     * HELPER: Get all questions user has access to
     * ============================================
     */
    private function get_user_questions( $user_id ) {
        global $wpdb;
        
        // Get all courses user is enrolled in
        $enrolled_courses = learndash_user_get_enrolled_courses( $user_id );
        
        if ( empty( $enrolled_courses ) ) {
            return array();
        }
        
        $all_questions = array();
        
        foreach ( $enrolled_courses as $course_id ) {
            
            // Get course quizzes
            $course_quiz_ids = learndash_get_course_quiz_list( $course_id );
            foreach ( $course_quiz_ids as $quiz ) {
                $quiz_id = is_array( $quiz ) ? $quiz['id'] : $quiz;
                $questions = $this->get_questions_from_quiz( $quiz_id );
                $all_questions = array_merge( $all_questions, $questions );
            }
            
            // Get lessons
            $lessons = learndash_get_course_lessons_list( $course_id );
            foreach ( $lessons as $lesson ) {
                $lesson_id = $lesson['id'];
                
                // Get lesson quizzes
                $lesson_quiz_ids = learndash_get_lesson_quiz_list( $lesson_id );
                foreach ( $lesson_quiz_ids as $quiz ) {
                    $quiz_id = is_array( $quiz ) ? $quiz['id'] : $quiz;
                    $questions = $this->get_questions_from_quiz( $quiz_id );
                    $all_questions = array_merge( $all_questions, $questions );
                }
                
                // Get topics
                $topics = learndash_get_topic_list( $lesson_id, $course_id );
                foreach ( $topics as $topic ) {
                    $topic_id = $topic->ID;
                    
                    $topic_quiz_ids = learndash_get_lesson_quiz_list( $topic_id );
                    foreach ( $topic_quiz_ids as $quiz ) {
                        $quiz_id = is_array( $quiz ) ? $quiz['id'] : $quiz;
                        $questions = $this->get_questions_from_quiz( $quiz_id );
                        $all_questions = array_merge( $all_questions, $questions );
                    }
                }
            }
        }
        
        // Remove duplicates
        $unique_questions = array_values( array_unique( $all_questions, SORT_REGULAR ) );
        
        return $unique_questions;
    }

    /**
     * ============================================
     * HELPER: Get questions from a quiz
     * ============================================
     */
    private function get_questions_from_quiz( $quiz_id ) {
        $quiz_questions = learndash_get_quiz_questions( $quiz_id );
        
        if ( empty( $quiz_questions ) ) {
            return array();
        }
        
        $questions = array();
        
        foreach ( $quiz_questions as $question ) {
            $question_id = is_array( $question ) ? $question['id'] : $question;
            $question_post = get_post( $question_id );
            
            if ( $question_post ) {
                $questions[] = array(
                    'id' => $question_id,
                    'title' => $question_post->post_title,
                    'content' => $question_post->post_content
                );
            }
        }
        
        return $questions;
    }
}

// ============================================
// HELPER FUNCTIONS (Keep outside class)
// ============================================

function ceb_is_noise_category( $term_name ) {
    $noise_keywords = array(
        'hello',
        'elementor',
        'theme',
        'child',
        'product',
        'template',
        'default',
    );

    $name = strtolower( $term_name );

    foreach ( $noise_keywords as $keyword ) {
        if ( strpos( $name, $keyword ) !== false ) {
            return true;
        }
    }

    return false;
}

function ceb_get_proquiz_ids_from_questions( array $question_ids ) {
    global $wpdb;

    if ( empty( $question_ids ) ) {
        return array();
    }

    $placeholders = implode( ',', array_fill( 0, count( $question_ids ), '%d' ) );

    $pro_question_ids = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->postmeta}
            WHERE meta_key = '_question_pro_id' AND post_id IN ($placeholders)",
            $question_ids
        )
    );

    if ( empty( $pro_question_ids ) ) {
        return array();
    }

    $pq_placeholders = implode( ',', array_fill( 0, count( $pro_question_ids ), '%d' ) );
    $pq_table = $wpdb->base_prefix . 'wp_pro_quiz_question';

    $quiz_ids = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT DISTINCT quiz_id FROM {$pq_table} WHERE id IN ($pq_placeholders)",
            $pro_question_ids
        )
    );

    return array_map( 'intval', $quiz_ids );
}

function ceb_build_pool_stats_from_question_ids( $user_id, array $question_ids ) {
    $states = ceb_get_question_current_states( $user_id, $question_ids );

    $correct = 0;
    $incorrect = 0;

    foreach ( $states as $state ) {
        if ( $state === 'correct' ) {
            $correct++;
        } elseif ( $state === 'incorrect' ) {
            $incorrect++;
        }
    }

    $unused = max( 0, count( $question_ids ) - ( $correct + $incorrect ) );

    return array(
        'correct'   => $correct,
        'incorrect' => $incorrect,
        'unused'    => $unused,
        'all'       => count( $question_ids ),
    );
}

function ceb_get_question_current_states( $user_id, array $question_ids ) {
    global $wpdb;

    if ( empty( $question_ids ) ) {
        return array();
    }

    $placeholders = implode( ',', array_fill( 0, count( $question_ids ), '%d' ) );
    $stat_table = $wpdb->base_prefix . 'wp_pro_quiz_statistic';
    $ref_table  = $wpdb->base_prefix . 'wp_pro_quiz_statistic_ref';

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT s.question_post_id, s.correct_count, s.incorrect_count
            FROM {$stat_table} s
            INNER JOIN {$ref_table} r ON r.statistic_ref_id = s.statistic_ref_id
            WHERE r.user_id = %d AND s.question_post_id IN ($placeholders)
            ORDER BY r.create_time DESC",
            array_merge( array( $user_id ), $question_ids )
        )
    );

    $states = array();

    foreach ( $rows as $row ) {
        $qid = (int) $row->question_post_id;

        if ( isset( $states[$qid] ) ) {
            continue;
        }

        if ( $row->correct_count > 0 ) {
            $states[$qid] = 'correct';
        } elseif ( $row->incorrect_count > 0 ) {
            $states[$qid] = 'incorrect';
        }
    }

    return $states;
}

function ceb_build_category_counters( $user_id ) {
    $question_ids = CEB_Question_Bank::get_user_questions( $user_id );

    $categories = array(
        'top'    => array(),
        'middle' => array(),
        'bottom' => array(),
    );

    foreach ( $question_ids as $qid ) {
        $top = get_post_meta( $qid, 'parent_category', true );
        if ( ! empty( $top ) ) {
            $categories['top'][ $top ] = ( $categories['top'][ $top ] ?? 0 ) + 1;
        }

        global $wpdb;
        $cat_id = (int) get_post_meta( $qid, 'question_pro_category', true );
        if ( $cat_id > 0 ) {
            $table = $wpdb->prefix . 'wp_pro_quiz_category';
            $middle = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT category_name FROM {$table} WHERE category_id = %d",
                    $cat_id
                )
            );

            if ( $middle && ! ceb_is_noise_category( $middle ) ) {
                $categories['middle'][ $middle ] = ( $categories['middle'][ $middle ] ?? 0 ) + 1;
            }
        }

        $bottom = get_post_meta( $qid, 'subcategory_1', true );
        if ( ! empty( $bottom ) ) {
            $categories['bottom'][ $bottom ] = ( $categories['bottom'][ $bottom ] ?? 0 ) + 1;
        }
    }

    return $categories;
}

function ceb_build_categories_from_questions( array $questions ) {
    $categories = array(
        'top'    => array(),
        'middle' => array(),
        'bottom' => array(),
    );

    foreach ( $questions as $q ) {
        if ( ! empty( $q['top'] ) ) {
            $categories['top'][ $q['top'] ] = ( $categories['top'][ $q['top'] ] ?? 0 ) + 1;
        }

        if ( ! empty( $q['middle'] ) ) {
            $categories['middle'][ $q['middle'] ] = ( $categories['middle'][ $q['middle'] ] ?? 0 ) + 1;
        }

        if ( ! empty( $q['bottom'] ) ) {
            $categories['bottom'][ $q['bottom'] ] = ( $categories['bottom'][ $q['bottom'] ] ?? 0 ) + 1;
        }
    }

    return $categories;
}

function ceb_clear_question_cache( $user_id ) {
    if ( ! $user_id ) {
        return;
    }

    delete_transient( 'ceb_question_stats_' . $user_id );
    delete_transient( 'ceb_question_data_' . $user_id );
}

// ============================================
// ACTION HOOKS
// ============================================

add_action( 'learndash_quiz_completed', function( $data ) {
    if ( empty( $data['user']->ID ) ) {
        return;
    }
    ceb_clear_question_cache( $data['user']->ID );
});

add_action( 'ld_added_group_access', 'ceb_clear_question_cache', 10, 2 );
add_action( 'ld_removed_group_access', 'ceb_clear_question_cache', 10, 2 );

add_action( 'woocommerce_order_status_completed', function( $order_id ) {
    if ( ! function_exists( 'wc_get_order' ) ) {
        return;
    }

    $order = wc_get_order( $order_id );
    if ( $order && $order->get_user_id() ) {
        ceb_clear_question_cache( $order->get_user_id() );
    }
});
