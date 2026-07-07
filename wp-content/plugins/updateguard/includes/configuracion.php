<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * @package   Automatic Safe Update
 * @author    ABCdatos
 * @license   GPLv2
 * @link      https://wordpress.org/plugins/updateguard/
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );

// Nivel de actualización [mayor|menor|parche|mantener] (3|2|1|0).
function svuc_conf_actualizacion_omision() {
	$nivel = svuc_get_option( 'svuc_actualizacion_omision', 1 );

	/*
	Valor de transición al cambiar de texto a números pasada la v0.50
	$nivel = svuc_nivel_actualizacion_tipo( $nivel );
	svuc_update_option( 'svuc_actualizacion_omision', $nivel );
	return esc_html( $nivel );
	*/

	return $nivel;
}

function svuc_conf_admin_email() {
	return esc_html( svuc_get_option( 'svuc_admin_email', get_bloginfo( 'admin_email' ) ) );
}

function svuc_conf_lineas_log() {
	return esc_html( svuc_get_option( 'svuc_lineas_log', '5000' ) );
}

function svuc_conf_lock_settings() {
	return esc_html( svuc_get_option( 'svuc_lock_settings', '0' ) );
}

function svuc_conf_actualizacion_traducciones() {
	return esc_html( svuc_get_option( 'svuc_actualizacion_traducciones', '0' ) );
}

function svuc_conf_actualizacion_temas() {
	return esc_html( svuc_get_option( 'svuc_actualizacion_temas', '0' ) );
}

/*
Valor de transición al cambiar de texto a números pasada la v0.50
*/
function svuc_nivel_actualizacion_tipo( $tipo_actualizacion ) {
	switch ( $tipo_actualizacion ) {
		case 'mayor':
			$nivel = 3;
			break;
		case 'menor':
			$nivel = 2;
			break;
		case 'parche':
			$nivel = 1;
			break;
		case 'mantener':
			$nivel = 0;
			break;
		default:
			$nivel = $tipo_actualizacion;
	}
	return $nivel;
}
