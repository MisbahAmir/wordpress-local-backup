<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CEB_Quiz_Creator {

    /* ==================================================
     * CREATE QUIZ (LearnDash-safe)
     * ================================================== */
    public static function create_quiz( array $question_ids, array $settings ) {

        if ( empty( $question_ids ) || ! is_user_logged_in() ) {
            return new WP_Error( 'invalid', 'Invalid data' );
        }

        /* ----------------------------------------------
         * Limit questions if needed
         * ---------------------------------------------- */
       
        $total = isset( $settings['total'] ) ? (int) $settings['total'] : 0;

        /* ----------------------------------------------
        * Split equally across user-selected categories
         * then slice to $total - per scope requirement
        * ---------------------------------------------- */
        if ( $total > 0 && count( $question_ids ) > $total ) {

            // Use selected categories from settings if provided
            $selected_cats = ! empty( $settings['categories'] )
                ? array_map( 'intval', (array) $settings['categories'] )
                : array();

            // Group questions by their matching selected category (date order preserved)
            $category_groups = array();

            foreach ( $question_ids as $post_id ) {
                $terms = wp_get_post_terms( $post_id, 'ld_question_category', array( 'fields' => 'ids' ) );

                $matched_cat = 'uncategorized';

                if ( ! empty( $selected_cats ) && ! empty( $terms ) ) {
                    // Find which selected category this question belongs to
                    $intersection = array_intersect( $terms, $selected_cats );
                    if ( ! empty( $intersection ) ) {
                        $matched_cat = reset( $intersection );
                    }
                } elseif ( ! empty( $terms ) ) {
                    $matched_cat = $terms[0];
                }

                $category_groups[ $matched_cat ][] = $post_id;
            }

            $num_cats  = count( $category_groups );
            $per_cat   = $num_cats > 0 ? floor( $total / $num_cats ) : $total;
            $remainder = $total - ( $per_cat * $num_cats );

            $question_ids   = array();
            $leftover_pool  = array(); // Collect unused questions for redistribution

            foreach ( $category_groups as $cat_key => $cat_questions ) {
                $take = $per_cat;
                if ( $remainder > 0 ) {
                    $take++;
                    $remainder--;
                }

                $available = count( $cat_questions );

                if ( $available >= $take ) {
                    // Category has enough - take what we need
                    $question_ids = array_merge(
                        $question_ids,
                        array_slice( $cat_questions, 0, $take )
                    );
                } else {
                    // Category is short - take all, save deficit for redistribution
                    $question_ids  = array_merge( $question_ids, $cat_questions );
                    $leftover_pool = array_merge(
                        $leftover_pool,
                        array_slice( $cat_questions, $available ) // empty but consistent
                    );
                }
            }

            // Fill any remaining slots from leftover pool (maintains date order)
            $still_needed = $total - count( $question_ids );
            if ( $still_needed > 0 && ! empty( $leftover_pool ) ) {
                $question_ids = array_merge(
                    $question_ids,
                    array_slice( $leftover_pool, 0, $still_needed )
                );
            }

        }

        // Oldest first: sort by post date so display shows earlier questions first
        if ( ! empty( $question_ids ) ) {
            $date_by_id = array();
            foreach ( $question_ids as $pid ) {
                $date_by_id[ $pid ] = get_post_field( 'post_date', $pid );
            }
            usort( $question_ids, function( $a, $b ) use ( $date_by_id ) {
                $da = $date_by_id[ $a ] ?? '';
                $db = $date_by_id[ $b ] ?? '';
                if ( $da === $db ) {
                    return (int) $a <=> (int) $b;
                }
                return strcmp( $da, $db );
            } );
        }

        $user_id  = get_current_user_id();

        $course_id = self::get_or_create_user_course( $user_id );
        if ( is_wp_error( $course_id ) ) {
            return $course_id;
        }

        $lesson_id = self::get_or_create_user_lesson( $course_id, $user_id );
        if ( is_wp_error( $lesson_id ) ) {
            return $lesson_id;
        }


        /* ----------------------------------------------
         * 1. Create LearnDash Quiz Post
         * ---------------------------------------------- */
        $quiz_id = wp_insert_post( array(
            'post_type'   => 'sfwd-quiz',
            'post_status' => 'private',
            'post_title'  => 'Custom Exam - ' . current_time( 'Ymd-His' ),
            'post_author' => $user_id,
        ) );

        if ( is_wp_error( $quiz_id ) ) {
            return $quiz_id;
        }

        
        // MARK AS AUTO-DELETABLE CUSTOM EXAM
        update_post_meta($quiz_id, '_ceb_custom_exam', 1);
        update_post_meta($quiz_id, '_ceb_created_time', current_time('timestamp'));
        update_post_meta($quiz_id, '_ceb_deletion_scheduled', 0);
        update_post_meta($course_id, '_ceb_custom_exam', 1);
        update_post_meta($course_id, '_ceb_created_time', current_time('timestamp'));
        /* ----------------------------------------------
         * 2. Attach Course + Lesson
         * ---------------------------------------------- */
        foreach ( [
            'course_id'  => $course_id,
            'lesson_id'  => $lesson_id,
            '_ld_course' => $course_id,
            '_ld_lesson' => $lesson_id,
        ] as $key => $value ) {
            update_post_meta( $quiz_id, $key, $value );
        }

        /* ----------------------------------------------
         * 3. Create ProQuiz Quiz (Required)
         * ---------------------------------------------- */
        $quiz_mapper = new WpProQuiz_Model_QuizMapper();
        $quiz_model  = new WpProQuiz_Model_Quiz();

        $review_mode = ! empty( $settings['review_mode'] );
        $is_timed    = ! empty( $settings['timed'] );
        $time_limit  = absint( $settings['time_limit'] ?? 0 );

        $quiz_model->setName( get_the_title( $quiz_id ) );
        $quiz_model->setText( '' );
        $quiz_model->setHideResultCorrectQuestion( false );
        $quiz_model->setHideResultQuizTime( false );
        $quiz_model->setAnswerRandom( false );
        $quiz_model->setQuestionRandom( false );
        $quiz_model->setSortCategories( false );        // Custom Question Ordering OFF (use ProQuiz sort = upload date)
        $quiz_model->setNumberedAnswer( false );        // Question Numbering: On
        $quiz_model->setShowReviewQuestion( true );    // Question Overview Table: On
        $quiz_model->setSkipButton( true );            // Skip Question: On
        $quiz_model->setShowPoints( false );            // Additional Question Options: On
        $quiz_model->setShowCategory( false );          // Question Position: On
        $quiz_model->setShowAverageResult( false );     // Exam Summary: On
        $quiz_model->setShowCategoryScore( true );     // Category Score: On
        $quiz_model->setResultGradeEnabled( true );    // Results Message: On
        $quiz_model->setPassPercentage( 0 );           // Passing Score: 0%
        $quiz_model->setShowMaxQuestion( false );      // OFF so frontend uses fetchAll($quiz) = builder order (no shuffle)
        $quiz_model->setShowMaxQuestionValue( count( $question_ids ) );

        // Review Mode: show answer after each question.
        // QUIZ_MODUS_CHECK (value 2) = "Shows right or wrong after each question"
        // QUIZ_MODUS_NORMAL (value 0) = "All graded at the end" (default)
        // This is the only ProQuiz-level control for this behaviour.
        if ( $review_mode ) {
            $quiz_model->setQuizModus( WpProQuiz_Model_Quiz::QUIZ_MODUS_CHECK );
        } else {
            $quiz_model->setQuizModus( WpProQuiz_Model_Quiz::QUIZ_MODUS_NORMAL );
        }

        // Timed Mode.
        if ( $is_timed && $time_limit > 0 ) {
            $quiz_model->setTimeLimit( $time_limit * 60 ); // Convert minutes to seconds.
            $quiz_model->setTimeLimitCookie( 0 );
        }

        

        $quiz_mapper->save( $quiz_model );

        $proquiz_id = (int) $quiz_model->getId();

    

        global $wpdb;
        update_post_meta( $quiz_id, 'quiz_pro_id',  $proquiz_id );
        update_post_meta( $quiz_id, '_quiz_pro_id', $proquiz_id );

        // Force Custom Question Ordering OFF in ProQuiz DB immediately so any LD sync reads correct values
        $wpdb->update(
            $wpdb->prefix . 'wp_pro_quiz_master',
            array( 'sort_categories' => 0, 'question_random' => 0 ),
            array( 'id' => $proquiz_id ),
            array( '%d', '%d' ),
            array( '%d' )
        );

        /* ----------------------------------------------
         * Required LearnDash quiz meta
         * ---------------------------------------------- */
       $sfwd_quiz_meta = array(
        'sfwd-quiz_quiz_pro'                      => $proquiz_id,
        'sfwd-quiz_course'                        => $course_id,
        'sfwd-quiz_lesson'                        => $lesson_id,
        'sfwd-quiz_repeats'                       => 0,
        'sfwd-quiz_passingpercentage'             => 0,
        'sfwd-quiz_showMaxQuestion'               => '',   // OFF so frontend uses builder order (no shuffle)
        'sfwd-quiz_showMaxQuestionValue'          => count( $question_ids ),
        'sfwd-quiz_showReviewQuestion'            => 'on',
        'sfwd-quiz_showAverageResult'             => '',
        'sfwd-quiz_disableAnswerMark'             => 0,
        'sfwd-quiz_skipButton'                    => 'on',
        'sfwd-quiz_showPoints'                    => '',
        'sfwd-quiz_showCategory'                  => '',
        'sfwd-quiz_numberedAnswer'                => '',
        'sfwd-quiz_showCategoryScore'             => 'on',
        'sfwd-quiz_resultGradeEnabled'            => 'on',
        'sfwd-quiz_custom_answer_message'         => 'You will not be able to revisit this specific exam. Make sure to review the answer explanations below.',
        'sfwd-quiz_custom_sorting'      => '',   // OFF so frontend uses ProQuiz sort order (upload date)
        'sfwd-quiz_sort_questions_by_category'    => '',
        'sfwd-quiz_randomize_question_order'      => '',  // Empty = OFF
    );

        $sfwd_quiz_meta['quiz_quiz_modus'] = $review_mode ? 2 : 0;
        
        // Timed Mode via LearnDash meta.
        if ( $is_timed && $time_limit > 0 ) {
            $sfwd_quiz_meta['quiz_time_limit_val'] = $time_limit * 60; // seconds
            $sfwd_quiz_meta['quiz_timelimit']      = 'on';
        }

        update_post_meta( $quiz_id, '_sfwd-quiz', $sfwd_quiz_meta );
        // Custom Question Ordering OFF so frontend respects ProQuiz sort (upload date)
        update_post_meta( $quiz_id, '_ceb_quiz_custom_sorting', '' );

        if ( function_exists( 'learndash_update_setting' ) ) {
            learndash_update_setting( $quiz_id, 'quiz_pro', $proquiz_id );
            learndash_update_setting( $quiz_id, 'course',   $course_id );
            learndash_update_setting( $quiz_id, 'lesson',   $lesson_id );
            learndash_update_setting( $quiz_id, 'repeats',  0 );
            learndash_update_setting( $quiz_id, 'quiz_passingpercentage',         0 );
            learndash_update_setting( $quiz_id, 'quiz_showMaxQuestion',           '' );
            learndash_update_setting( $quiz_id, 'quiz_showMaxQuestionValue',      count( $question_ids ) );
            learndash_update_setting( $quiz_id, 'quiz_showReviewQuestion',        'on' );
            learndash_update_setting( $quiz_id, 'quiz_showAverageResult',         '' );
            learndash_update_setting( $quiz_id, 'quiz_skipButton',                'on' );
            learndash_update_setting( $quiz_id, 'quiz_showPoints',                '' );
            learndash_update_setting( $quiz_id, 'quiz_showCategory',              '' );
            learndash_update_setting( $quiz_id, 'quiz_numberedAnswer',            '' );
            learndash_update_setting( $quiz_id, 'quiz_showCategoryScore',         'on' );
            learndash_update_setting( $quiz_id, 'quiz_resultGradeEnabled',        'on' );
            learndash_update_setting( $quiz_id, 'custom_sorting', '' );
            learndash_update_setting( $quiz_id, 'sort_questions_by_category', '' );
           

            
           
            learndash_update_setting( $quiz_id, 'quiz_quiz_modus', $review_mode ? 2 : 0 );

    
            if ( $is_timed && $time_limit > 0 ) {
                learndash_update_setting( $quiz_id, 'quiz_time_limit_val', $time_limit * 60 );
                learndash_update_setting( $quiz_id, 'quiz_timelimit', 'on' );
            } else {
                learndash_update_setting( $quiz_id, 'quiz_timelimit', '' );
            }
        }

        /* ----------------------------------------------
         * 4. Attach Existing ProQuiz Questions ONLY
         * ---------------------------------------------- */
        $qm       = new WpProQuiz_Model_QuestionMapper();
        $assigned = 0;
        $original_pro_ids = array(); // Store the original mappings.
        $new_pro_ids = array(); // Store the new cloned question IDs.

        foreach ( $question_ids as $post_id ) {
        global $wpdb;

         // Step 1: Try both meta key variants.
        $pro_qid = (int) get_post_meta( $post_id, '_question_pro_id', true );
        if ( ! $pro_qid ) {
            $pro_qid = (int) get_post_meta( $post_id, 'question_pro_id', true );
        }

        // Step 2: Validate it actually exists in ProQuiz table with answers.
        if ( $pro_qid ) {
            $valid = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}wp_pro_quiz_question
                WHERE id = %d AND answer_data != 'N;'",
                $pro_qid
            ) );

            if ( ! $valid ) {
                $pro_qid = 0; // force fallback
            }
        }

        // Step 3: Fallback - match by question content (trimmed).
        if ( ! $pro_qid ) {
            $question_text = trim( get_post_field( 'post_content', $post_id ) );
            $pro_qid = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}wp_pro_quiz_question
            WHERE TRIM(question) = %s
            AND answer_data != 'N;'
            ORDER BY id ASC
            LIMIT 1",
            $question_text
            ) );
        }

        if ( ! $pro_qid ) {
            continue;
        }

            //  working regarding the original mapping saving
            $original_pro_ids[ $post_id ] = get_post_meta( $post_id, '_question_pro_id', true );

            // ONLY change quiz_id - do not touch answers or type
           global $wpdb;

            $original = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}wp_pro_quiz_question WHERE id = %d",
                    $pro_qid
                ),
                ARRAY_A
            );

            if ( ! $original ) {
                continue;
            }

            // Remove primary key
            unset( $original['id'] );

            // Assign to new quiz
            $original['quiz_id']    = $proquiz_id;
            $original['previous_id'] = $pro_qid;

            // Maintain ordering
            $original['sort'] = $assigned + 1;

            // Insert cloned question
            $wpdb->insert(
                "{$wpdb->prefix}wp_pro_quiz_question",
                $original
            );

            $new_question_id = $wpdb->insert_id;

            // Force WpProQuiz to rebuild internal answer objects.
            $qm = new WpProQuiz_Model_QuestionMapper();
            $cloned_q = $qm->fetch( $new_question_id );

            if ( $cloned_q ) {
                $qm->save( $cloned_q );
            }

            // Store mapping: WordPress post ID to NEW cloned ProQuiz question ID.
            $new_pro_ids[ $post_id ] = $new_question_id;
            
            $assigned++;
        }

        // Warn if we dropped questions
        if ( $assigned < count( $question_ids ) ) {
            $dropped = count( $question_ids ) - $assigned;
        }
        // REQUIRED: Sync questions with LearnDash Exam Builder
        if ( function_exists( 'learndash_update_quiz_questions' ) ) {

            // LearnDash expects ProQuiz IDs, not WP question IDs
            $ordered_pro_ids = array_values( $new_pro_ids );

            learndash_update_quiz_questions( $quiz_id, $ordered_pro_ids );

            // Clear LearnDash caches
            delete_transient( 'learndash_quiz_' . $quiz_id );
            if ( function_exists( 'learndash_delete_quiz_question_list' ) ) {
                learndash_delete_quiz_question_list( $quiz_id );
            }

        }

        $sfwd_meta = get_post_meta( $quiz_id, '_sfwd-quiz', true );
        if ( ! is_array( $sfwd_meta ) ) {
            $sfwd_meta = array();
        }

        $sfwd_meta['sfwd-quiz_custom_sorting'] = '';
        $sfwd_meta['sfwd-quiz_sort_questions_by_category'] = '';

        update_post_meta($quiz_id, '_sfwd-quiz', $sfwd_meta);

        if (function_exists('learndash_update_setting')) {
            learndash_update_setting($quiz_id, 'custom_sorting', '');
            learndash_update_setting($quiz_id, 'sort_questions_by_category', '');
        }
        /* ----------------------------------------------
         * 5. Cache question mapping for LearnDash Admin
         * CRITICAL: Map WP post IDs to NEW ProQuiz question IDs
         * ---------------------------------------------- */
        $ld_question_map = array();
        $sort = 1;
        foreach ( $question_ids as $post_id ) {
            if ( ! isset( $new_pro_ids[ $post_id ] ) ) {
                continue;
            }
            $pro_question_id = $new_pro_ids[ $post_id ];
            $ld_question_map[ $post_id ] = $pro_question_id;

            $wpdb->update(
                "{$wpdb->prefix}wp_pro_quiz_question",
                array( 'sort' => $sort ),
                array( 'id' => $pro_question_id ),
                array( '%d' ),
                array( '%d' )
            );
            $sort++;
        }

        update_post_meta( $quiz_id, 'ld_quiz_questions', $ld_question_map );

        /* ----------------------------------------------
         * 6. Restore original _question_pro_id mappings
         * CRITICAL: Do not corrupt source question metadata
         * ---------------------------------------------- */
        foreach ( $original_pro_ids as $post_id => $original_pro_id ) {
            if ( ! empty( $original_pro_id ) ) {
                update_post_meta( $post_id, '_question_pro_id', $original_pro_id );
            }
        }
        
        
        /* ----------------------------------------------
        * 7. Re-save ProQuiz model via mapper AFTER all LD operations
        * Raw SQL was hitting wrong table name. Use the mapper instead.
        * ---------------------------------------------- */

        // Re-fetch and re-save using the mapper (uses correct internal table name)
        $quiz_mapper_final = new WpProQuiz_Model_QuizMapper();
        $final_model = $quiz_mapper_final->fetch( $proquiz_id );

        if ( $final_model ) {
            $final_model->setShowMaxQuestion( false );
            $final_model->setShowMaxQuestionValue( count( $question_ids ) );
            $final_model->setNumberedAnswer( false );
            $final_model->setShowReviewQuestion( true );
            $final_model->setSkipButton( true );
            $final_model->setShowPoints( false );
            $final_model->setShowCategory( false );
            $final_model->setShowAverageResult( false );
            $final_model->setShowCategoryScore( true );
            $final_model->setResultGradeEnabled( true );
            $final_model->setQuestionRandom( false );
            if ( $review_mode ) {
                $final_model->setQuizModus( WpProQuiz_Model_Quiz::QUIZ_MODUS_CHECK );
            }

            $quiz_mapper_final->save( $final_model );

            // FINAL DB UPDATE - must run last after all hooks/syncs
            global $wpdb;
            $updated = $wpdb->update(
                "{$wpdb->prefix}wp_pro_quiz_master",
                array(
                    'show_max_question'       => 0,
                    'show_max_question_value' => count( $question_ids ),
                    'numbered_answer'         => 0,
                    'show_review_question'    => 1,
                    'show_points'             => 0,
                    'show_category'           => 1,
                    'show_average_result'     => 0,
                    'show_category_score'     => 1,
                    'result_grade_enabled'    => 1,
                    'skip_question_disabled'  => 0,
                    'sort_categories'        => 0,
                    'question_random'        => 0,
                ),
                array( 'id' => $proquiz_id ),
                array( '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%d' ),
                array( '%d' )
            );
        }

        // Also force LD post meta
        $sfwd_meta = get_post_meta( $quiz_id, '_sfwd-quiz', true );
        if ( ! is_array( $sfwd_meta ) ) {
            $sfwd_meta = array();
        }
        $sfwd_meta['sfwd-quiz_showMaxQuestion']      = '';
        $sfwd_meta['sfwd-quiz_showMaxQuestionValue'] = count( $question_ids );
        $sfwd_meta['sfwd-quiz_numberedAnswer']       = 'on';
        $sfwd_meta['sfwd-quiz_showReviewQuestion']   = 'on';
        $sfwd_meta['sfwd-quiz_custom_sorting']       = '';
        $sfwd_meta['sfwd-quiz_sort_questions_by_category'] = '';
        $sfwd_meta['sfwd-quiz_randomize_question_order'] = '';
        update_post_meta( $quiz_id, '_sfwd-quiz', $sfwd_meta );

        /* ----------------------------------------------
         * 8. Diagnostics (Safe to remove later)
         * ---------------------------------------------- */
        global $wpdb;

        global $wpdb;

        // 1. Check ProQuiz master table raw values
        $master_row = $wpdb->get_row( $wpdb->prepare(
            "SELECT show_max_question, show_max_question_value, numbered_answer, skip_question_disabled, show_points
            FROM {$wpdb->prefix}wp_pro_quiz_master WHERE id = %d",
            $proquiz_id
        ), ARRAY_A );
       // Run after all WP hooks complete: force Custom Question Ordering OFF + Show Max Question OFF
        $final_quiz_id        = $quiz_id;
        $final_proquiz_id     = $proquiz_id;
        $final_question_count = count( $question_ids );

        add_action( 'shutdown', function() use ( $final_quiz_id, $final_proquiz_id, $final_question_count ) {
            global $wpdb;

            $sfwd_meta = get_post_meta( $final_quiz_id, '_sfwd-quiz', true );
            if ( ! is_array( $sfwd_meta ) ) {
                $sfwd_meta = array();
            }
            $sfwd_meta['sfwd-quiz_custom_sorting'] = '';
            $sfwd_meta['sfwd-quiz_sort_questions_by_category'] = '';
            update_post_meta( $final_quiz_id, '_sfwd-quiz', $sfwd_meta );
            update_post_meta( $final_quiz_id, '_ceb_quiz_custom_sorting', '' );

            $wpdb->update(
                "{$wpdb->prefix}wp_pro_quiz_master",
                array(
                    'show_max_question'               => 0,
                    'show_max_question_value'         => $final_question_count,
                    'numbered_answer'                 => 0,
                    'show_review_question'            => 1,
                    'show_points'                     => 0,
                    'show_category'                   => 0,
                    'show_average_result'             => 0,
                    'show_category_score'             => 1,
                    'result_grade_enabled'            => 1,
                    'skip_question_disabled'          => 0,
                    'sort_categories'                 => 0,   // Custom Question Ordering OFF
                    'question_random'                 => 0,
                    'hide_question_numbering'         => 0,
                    'hide_question_position_overview' => 0,
                ),
                array( 'id' => $final_proquiz_id ),
                array( '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%d' ),
                array( '%d' )
            );

        } );

        return get_permalink( $quiz_id );
    }

    private static function get_or_create_user_course( $user_id ) {

    $course_id = (int) get_user_meta( $user_id, '_ceb_custom_course_id', true );

    if ( $course_id ) {
        $status = get_post_status( $course_id );

        if ( $status === 'publish' &&
            (int) get_post_field( 'post_author', $course_id ) === (int) $user_id ) {

            return $course_id;
        }

        // Important: cleanup bad reference
        delete_user_meta( $user_id, '_ceb_custom_course_id' );
    }


    // Create course
    $course_id = wp_insert_post( array(
        'post_type'   => 'sfwd-courses',
        'post_status' => 'private',
        'post_title'  => 'Custom Exams - User #' . $user_id,
        'post_author' => $user_id,
    ) );

    if ( is_wp_error( $course_id ) ) {
        return $course_id;
    }

    // Store mapping
    update_user_meta( $user_id, '_ceb_custom_course_id', $course_id );

    // REQUIRED LearnDash access config.
    update_post_meta( $course_id, '_sfwd-courses', array(
        'sfwd-courses_course_price_type' => 'closed',
        'sfwd-courses_course_price'      => '',
        'sfwd-courses_course_access_list'=> (string) $user_id,
    ) );

    // Hide course from listings.
    update_post_meta( $course_id, '_ld_hide_course', 1 );
    update_post_meta( $course_id, '_ceb_internal', 1 );
    update_post_meta( $course_id, '_ld_course_disable_content_table', 1 );

    // Enroll user
    if ( function_exists( 'ld_update_course_access' ) ) {
        ld_update_course_access( $user_id, $course_id );
    }

    // Rebuild LD access cache.
    if ( function_exists( 'learndash_process_course_access_update' ) ) {
        learndash_process_course_access_update( $user_id, $course_id );
    }

    return $course_id;
}

private static function get_or_create_user_lesson( $course_id, $user_id ) {

    $lesson_id = (int) get_user_meta( $user_id, '_ceb_custom_lesson_id', true );

    if ( $lesson_id ) {
        $status = get_post_status( $lesson_id );

        if ( $status === 'publish' ) {
            $attached_course = (int) get_post_meta( $lesson_id, '_ld_course', true );

            if ( $attached_course === (int) $course_id ) {
                return $lesson_id;
            }
        }

        delete_user_meta( $user_id, '_ceb_custom_lesson_id' );
    }



    $lesson_id = wp_insert_post( array(
        'post_type'   => 'sfwd-lessons',
        'post_status' => 'publish',
        'post_title'  => 'Generated Exams',
        'post_author' => $user_id,
        'post_parent' => $course_id,
    ) );
    if ( is_wp_error( $lesson_id ) ) {
        return $lesson_id;
    }
    update_post_meta( $lesson_id, '_ld_hide_lesson', 1 );
    update_post_meta( $lesson_id, '_ceb_internal', 1 );
    update_post_meta( $lesson_id, '_sfwd-lessons', array(
        'sfwd-lessons_visible_after'       => '',
        'sfwd-lessons_visible_after_specific_date' => '',
        'sfwd-lessons_lesson_disable_content_table' => 'on',
    ) );

    // Attach lesson to course
    update_post_meta( $lesson_id, 'course_id', $course_id );
    update_post_meta( $lesson_id, '_ld_course', $course_id );

    update_user_meta( $user_id, '_ceb_custom_lesson_id', $lesson_id );
    return $lesson_id;
}
/**
     * ==================================================
     * DELETE QUIZ COMPLETELY
     * ==================================================
     */
    public static function delete_quiz_completely($quiz_id) {
        if (!$quiz_id || get_post_type($quiz_id) !== 'sfwd-quiz') {
            return false;
        }
        
        global $wpdb;
        
        // 1. Get ProQuiz ID
        $proquiz_id = (int) get_post_meta($quiz_id, 'quiz_pro_id', true);
        
        if ($proquiz_id) {
            // 2. Get all cloned ProQuiz questions for this quiz
            $question_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}wp_pro_quiz_question 
                 WHERE quiz_id = %d AND previous_id != 0",
                $proquiz_id
            ));
            
            // 3. Delete each cloned ProQuiz question
            foreach ($question_ids as $q_id) {
                self::delete_proquiz_question($q_id);
            }

            // Do NOT delete statistic_ref / statistic rows: they drive the question pool
            // "Answered Correctly" / "Answered Incorrectly" counts in the exam builder.

            // 4. Delete ProQuiz quiz record from master table
            $wpdb->delete(
                "{$wpdb->prefix}wp_pro_quiz_master",
                array( 'id' => $proquiz_id ),
                array( '%d' )
            );
        }
        
        // 5. Delete WordPress quiz post and all its metadata
        wp_delete_post($quiz_id, true);
        
        return true;
    }
    
    /**
     * ==================================================
     * DELETE PROQUIZ QUESTION (CLONED ONLY)
     * ==================================================
     */
    private static function delete_proquiz_question($question_id) {
        global $wpdb;
        
        // Only delete if it's a cloned question (has previous_id)
        $is_cloned = $wpdb->get_var($wpdb->prepare(
            "SELECT previous_id FROM {$wpdb->prefix}wp_pro_quiz_question WHERE id = %d",
            $question_id
        ));
        
        if (!$is_cloned || $is_cloned == 0) {
            return;
        }
        
        // Delete the cloned question (statistics remain linked to original)
        $wpdb->delete(
            "{$wpdb->prefix}wp_pro_quiz_question",
            array( 'id' => $question_id ),
            array( '%d' )
        );
    }
}
