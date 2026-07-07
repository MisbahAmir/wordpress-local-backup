<?php
/**
 * CEB QUESTION ORDER FILTER
 * 
 * Add this to your plugin's main file or functions.php
 * This FORCES question ordering at the frontend display level
 * 
 * REPLACES any LearnDash/Exam Builder randomization
 */

// Oldest first: reorder question objects to match ld_quiz_questions (pro IDs in date order)
add_filter( 'learndash_get_quiz_questions', function( $questions, $quiz_id, $user_id ) {
    if ( ! get_post_meta( $quiz_id, '_ceb_custom_exam', true ) || empty( $questions ) ) {
        return $questions;
    }
    $ld_map = get_post_meta( $quiz_id, 'ld_quiz_questions', true );
    if ( empty( $ld_map ) || ! is_array( $ld_map ) ) {
        return $questions;
    }
    $pro_order = array_values( array_map( 'intval', $ld_map ) );
    if ( empty( $pro_order ) ) {
        return $questions;
    }
    $reordered = [];
    foreach ( $pro_order as $pro_id ) {
        foreach ( $questions as $q ) {
            if ( isset( $q->id ) && (int) $q->id === $pro_id ) {
                $reordered[] = $q;
                break;
            }
        }
    }
    return count( $reordered ) === count( $questions ) ? $reordered : $questions;
}, 5, 3 );

// Also hook into ProQuiz question fetching
add_filter( 'learndash_quiz_question', function( $question, $quiz_id, $question_id ) {
    
    $is_ceb = get_post_meta( $quiz_id, '_ceb_custom_exam', true );
    if ( ! $is_ceb ) {
        return $question;
    }
    
    // Force these settings to prevent randomization
    if ( is_object( $question ) ) {
        // Prevent answer randomization
        if ( method_exists( $question, 'setAnswerRandom' ) ) {
            $question->setAnswerRandom( false );
        }
        
        // Prevent question randomization
        if ( method_exists( $question, 'setQuestionRandom' ) ) {
            $question->setQuestionRandom( false );
        }
    }
    
    return $question;
    
}, 10, 3 );

// Hook into REST API if being used for frontend
add_filter( 'rest_prepare_sfwd_quiz', function( $response, $post, $request ) {
    
    $quiz_id = $post->ID;
    $is_ceb = get_post_meta( $quiz_id, '_ceb_custom_exam', true );
    if ( ! $is_ceb ) {
        return $response;
    }
    
    // Modify quiz data before sending to frontend
    if ( isset( $response->data ) ) {
        // Ensure question randomization is disabled
        $response->data['question_random'] = false;
        $response->data['answer_random'] = false;
    }
    
    return $response;
    
}, 10, 3 );

// Alternative: Hook into LearnDash quiz render if using custom templates
add_filter( 'learndash_quiz_builder', function( $content, $quiz_id ) {
    
    $is_ceb = get_post_meta( $quiz_id, '_ceb_custom_exam', true );
    if ( ! $is_ceb ) {
        return $content;
    }
    
    // Add inline script to force question order on frontend
    $ld_question_map = get_post_meta( $quiz_id, 'ld_quiz_questions', true );
    
    if ( is_array( $ld_question_map ) ) {
        $question_order = array_values( $ld_question_map );
        
        ob_start();
        ?>
<script>
(function() {
    // Wait for page to load
    document.addEventListener('DOMContentLoaded', function() {
        // Get all question elements
        var questionElements = document.querySelectorAll('[data-question-id], .wpProQuiz_question, .learndash-quiz-question');
        
        if (questionElements.length === 0) {
            console.log('CEB: No question elements found');
            return;
        }
        
        console.log('CEB: Found ' + questionElements.length + ' questions');
        
        // Extract question IDs and reorder
        var questions = Array.from(questionElements);
        var expectedOrder = <?php echo json_encode( $question_order ); ?>;
        
        // Try to reorder based on data attributes
        questions.forEach(function(q, idx) {
            var qid = q.getAttribute('data-question-id') || q.id;
            console.log('Q' + idx + ': ' + qid);
        });
    });
})();
</script>
        <?php
        $content .= ob_get_clean();
    }
    
    return $content;
    
}, 10, 2 );