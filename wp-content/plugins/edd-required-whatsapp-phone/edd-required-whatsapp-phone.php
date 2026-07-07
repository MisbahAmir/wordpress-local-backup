<?php
/**
 * Plugin Name: EDD Required WhatsApp Phone
 * Plugin URI: https://example.com
 * Description: Makes the EDD checkout phone field required, renames it to "Your Whatsapp Number", and adds helper text. Uses EDD's default phone field only.
 * Version: 1.0.0
 * Author: Ahsan Abdullah
 * Author URI: https://profiles.wordpress.org/ahsanabdullah/
 * Text Domain: edd-required-whatsapp-phone
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 *
 * @package EDD_Required_WhatsApp_Phone
 */

defined( 'ABSPATH' ) || exit;

/**
 * Make phone required when it's enabled in checkout address fields.
 * Uses the same required-fields system as email so validation and red asterisk work.
 */
add_filter( 'edd_purchase_form_required_fields', 'edd_rwp_add_phone_required' );

function edd_rwp_add_phone_required( $required_fields ) {
	$checkout_fields = edd_get_option( 'checkout_address_fields', array() );
	if ( empty( $checkout_fields ) || ! is_array( $checkout_fields ) ) {
		return $required_fields;
	}
	// Only require phone when the Phone checkbox is enabled in EDD Settings → Payments → Checkout.
	if ( empty( $checkout_fields['phone'] ) ) {
		return $required_fields;
	}

	$required_fields['card_phone'] = array(
		'error_id'      => 'invalid_phone',
		'error_message' => __( 'Please enter your WhatsApp number.', 'edd-required-whatsapp-phone' ),
	);

	return $required_fields;
}

/**
 * Change checkout phone label to "Your Whatsapp Number" and description to custom text.
 * Scoped to front-end checkout so admin and other screens are unaffected.
 */
add_filter( 'gettext', 'edd_rwp_checkout_phone_strings', 10, 3 );

function edd_rwp_checkout_phone_strings( $translated, $text, $domain ) {
	if ( $domain !== 'easy-digital-downloads' ) {
		return $translated;
	}
	// Only on checkout (and profile editor where the same field may appear) to avoid changing admin labels.
	if ( ! function_exists( 'edd_is_checkout' ) ) {
		return $translated;
	}
	$is_checkout = edd_is_checkout();
	$is_profile  = function_exists( 'edd_is_customer_profile' ) && edd_is_customer_profile();
	if ( ! $is_checkout && ! $is_profile ) {
		return $translated;
	}

	if ( $text === 'Phone Number' ) {
		return __( 'Your Whatsapp Number', 'edd-required-whatsapp-phone' );
	}
	if ( $text === 'The phone number for your order.' ) {
		return __( 'Please share your active WhatsApp number so we can assist you more quickly and effectively', 'edd-required-whatsapp-phone' );
	}
	if ( $text === 'Billing Details' || $text === 'Billing Information' ) {
		return __( 'Important Information', 'edd-required-whatsapp-phone' );
	}

	return $translated;
}

/**
 * Description text (used for JS inject and gettext).
 *
 * @return string
 */
function edd_rwp_get_whatsapp_description() {
	return __( 'Please share your active WhatsApp number so we can assist you more quickly and effectively', 'edd-required-whatsapp-phone' );
}

/**
 * On block checkout EDD does not output the field description. Enqueue script to inject it below the phone field.
 */
add_action( 'wp_enqueue_scripts', 'edd_rwp_enqueue_checkout_script', 20 );

function edd_rwp_enqueue_checkout_script() {
	if ( ! function_exists( 'edd_is_checkout' ) || ! edd_is_checkout() ) {
		return;
	}
	$checkout_fields = edd_get_option( 'checkout_address_fields', array() );
	if ( empty( $checkout_fields['phone'] ) ) {
		return;
	}

	wp_enqueue_script(
		'edd-rwp-checkout',
		plugins_url( 'assets/checkout.js', __FILE__ ),
		array( 'jquery' ),
		'1.0.1',
		true
	);
	wp_localize_script( 'edd-rwp-checkout', 'eddRwp', array(
		'description' => edd_rwp_get_whatsapp_description(),
	) );
}
