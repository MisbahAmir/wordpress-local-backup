<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CEB_Category_Filters {

	// public static function normalize_question( $question_id ) {

	//     $top    = function_exists( 'get_field' ) ? get_field( 'parent_category', $question_id ) : null;
	//     $middle = function_exists( 'get_field' ) ? get_field( 'middle_category', $question_id ) : null;
	//     $bottom = function_exists( 'get_field' ) ? get_field( 'subcategory_1', $question_id ) : null;

	//     return [
	//         'id'     => $question_id,
	//         'top'    => $top ?: null,
	//         'middle' => $middle ?: null,
	//         'bottom' => $bottom ?: null,
	//     ];
	// }

	public static function normalize_question( $question_id ) {

		// TOP - ACF
		$top = get_post_meta( $question_id, 'parent_category', true );

		// MIDDLE - LearnDash internal category
		// $middle = '';
		// $cat_id = get_post_meta( $question_id, 'question_pro_category', true );

		// if ( $cat_id ) {
		//     $term = get_term( (int) $cat_id );
		//     if ( $term && ! is_wp_error( $term ) ) {
		//         $middle = $term->name;
		//     }
		// }
		// MIDDLE - LearnDash Question Category (NO NOISE)
		global $wpdb;

		$middle = '';
		$cat_id = (int) get_post_meta( $question_id, 'question_pro_category', true );

		if ( $cat_id > 0 ) {

			$table = $wpdb->prefix . 'wp_pro_quiz_category';

			$middle = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT category_name FROM {$table} WHERE category_id = %d",
					$cat_id
				)
			);

			if ( ceb_is_noise_category( $middle ) ) {
				$middle = '';
			}
		}


		// BOTTOM - ACF
		$bottom = get_post_meta( $question_id, 'subcategory_1', true );

		return array(
			'id'      => (int) $question_id,
			'top'     => ! empty( $top ) ? $top : '',
			'middle'  => ! empty( $middle ) ? $middle : '',
			'bottom'  => ! empty( $bottom ) ? $bottom : '',
			'created' => get_post_time( 'U', true, $question_id ),
		);
	}

	public static function apply_filters( array $questions, array $filters ) {

		return array_values(
			array_filter(
				$questions,
				function ( $q ) use ( $filters ) {

					// TOP LEVEL
					if ( ! empty( $filters['top'] ) ) {
						if ( ! in_array( $q['top'], $filters['top'], true ) ) {
							return false;
						}
					}

					// MIDDLE LEVEL
					if ( ! empty( $filters['middle'] ) ) {
						if ( ! in_array( $q['middle'], $filters['middle'], true ) ) {
							return false;
						}
					}

					// BOTTOM LEVEL
					if ( ! empty( $filters['bottom'] ) ) {
						if ( ! in_array( $q['bottom'], $filters['bottom'], true ) ) {
							return false;
						}
					}

					return true;
				}
			)
		);
	}
}
