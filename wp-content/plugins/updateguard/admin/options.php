<?php
/**
 * Admin options page for UpdateGuard – Safe Auto Updates, Semantic Version Control and Update Manager
 *
 * @package   UpdateGuard – Safe Auto Updates, Semantic Version Control and Update Manager
 * @author    ABCdatos (Forked)
 * @license   GPLv2
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );

/**
 * Register admin menu
 */
function svuc_add_admin_menu() {
	$capability = is_multisite() ? 'manage_network_options' : 'manage_options';
	
	add_menu_page(
		__( 'UpdateGuard ', 'updateguard' ),
		__( 'UpdateGuard ', 'updateguard' ),
		$capability,
		'updateguard',
		'svuc_admin',
		'dashicons-update',
		3
	);
}

// Register menu hooks
if ( is_multisite() ) {
	add_action( 'network_admin_menu', 'svuc_add_admin_menu' );
	add_action( 'network_admin_edit_updateguard', 'svuc_settings_save_redirect' );
} else {
	add_action( 'admin_menu', 'svuc_add_admin_menu' );
}
function svuc_whitelist_options( $whitelist_options ) {
	$whitelist_options['updateguard'] = array(
		'svuc_actualizacion_omision',
		'svuc_admin_email',
		'svuc_lineas_log',
		'svuc_plugins',
		'svuc_lock_settings',
		'svuc_actualizacion_traducciones',
		'svuc_test_update_level',
		'svuc_actualizacion_temas',
	);
	return $whitelist_options;
}
add_filter( 'whitelist_options', 'svuc_whitelist_options' );
add_filter( 'allowed_options', 'svuc_whitelist_options' );

add_action( 'admin_init', 'svuc_settings_init' );
// Whitelist options for Settings API (required for form saving)

/**
 * Settings save redirect for network admin
 */
function svuc_settings_save_redirect() {
	check_admin_referer( 'updateguard-options' );
	
	// In multisite network admin, we must manually save settings
	// because the Settings API doesn't work the same way
	
	// Save all registered settings
	if ( isset( $_POST['svuc_actualizacion_omision'] ) ) {
		$value = intval( $_POST['svuc_actualizacion_omision'] );
		if ( $value >= 0 && $value <= 3 ) {
			svuc_update_option( 'svuc_actualizacion_omision', $value );
		}
	}
	
	if ( isset( $_POST['svuc_admin_email'] ) ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
		$value = sanitize_email( wp_unslash( $_POST['svuc_admin_email'] ) );
		svuc_update_option( 'svuc_admin_email', $value );
	}
	
	if ( isset( $_POST['svuc_lineas_log'] ) ) {
		$value = absint( $_POST['svuc_lineas_log'] );
		if ( $value < 100 ) {
			$value = 100;
		} elseif ( $value > 50000 ) {
			$value = 50000;
		}
		svuc_update_option( 'svuc_lineas_log', $value );
	}
	
	if ( isset( $_POST['svuc_plugins'] ) && is_array( $_POST['svuc_plugins'] ) ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
		$plugins = svuc_sanear_plugins( wp_unslash( $_POST['svuc_plugins'] ) );
		svuc_update_option( 'svuc_plugins', $plugins );
	}
	
	if ( isset( $_POST['svuc_lock_settings'] ) ) {
		svuc_update_option( 'svuc_lock_settings', absint( $_POST['svuc_lock_settings'] ) );
	}
	
	// Save translation updates setting (checkbox - set to 0 if not checked)
	if ( isset( $_POST['svuc_actualizacion_traducciones'] ) ) {
		svuc_update_option( 'svuc_actualizacion_traducciones', 1 );
	} else {
		svuc_update_option( 'svuc_actualizacion_traducciones', 0 );
	}
	
	if ( isset( $_POST['svuc_test_update_level'] ) ) {
		$value = intval( $_POST['svuc_test_update_level'] );
		if ( $value >= 0 && $value <= 3 ) {
			svuc_update_option( 'svuc_test_update_level', $value );
		}
	}
	
	// Save theme updates setting (checkbox - set to 0 if not checked)
	if ( isset( $_POST['svuc_actualizacion_temas'] ) ) {
		svuc_update_option( 'svuc_actualizacion_temas', 1 );
	} else {
		svuc_update_option( 'svuc_actualizacion_temas', 0 );
	}
	
	wp_safe_redirect( add_query_arg( array( 'page' => 'updateguard', 'settings-updated' => 'true' ), network_admin_url( 'admin.php' ) ) );
	exit;
}

/**
 * Initialize settings
 */
// Sanitize callback for update level options (must allow 0)
function svuc_sanitize_update_level( $value ) {
	$value = absint( $value );
	// Ensure value is between 0 and 3
	if ( $value < 0 || $value > 3 ) {
		$value = 1; // Default to Patch
	}
	return $value;
}

// Sanitize callback for email
function svuc_sanitize_email( $value ) {
	return sanitize_email( $value );
}

// Sanitize callback for log lines
function svuc_sanitize_log_lines( $value ) {
	$value = absint( $value );
	if ( $value < 100 ) {
		$value = 100;
	} elseif ( $value > 50000 ) {
		$value = 50000;
	}
	return $value;
}

function svuc_settings_init() {
	register_setting( 'updateguard', 'svuc_actualizacion_omision', array(
		'sanitize_callback' => 'svuc_sanitize_update_level',
	) );
	register_setting( 'updateguard', 'svuc_admin_email', array(
		'sanitize_callback' => 'svuc_sanitize_email',
	) );
	register_setting( 'updateguard', 'svuc_lineas_log', array(
		'sanitize_callback' => 'svuc_sanitize_log_lines',
	) );
	register_setting( 'updateguard', 'svuc_plugins', array(
		'type'              => 'array',
		'default'           => array(),
		'sanitize_callback' => 'svuc_sanear_plugins',
	) );
	register_setting( 'updateguard', 'svuc_lock_settings', array(
		'sanitize_callback' => 'absint',
	) );
	register_setting( 'updateguard', 'svuc_actualizacion_traducciones', array(
		'sanitize_callback' => 'absint',
	) );
	register_setting( 'updateguard', 'svuc_test_update_level', array(
		'sanitize_callback' => 'svuc_sanitize_update_level',
	) );
	register_setting( 'updateguard', 'svuc_actualizacion_temas', array(
		'sanitize_callback' => 'absint',
	) );
	
	add_settings_section(
		'svuc_settings_section',
		__( 'Update Settings', 'updateguard' ),
		'svuc_settings_section_callback',
		'updateguard'
	);
	
	add_settings_field(
		'svuc_actualizacion_omision',
		__( 'Default plugin update level', 'updateguard' ),
		'svuc_actualizacion_omision_field',
		'updateguard',
		'svuc_settings_section'
	);
	
	add_settings_field(
		'svuc_admin_email',
		__( 'Send updates to e-mail address', 'updateguard' ),
		'svuc_admin_email_field',
		'updateguard',
		'svuc_settings_section'
	);
	
	add_settings_field(
		'svuc_lineas_log',
		__( 'Log max lines', 'updateguard' ),
		'svuc_lineas_log_field',
		'updateguard',
		'svuc_settings_section'
	);

		add_settings_field(
		'svuc_plugins',
		__( 'Individual plugin setting', 'updateguard' ),
		'svuc_plugins_individuales_callback',
		'updateguard',
		'svuc_settings_section',
		array()
	);
	
	add_settings_field(
		'svuc_actualizacion_traducciones',
		__( 'Update translations', 'updateguard' ),
		'svuc_actualizacion_traducciones_field',
		'updateguard',
		'svuc_settings_section'
	);
	
	add_settings_field(
		'svuc_actualizacion_temas',
		__( 'Update themes', 'updateguard' ),
		'svuc_actualizacion_temas_field',
		'updateguard',
		'svuc_settings_section'
	);
}

/**
 * Settings section callback
 */
function svuc_settings_section_callback() {
	echo '<p>' . esc_html__( 'Configure automatic plugin updates.', 'updateguard' ) . '</p>';
}

/**
 * Update level field
 */
function svuc_actualizacion_omision_field() {
	$nivel = svuc_get_option( 'svuc_actualizacion_omision', 1 );
	?>
	<select name="svuc_actualizacion_omision" id="svuc_actualizacion_omision">
		<option value="3" <?php selected( $nivel, 3 ); ?>><?php esc_html_e( 'Major', 'updateguard' ); ?></option>
		<option value="2" <?php selected( $nivel, 2 ); ?>><?php esc_html_e( 'Minor', 'updateguard' ); ?></option>
		<option value="1" <?php selected( $nivel, 1 ); ?>><?php esc_html_e( 'Patch', 'updateguard' ); ?></option>
		<option value="0" <?php selected( $nivel, 0 ); ?>><?php esc_html_e( 'Hold', 'updateguard' ); ?></option>
	</select>
	<p class="description"><?php esc_html_e( 'Default max plugin version level to update.', 'updateguard' ); ?></p>
	<?php
}
/**
 * Test update level field
 */
function svuc_test_update_level_field() {
	$test_level = svuc_get_option( 'svuc_test_update_level', 2 ); // Default to Minor (2)
	?>
	<select name="svuc_test_update_level" id="svuc_test_update_level">
		<option value="0" <?php selected( $test_level, 0 ); ?>><?php esc_html_e( 'Hold', 'updateguard' ); ?></option>
		<option value="1" <?php selected( $test_level, 1 ); ?>><?php esc_html_e( 'Patch', 'updateguard' ); ?></option>
		<option value="2" <?php selected( $test_level, 2 ); ?>><?php esc_html_e( 'Minor', 'updateguard' ); ?></option>
		<option value="3" <?php selected( $test_level, 3 ); ?>><?php esc_html_e( 'Major', 'updateguard' ); ?></option>
	</select>
	<p class="description"><?php esc_html_e( 'Update level to use when testing updates manually via the "Check and Update Plugins Now" button. This setting is independent from the global plugin update level and only applies to manual testing.', 'updateguard' ); ?></p>
	<?php
}

/**
 * Admin email field
 */
function svuc_admin_email_field() {
	$email = svuc_get_option( 'svuc_admin_email', get_bloginfo( 'admin_email' ) );
	?>
	<input type="email" name="svuc_admin_email" id="svuc_admin_email" value="<?php echo esc_attr( $email ); ?>" class="regular-text" />
	<p class="description"><?php esc_html_e( 'Notification address for pending and applied updates.', 'updateguard' ); ?></p>
	<?php
}

/**
 * Log lines field
 */
function svuc_lineas_log_field() {
	$lineas = svuc_get_option( 'svuc_lineas_log', '5000' );
	?>
	<input type="number" name="svuc_lineas_log" id="svuc_lineas_log" value="<?php echo esc_attr( $lineas ); ?>" min="100" max="50000" step="100" />
	<p class="description"><?php esc_html_e( 'Maximum number of log lines to keep.', 'updateguard' ); ?></p>
	<?php
}

/**
 * Admin page display
 */
function svuc_admin() {
	if ( ! current_user_can( is_multisite() ? 'manage_network_options' : 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'updateguard' ) );
	}
	
	// Handle test update workflow
	if ( isset( $_POST['svuc_test_updates'] ) && check_admin_referer( 'svuc_test_updates', 'svuc_test_nonce' ) ) {
		// Save test update level if provided (from Test Update Workflow section dropdown)
		if ( isset( $_POST['svuc_test_update_level_workflow'] ) ) {
			$test_level = intval( $_POST['svuc_test_update_level_workflow'] );
			if ( $test_level >= 0 && $test_level <= 3 ) {
				svuc_update_option( 'svuc_test_update_level', $test_level );
			}
		}
		svuc_test_update_workflow();
		return; // Exit early to prevent page rendering
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'UpdateGuard ', 'updateguard' ); ?></h1>
		
		<?php if ( isset( $_GET['settings-updated'] ) ) : ?>
			<div class="notice notice-success is-dismissible">
				<p><?php esc_html_e( 'Settings saved.', 'updateguard' ); ?></p>
			</div>
		<?php endif; ?>
		
		<form method="POST" action="<?php 
	if ( is_multisite() && is_network_admin() ) {
		echo esc_url( network_admin_url( 'edit.php?action=updateguard' ) );
	} else {
		echo esc_url( admin_url( 'options.php' ) );
	}
	?>">
			<?php
			settings_fields( 'updateguard' );
			do_settings_sections( 'updateguard' );
			submit_button();
			?>
		</form>
		
		<div class="wrap" style="margin-top: 20px; padding: 15px; background: #fff; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
			<h2><?php esc_html_e( 'Test Update Workflow', 'updateguard' ); ?></h2>
			<p><?php esc_html_e( 'Set the update level to use for testing, then click the button below to immediately check for pending updates and perform auto-updates for plugins that match your test settings. This will actually update the plugins, not just test.', 'updateguard' ); ?></p>
			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="svuc_test_update_level_workflow"><?php esc_html_e( 'Test Update Level', 'updateguard' ); ?></label>
						</th>
						<td>
							<?php
							$test_level = svuc_get_option( 'svuc_test_update_level', 2 ); // Default to Minor (2)
							?>
							<select name="svuc_test_update_level_workflow" id="svuc_test_update_level_workflow">
								<option value="0" <?php selected( $test_level, 0 ); ?>><?php esc_html_e( 'Hold', 'updateguard' ); ?></option>
								<option value="1" <?php selected( $test_level, 1 ); ?>><?php esc_html_e( 'Patch', 'updateguard' ); ?></option>
								<option value="2" <?php selected( $test_level, 2 ); ?>><?php esc_html_e( 'Minor', 'updateguard' ); ?></option>
								<option value="3" <?php selected( $test_level, 3 ); ?>><?php esc_html_e( 'Major', 'updateguard' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Update level to use when testing updates manually. This setting is independent from the global plugin update level.', 'updateguard' ); ?></p>
						</td>
					</tr>
				</tbody>
			</table>
			
			<form method="POST" action="<?php 
	if ( is_multisite() && is_network_admin() ) {
		echo esc_url( network_admin_url( 'admin.php?page=updateguard' ) );
	} else {
		echo esc_url( admin_url( 'admin.php?page=updateguard' ) );
	}
	?>" id="svuc_test_update_form">
				<?php wp_nonce_field( 'svuc_test_updates', 'svuc_test_nonce' ); ?>
				<input type="hidden" name="svuc_test_updates" value="1" />
				<?php submit_button( __( 'Check and Update Plugins Now', 'updateguard' ), 'secondary', 'svuc_test_button', false ); ?>
			</form>
			
		</div>
		
		<div class="wrap" style="margin-top: 20px;">
			<h2><?php esc_html_e( 'Update Log', 'updateguard' ); ?></h2>
		<div class="wrap" style="margin-top: 20px; padding: 15px; background: #fff; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
			<h3><?php esc_html_e( 'Pending Updates', 'updateguard' ); ?></h3>
			<?php
			// Clear transients to force fresh check
			delete_site_transient( 'update_plugins' );
			wp_update_plugins();
			
			// Get pending updates count
			$updates = get_site_transient( 'update_plugins' );
			$cantidad_pendientes = 0;
			if ( ! empty( $updates->response ) ) {
				foreach ( $updates->response as $plugin_file => $plugin_data ) {
					$slug = svuc_element_slug( $plugin_file );
					if ( ! empty( $slug ) ) {
						$installed_version = svuc_plugin_version( $slug );
						$new_version = isset( $plugin_data->new_version ) ? $plugin_data->new_version : '';
						if ( ! empty( $installed_version ) && ! empty( $new_version ) ) {
							$nivel_pendiente = svuc_nivel_actualizacion_pendiente( $installed_version, $new_version );
							if ( $nivel_pendiente > 0 ) {
								$cantidad_pendientes++;
							}
						}
					}
				}
			}
			
			if ( ! $cantidad_pendientes ) {
				echo '<p>' . esc_html__( 'All plugins are up to date.', 'updateguard' ) . '</p>';
			} else {
				echo '<h4>';
				echo esc_html( svuc_mensaje_pendientes_actualizar( $cantidad_pendientes ) );
				echo '.</h4>';
				
				// Separate automatic and limited updates
				$automatic_updates = array();
				$limited_updates = array();
				
				foreach ( $updates->response as $plugin_file => $plugin_data ) {
					$slug = svuc_element_slug( $plugin_file );
					if ( ! empty( $slug ) ) {
						$installed_version = svuc_plugin_version( $slug );
						$new_version = isset( $plugin_data->new_version ) ? $plugin_data->new_version : '';
						if ( ! empty( $installed_version ) && ! empty( $new_version ) ) {
							$nivel_pendiente = svuc_nivel_actualizacion_pendiente( $installed_version, $new_version );
							if ( $nivel_pendiente > 0 ) {
								$nivel_configurado = svuc_nivel_configurado_plugin( $slug );
								$automatica = ( $nivel_pendiente <= $nivel_configurado );
								$plugin_name = svuc_plugin_nombre( $slug );
								if ( $automatica ) {
									$automatic_updates[] = array(
										'name' => $plugin_name,
										'current' => $installed_version,
										'new' => $new_version,
									);
								} else {
									$limited_updates[] = array(
										'name' => $plugin_name,
										'current' => $installed_version,
										'new' => $new_version,
									);
								}
							}
						}
					}
				}
				
				// Display automatic updates
				if ( ! empty( $automatic_updates ) ) {
					echo '<h4 style="color: #00a32a; margin-top: 15px;">' . esc_html__( 'Will Be Updated Automatically', 'updateguard' ) . '</h4>';
					echo '<ul style="list-style: disc; margin-left: 20px; color: #00a32a;">';
					foreach ( $automatic_updates as $update ) {
						echo '<li><strong>' . esc_html( $update['name'] ) . '</strong> ' . esc_html( $update['current'] ) . ' → ' . esc_html( $update['new'] ) . ' <em>(' . esc_html__( 'per policy', 'updateguard' ) . ')</em></li>';
					}
					echo '</ul>';
				}
				
				// Display limited updates
				if ( ! empty( $limited_updates ) ) {
					echo '<h4 style="color: #d63638; margin-top: 15px;">' . esc_html__( 'Limited by Update Level Setting', 'updateguard' ) . '</h4>';
					echo '<ul style="list-style: disc; margin-left: 20px; color: #d63638;">';
					foreach ( $limited_updates as $update ) {
						echo '<li><strong>' . esc_html( $update['name'] ) . '</strong> ' . esc_html( $update['current'] ) . ' → ' . esc_html( $update['new'] ) . '</li>';
					}
					echo '</ul>';
				}
			}
			?>
		</div>
		
			<?php svuc_imprime_log(); ?>
		</div>
	</div>
	<?php
}

/**
 * Display log
 */
function svuc_imprime_log() {
	$log_full = svuc_get_option( svuc_log_option_name() );
	if ( empty( $log_full ) ) {
		echo '<p>' . esc_html__( 'No log entries yet.', 'updateguard' ) . '</p>';
		return;
	}
	$log_lines = explode( "\n", $log_full );
	$filtered_log_lines = array();
	$plugin_update_count = 0;
	
	foreach ( $log_lines as $line ) {
		// Keep only Plugin Updated entries and the start message
		if ( strpos( $line, 'Plugin Updated:' ) !== false ) {
			$filtered_log_lines[] = $line;
			$plugin_update_count++;
		} 
		// Filter out all "Settings:" messages
	}
	
	// Reverse array so newest entries appear first (descending order)
	$filtered_log_lines = array_reverse( $filtered_log_lines );
	
	if ( empty( $filtered_log_lines ) || $plugin_update_count === 0 ) {
		echo '<p>' . esc_html__( 'No plugin updates have been logged yet. Updates will appear here when plugins are automatically updated or when you use the "Check and Update Plugins Now" button.', 'updateguard' ) . '</p>';
		if ( ! empty( $filtered_log_lines ) ) {
			$log_html = str_replace( "\n", "<br />\n", esc_html( implode( "\n", $filtered_log_lines ) ) );
			echo '<div style="max-height: 600px; overflow-y: auto; overflow-x: auto; border: 1px solid #ddd; padding: 15px; background: #f9f9f9; font-family: monospace; font-size: 12px; line-height: 1.6; white-space: pre-wrap; word-wrap: break-word;">';
			echo wp_kses( $log_html, array( 'br' => array() ) );
			echo '</div>';
		}
	} else {
		$log_html = str_replace( "\n", "<br />\n", esc_html( implode( "\n", $filtered_log_lines ) ) );
		echo '<div style="max-height: 600px; overflow-y: auto; overflow-x: auto; border: 1px solid #ddd; padding: 15px; background: #f9f9f9; font-family: monospace; font-size: 12px; line-height: 1.6; white-space: pre-wrap; word-wrap: break-word;">';
		echo wp_kses( $log_html, array( 'br' => array() ) );
		echo '</div>';
		echo '<p class="description" style="margin-top: 10px;">';
		/* translators: %d: Number of plugin updates */
		echo sprintf( esc_html__( 'Showing %d plugin update(s). Only actual plugin version updates are displayed here.', 'updateguard' ), esc_html( $plugin_update_count ) );
		echo '</p>';
	}
}

/**
 * Test update workflow - performs actual updates
 */
function svuc_test_update_workflow() {
	if ( ! current_user_can( is_multisite() ? 'manage_network_options' : 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'updateguard' ) );
	}
	
	// Clean up any stuck maintenance file
	$maintenance_file = ABSPATH . '.maintenance';
	if ( file_exists( $maintenance_file ) ) {
		wp_delete_file( $maintenance_file );
	}
	
	echo '<div class="wrap" style="margin-top: 20px; padding: 15px; background: #fff; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">';
	echo '<h2>' . esc_html__( 'Update Check Results', 'updateguard' ) . '</h2>';
	
	// Clear transients to force fresh check
	delete_site_transient( 'update_plugins' );
	
	// Force update check
	wp_update_plugins();
	
	// Get update list
	$updates = get_site_transient( 'update_plugins' );
	if ( empty( $updates->response ) ) {
		echo '<p>' . esc_html__( 'No updates available.', 'updateguard' ) . '</p>';
		echo '</div>';
		return;
	}
	
	// Collect plugins that would be updated
	// IMPORTANT: Use the SAME filter mechanism as normal WordPress flow
	// Temporarily override global level with test level for filter evaluation
	$original_global_level = svuc_get_option( 'svuc_actualizacion_omision', 1 );
	$test_level = svuc_get_option( 'svuc_test_update_level', 2 );
	
	// Temporarily set global to test level so filter uses it
	svuc_update_option( 'svuc_actualizacion_omision', $test_level );
	
	$would_update = array();
	$blocked = array();
	
	foreach ( $updates->response as $plugin_file => $plugin_data ) {
		$slug = svuc_element_slug( $plugin_file );
		if ( empty( $slug ) ) {
			continue;
		}
		
		$installed_version = svuc_plugin_version( $slug );
		$new_version = isset( $plugin_data->new_version ) ? $plugin_data->new_version : '';
		
		if ( empty( $installed_version ) || empty( $new_version ) ) {
			continue;
		}
		
		// Use the SAME filter that WordPress uses in normal flow
		$item = (object) array(
			'plugin' => $plugin_file,
			'new_version' => $new_version,
		);
		
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Using core hook name.
		$should_update = apply_filters( 'auto_update_plugin', false, $item );
		
		if ( $should_update ) {
			// Store package URL NOW before updates start (it might disappear after first update)
			$package_url = isset( $updates->response[ $plugin_file ]->package ) ? $updates->response[ $plugin_file ]->package : '';
			$would_update[ $slug ] = array(
				'file' => $plugin_file,
				'current' => $installed_version,
				'new' => $new_version,
				'package' => $package_url,
			);
		} else {
			$blocked[ $slug ] = array(
				'current' => $installed_version,
				'new' => $new_version,
				'reason' => 'filter_blocked',
			);
		}
	}
	
	// IMPORTANT: Restore original global level IMMEDIATELY after filter evaluation
	// This ensures the global setting is NEVER permanently changed by test workflow
	// We restore here (before updates) because bulk_upgrade() doesn't call the filter again
	svuc_update_option( 'svuc_actualizacion_omision', $original_global_level );
	
	if ( ! empty( $would_update ) ) {
		$total_plugins = count( $would_update );
		/* translators: %d: Number of plugins */
		echo '<p><strong>' . sprintf( esc_html__( 'Found %d plugin(s) that match the update policy. Processing all updates...', 'updateguard' ), esc_html( $total_plugins ) ) . '</strong></p>';
		echo '<hr />';
		flush();
		
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';
		
		$upgrader = new Plugin_Upgrader();
		$updates_performed = 0;
		$updates_failed = 0;
		
		// Process ALL plugins that match the policy
		$total_to_update = count( $would_update );
		$current_index = 0;
		
		// Prepare plugin files for bulk upgrade (much faster than individual updates)
		$plugin_files = array();
		foreach ( $would_update as $slug => $data ) {
			$plugin_file = $data['file'];
			if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin_file ) ) {
				$package = isset( $data['package'] ) ? $data['package'] : '';
				if ( ! empty( $package ) && isset( $updates->response[ $plugin_file ] ) ) {
					$updates->response[ $plugin_file ]->package = $package;
				}
				$plugin_files[] = $plugin_file;
			}
		}
		
		if ( ! empty( $plugin_files ) ) {
			/* translators: %d: Number of plugins */
			echo '<p><strong>' . sprintf( esc_html__( 'Updating %d plugin(s) in bulk...', 'updateguard' ), esc_html( count( $plugin_files ) ) ) . '</strong></p>';
			flush();
			
			// Use WordPress bulk_upgrade() - much faster than individual updates
			$results = $upgrader->bulk_upgrade( $plugin_files );
			
			// Process results - bulk_upgrade returns array on success, WP_Error on failure
			foreach ( $results as $plugin_file => $result ) {
				$slug = svuc_element_slug( $plugin_file );
				if ( isset( $would_update[ $slug ] ) ) {
					$data = $would_update[ $slug ];
					if ( is_wp_error( $result ) ) {
						/* translators: 1: Plugin slug, 2: Error message */
						echo '<p style="color: red;">' . sprintf( esc_html__( 'Failed to update %1$s: %2$s', 'updateguard' ), esc_html( $slug ), esc_html( $result->get_error_message() ) ) . '</p>';
						$updates_failed++;
					} elseif ( is_array( $result ) && isset( $result['source'] ) ) {
						// Success - bulk_upgrade returns array with 'source' key on success
						svuc_anota_log( 'Plugin Updated: ' . svuc_plugin_nombre( $slug ) . ' ' . $data['current'] . ' to ' . $data['new'] );
						/* translators: %s: Plugin slug */
						echo '<p style="color: green;">' . sprintf( esc_html__( 'Successfully updated %s', 'updateguard' ), esc_html( $slug ) ) . '</p>';
						$updates_performed++;
					} else {
						// Unknown result format
						/* translators: %s: Plugin slug */
						echo '<p style="color: orange;">' . sprintf( esc_html__( 'Update result unclear for %s', 'updateguard' ), esc_html( $slug ) ) . '</p>';
						$updates_failed++;
					}
				}
			}
			flush();
			
			// Check if any plugins were missing from results (bulk_upgrade might skip some)
			$processed_plugins = array_keys( $results );
			foreach ( $would_update as $slug => $data ) {
				$plugin_file = $data['file'];
				if ( ! in_array( $plugin_file, $processed_plugins ) ) {
					// Plugin wasn't in results - might have been skipped
					/* translators: %s: Plugin slug */
					echo '<p style="color: orange;">' . sprintf( esc_html__( 'Warning: %s was not processed by bulk upgrade', 'updateguard' ), esc_html( $slug ) ) . '</p>';
					// Try individual update as fallback
					if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin_file ) ) {
						$package = isset( $data['package'] ) ? $data['package'] : '';
						if ( ! empty( $package ) && isset( $updates->response[ $plugin_file ] ) ) {
							$updates->response[ $plugin_file ]->package = $package;
						}
						$result = $upgrader->upgrade( $plugin_file );
						if ( ! is_wp_error( $result ) ) {
							svuc_anota_log( 'Plugin Updated: ' . svuc_plugin_nombre( $slug ) . ' ' . $data['current'] . ' to ' . $data['new'] );
							/* translators: %s: Plugin slug */
							echo '<p style="color: green;">' . sprintf( esc_html__( 'Successfully updated %s (fallback)', 'updateguard' ), esc_html( $slug ) ) . '</p>';
							$updates_performed++;
						} else {
							/* translators: 1: Plugin slug, 2: Error message */
							echo '<p style="color: red;">' . sprintf( esc_html__( 'Failed to update %1$s: %2$s', 'updateguard' ), esc_html( $slug ), esc_html( $result->get_error_message() ) ) . '</p>';
							$updates_failed++;
						}
					}
				}
			}
		}
		
		echo '<hr />';
		echo '<h3>' . esc_html__( 'Summary', 'updateguard' ) . '</h3>';
		/* translators: %d: Number of plugins successfully updated */
		echo '<p>' . sprintf( esc_html__( 'Updates performed: %d', 'updateguard' ), esc_html( $updates_performed ) ) . '</p>';
		if ( $updates_failed > 0 ) {
			/* translators: %d: Number of plugins that failed to update */
			echo '<p style="color: red;">' . sprintf( esc_html__( 'Updates failed: %d', 'updateguard' ), esc_html( $updates_failed ) ) . '</p>';
		}
		
		// Clear transients and refresh plugin data after all updates
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		wp_cache_delete( 'plugins', 'plugins' );
		
		// Force refresh of plugin headers to get accurate versions
		if ( function_exists( 'wp_clean_plugins_cache' ) ) {
			wp_clean_plugins_cache();
		}
		
		echo '<p><em>' . esc_html__( 'Note: The "Pending Updates" section below will refresh automatically. If it still shows updates, the plugins may not have updated successfully.', 'updateguard' ) . '</em></p>';
	} else {
		echo '<p>' . esc_html__( 'No plugins match your update settings.', 'updateguard' ) . '</p>';
	}
	
	if ( ! empty( $blocked ) ) {
		echo '<hr />';
		echo '<h3>' . esc_html__( 'Blocked Updates', 'updateguard' ) . '</h3>';
		echo '<p>' . esc_html__( 'The following plugins have updates available but are blocked by your settings:', 'updateguard' ) . '</p>';
		echo '<ul>';
		foreach ( $blocked as $slug => $data ) {
			echo '<li>' . esc_html( $slug ) . ': ' . esc_html( $data['current'] ) . ' → ' . esc_html( $data['new'] );
			if ( $data['reason'] === 'level' ) {
				echo ' (' . esc_html__( 'Update level exceeds configured maximum', 'updateguard' ) . ')';
			}
			echo '</li>';
		}
		echo '</ul>';
	}
	
	echo '</div>';
	
	// Clean up maintenance file if it still exists
	$maintenance_file = ABSPATH . '.maintenance';
	if ( file_exists( $maintenance_file ) ) {
		wp_delete_file( $maintenance_file );
	}
}

/**
 * Clean log entries - remove unnecessary Settings: messages
 */

/**
 * Display pending updates list
 */
function svuc_imprime_lista_compacta( $lista_compacta ) {
	if ( empty( $lista_compacta ) ) {
		return;
	}
	$lista_html = str_replace( "\n", "<br />\n", esc_html( $lista_compacta ) );
	echo '<div style="max-height: 400px; overflow-y: auto; overflow-x: auto; border: 1px solid #ddd; padding: 15px; background: #f9f9f9; font-family: monospace; font-size: 12px; line-height: 1.6; white-space: pre-wrap; word-wrap: break-word;">';
	echo wp_kses( $lista_html, array( 'br' => array() ) );
	echo '</div>';
}

function svuc_clean_log_entries() {
	$log_full = svuc_get_option( svuc_log_option_name() );
	if ( empty( $log_full ) ) {
		return;
	}
	
	$log_lines = explode( "\n", $log_full );
	$filtered_lines = array();
	foreach ( $log_lines as $line ) {
		// Keep only actual plugin update entries and important messages
		if ( strpos( $line, 'Plugin Updated:' ) !== false ||
		     strpos( $line, '*** Inicio del log.' ) !== false ||
		     ( strpos( $line, 'Settings:' ) === false && trim( $line ) !== '' ) ) {
			$filtered_lines[] = $line;
		}
	}
	
	$cleaned_log = implode( "\n", $filtered_lines );
	svuc_update_option( svuc_log_option_name(), $cleaned_log );
}

/**
 * Individual plugin settings callback
 */
function svuc_plugins_individuales_callback() {
	// Hay que recorrer los plugins configurados y los instalados NO configurados.
	$lista_plugins = svuc_plugins_configurados();

	// Agrega los plugins instalados no configurados a la lista.
	if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'is_plugin_active' ) ) {
		include_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$plugins_instalados = get_plugins();
	foreach ( $plugins_instalados as $plugin_file => $plugin_data ) {
		$slug = svuc_element_slug( $plugin_file );
		if ( ! svuc_plugin_esta_configurado( $slug ) ) {
			$lista_plugins[ $slug ] = '';
		}
	}

	// Ordena por clave (slug) mejor sería ordenar por título.
	ksort( $lista_plugins );

	echo '<div style="max-height: 400px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: #f9f9f9;">';
	echo '<table class="widefat" style="background: #fff;">';
	echo '<thead><tr><th style="width: 200px;">' . esc_html__( 'Update Level', 'updateguard' ) . '</th><th>' . esc_html__( 'Plugin', 'updateguard' ) . '</th></tr></thead>';
	echo '<tbody>';
	
	// Campos del formulario para cada plugin.
	foreach ( $lista_plugins as $slug => $valor ) {
		// Muestra todos los plugins menos el propio, para poder actualizarlo siempre.
		if ( 'updateguard' !== $slug ) {
			echo '<tr>';
			echo '<td>';
			svuc_muestra_plugin_html_select_configuracion( 'svuc_plugins[' . $slug . ']', $valor, true );
			echo '</td>';
			echo '<td>' . esc_html( svuc_plugin_nombre( $slug ) ) . '</td>';
			echo '</tr>';
		}
	}
	
	echo '</tbody></table>';
	echo '</div>';
	echo '<p class="description">' . esc_html__( 'Configure individual plugin update levels. Select "Default" to use the default update level.', 'updateguard' ) . '</p>';
}

/**
 * Displays the HTML select element for plugin configuration.
 *
 * @param string $nombre_campo   The name attribute for the select element.
 * @param mixed  $valor          The value of the selected option.
 * @param bool   $mostrar_omision Whether to show the default option.
 */
/**
 * Translation updates field
 */
function svuc_actualizacion_traducciones_field() {
	$value = svuc_get_option( 'svuc_actualizacion_traducciones', 0 );
	?>
	<label>
		<input type="checkbox" name="svuc_actualizacion_traducciones" value="1" <?php checked( $value, 1 ); ?> />
		<?php esc_html_e( 'Update all translations automatically', 'updateguard' ); ?>
	</label>
	<p class="description"><?php esc_html_e( 'Enable automatic updates for all translation files.', 'updateguard' ); ?></p>
	<?php
}

/**
 * Theme updates field
 */
function svuc_actualizacion_temas_field() {
	$value = svuc_get_option( 'svuc_actualizacion_temas', 0 );
	?>
	<label>
		<input type="checkbox" name="svuc_actualizacion_temas" value="1" <?php checked( $value, 1 ); ?> />
		<?php esc_html_e( 'Update all themes automatically', 'updateguard' ); ?>
	</label>
	<p class="description"><?php esc_html_e( 'Enable automatic updates for all installed themes.', 'updateguard' ); ?></p>
	<?php
}

function svuc_muestra_plugin_html_select_configuracion( $nombre_campo, $valor, $mostrar_omision = null ) {
	echo "\t<select name='" . esc_attr( $nombre_campo ) . "' style='width: 100%;'>\n";
	echo "\t<option value='3'" . selected( $valor, 3, false ) . '>' . esc_html( __( 'Major', 'updateguard' ) ) . "</option>\n";
	echo "\t<option value='2'" . selected( $valor, 2, false ) . '>' . esc_html( __( 'Minor', 'updateguard' ) ) . "</option>\n";
	echo "\t<option value='1'" . selected( $valor, 1, false ) . '>' . esc_html( __( 'Patch', 'updateguard' ) ) . "</option>\n";
	echo "\t<option value='0'" . selected( $valor, 0, false ) . '>' . esc_html( __( 'Hold', 'updateguard' ) ) . "</option>\n";
	if ( $mostrar_omision ) {
		echo "\t<option value=''" . selected( $valor, '', false ) . '>' . esc_html( __( 'Default', 'updateguard' ) ) . "</option>\n";
	}
	echo "</select>\n";
}

/**
 * Sanitize plugin settings
 *
 * @param array $value The array of plugins to sanitize.
 * @return array The sanitized array of plugins.
 */
function svuc_sanear_plugins( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}

	$sanitized = array();
	foreach ( $value as $slug => $level ) {
		$slug = sanitize_key( $slug );
		if ( '' === $slug ) {
			continue;
		}

		if ( '' === $level || null === $level ) {
			$sanitized[ $slug ] = '';
			continue;
		}

		$level = absint( $level );
		if ( $level < 0 || $level > 3 ) {
			$level = 0; // Fallback to Hold if out of range.
		}
		$sanitized[ $slug ] = $level;
	}

	return $sanitized;
}

