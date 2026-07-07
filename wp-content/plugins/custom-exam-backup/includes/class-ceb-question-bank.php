<?php
/**
 * Question bank access and question IDs for CEB.
 *
 * @package Custom_Exam_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CEB_Question_Bank
 */
class CEB_Question_Bank {

	/**
	 * Get quiz IDs for a lesson/topic step.
	 *
	 * @param int $step_id Lesson or topic ID.
	 * @return int[]
	 */
	private static function get_step_quiz_ids( $step_id ) {
		$quiz_ids = array();

		$quizzes = learndash_get_lesson_quiz_list( $step_id );

		if ( ! empty( $quizzes ) && is_array( $quizzes ) ) {
			foreach ( $quizzes as $quiz ) {
				if ( isset( $quiz['post']->ID ) ) {
					$quiz_ids[] = (int) $quiz['post']->ID;
				}
			}
		}

		if ( empty( $quiz_ids ) ) {
			$quizzes = get_posts(
				array(
					'post_type'      => 'sfwd-quiz',
					'posts_per_page' => -1,
					'post_status'    => 'publish',
					'meta_query'     => array(
						'relation' => 'AND',
						array(
							'relation' => 'OR',
							array(
								'key'   => 'lesson_id',
								'value' => (int) $step_id,
							),
							array(
								'key'   => 'ld_lesson_id',
								'value' => (int) $step_id,
							),
						),
						array(
							'key'     => '_ceb_custom_exam',
							'compare' => 'NOT EXISTS',
						),
					),
				)
			);

			foreach ( $quizzes as $quiz ) {
				$quiz_ids[] = (int) $quiz->ID;
			}
		}

		return $quiz_ids;
	}

	/**
	 * Build fingerprint from quiz IDs for cache key.
	 *
	 * @param int[] $quiz_ids Quiz IDs.
	 * @return string
	 */
	private static function get_exam_builder_fingerprint( array $quiz_ids ) {
		if ( empty( $quiz_ids ) ) {
			return 'no-quizzes';
		}

		$fingerprint_data = array();

		foreach ( $quiz_ids as $quiz_id ) {
			$pro_quiz_id = learndash_get_setting( $quiz_id, 'quiz_pro' );

			if ( ! $pro_quiz_id ) {
				continue;
			}

			$questions                    = learndash_get_quiz_questions( $quiz_id, $pro_quiz_id );
			$fingerprint_data[ $quiz_id ] = array_keys( (array) $questions );
		}

		return md5( wp_json_encode( $fingerprint_data ) );
	}

	/**
	 * Get all question IDs the user has access to (groups + products + courses).
	 *
	 * @param int $user_id User ID.
	 * @return int[]
	 */
	public static function get_user_questions( $user_id ) {
		delete_transient( 'ceb_qbank_' . $user_id );

		if ( ! $user_id ) {
			return array();
		}

		$question_ids = array();
		$course_ids   = array();
		$has_access   = false;

		$group_ids = function_exists( 'learndash_get_users_group_ids' )
			? learndash_get_users_group_ids( $user_id )
			: array();

		foreach ( $group_ids as $group_id ) {
			$enabled = function_exists( 'get_field' )
				? get_field( 'enable_custom_exam_builder', $group_id )
				: get_post_meta( $group_id, 'enable_custom_exam_builder', true );

			if ( $enabled ) {
				$has_access = true;
				$courses    = function_exists( 'learndash_group_enrolled_courses' )
					? learndash_group_enrolled_courses( $group_id )
					: array();

				$course_ids = array_merge( $course_ids, $courses );
			}
		}

		if ( function_exists( 'wc_get_orders' ) ) {
			$orders = wc_get_orders(
				array(
					'customer_id' => $user_id,
					'status'      => array( 'completed', 'processing' ),
					'limit'       => -1,
				)
			);

			foreach ( $orders as $order ) {
				foreach ( $order->get_items() as $item ) {
					$product_id = $item->get_product_id();
					$enabled    = function_exists( 'get_field' )
						? get_field( 'enable_custom_exam_builder', $product_id )
						: get_post_meta( $product_id, 'enable_custom_exam_builder', true );

					if ( $enabled ) {
						$has_access = true;
					}
				}
			}
		}

		if ( ! $has_access ) {
			return array();
		}

		$user_courses = function_exists( 'learndash_user_get_enrolled_courses' )
			? learndash_user_get_enrolled_courses( $user_id )
			: array();
		$user_courses = is_array( $user_courses ) ? $user_courses : array();

		$course_ids = array_unique(
			array_map( 'intval', array_merge( $course_ids, $user_courses ) )
		);

		$course_ids = array_values(
			array_filter(
				$course_ids,
				function ( $course_id ) {
					return ! get_post_meta( $course_id, '_ceb_internal', true );
				}
			)
		);

		if ( empty( $course_ids ) ) {
			return array();
		}

		$quiz_ids = array();

		foreach ( $course_ids as $course_id ) {
			$course_quizzes = learndash_course_get_quizzes( $course_id, $user_id );
			foreach ( (array) $course_quizzes as $quiz ) {
				$quiz_ids[] = (int) $quiz->ID;
			}

			$lessons = learndash_course_get_lessons( $course_id, $user_id );
			foreach ( (array) $lessons as $lesson ) {
				$lesson_quizzes = self::get_step_quiz_ids( $lesson->ID );
				foreach ( $lesson_quizzes as $qid ) {
					$quiz_ids[] = (int) $qid;
				}

				$topics = learndash_get_topic_list( $lesson->ID, $course_id );
				foreach ( (array) $topics as $topic ) {
					$topic_quizzes = self::get_step_quiz_ids( $topic->ID );
					foreach ( $topic_quizzes as $qid ) {
						$quiz_ids[] = (int) $qid;
					}
				}
			}
		}

		$quiz_ids = array_unique( $quiz_ids );

		$quiz_ids = array_values(
			array_filter(
				$quiz_ids,
				function ( $quiz_id ) {
					return ! get_post_meta( $quiz_id, '_ceb_custom_exam', true );
				}
			)
		);

		$builder_fingerprint = self::get_exam_builder_fingerprint( $quiz_ids );
		$cache_key           = 'ceb_qbank_' . $user_id . '_' . $builder_fingerprint;
		$cached              = get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		if ( empty( $quiz_ids ) ) {
			return array();
		}

		foreach ( $quiz_ids as $quiz_id ) {
			$pro_quiz_id = learndash_get_setting( $quiz_id, 'quiz_pro' );

			if ( empty( $pro_quiz_id ) ) {
				continue;
			}

			$questions = learndash_get_quiz_questions( $quiz_id, $pro_quiz_id );

			if ( empty( $questions ) || ! is_array( $questions ) ) {
				continue;
			}

			/**
			 * Remove invalid / untitled questions
			 * so they do not appear in CEB pool.
			 */
			foreach ( $questions as $question_id => $question ) {
				$question_id = (int) $question_id;

				if ( $question_id <= 0 ) {
					unset( $questions[ $question_id ] );
					continue;
				}

				$question_post = get_post( $question_id );

				if (
					! $question_post ||
					'sfwd-question' !== $question_post->post_type ||
					'' === trim( (string) $question_post->post_title )
				) {
					unset( $questions[ $question_id ] );
				}
			}

			foreach ( array_keys( $questions ) as $qid ) {
				$question_ids[] = (int) $qid;
			}

			
		}

		$question_ids = array_unique( $question_ids );
		set_transient( $cache_key, $question_ids, HOUR_IN_SECONDS );

		return $question_ids;
	}
}