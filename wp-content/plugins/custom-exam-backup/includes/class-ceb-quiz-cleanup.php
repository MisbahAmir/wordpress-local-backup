<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CEB_Quiz_Cleanup {

	public static function init() {
		add_action( 'learndash_quiz_completed', array( __CLASS__, 'cleanup_quiz' ), 20, 1 );
	}

	public static function cleanup_quiz( $data ) {

		if (
			empty( $data['quiz'] ) ||
			empty( $data['user'] )
		) {
			return;
		}

		$quiz_id = (int) $data['quiz']->ID;

		if ( ! get_post_meta( $quiz_id, '_ceb_custom_exam', true ) ) {
			return;
		}

		// Remove ProQuiz cloned questions + master row, then quiz post (avoids orphan rows)
		CEB_Quiz_Creator::delete_quiz_completely( $quiz_id );

		// Invalidate question pool cache so next builder open shows updated correct/incorrect counts
		if ( function_exists( 'ceb_clear_question_cache' ) ) {
			ceb_clear_question_cache( (int) $data['user']->ID );
		}
	}
}

CEB_Quiz_Cleanup::init();
