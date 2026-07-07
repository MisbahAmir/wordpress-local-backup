<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** Common utility functions.
 *
 * @package   UpdateGuard – Safe Auto Updates, Semantic Version Control and Update Manager
 * @author    eLearning Evolve
 * @license   GPLv2
 * @link      https://wordpress.org/plugins/updateguard/
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );

/** Nivel al que está configurado que debe actualizarse un plugin.
 * Según la configuración, el plugin puede ser o no actualizable para cambios de versiones de determinados niveles.
 *
 * @param string $slug Slug del plugin.
 * @return int Nivel al que debe actualizarse el plugin.
 */
function svuc_nivel_configurado_plugin( $slug ) {
	// Nivel genérico configurado por omisión.
	$nivel = svuc_conf_actualizacion_omision();

	// Posible nivel particular configurado.
	$lista_plugins = svuc_plugins_configurados();
	if ( isset( $lista_plugins[ $slug ] ) ) {
		$nivel = $lista_plugins[ $slug ];
	}

	return $nivel;
}

/** Determina si el plugin es más nuevo que el instalado para saber si requiere actualizarse, independientemente de lo configurado.
 *
 * @param string $slug Slug del plugin.
 * @param string $new_version Versión nueva pendiente de aplicar.
 * @return boolean true|false segun si es una actualización pendiente.
 */
function svuc_requiere_actualizar_plugin( $slug, $new_version ) {
	$installed_version             = svuc_plugin_version( $slug );
	$nivel_actualizacion_pendiente = svuc_nivel_actualizacion_pendiente( $installed_version, $new_version );
	if ( $nivel_actualizacion_pendiente ) {
		$requiere_actualizar = true;
	} else {
		$requiere_actualizar = false;
	}
	return $requiere_actualizar;
}

/** Determina si el plugin requiere actualizarse conforme a lo configurado.
 *
 * @param string $slug Slug del plugin.
 * @param string $new_version Versión nueva pendiente de aplicar.
 * @return boolean true|false según si debe aplicarse la actualización.
 */
function svuc_corresponde_actualizar_plugin( $slug, $new_version ) {
	$installed_version             = svuc_plugin_version( $slug );
	$nivel_actualizacion_pendiente = svuc_nivel_actualizacion_pendiente( $installed_version, $new_version );
	$actualizable                  = svuc_plugin_actualizable_nivel( $slug, $nivel_actualizacion_pendiente );
	$mensaje                       = __( 'upgradeable', 'updateguard' ) . " $slug $installed_version " . __( 'to', 'updateguard' ) . " $new_version";
	if ( ! $actualizable ) {
		$mensaje = "no $mensaje";
	}
	$mensaje = ' ' . ucfirst( $mensaje );
	return $actualizable;
}

/** Determina si es aplicable al plugin el nivel de actualización consultado.
 *
 * @param string $slug Slug del plugin.
 * @param int    $nivel_actualizacion .
 * @return boolean true|false según si es deben aplicarse las actualizaciones de ese nivel a ese plugin.
 */
function svuc_plugin_actualizable_nivel( $slug, $nivel_actualizacion ) {
	$nivel_configurado = svuc_nivel_configurado_plugin( $slug );
	// Level 0 (Hold) means no updates - always return false
	if ( $nivel_configurado === 0 ) {
		$actualizable = false;
	} elseif ( $nivel_configurado >= $nivel_actualizacion ) {
		$actualizable = true;
	} else {
		$actualizable = false;
	}
	return $actualizable;
}

/** Determina la versión actualmente instalada del plugin.
 *
 * @param string $slug Slug del plugin.
 * @return string Versión instalada del plugin.
 */
function svuc_plugin_version( $slug ) {
	$local_version = '';

	if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'is_plugin_active' ) ) {
		include_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$plugins = get_plugins();
	// Recorre los plugins existentes buscando el solicitado.
	foreach ( $plugins as $plugin_file => $plugin_data ) {
		$slug_leido = svuc_element_slug( $plugin_file );
		// En la coincidencia trata la excepción del plugin del core sin directorio propio Hello Dolly.
		if ( $slug_leido === $slug
			|| (
				'hello' === $slug_leido &&
				'hello-dolly' === $slug
			)
		) {
			$local_version = $plugin_data['Version'];
			break;
		}
	}

	if ( ! $local_version ) {
		// Advierte en el log que no se pudo obtener la versión del plugin.
	}

	return $local_version;
}

function svuc_theme_version( $slug ) {
	$type = 'theme';
	return svuc_element_version( $type, $slug );
}

function svuc_element_version( $type, $slug ) {
    // Agar required functions exist nahi karti toh load karo
    if ( ! function_exists( 'get_' . $type . 's' ) || ! function_exists( 'is_' . $type . '_active' ) ) {
        switch ( $type ) {
            case 'plugin':
                if ( ! function_exists( 'get_plugins' ) ) {
                    require_once ABSPATH . 'wp-admin/includes/plugin.php';
                }
                break;

            case 'file':
                if ( ! function_exists( 'get_file_data' ) ) {
                    require_once ABSPATH . 'wp-admin/includes/file.php';
                }
                break;

            case 'theme':
                if ( ! function_exists( 'wp_get_themes' ) ) {
                    require_once ABSPATH . 'wp-admin/includes/theme.php';
                }
                break;

            case 'upgrade':
                if ( ! function_exists( 'wp_upgrade' ) ) {
                    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
                }
                break;

            default:
                // Unknown type, ignore or throw error
                return null;
        }
    }

    // Call the correct WordPress function dynamically
    $function_name = "get_{$type}s";
    if ( ! function_exists( $function_name ) ) {
        return null; // agar phir bhi function exist nahi karta
    }

    $elements = call_user_func( $function_name );

    $local_version = '';
    foreach ( $elements as $element_file => $element_data ) {
        $slug_leido = svuc_element_slug( $element_file );
        if ( $slug_leido === $slug ) {
            $local_version = $element_data['Version'];
            break;
        }
    }

    return $local_version;
}


/** Indica cuál es el nivel de la actualización pendiente para pasar de la instalada a la nueva.
 * 3: Mayor.
 * 2: Menor.
 * 1: Parche.
 * 0: Ninguna.
 *
 * @param string $instalada La versión actualmente instalada.
 * @param string $nueva La nueva versión pendiente de instalar.
 * @return integer el nivel de actualización a aplicar
 */
function svuc_nivel_actualizacion_pendiente( $instalada, $nueva ) {
	if ( svuc_version_comparar( svuc_version_mayor( $instalada ), svuc_version_mayor( $nueva ) ) ) {
		$nivel = 3;
	} elseif ( svuc_version_comparar( svuc_version_menor( $instalada ), svuc_version_menor( $nueva ) ) ) {
		$nivel = 2;
	} elseif ( svuc_version_comparar( svuc_version_parche( $instalada ), svuc_version_parche( $nueva ) ) ) {
			$nivel = 1;
	} else {
			$nivel = 0;
	}
	return $nivel;
}

function svuc_version_actualizada_mayor( $instalada, $nueva ) {
	if ( svuc_version_comparar( svuc_version_mayor( $instalada ), svuc_version_mayor( $nueva ) ) ) {
		$actualizada = true;
	} else {
		$actualizada = false;
	}
	return $actualizada;
}

function svuc_version_actualizada_menor( $instalada, $nueva ) {
	if ( ! svuc_version_actualizada_mayor( $instalada, $nueva ) && svuc_version_comparar( svuc_version_menor( $instalada ), svuc_version_menor( $nueva ) ) ) {
		$actualizada = true;
	} else {
		$actualizada = false;
	}
	return $actualizada;
}

function svuc_version_actualizada_parche( $instalada, $nueva ) {
	if ( ! svuc_version_actualizada_menor( $instalada, $nueva ) && svuc_version_comparar( svuc_version_parche( $instalada ), svuc_version_parche( $nueva ) ) ) {
		$actualizada = true;
	} else {
		$actualizada = false;
	}
	return $actualizada;
}

function svuc_version_comparar( $instalada, $nueva ) {
	// Incompleta.
	return version_compare( $nueva, $instalada, '>' );
}

function svuc_version_mayor( $version ) {
	$version       = svuc_limpia_version( $version );
	$version       = explode( '.', $version );
	$version_mayor = '';
	if ( isset( $version[0] ) ) {
		$version_mayor = $version[0];
	}
	return $version_mayor;
}

function svuc_version_menor( $version ) {
	$version       = svuc_limpia_version( $version );
	$version       = explode( '.', $version );
	$version_menor = '';
	if ( isset( $version[1] ) ) {
		$version_menor = $version[1];
	}
	return $version_menor;
}

function svuc_version_parche( $version ) {
    $version_parts = explode('.', svuc_limpia_version($version));
    return isset($version_parts[2]) ? $version_parts[2] : 0;
}


function svuc_limpia_version( $version ) {
	// Retira ".0" finales.
	$version = strtolower( $version );
	$version = preg_replace( '/\.0$/', '', $version );
	return $version;
}



/**
 * Obtiene el slug de un plugin a partir de su ruta.
 *
 * Esta función extrae el slug del plugin de su ruta.
 * Maneja casos especiales como el plugin 'Hello Dolly' que está en el directorio raíz de plugins.
 *
 * @param string $ruta La ruta del archivo del plugin.
 * @return string|null El slug del plugin o null si no puede determinarse.
 */
function svuc_element_slug( $ruta ) {
	// Slug del plugin a retornar.
	$slug = null;

	// Comprueba si es el plugin 'Hello Dolly' que está en el directorio raíz.
	if ( WP_PLUGIN_DIR . '/hello.php' === $ruta ) {
		$slug = 'hello-dolly';
	} else {
		// Encuentra la primera posición de '/' en la ruta.
		$pos = stripos( $ruta, '/' );
		if ( false !== $pos ) {
			// La ruta incluye un directorio. El slug se asume que es el nombre de ese directorio.
			$slug = substr( $ruta, 0, $pos );
		} else {
			// Encuentra la primera posición de '.php' en la ruta.
			$pos = stripos( $ruta, '.php' );
			if ( false !== $pos ) {
				// No hay directorio en la ruta, asumimos que el slug es el nombre del archivo (sin la extensión .php).
				$slug = substr( $ruta, 0, $pos );
			}
		}
	}

	return $slug;
}

function svuc_json_transitorio_vacio( $json_transitorio ) {
	return strlen( $json_transitorio ) <= 4;
}

function svuc_anota_log( $texto ) {
	if ( '' !== $texto ) {
		$log_lines_limit = svuc_conf_lineas_log();

		// Solo detiene el log si hay un valor configurado y es cero.
		if ( $log_lines_limit ) {

			// Lee el log y lo convierte en matriz.
			$log_full   = svuc_get_option( svuc_log_option_name() );
			$fecha_hora = current_time( 'mysql' );

			// Inicialización del log.
			if ( ! $log_full ) {
				$log_full = $fecha_hora . ' *** Inicio del log. ***';
			}

			// Convierte el log en matriz para gestionar la rotación.
			$log_full = explode( "\n", $log_full );

			// Limita la cantidad de líneas almacenadas.
			$log_lines_actual = count( $log_full );
			while ( $log_lines_actual >= $log_lines_limit ) {
				array_shift( $log_full );
				$log_lines_actual = count( $log_full );
			}

			// Agrega la nueva línea y lo guarda todo.
			array_push( $log_full, $fecha_hora . ' ' . $texto );
			$log_full = implode( "\n", $log_full );
			preg_replace( "/\n\n/", "\n", $log_full );
			svuc_update_option( svuc_log_option_name(), $log_full );
		}
	}
}

function svuc_get_plugin_updates() {
	$all_plugins     = get_plugins();
	$upgrade_plugins = array();
	$current         = get_site_transient( 'update_plugins' );
	foreach ( (array) $all_plugins as $plugin_file => $plugin_data ) {
		if ( isset( $current->response[ $plugin_file ] ) ) {
			$upgrade_plugins[ $plugin_file ]         = (object) $plugin_data;
			$upgrade_plugins[ $plugin_file ]->update = $current->response[ $plugin_file ];
		}
	}
	return $upgrade_plugins;
}

function svuc_texto_actualizacion( $slug, $version_actual, $new_version, $automatica = false ) {
	$texto = "$slug $version_actual -> $new_version: ";
	if ( $automatica ) {
		$texto .= __( 'Automatic', 'updateguard' );
	} else {
		$texto .= __( 'Manual', 'updateguard' );
	}
	return $texto;
}

function svuc_actualiza_lista( $update_textes, $nueva_actualizacion ) {
	$actualizacion_nueva   = svuc_actualizacion_linea_a_hash( $nueva_actualizacion );
	$update_textes = svuc_limpia_lista_compacta( $update_textes );
	$lista                 = explode( "\n", $update_textes );

	// Evita que se agregue un duplicado con una versión diferente.
	$renovada = false;
	$i        = 0;
	foreach ( $lista as $update_text ) {
		if ( $update_text ) {
			$actualizacion_lista = svuc_actualizacion_linea_a_hash( $update_text );
			if ( $actualizacion_lista['slug'] === $actualizacion_nueva['slug'] ) {
				$lista[ $i ] = $update_text; // Renovar datos.
				$renovada    = true;
			} else {
			}
		}
		$i++;
	}

	// Si no se actualizó sobre una existente, adding.
	if ( ! $renovada ) {
		array_push( $lista, $nueva_actualizacion );
	}

	sort( $lista );
	$update_textes  = implode( "\n", $lista );
	$update_textes .= "\n";
	return $update_textes;
}

/** De la lista dada, retira las actualizaciones que ya estén aplicadas. */
function svuc_retira_actualizadas( $update_textes ) {
	$update_textes = svuc_limpia_lista_compacta( $update_textes );
	$lista                 = explode( "\n", $update_textes );
	foreach ( $lista as $update_text ) {
		if ( $update_text ) {
			$actualizacion_lista = svuc_actualizacion_linea_a_hash( $update_text );
			if ( svuc_plugin_version( $actualizacion_lista['slug'] ) === $actualizacion_lista['version_nueva'] ) {
				$update_textes = svuc_retira_lista( $update_textes, $actualizacion_lista['slug'] );
			}
		}
	}
	return $update_textes;
}

/** Retira de la lista de actualizaciones manuales un slug determinado. */
function svuc_retira_manual( $slug ) {
	$mensaje_actualizaciones_denegadas = svuc_get_option( 'svuc_actualizaciones_manuales' );
	$mensaje_actualizaciones_denegadas = svuc_retira_lista( $mensaje_actualizaciones_denegadas, $slug );
	svuc_update_option( 'svuc_actualizaciones_manuales', $mensaje_actualizaciones_denegadas );
}

function svuc_retira_lista( $update_textes, $slug ) {
	$update_textes = svuc_limpia_lista_compacta( $update_textes );
	$lista                 = explode( "\n", $update_textes );
	$posicion = 0;
	foreach ( $lista as $update_text ) {
		if ( $update_text ) {
			$actualizacion_lista = svuc_actualizacion_linea_a_hash( $update_text );
			if ( $actualizacion_lista['slug'] === $slug ) {
				// Elimina el elemento coincidente de la matriz.
				array_splice( $lista, $posicion, 1 );
			} else {
			}
		}
		$posicion++;
	}
	$update_textes = implode( "\n", $lista );
	$update_textes = svuc_limpia_lista_compacta( $update_textes );
	return $update_textes;
}

/** Retira posibles líneas vacías y ordena. */
function svuc_limpia_lista_compacta( $update_textes ) {
	$lista = explode( "\n", $update_textes );
	sort( $lista );
	while ( $lista && ! $lista[0] ) {
		array_shift( $lista ); // Elimina el primer elemento si está vacío.
	}
	$update_textes = implode( "\n", $lista );
	if ( $update_textes ) {
		$update_textes .= "\n";
	}
	return $update_textes;
}

/** Pasa el formato compacto a un hash. */
function svuc_actualizacion_linea_a_hash( $actualizacion ) {
	$palabra    = explode( ' ', $actualizacion );
	$palabra[3] = preg_replace( '/(.*):$/', '$1', $palabra[3] );
	// El uso de "[" en lugar de "array(" es incompatible con PHP 5.3.
	$hash = array(
		'slug'           => $palabra[0],
		'version_actual' => $palabra[1],
		'version_nueva'  => $palabra[3],
	);
	return $hash;
}

function svuc_plugin_url_changelog( $slug ) {
	return self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . $slug . '&section=changelog' );
}

/*
 * Inviable, requiere un nonce.
function svuc_actualizacion_url_actualizar ( $slug ) {
return self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . $slug . '%2F' . $slug . '.php' );
}
*/

/** Determina si entre las actualizaciones nuevas hay alguna no informada, para poder informar de ellas. */
function svuc_actualizaciones_informar( $actualizaciones_nuevas ) {
	$actualizaciones_informadas = svuc_get_option( 'svuc_actualizaciones_informadas' );
	$actualizaciones_informadas = svuc_limpia_lista_compacta( $actualizaciones_informadas );
	$actualizaciones_nuevas     = svuc_limpia_lista_compacta( $actualizaciones_nuevas );
	$lista_informadas           = explode( "\n", $actualizaciones_informadas );
	$lista_nuevas               = explode( "\n", $actualizaciones_nuevas );
	if ( array_diff( $lista_nuevas, $lista_informadas ) ) {
		$informar = true;
	} else {
		$informar = false;
	}
	return $informar;
}

function svuc_mensaje_pendientes_actualizar( $cantidad_pendientes ) {
	$mensaje  = _n( 'There is', 'There are', $cantidad_pendientes, 'updateguard' );
	$mensaje .= " $cantidad_pendientes ";
	$mensaje .= _n( 'plugin pending to update', 'plugins pending to update', $cantidad_pendientes, 'updateguard' );
	return $mensaje;
}

/** De un texto con la lista de plugins actualizados, rechazados o informados, genera el formato completo para el e-mail.  */
function svuc_reprocesa_lista_compacta( $update_textes_viejo, $indica_modo = true, $indica_estado = false ) {
	$update_textes_viejo = svuc_limpia_lista_compacta( $update_textes_viejo );
	$lista_actualizaciones_vieja = explode( "\n", $update_textes_viejo );
	$actualizacion               = new svuc_Actualizacion();
	$update_textes_email = '';
	foreach ( $lista_actualizaciones_vieja as $linea ) {
		// Solo procesa líneas interpretables.
		if ( $linea ) {
			$actualizacion->interpreta_linea( $linea );
			$update_textes_email .= $actualizacion->linea_nueva( $indica_modo, $indica_estado ) . "\n";
		}
	}
	return $update_textes_email;
}

/** De un texto con la lista de plugins actualizados, rechazados o informados, genera el formato completo para el e-mail. */
function svuc_extrae_no_aplicadas( $update_textes_compacto ) {
	$update_textes_compacto     = svuc_limpia_lista_compacta( $update_textes_compacto );
	$lista_actualizaciones_vieja        = explode( "\n", $update_textes_compacto );
	$actualizacion                      = new svuc_Actualizacion();
	$update_textes_no_aplicadas = '';
	foreach ( $lista_actualizaciones_vieja as $linea ) {
		// Solo procesa líneas interpretables.
		if ( $linea ) {
			// Solo toma las que no sean OK (aplicadas).
			$actualizacion->interpreta_linea( $linea );
			if ( $actualizacion->texto_estado() !== 'OK' ) {
				$update_textes_no_aplicadas .= $actualizacion->linea_compacta() . "\n";
			}
		}
	}
	return $update_textes_no_aplicadas;
}

function svuc_plugins_configurados() {
	$lista_plugins = svuc_get_option( 'svuc_plugins' );
	// Si no hay valores, entrega una matriz vacía para evitar errores en los foreach.
	if ( empty( $lista_plugins ) ) {
		$lista_plugins = array();
	}
	return $lista_plugins;
}

function svuc_plugin_esta_configurado( $slug ) {
	$esta_configurado           = false;
	$lista_plugins_configurados = svuc_plugins_configurados();
	if ( ! empty( $lista_plugins_configurados ) ) {
		foreach ( $lista_plugins_configurados as $elemento => $valor ) {
			if ( $elemento === $slug ) {
				$esta_configurado = true;
				break;
			}
		}
	}
	return $esta_configurado;
}

function svuc_plugin_nombre( $slug ) {
	if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'is_plugin_active' ) ) {
		include_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$plugins = get_plugins();
	// Si no lo localiza, mejor entregar el slug que nada.
	$name = $slug;
	// Recorre los plugins existentes buscando el solicitado.
	foreach ( $plugins as $plugin_file => $plugin_data ) {
		$slug_leido = svuc_element_slug( $plugin_file );
		if ( $slug_leido === $slug ) {
			$name = $plugin_data['Name'];
			break;
		}
	}
	return $name;
}

function svuc_log_option_name() {
	return 'svuc_log';
}
