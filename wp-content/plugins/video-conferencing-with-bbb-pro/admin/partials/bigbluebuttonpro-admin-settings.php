<?php

/**
 * Provide a admin area view for the plugin
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @link       elearningevolve.com
 * @since      1.0.0
 *
 * @package    Bigbluebuttonpro
 * @subpackage Bigbluebuttonpro/admin/partials
 */
if ( isset( $_POST['bbb_pro_license_activate'] ) && $eu6y5Tg26PTrYCkh ) {
	printf( '<div class="%1$s"><p>%2$s</p></div>', 'notice notice-error', $eu6y5Tg26PTrYCkh );
}
if ( ! Bigbluebuttonpro::bbb_pro_is_valid_license() ) : ?>
	<div class="notice notice-error is-dismissible bbb-pro-help-notice" data-notice="remove-license-notice">
		<p><strong><?php echo 'Please enter a valid license key in Setup -> License Key to enable Pro features and receive automatic updates. <br />Check your Licence status on the <a target="_blank" rel="noopener" href="https://elearningevolve.com/my-account/">My Account page</a>'; ?></strong></p>
	</div>
	<?php
endif;
if ( 'setup' === $tab && ! Bigbluebuttonpro_Helper::is_envato_upload() ) :
	?>
	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'License Key', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<input autocomplete="off" id="bbb_pro_license_key" name="bbb_pro_license_key" type="password" class="regular-text" placeholder="<?php esc_attr_e( 'Your license key', 'video-conferencing-with-bbb-pro' ); ?>" value="<?php echo esc_attr( $license ); ?>" />
			<span title="<?php esc_html_e( 'Show License Key', 'video-conferencing-with-bbb-pro' ); ?>" id="license-key-toggle" class="dashicons dashicons-visibility"></span>
			<?php
			if ( $expires_at ) :
				echo '<p><i>Your license key expires on ' . date( 'F jS, Y', strtotime( $expires_at ) ) . '</i></p>';
			endif;
			wp_nonce_field( 'bbb_pro_license_nonce', 'bbb_pro_license_nonce' );
			if ( $status !== false && 'valid' == $status ) {
				?>
				<span style="color:green; padding: 5px 10px; border-radius: 8px; background: #fff;"><?php _e( 'active', 'video-conferencing-with-bbb-pro' ); ?></span>
				<input type="submit" class="button-secondary" name="bbb_pro_license_deactivate" value="<?php _e( 'Deactivate', 'video-conferencing-with-bbb-pro' ); ?>" />
				<?php
			} else {
				?>
				<input type="submit" class="button-secondary" name="bbb_pro_license_activate" value="<?php _e( 'Activate', 'video-conferencing-with-bbb-pro' ); ?>" />
			<?php } ?>
		</span>
	</div>
	<div class="bbb-row"></div>
	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Frontend Moderator Login', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<a target="_blank" rel="noopener" href="<?php echo esc_url( Bigbluebuttonpro_Helper::frontend_module_login_link() ); ?>">
				<?php echo esc_html( Bigbluebuttonpro_Helper::frontend_module_login_link() ); ?>
			</a>
			<p><?php esc_html_e( 'BBB Moderators can login from this page to manage their rooms', 'video-conferencing-with-bbb-pro' ); ?></p>
		</span>
	</div>
	<div class="bbb-row"></div>
<?php endif; ?>

<?php if ( 'config' === $tab ) : ?>
	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Room Join Options', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<textarea placeholder="userdata-bbb_hide_presentation_on_join = true;
userdata-bbb_listen_only_mode = false;
userdata-bbb_hide_presentation_on_join = true;
userdata-bbb_show_public_chat_on_login = true;
........................
........................
			" rows="6" cols="90" name="bbb_pro_customize_join" class="regular-text formatted-box"><?php echo $bbb_pro_customize_join; ?></textarea>
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_pro_customize_join" class="bbb-col-right">
			<?php esc_html_e( 'Set your customized options offered by BBB on room join as per the shown sytax.', 'video-conferencing-with-bbb-pro' ); ?>
			<p><a rel="noopener" target="_blank" href="https://docs.bigbluebutton.org/administration/customize/#application-parameters"><?php _e( 'View All Join Parameters', 'video-conferencing-with-bbb-pro' ); ?></a></p>
		</label>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Room Create Options', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<textarea placeholder="allowRequestsWithoutSession=true;
duration = 60;
autoStartRecording = true;
muteOnStart = true;
meetingLayout = {CUSTOM_LAYOUT, SMART_LAYOUT, PRESENTATION_FOCUS, VIDEO_FOCUS};  Default is: SMART_LAYOUT
........................
........................" rows="8" cols="90" name="bbb_pro_customize_create" class="regular-text formatted-box"><?php echo $bbb_pro_customize_create; ?></textarea>
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_pro_customize_create" class="bbb-col-right">
			<?php esc_html_e( 'Set your customized options offered by BBB on room create as per the shown sytax.', 'video-conferencing-with-bbb-pro' ); ?>
			<p><a rel="noopener" target="_blank" href="https://docs.bigbluebutton.org/administration/customize/#other-meeting-configs-available"><?php _e( 'View All Create Parameters', 'video-conferencing-with-bbb-pro' ); ?></a></p>
		</label>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Room Limit', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<input name="bbb_pro_max_participants" type="number" value="<?php echo esc_attr( $bbb_pro_max_participants ); ?>" />
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_pro_max_participants" class="bbb-col-right">
			<?php esc_html_e( 'Set the max no.of users allowed to join the room at the same time, leave empty for default.', 'video-conferencing-with-bbb-pro' ); ?>
			<p><a rel="noopener" target="_blank" href="https://support.blindsidenetworks.com/hc/en-us/articles/360042272991-How-many-users-can-I-have-in-a-BigBlueButton-session-at-one-time-">How many users can I have in a BigBlueButton session at one time?</a></p>
		</label>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Meeting End Redirect', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<input name="bbb_pro_meeting_end_redirect" placeholder="<?php esc_html_e( 'https://{your_site}.com/{meeting_end_page}', 'video-conferencing-with-bbb-pro' ); ?>" size="50" type="url" value="<?php echo esc_attr( $bbb_pro_meeting_end_redirect ); ?>" />
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_pro_meeting_end_redirect" class="bbb-col-right">
			<p><?php esc_html_e( 'Redirect to a different page on room meeting end. Leave empty for default i.e: redirect to the same room page', 'video-conferencing-with-bbb-pro' ); ?></p>
			<p><?php esc_html_e( 'Leave empty for default action i.e: redirect to the same room page', 'video-conferencing-with-bbb-pro' ); ?></p>
		</label>
	</div>

	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Pre-upload presentation', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<input name="bbb_pro_pre_upload_presentation" size="50" type="url" value="<?php echo esc_attr( $bbb_pro_pre_upload_presentation ); ?>" />
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_pro_pre_upload_presentation" class="bbb-col-right">
			<?php esc_html_e( 'Place an uploaded PDF file link e.g.:', 'video-conferencing-with-bbb-pro' ); ?>
			<p>
				<a href="<?php echo esc_url( __( 'https://pdfobject.com/pdf/sample.pdf', 'video-conferencing-with-bbb-pro' ) ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'https://pdfobject.com/pdf/sample.pdf', 'video-conferencing-with-bbb-pro' ); ?>
				</a>
			</p>
		</label>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Remove Access code for Non Logged-in user', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<select name="bbb_pro_nonloggedin_user_access_code">
				<option <?php echo ( $bbb_pro_nonloggedin_user_access_code == 0 ) ? 'selected="selected"' : ''; ?> name="no" value="0"><?php _e( 'No', 'video-conferencing-with-bbb-pro' ); ?></option>
				<option <?php echo ( $bbb_pro_nonloggedin_user_access_code == 1 ) ? 'selected="selected"' : ''; ?> name="yes" value="1"><?php _e( 'yes', 'video-conferencing-with-bbb-pro' ); ?></option>
			</select>
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_pro_nonloggedin_user_access_code" class="bbb-col-right">
			<?php esc_html_e( 'Choose whether to remove the access code field for users that are not logged-in. Displays the field by default', 'video-conferencing-with-bbb-pro' ); ?>
		</label>
	</div>
	<p><strong><?php esc_html_e( 'Note:', 'video-conferencing-with-bbb-pro' ); ?></strong> <?php esc_html_e( 'To apply the changes please end active meetings and start the Room again!', 'video-conferencing-with-bbb-pro' ); ?></p>
<?php endif; ?>
<?php if ( 'ui' === $tab ) : ?>
	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Join Fullscreen', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<select name="bbb_pro_join_fullscreen">
				<option <?php echo ( $bbb_pro_join_fullscreen == 0 ) ? 'selected="selected"' : ''; ?> name="no" value="0"><?php _e( 'No', 'video-conferencing-with-bbb-pro' ); ?></option>
				<option <?php echo ( $bbb_pro_join_fullscreen == 1 ) ? 'selected="selected"' : ''; ?> name="yes" value="1"><?php _e( 'yes', 'video-conferencing-with-bbb-pro' ); ?></option>
			</select>
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_endpoint_label" class="bbb-col-right">
			<?php esc_html_e( 'Enable to show Join Fullscreen button on Room join page', 'video-conferencing-with-bbb-pro' ); ?>
		</label>
	</div>

	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Join Fullscreen Button Text', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<input type="text" name="bbb_pro_join_fullscreen_text" class="regular-text" value="<?php echo esc_attr( $bbb_pro_join_fullscreen_text ); ?>" />
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_endpoint_label" class="bbb-col-right">
			<?php esc_html_e( 'Add your own text on Join Fullscreen button', 'video-conferencing-with-bbb-pro' ); ?>
		</label>
	</div>

	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Join Here', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<select name="bbb_pro_join_web_iframe">
				<option <?php echo ( $bbb_pro_join_web_iframe == 0 ) ? 'selected="selected"' : ''; ?> name="no" value="0"><?php _e( 'No', 'video-conferencing-with-bbb-pro' ); ?></option>
				<option <?php echo ( $bbb_pro_join_web_iframe == 1 ) ? 'selected="selected"' : ''; ?> name="yes" value="1"><?php _e( 'yes', 'video-conferencing-with-bbb-pro' ); ?></option>
			</select>
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_endpoint_label" class="bbb-col-right">
			<?php esc_html_e( 'Enable to show Join Here button on Room join page', 'video-conferencing-with-bbb-pro' ); ?>
		</label>
	</div>

	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Join Here Button Text', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<input type="text" name="bbb_pro_join_here_text" class="regular-text" value="<?php echo esc_attr( $bbb_pro_join_here_text ); ?>" />
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_endpoint_label" class="bbb-col-right">
			<?php esc_html_e( 'Add your own text on Join Here button', 'video-conferencing-with-bbb-pro' ); ?>
		</label>
	</div>

	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Recording Fullscreen', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<select name="bbb_pro_rec_fullscreen">
				<option <?php echo ( $bbb_pro_rec_fullscreen == 0 ) ? 'selected="selected"' : ''; ?> name="no" value="0"><?php _e( 'No', 'video-conferencing-with-bbb-pro' ); ?></option>
				<option <?php echo ( $bbb_pro_rec_fullscreen == 1 ) ? 'selected="selected"' : ''; ?> name="yes" value="1"><?php _e( 'yes', 'video-conferencing-with-bbb-pro' ); ?></option>
			</select>
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_endpoint_label" class="bbb-col-right">
			<?php esc_html_e( 'Enable to show room recordings in Fullscreen mode', 'video-conferencing-with-bbb-pro' ); ?>
		</label>
	</div>

	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Hide Presentation', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<select name="bbb_pro_is_show_presentation">
				<option <?php echo ( $bbb_pro_is_show_presentation == 0 ) ? 'selected="selected"' : ''; ?> name="no" value="0"><?php _e( 'No', 'video-conferencing-with-bbb-pro' ); ?></option>
				<option <?php echo ( $bbb_pro_is_show_presentation == 1 ) ? 'selected="selected"' : ''; ?> name="yes" value="1"><?php _e( 'yes', 'video-conferencing-with-bbb-pro' ); ?></option>
			</select>
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_pro_is_show_presentation" class="bbb-col-right">
			<?php esc_html_e( 'Hides the presentation from the room and show only when user clicks Restore presentation', 'video-conferencing-with-bbb-pro' ); ?>
		</label>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Logo', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<?php if ( $bbb_pro_logo ) : ?>
				<img class="bbb-pro-logo" src="<?php echo esc_url( $bbb_pro_logo ); ?>" />
			<?php endif; ?>
			<input type="file" name="bbb_pro_logo" />
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_endpoint_label" class="bbb-col-right">
			<?php esc_html_e( 'This logo will be displayed in Room window -> User list', 'video-conferencing-with-bbb-pro' ); ?>
		</label>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Room Background Color', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<input type="color" value="<?php echo esc_attr( $bbb_pro_room_background_color ); ?>" name="bbb_pro_room_background_color" />
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_pro_room_background_color" class="bbb-col-right">
			<?php esc_html_e( 'Customize the background color of the BBB room.', 'video-conferencing-with-bbb-pro' ); ?><br /> Default color Hex: #06172a | RGB: (6, 23, 42)
		</label>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Welcome Message', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<?php
			$settings = array(
				'textarea_rows' => 10,
				'tabindex'      => 1,
			);
			wp_editor( $bbb_pro_welcome_msg, 'bbb_pro_welcome_msg', $settings );
			?>
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_endpoint_label" class="bbb-col-right">
			<?php esc_html_e( 'This message will be displayed in BBB Room window -> Public Chat', 'video-conferencing-with-bbb-pro' ); ?>
		</label>
	</div>

	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Custom CSS', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<textarea rows="4" cols="50" name="bbb_pro_custom_css" class="regular-text"><?php echo $bbb_pro_custom_css; ?></textarea>
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_pro_custom_css" class="bbb-col-right">
			<?php esc_html_e( 'Custom CSS added here will be included inside the BBB room', 'video-conferencing-with-bbb-pro' ); ?><br />
			<?php _e( 'E.g. To hide the share screen button in the room use:', 'video-conferencing-with-bbb-pro' ); ?> <strong> #tippy-13 {display: none;} </strong>
		</label>
	</div>

	<div class="bbb-row">
		<p class="bbb-col-left bbb-important-label">
			<?php esc_html_e( 'Thankyou Message', 'video-conferencing-with-bbb-pro' ); ?>:
		</p>
		<span class="bbb-col-right">
			<?php
			$settings = array(
				'textarea_rows' => 10,
				'tabindex'      => 1,
			);
			wp_editor( $bbb_pro_thankyou_msg, 'bbb_pro_thankyou_msg', $settings );
			?>
		</span>
	</div>
	<div class="bbb-row">
		<p class="bbb-col-left"></p>
		<label aria-labelledby="bbb_endpoint_label" class="bbb-col-right">
			<?php esc_html_e( 'This message will be displayed when the user leaves the Room window', 'video-conferencing-with-bbb-pro' ); ?>
		</label>
	</div>
	<?php
endif;
