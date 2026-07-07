<?php
/**
 * Runs on Uninstall of Automatic Safe Update
 *
 * @package   Automatic Safe Update
 * @author    ABCdatos
 * @license   GPLv2
 * @link      https://wordpress.org/plugins/updateguard/
 */

// Uninstall deleting used options.
// Desinstalación, borrando las opciones empleadas.

// if uninstall.php is not called by WordPress, die.
defined( 'WP_UNINSTALL_PLUGIN' ) || die( 'Access denied.' );

require_once plugin_dir_path( __FILE__ ) . 'lista-opciones.php';

/** Removes all the option values defined in the array. */
foreach ( svuc_lista_opciones() as $svuc_nombre_opcion ) {
	delete_option( $svuc_nombre_opcion );
	// For site options in multisite.
	delete_site_option( $svuc_nombre_opcion );
}
