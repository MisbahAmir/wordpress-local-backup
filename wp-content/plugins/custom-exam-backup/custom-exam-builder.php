<?php
/**
 * Plugin Name: Custom Exam Builder
 * Description: Adds Custom Exam Builder to WooCommerce My Account & any page with a shortcode.
 * Version: 1.1.2
 * Description: Adds Custom Exam Builder functionality & handles LD question duplication properly.
 * Version: 1.1.2
 * Requires at least: 6.0
 * Tested up to: 6.7
 * Requires PHP: 7.4

 * Author:            eLearning evolve
 * Author URI:        https://elearningevolve.com
 * Text Domain:       ceb
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-ceb-custom-exam-builder.php';
require_once __DIR__ . '/includes/helpers.php';

new CEB_Custom_Exam_Builder();
register_activation_hook(
	__FILE__,
	function () {
		add_rewrite_endpoint( 'custom-exam-builder', EP_ROOT | EP_PAGES );
		flush_rewrite_rules();
	}
);

add_filter( 'learndash_show_upgrade_section', 'hide_learndash_upgrade_section', 10, 2 );

function hide_learndash_upgrade_section( $show_upgrade, $data_slug ) {
    
    // You can hide all upgrades
    return false;

    // Or hide only for specific upgrade (example)
    // if ( 'rename_wpproquiz_tables' === $data_slug ) {
    //     return false;
    // }

    return $show_upgrade;
}

add_filter( 'learndash_show_upgrade_section', '__return_false' );

add_action(
	'template_redirect',
	function () {
		if ( ! is_singular( 'sfwd-quiz' ) ) {
			return;
		}

		$quiz_id = get_the_ID();

		$is_custom_exam = get_post_meta( $quiz_id, '_ceb_custom_exam', true );
		if ( ! $is_custom_exam ) {
			return; // Only enforce login/access for CEB custom exams; leave other quizzes to LearnDash/themes
		}

		if ( $pro_quiz_id = (int) get_post_meta( $quiz_id, 'quiz_pro_id', true ) ) {
			global $wpdb;
			$wpdb->update(
				$wpdb->prefix . 'wp_pro_quiz_master',
				array(
					'sort_categories'   => 0,
					'question_random'   => 0,
					'show_max_question' => 0,
				),
				array( 'id' => $pro_quiz_id ),
				array( '%d', '%d', '%d' ),
				array( '%d' )
			);
		}

		// CEB custom exams only: must be logged in
		if ( ! is_user_logged_in() ) {
			wp_redirect( wp_login_url( get_permalink( $quiz_id ) ) );
			exit;
		}

		$user_id = get_current_user_id();
		if ( current_user_can( 'manage_options' ) ) {
			return;
		}

		$author_id = (int) get_post_field( 'post_author', $quiz_id );
		if ( $author_id !== $user_id ) {
			wp_die(
				__( 'You do not have permission to access this exam.', 'ceb' ),
				__( 'Access Denied', 'ceb' ),
				array( 'response' => 403 )
			);
		}
	},
	1
);

add_filter(
	'the_title',
	function ( $title, $post_id = null ) {
		if ( ! $post_id ) {
			return $title;
		}

		if ( get_post_type( $post_id ) === 'sfwd-quiz'
		&& get_post_meta( $post_id, '_ceb_custom_exam', true ) ) {
			$title = preg_replace( '/^Private:\s*/i', '', $title );
		}

		return $title;
	},
	10,
	2
);

add_filter(
	'learndash_get_setting',
	function ( $value, $post_id, $setting_name ) {

		if ( get_post_type( $post_id ) !== 'sfwd-quiz' ) {
			return $value;
		}

		// CEB custom exams: force Custom Question Ordering OFF so UI and frontend both see it off
		$is_ceb = get_post_meta( $post_id, '_ceb_custom_exam', true );
		if ( $is_ceb ) {
			if ( $setting_name === 'custom_sorting' || $setting_name === 'sort_questions_by_category' ) {
				return '';
			}
			if ( in_array( $setting_name, array( 'questionRandom', 'answerRandom', 'question_random', 'answer_random' ), true ) ) {
				return false;
			}
		}

		return $value;
	},
	10,
	3
);

add_action(
	'admin_init',
	function () {
		if ( ! isset( $_GET['post'] ) ) {
			return;
		}
		$post_id = (int) $_GET['post'];
		if ( get_post_type( $post_id ) !== 'sfwd-quiz' ) {
			return;
		}
		if ( get_post_meta( $post_id, '_ceb_custom_exam', true ) ) {
			$pro_quiz_id = (int) get_post_meta( $post_id, 'quiz_pro_id', true );
			if ( $pro_quiz_id ) {
				global $wpdb;
				$wpdb->update(
					$wpdb->prefix . 'wp_pro_quiz_master',
					array(
						'sort_categories'   => 0,
						'question_random'   => 0,
						'show_max_question' => 0,
					),
					array( 'id' => $pro_quiz_id ),
					array( '%d', '%d', '%d' ),
					array( '%d' )
				);
			}
		}
	}
);

// CEB: Force Custom Question Ordering OFF + Show Max Question OFF when quiz model loads
add_filter(
	'learndash_proquiz_quiz_settings',
	function ( $quiz_model ) {
		if ( ! is_object( $quiz_model ) || ! method_exists( $quiz_model, 'getId' ) ) {
			return $quiz_model;
		}
		$pro_quiz_id = (int) $quiz_model->getId();
		if ( ! $pro_quiz_id ) {
			return $quiz_model;
		}
		$quiz_post_id = 0;
		if ( function_exists( 'learndash_get_quiz_id_by_pro_quiz_id' ) ) {
			$quiz_post_id = (int) learndash_get_quiz_id_by_pro_quiz_id( $pro_quiz_id );
		}
		if ( ! $quiz_post_id ) {
			global $wpdb;
			$quiz_post_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ('quiz_pro_id', '_quiz_pro_id') AND meta_value = %s LIMIT 1",
					(string) $pro_quiz_id
				)
			);
		}
		if ( ! $quiz_post_id || ! get_post_meta( $quiz_post_id, '_ceb_custom_exam', true ) ) {
			return $quiz_model;
		}
		global $wpdb;
		$wpdb->update(
			$wpdb->prefix . 'wp_pro_quiz_master',
			array(
				'sort_categories'   => 0,
				'question_random'   => 0,
				'show_max_question' => 0,
			),
			array( 'id' => $pro_quiz_id ),
			array( '%d', '%d', '%d' ),
			array( '%d' )
		);
		$quiz_model->setSortCategories( false );
		$quiz_model->setQuestionRandom( false );
		$quiz_model->setShowMaxQuestion( false );
		return $quiz_model;
	}
);


add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		if ( ! is_object( $post ) || $post->post_type !== 'sfwd-question' ) {
			return $actions;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return $actions;
		}

		$actions['ceb_clone_question'] = '<a href="#" class="ceb-admin-clone-question" data-question-id="' . (int) $post->ID . '">' . esc_html__( 'Clone Question', 'ceb' ) . '</a>';
		return $actions;
	},
	10,
	2
);

add_action(
	'admin_footer-edit.php',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || $screen->post_type !== 'sfwd-question' ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$nonce = wp_create_nonce( 'ceb_nonce' );
		?>
		<script>
		jQuery(function ($) {
			$(document).on('click', '.ceb-admin-clone-question', function (e) {
				e.preventDefault();
				const $link = $(this);
				const questionId = parseInt($link.data('question-id'), 10);
				if (!questionId || $link.data('busy')) {
					return;
				}
				$link.data('busy', true).text('Cloning...');

				$.post(ajaxurl, {
					action: 'ceb_clone_question',
					nonce: '<?php echo esc_js( $nonce ); ?>',
					question_id: questionId
				}).done(function (response) {
					if (!response || !response.success) {
						alert('Unable to clone question.');
						$link.data('busy', false).text('Clone Question');
						return;
					}
					$link.text('Cloned');
					setTimeout(function () {
						window.location.reload();
					}, 500);
				}).fail(function () {
					alert('Unable to clone question.');
					$link.data('busy', false).text('Clone Question');
				});
			});
		});
		</script>
		<?php
	}
);
