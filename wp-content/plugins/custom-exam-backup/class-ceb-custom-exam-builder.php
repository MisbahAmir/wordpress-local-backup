<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-ceb-question-bank.php';
require_once __DIR__ . '/includes/class-ceb-question-stats.php';
require_once __DIR__ . '/includes/class-ceb-category-filters.php';
require_once __DIR__ . '/includes/class-ceb-ajax.php';
require_once __DIR__ . '/includes/class-ceb-quiz-creator.php';
require_once __DIR__ . '/includes/class-ceb-quiz-cleanup.php';
require_once __DIR__ . '/includes/class-ceb-category-engine.php';
require_once __DIR__ . '/includes/class-ceb-scheduled-cleanup.php';
require_once __DIR__ . '/includes/ceb-debug-settings.php';

class CEB_Custom_Exam_Builder {

	/**
	 * Whether to load frontend assets and modal on this request.
	 *
	 * @var bool
	 */
	private $should_load_frontend = false;

	public function __construct() {

		// WooCommerce menu ONLY (no endpoint).
		new CEB_Ajax();

		CEB_Scheduled_Cleanup::register();

		// Detect where the builder should be available.
		add_action( 'wp', array( $this, 'detect_exam_builder_usage' ) );

		// Render modal in footer only when needed.
		add_action( 'wp_footer', array( $this, 'render_modal_global' ) );

		// Shortcode button.
		add_shortcode( 'custom_exam_builder_button', array( $this, 'render_shortcode_button' ) );

		// Assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Hide CEB sidebar/menu link on all pages for users without access (ceb.js only loads on builder pages).
		add_action( 'wp_enqueue_scripts', array( $this, 'hide_ceb_sidebar_no_access' ), 20 );

		// Translations.
		add_action(
			'init',
			function () {
				load_plugin_textdomain(
					'ceb',
					false,
					dirname( plugin_basename( __FILE__ ) ) . '/languages'
				);
			}
		);
	}

	/**
	 * Determine if the builder should load on this request.
	 *
	 * Conditions:
	 * - WooCommerce My Account dashboard only (not orders/edit-address etc), or
	 * - A singular post/page containing the [custom_exam_builder_button] shortcode.
	 */
	public function detect_exam_builder_usage() {
		$this->should_load_frontend = $this->is_builder_page();
	}

	/**
	 * Whether the current request is a builder page: My Account dashboard only, or a Page with the shortcode.
	 * Uses request path for My Account so it works regardless of cache/hook order.
	 *
	 * @return bool
	 */
	private function is_builder_page() {
		$path = $this->get_request_path();

		// 1. My Account dashboard: path exactly "my-account" (no /orders, /edit-address, etc).
		if ( $path === 'my-account' ) {
			return true;
		}
		if ( strpos( $path, 'my-account/' ) === 0 ) {
			return false;
		}

		// 1b. WooCommerce fallback (subdir installs or when REQUEST_URI differs): account page, no endpoint.
		if ( function_exists( 'is_account_page' ) && is_account_page()
			&& ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url() ) ) {
			return true;
		}

		// 2. Page (post type) that contains the shortcode.
		if ( is_singular( 'page' ) ) {
			$post = get_post();
			if ( $post && has_shortcode( $post->post_content, 'custom_exam_builder_button' ) ) {
				return true;
			}
		}

		// 3. Any singular that has a link/button with href="#popup-ceb" (content or Elementor).
		if ( is_singular() ) {
			$post = get_post();
			if ( $post && $this->content_has_popup_ceb_link( $post ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the post content or Elementor data contains a link to #popup-ceb.
	 *
	 * @param \WP_Post $post Post object.
	 * @return bool
	 */
	private function content_has_popup_ceb_link( $post ) {
		$needle = 'popup-ceb';
		if ( $post->post_content && strpos( $post->post_content, $needle ) !== false ) {
			return true;
		}
		$elementor_data = get_post_meta( $post->ID, '_elementor_data', true );
		if ( is_string( $elementor_data ) && strpos( $elementor_data, $needle ) !== false ) {
			return true;
		}
		return false;
	}

	/**
	 * Normalized request path (no query, no fragment, leading/trailing slashes stripped).
	 *
	 * @return string
	 */
	private function get_request_path() {
		if ( empty( $_SERVER['REQUEST_URI'] ) ) {
			return '';
		}
		$uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		$path = wp_parse_url( $uri, PHP_URL_PATH );
		if ( ! is_string( $path ) ) {
			return '';
		}
		return trim( $path, '/' );
	}

	/**
	 * On every page: hide the Custom Exam Builder sidebar link for users without access.
	 * Targets only the link with attribute ceb-sidebar-link (client adds this in Elementor).
	 */
	public function hide_ceb_sidebar_no_access() {
		if ( $this->user_has_access() ) {
			return;
		}
		$inline = "(function(){function h(){document.querySelectorAll('a[ceb-sidebar-link]').forEach(function(a){var li=a.closest('li');if(li)li.style.display='none';});}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',h);else h();})();";
		wp_register_script( 'ceb-hide-sidebar-no-access', false, array(), null, false );
		wp_enqueue_script( 'ceb-hide-sidebar-no-access' );
		wp_add_inline_script( 'ceb-hide-sidebar-no-access', $inline, 'after' );
	}

	/**
	 * Render modal globally (shared UI)
	 */
	public function render_modal_global() {

		if ( ! $this->should_load_frontend || ! $this->user_has_access() ) {
			return;
		}

		$this->render_modal();
	}

	/**
	 * Shortcode button
	 * Usage: [custom_exam_builder_button]
	 */
	public function render_shortcode_button() {

		if ( ! $this->user_has_access() ) {
			return '';
		}

		return '<button type="button" class="ceb-open-trigger ceb-shortcode-btn">'
			. esc_html__( 'Create Your Exam', 'ceb' ) .
		'</button>';
	}

	/**
	 * Modal HTML
	 */
	private function render_modal() {
		include plugin_dir_path( __FILE__ ) . 'templates/modal.php';
	}

	/**
	 * Enqueue assets
	 */
	public function enqueue_assets() {

		// Load on builder pages so JS can hide CTA when user has no access; modal is gated separately.
		if ( ! $this->should_load_frontend ) {
			return;
		}

		wp_enqueue_style(
			'ceb-style',
			plugin_dir_url( __FILE__ ) . 'assets/css/ceb.css',
			array( 'dashicons' ),
			filemtime( plugin_dir_path( __FILE__ ) . 'assets/css/ceb.css' )
		);

		wp_enqueue_script(
			'ceb-script',
			plugin_dir_url( __FILE__ ) . 'assets/js/ceb.js',
			array( 'jquery' ),
			filemtime( plugin_dir_path( __FILE__ ) . 'assets/js/ceb.js' ),
			true
		);

		wp_localize_script(
			'ceb-script',
			'cebData',
			array(
				'nonce'     => wp_create_nonce( 'ceb_nonce' ),
				'ajaxurl'   => admin_url( 'admin-ajax.php' ),
				'hasAccess' => $this->user_has_access() ? 1 : 0,
				'canClone'  => current_user_can( 'manage_options' ) ? 1 : 0,
			)
		);
	}

	/**
	 * ACCESS CHECK
	 */
	/**
	 * ACCESS CHECK
	 * Controls visibility of Custom Exam Builder
	 */
	/**
	 * Controls visibility of Custom Exam Builder
	 * Access via Product OR LearnDash Group
	 */
	private function user_has_access() {

		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user_id  = get_current_user_id();
		$acf_key = 'enable_custom_exam_builder';

		/**
		 * 1. PRODUCT-BASED ACCESS (WooCommerce)
		 */
		if ( function_exists( 'wc_get_orders' ) ) {

			$orders = wc_get_orders( array(
				'customer_id' => $user_id,
				'status'      => array( 'completed', 'processing' ),
				'limit'       => -1, // do NOT cap
			) );

			foreach ( $orders as $order ) {
				foreach ( $order->get_items() as $item ) {

					$product_id = $item->get_product_id();

					// ACF value (preferred)
					$acf_val = function_exists( 'get_field' )
						? get_field( $acf_key, $product_id )
						: null;

					// Raw post meta fallback
					$meta_val = get_post_meta( $product_id, $acf_key, true );

					if ( $acf_val || $meta_val === '1' ) {
						return true;
					}
				}
			}
		}

		/**
		 * 2. LEARNDASH GROUP-BASED ACCESS
		 */
		if ( function_exists( 'learndash_get_users_group_ids' ) ) {

			$group_ids = learndash_get_users_group_ids( $user_id );

			foreach ( $group_ids as $group_id ) {

				// ACF value (preferred)
				$acf_val = function_exists( 'get_field' )
				? get_field( $acf_key, $group_id )
				: null;

				// Raw post meta fallback
				$meta_val = get_post_meta( $group_id, $acf_key, true );

				if ( $acf_val || $meta_val === '1' ) {
					return true;
				}
			}
		}

		return false;
	}
}

add_action(
	'learndash_proquiz_question_updated',
	function () {
		ceb_clear_all_exam_cache();
	}
);

add_action('save_post_sfwd-question', function ( $post_id ) {

	// Skip autosaves & revisions
	if (
		defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ||
		wp_is_post_revision( $post_id )
	) {
		return;
	}

	global $wpdb;

	$wpdb->query(
		"DELETE FROM {$wpdb->options} 
         WHERE option_name LIKE '_transient_ceb_question_data_%'"
	);
}, 20);

add_action( 'init', function () {

	register_taxonomy(
	'ceb_question_category',
	array( 'question' ),
	array(
		'label'             => 'CEB Question Categories',
		'public'            => true,
		'hierarchical'      => true,
		'show_ui'           => true,
		'show_admin_column' => true,
		'show_in_rest'      => true, // Gutenberg + ACF compatibility
		'rewrite'           => array(
			'slug' => 'ceb-question-category',
		),
	)
	);
});

add_filter( 'learndash_user_courses', function ( $courses, $user_id ) {

	foreach ( $courses as $key => $course_id ) {
		if ( get_post_meta( $course_id, '_ceb_internal', true ) ) {
			unset( $courses[ $key ] );
		}
	}

	return $courses;
}, 10, 2 );
