<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Lista de opciones guardadas en la base de datos para configuración y desinstalación.
 *
 * @package   Automatic Safe Update
 * @author    ABCdatos
 * @license   GPLv2
 * @link      https://wordpress.org/plugins/updateguard/
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );

/** Lista de variables usadas en tabla options. */
function svuc_lista_opciones() {
	return array(
		'svuc_version',
		'svuc_admin_email',
		'svuc_notificar',
		'svuc_admin_menu',
		'svuc_json',
		'svuc_hash',
		'svuc_actualizaciones_aplicadas',
		'svuc_actualizaciones_manuales',
		'svuc_actualizaciones_informadas',
		'svuc_log',
		'svuc_lineas_log',
		'svuc_actualizacion_omision',
		'svuc_plugins',
		'svuc_lock_settings',
		'svuc_actualizacion_nucleo',
		'svuc_actualizacion_temas',
		'svuc_actualizacion_traducciones',
		'svuc_test_update_level',
	);
}
