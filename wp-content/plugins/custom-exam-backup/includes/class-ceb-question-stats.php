<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CEB_Question_Stats {

	public static function get_user_question_status( $user_id, array $question_ids ) {
		global $wpdb;

		if ( empty( $question_ids ) ) {
			return array();
		}

		$stat_table = $wpdb->base_prefix . 'wp_pro_quiz_statistic';
		$ref_table  = $wpdb->base_prefix . 'wp_pro_quiz_statistic_ref';

		// Default: unused.
		$status_map = array_fill_keys( $question_ids, 'unused' );

		/**
		 * Get ALL statistic_ref_ids for this user.
		 */
		$stat_ref_ids = $wpdb->get_col(
			$wpdb->prepare(
				"
				SELECT statistic_ref_id
				FROM {$ref_table}
				WHERE user_id = %d
				",
				$user_id
			)
		);

		if ( empty( $stat_ref_ids ) ) {
			return $status_map;
		}

		/**
		 * Aggregate results across ALL attempts (existence-based).
		 */
		$ref_placeholders = implode( ',', array_fill( 0, count( $stat_ref_ids ), '%d' ) );
		$q_placeholders   = implode( ',', array_fill( 0, count( $question_ids ), '%d' ) );

		$query = "
			SELECT question_post_id,
				MAX(correct_count)   AS has_correct,
				MAX(incorrect_count) AS has_incorrect
			FROM {$stat_table}
			WHERE statistic_ref_id IN ($ref_placeholders)
			AND question_post_id IN ($q_placeholders)
			GROUP BY question_post_id
		";

		$params = array_merge( $stat_ref_ids, $question_ids );

		$rows = $wpdb->get_results(
			$wpdb->prepare( $query, $params )
		);

		foreach ( $rows as $row ) {
			if ( (int) $row->has_correct > 0 ) {
				$status_map[ (int) $row->question_post_id ] = 'correct';
			} elseif ( (int) $row->has_incorrect > 0 ) {
				$status_map[ (int) $row->question_post_id ] = 'incorrect';
			}
		}

		return $status_map;
	}


	public static function build_counters( array $status_map ) {

		$stats = array(
			'unused'    => 0,
			'incorrect' => 0,
			'correct'   => 0,
			'flagged'   => 0, // Reserved for future.
			'all'       => count( $status_map ),
		);

		foreach ( $status_map as $status ) {

			switch ( $status ) {
				case 'correct':
					$stats['correct']++;
					break;

				case 'incorrect':
					$stats['incorrect']++;
					break;

				case 'flagged':
					$stats['flagged']++;
					break;

				default:
					$stats['unused']++;
			}
		}

		return $stats;
	}
}
