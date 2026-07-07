<?php
/**
 * Plugin Name: LearnDash Quiz Essay Prefill
 * Description: Prefills essay answer textareas with the user's last submission when they start the quiz.
 * Version: 1.2.0
 * Author: eLearning evolve
 * Author URI: https://elearningevolve.com/
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: ld-quiz-essay-prefill
 * Requires at least: 5.0
 * Requires PHP: 7.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get all latest essay answers for this user for this quiz.
 * Loads ALL recent essays by the user, then filters in PHP by quiz (quiz_id, quiz_pro_id, quiz_post_id).
 */
function ld_essay_prefill_get_last_answers_for_quiz( $user_id, $pro_quiz_id, $quiz_post_id = 0 ) {
	$out = array( 'by_pro_id' => array(), 'by_post_id' => array() );
	if ( ! $user_id ) {
		return $out;
	}
	$pro_quiz_id  = (int) $pro_quiz_id;
	$quiz_post_id = (int) $quiz_post_id;

	$all_posts = get_posts(
		array(
			'post_type'      => 'sfwd-essays',
			'author'         => $user_id,
			'post_status'    => array( 'publish', 'draft', 'private', 'graded', 'not_graded', 'pending' ),
			'posts_per_page' => 200,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		)
	);

	$posts = array();
	foreach ( $all_posts as $p ) {
		$eq_quiz_id   = get_post_meta( $p->ID, 'quiz_id', true );
		$eq_quiz_pro  = get_post_meta( $p->ID, 'quiz_pro_id', true );
		$eq_quiz_post = get_post_meta( $p->ID, 'quiz_post_id', true );
		$match_pro    = ( (string) $eq_quiz_id === (string) $pro_quiz_id || (string) $eq_quiz_pro === (string) $pro_quiz_id );
		$eq_quiz_post = (int) $eq_quiz_post;

		/*
		 * Prevent cross-quiz leakage:
		 * - If current quiz post ID is known and essay has quiz_post_id, require exact post match.
		 * - Only fall back to ProQuiz ID for legacy essays missing quiz_post_id.
		 */
		if ( $quiz_post_id > 0 ) {
			if ( $eq_quiz_post > 0 ) {
				if ( $eq_quiz_post === $quiz_post_id ) {
					$posts[] = $p;
				}
			} elseif ( $match_pro ) {
				$posts[] = $p;
			}
		} elseif ( $match_pro ) {
			$posts[] = $p;
		}
	}

	foreach ( $posts as $post ) {
		$pro_qid  = get_post_meta( $post->ID, 'question_id', true );
		$post_qid = get_post_meta( $post->ID, 'question_post_id', true );
		$pro_qid  = $pro_qid !== '' && $pro_qid !== false ? (int) $pro_qid : 0;
		$post_qid = $post_qid !== '' && $post_qid !== false ? (int) $post_qid : 0;
		$content  = isset( $post->post_content ) ? (string) $post->post_content : '';
		if ( $content === 'See upload below.' && get_post_meta( $post->ID, 'upload', true ) ) {
			$content = esc_html__( 'See upload below.', 'ld-quiz-essay-prefill' );
		}
		if ( $pro_qid > 0 && ! isset( $out['by_pro_id'][ $pro_qid ] ) ) {
			$out['by_pro_id'][ $pro_qid ] = $content;
		}
		if ( $post_qid > 0 && ! isset( $out['by_post_id'][ $post_qid ] ) ) {
			$out['by_post_id'][ $post_qid ] = $content;
		}
	}
	return $out;
}

function ld_essay_prefill_get_pro_quiz_id( $quiz_post_id ) {
	$pro = (int) learndash_get_setting( $quiz_post_id, 'quiz_pro' );
	if ( $pro > 0 ) {
		return $pro;
	}
	return (int) get_post_meta( $quiz_post_id, 'quiz_pro_id', true );
}

// Enqueue script so essay textareas can be prefilled when quiz loads via AJAX.
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_user_logged_in() ) {
		return;
	}
	$load = is_singular( array( 'sfwd-quiz', 'sfwd-courses', 'sfwd-lessons', 'sfwd-topic' ) );
	if ( ! $load ) {
		return;
	}
	$url = plugin_dir_url( __FILE__ );
	wp_enqueue_script(
		'ld-essay-prefill',
		$url . 'assets/essay-prefill.js',
		array( 'jquery' ),
		'1.2.0',
		true
	);
	// Pass prefill data via localized script so it works on all themes (e.g. Hello Elementor)
	// where learndash_content filter may not run or run in a different order.
	if ( is_singular( 'sfwd-quiz' ) ) {
		$quiz_post_id = get_queried_object_id();
		if ( $quiz_post_id ) {
			$pro_quiz_id  = ld_essay_prefill_get_pro_quiz_id( $quiz_post_id );
			$user_id     = get_current_user_id();
			$last_answers = ld_essay_prefill_get_last_answers_for_quiz( $user_id, $pro_quiz_id, $quiz_post_id );
			$by_pro_id    = isset( $last_answers['by_pro_id'] ) && is_array( $last_answers['by_pro_id'] ) ? $last_answers['by_pro_id'] : array();
			wp_localize_script(
				'ld-essay-prefill',
				'ldEssayPrefill',
				array(
					'proQuizId'        => (int) $pro_quiz_id,
					'prefillByQuestion' => $by_pro_id,
				)
			);
		}
	}
}, 20 );

// Output inline script so essay textareas get last response as actual value when user clicks Start Quiz.
add_filter( 'learndash_content', function ( $content, $post ) {
	if ( ! is_a( $post, 'WP_Post' ) || $post->post_type !== 'sfwd-quiz' ) {
		return $content;
	}
	static $done = array();
	if ( ! empty( $done[ $post->ID ] ) ) {
		return $content;
	}
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return $content;
	}
	$pro_quiz_id  = ld_essay_prefill_get_pro_quiz_id( $post->ID );
	if ( $pro_quiz_id <= 0 ) {
		return $content;
	}
	$done[ $post->ID ] = true;
	$last_answers     = ld_essay_prefill_get_last_answers_for_quiz( $user_id, $pro_quiz_id, $post->ID );
	$by_pro_id        = isset( $last_answers['by_pro_id'] ) && is_array( $last_answers['by_pro_id'] ) ? $last_answers['by_pro_id'] : array();
	$content         .= '<script>window.ldEssayPrefill=window.ldEssayPrefill||{};window.ldEssayPrefill.proQuizId=' . (int) $pro_quiz_id . ';window.ldEssayPrefill.prefillByQuestion=' . wp_json_encode( $by_pro_id ) . ';</script>';
	return $content;
}, 10, 2 );
