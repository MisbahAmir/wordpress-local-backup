<?php
/**
 * Plugin Name: UpdateGuard – Safe Auto Updates, Semantic Version Control and Update Manager
 * Plugin URI:       https://wordpress.org/plugins/updateguard/
 * Description:      Automatically update WordPress plugins, themes, and core using semantic versioning. Control which version updates are applied based on major, minor, or patch levels for enhanced security and stability.
 * Version:          2.0.0
 * Author:           eLearning evolve
 * Author URI:       https://profiles.wordpress.org/adeelraza_786hotmailcom
 * License:          GPLv2
 * License URI:      https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:      updateguard
 * Domain Path:      /languages
 * Requires at least: 6.0
 * Requires PHP:     7.4
 * Tested up to:     6.9
 *
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_action( 'admin_enqueue_scripts', 'updateguard_enqueue_admin_assets' );
function updateguard_enqueue_admin_assets( $hook ) {

    // Sirf UpdateGuard ke admin page par load ho
    if ( $hook !== 'toplevel_page_updateguard' ) {
        return;
    }

    wp_enqueue_script(
        'updateguard-admin-js',
        plugin_dir_url( __FILE__ ) . 'assets/js/admin.js',
        array(),
        '2.0.0',
        true
    );

	 wp_enqueue_style(
        'updateguard-admin-css',
        plugin_dir_url( __FILE__ ) . 'assets/css/admin.css',
        array(),
        '2.0.0'
    );
}

/**
 * Get option value (multisite-compatible).
 * Uses get_site_option() in multisite, get_option() in single site.
 *
 * @param string $option_name Option name.
 * @param mixed  $default     Default value.
 * @return mixed Option value.
 */
function svuc_get_option( $option_name, $default = false ) {
	if ( is_multisite() ) {
		return get_site_option( $option_name, $default );
	}
	return get_option( $option_name, $default );
}

/**
 * Update option value (multisite-compatible).
 * Uses update_site_option() in multisite, update_option() in single site.
 *
 * @param string $option_name Option name.
 * @param mixed  $value       Option value.
 * @return bool Success status.
 */
function svuc_update_option( $option_name, $value ) {
	if ( is_multisite() ) {
		return update_site_option( $option_name, $value );
	}
	return update_option( $option_name, $value );
}

require_once plugin_dir_path( __FILE__ ) . 'includes/functions.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/configuracion.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/mail.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-svuc-actualizacion.php';
require_once plugin_dir_path( __FILE__ ) . 'lista-opciones.php';

if ( is_admin() ) {
	if ( ! svuc_conf_lock_settings() ) {
		include_once 'admin/options.php';
	}
}

add_filter( 'auto_update_plugin', 'svuc_auto_update_plugin_filtro', 10, 2 );
function svuc_auto_update_plugin_filtro( $update, $item ) {
	// Extract slug from plugin file path if not already set
	if ( ! property_exists( $item, 'slug' ) && property_exists( $item, 'plugin' ) ) {
		$item->slug = svuc_element_slug( $item->plugin );
	}
	if ( ! property_exists( $item, 'slug' ) || '' === $item->slug ) {
		$actualizar = false;
	} elseif ( 'updateguard' === $item->slug || 'automatic-safe-update' === $item->slug ) {
		$actualizar = true;
	} elseif ( 'a-fake-plugin' === $item->slug ) {
		$actualizar = true;
	} else {
		$installed_version = svuc_plugin_version( $item->slug );
		if ( isset( $item->new_version ) ) {
			$requiere_actualizar = svuc_requiere_actualizar_plugin( $item->slug, $item->new_version );
			if ( $requiere_actualizar ) {
				$actualizar = svuc_corresponde_actualizar_plugin( $item->slug, $item->new_version );
				if ( $actualizar ) {
					// Store allowed update temporarily to verify completion later
					$allowed_updates = svuc_get_option( 'svuc_allowed_updates', array() );
					$allowed_updates[ $item->slug ] = array(
						'old_version' => $installed_version,
						'new_version' => $item->new_version,
						'timestamp'   => time(),
					);
					svuc_update_option( 'svuc_allowed_updates', $allowed_updates );
					$mensaje_actualizaciones_aplicadas = svuc_get_option( 'svuc_actualizaciones_aplicadas' );
					$nueva_actualizacion               = svuc_texto_actualizacion( $item->slug, $installed_version, $item->new_version, true );
					$mensaje_actualizaciones_aplicadas .= $nueva_actualizacion . "\n";
					svuc_update_option( 'svuc_actualizaciones_aplicadas', $mensaje_actualizaciones_aplicadas );
					svuc_retira_manual( $item->slug );
				} else {
					$mensaje_actualizaciones_denegadas = svuc_get_option( 'svuc_actualizaciones_manuales' );
					$nueva_actualizacion               = svuc_texto_actualizacion( $item->slug, $installed_version, $item->new_version, false );
					$mensaje_actualizaciones_denegadas = svuc_actualiza_lista( $mensaje_actualizaciones_denegadas, $nueva_actualizacion );
					svuc_update_option( 'svuc_actualizaciones_manuales', $mensaje_actualizaciones_denegadas );
				}
			} else {
				$actualizar = false;
			}
		} else {
			$actualizar = false;
		}
	}
	return $actualizar;
}

// Block manual/forced plugin updates that violate UpdateGuard – Safe Auto Updates, Semantic Version Control and Update Manager policy
add_filter( 'upgrader_pre_download', 'svuc_block_manual_update_if_disallowed', 10, 3 );
function svuc_block_manual_update_if_disallowed( $reply, $package, $upgrader ) {
	// Only act on plugin upgrades where a plugin is identified
	$plugin_file = null;
	if ( ! empty( $upgrader ) && ! empty( $upgrader->skin ) && ! empty( $upgrader->skin->plugin ) ) {
		$plugin_file = $upgrader->skin->plugin;
	} elseif ( ! empty( $upgrader ) && ! empty( $upgrader->skin ) && ! empty( $upgrader->skin->plugin_info['Name'] ) && ! empty( $upgrader->skin->plugin_info['plugin'] ) ) {
		$plugin_file = $upgrader->skin->plugin_info['plugin'];
	}

	if ( ! $plugin_file ) {
		return $reply;
	}

	$slug = svuc_element_slug( $plugin_file );
	if ( ! $slug ) {
		return $reply;
	}

	// Always allow UpdateGuard – Safe Auto Updates, Semantic Version Control and Update Manager itself
	if ( in_array( $slug, array( 'updateguard', 'automatic-safe-update' ), true ) ) {
		return $reply;
	}

	// Look up intended new version from the update transient
	$updates = get_site_transient( 'update_plugins' );
	if ( empty( $updates->response[ $plugin_file ] ) || empty( $updates->response[ $plugin_file ]->new_version ) ) {
		return $reply;
	}
	$new_version = $updates->response[ $plugin_file ]->new_version;

	// If policy says do not update, block with clear error
	if ( ! svuc_corresponde_actualizar_plugin( $slug, $new_version ) ) {
		return new WP_Error( 'svuc_blocked', __( 'UpdateGuard – Safe Auto Updates, Semantic Version Control and Update Manager blocked this plugin update based on policy (level/slug match).', 'updateguard' ) );
	}

	return $reply;
}

// Also guard via package options (hook_extra has plugin file reliably during bulk upgrades)
add_filter( 'upgrader_package_options', 'svuc_block_manual_update_package_options', 10, 1 );
function svuc_block_manual_update_package_options( $options ) {
	if ( empty( $options['hook_extra']['type'] ) || 'plugin' !== $options['hook_extra']['type'] ) {
		return $options;
	}

	$plugin_file = null;
	if ( ! empty( $options['hook_extra']['plugin'] ) ) {
		$plugin_file = $options['hook_extra']['plugin'];
	} elseif ( ! empty( $options['hook_extra']['plugins'][0] ) ) {
		$plugin_file = $options['hook_extra']['plugins'][0];
	}

	if ( ! $plugin_file ) {
		return $options;
	}

	$slug = svuc_element_slug( $plugin_file );
	if ( ! $slug ) {
		return $options;
	}

	if ( in_array( $slug, array( 'updateguard', 'automatic-safe-update' ), true ) ) {
		return $options;
	}

	$updates = get_site_transient( 'update_plugins' );
	if ( empty( $updates->response[ $plugin_file ] ) || empty( $updates->response[ $plugin_file ]->new_version ) ) {
		return $options;
	}
	$new_version = $updates->response[ $plugin_file ]->new_version;

	if ( ! svuc_corresponde_actualizar_plugin( $slug, $new_version ) ) {
		return new WP_Error( 'svuc_blocked', __( 'UpdateGuard – Safe Auto Updates, Semantic Version Control and Update Manager blocked this plugin update based on policy (level/slug match).', 'updateguard' ) );
	}

	// If allowed, ensure the plugin remains in the package list (no change needed).
	return $options;
}

add_filter( 'pre_set_site_transient_update_plugins', 'svuc_filter_set_transient_update_plugins', 15 );
add_filter( 'site_transient_update_plugins', 'svuc_filter_set_transient_update_plugins', 15 );
function svuc_filter_set_transient_update_plugins( $transient ) {
	// Remove disallowed updates from the transient so forced/bulk updates cannot bypass policy.
	if ( ! empty( $transient->response ) && is_array( $transient->response ) ) {
		foreach ( $transient->response as $plugin_file => $data ) {
			if ( empty( $data->new_version ) ) {
				continue;
			}
			$slug = svuc_element_slug( $plugin_file );
			if ( ! $slug ) {
				continue;
			}
			if ( in_array( $slug, array( 'updateguard', 'automatic-safe-update' ), true ) ) {
				continue;
			if ( ! svuc_corresponde_actualizar_plugin( $slug, $data->new_version ) ) {
				}
			}
		}
	}

	$muestra = $transient;
	unset( $muestra->{'last_checked'} );
	$muestra_json_actual = wp_json_encode( $muestra );
	$hash_md5_actual     = md5( $muestra_json_actual );
	$muestra_json_anterior = svuc_get_option( 'svuc_json' );
	$hash_md5_anterior     = svuc_get_option( 'svuc_hash' );
	$actualizaciones_aplicadas  = svuc_get_option( 'svuc_actualizaciones_aplicadas' );
	$actualizaciones_manuales   = svuc_get_option( 'svuc_actualizaciones_manuales' );
	$actualizaciones_informadas = svuc_get_option( 'svuc_actualizaciones_informadas' );

	if ( ! $hash_md5_anterior ) {
		svuc_update_option( 'svuc_hash', $hash_md5_actual );
		svuc_update_option( 'svuc_json', $muestra_json_actual );
		svuc_update_option( 'svuc_actualizaciones_informadas', '' );
	} elseif ( svuc_json_transitorio_vacio( $muestra_json_actual ) ) {
	} elseif ( $hash_md5_anterior && $hash_md5_anterior !== $hash_md5_actual ) {
		if ( $actualizaciones_aplicadas ) {
			svuc_envia_email_actualizaciones();
		} elseif ( $actualizaciones_manuales ) {
			svuc_envia_email_actualizaciones();
		} elseif ( svuc_actualizaciones_informar( svuc_mensaje_actualizaciones_pendientes( $muestra, false ) ) ) {
			svuc_envia_email_actualizaciones( $muestra );
		} else {
			svuc_envia_email_actualizaciones();
		}
		svuc_update_option( 'svuc_hash', $hash_md5_actual );
		svuc_update_option( 'svuc_json', $muestra_json_actual );
	} else {
	}
	return $transient;
}

add_filter( 'auto_plugin_update_send_email', '__return_false' );
add_action( 'upgrader_process_complete', 'svuc_log_completed_plugin_update', 10, 2 );
function svuc_log_completed_plugin_update( $upgrader, $hook_extra ) {
	// Only process plugin updates
	if ( ! isset( $hook_extra['type'] ) || 'plugin' !== $hook_extra['type'] ) {
		return;
	}

	// Get list of updated plugins
	if ( ! isset( $hook_extra['plugins'] ) || ! is_array( $hook_extra['plugins'] ) ) {
		return;
	}

	$allowed_updates = svuc_get_option( 'svuc_allowed_updates', array() );
	// Clean up old allowed updates (older than 24 hours) to prevent option bloat
	$cleanup_time = time() - (24 * 60 * 60); // 24 hours ago
	foreach ( $allowed_updates as $cleanup_slug => $cleanup_data ) {
		if ( isset( $cleanup_data['timestamp'] ) && $cleanup_data['timestamp'] < $cleanup_time ) {
			unset( $allowed_updates[ $cleanup_slug ] );
		}
	}
	if ( count( $allowed_updates ) !== count( svuc_get_option( 'svuc_allowed_updates', array() ) ) ) {
		svuc_update_option( 'svuc_allowed_updates', $allowed_updates );
	}


	foreach ( $hook_extra['plugins'] as $plugin_file ) {
		$slug = svuc_element_slug( $plugin_file );
		
		if ( ! $slug || ! isset( $allowed_updates[ $slug ] ) ) {
			continue;
		}

		$allowed_update = $allowed_updates[ $slug ];
		$old_version     = $allowed_update['old_version'];
		$expected_new_version = $allowed_update['new_version'];
		
		// Get actual current version after update
		$actual_new_version = svuc_plugin_version( $slug );
		
		// Verify the update actually completed successfully
		if ( $actual_new_version && $actual_new_version !== $old_version ) {
			// Update was successful - log it
			svuc_anota_log( 'Plugin Updated: ' . $slug . ' ' . $old_version . ' to ' . $actual_new_version );
			
			// Remove from allowed updates list
			unset( $allowed_updates[ $slug ] );
			svuc_update_option( 'svuc_allowed_updates', $allowed_updates );
		} elseif ( $actual_new_version === $old_version ) {
			// Update didn't complete - remove from allowed list but don't log
			unset( $allowed_updates[ $slug ] );
			svuc_update_option( 'svuc_allowed_updates', $allowed_updates );
		}
	}
}


add_filter( 'auto_update_translation', 'svuc_auto_update_traduccion_filtro', 10, 2 );
function svuc_auto_update_traduccion_filtro( $update, $item ) {
	$actualizar = svuc_get_option( 'svuc_actualizacion_traducciones', $update );
	return $actualizar;
}

add_filter( 'auto_update_theme', 'svuc_auto_update_tema_filtro', 10, 2 );
function svuc_auto_update_tema_filtro( $update, $item ) {
	$actualizar = svuc_get_option( 'svuc_actualizacion_temas', $update );
	return $actualizar;
}

add_filter( 'plugin_action_links', 'svuc_plugin_action_links', 10, 2 );
function svuc_plugin_action_links( $links, $file ) {
	static $this_plugin;
	if ( ! $this_plugin ) {
		$this_plugin = plugin_basename( __FILE__ );
	}
	if ( $file === $this_plugin ) {
		if ( svuc_conf_lock_settings() ) {
			$settings_link = '<b title="' . __( 'Settings has been locked by administrator.', 'updateguard' ) . '" style="color:green">' . __( 'Settings locked', 'updateguard' ) . '</b>';
			array_push( $links, $settings_link );
		} else {
			$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=updateguard' ) ) . '" title="' . esc_attr__( 'Plugin settings', 'updateguard' ) . '">' . esc_html__( 'Settings', 'updateguard' ) . '</a>';
			array_unshift( $links, $settings_link );
		}
	}
	return $links;
}

function svuc_get_version() {
	$plugin_data    = get_plugin_data( __FILE__ );
	$plugin_version = $plugin_data['Version'];
	return $plugin_version;
}
