<label><?php echo esc_html( $date_time_label ); ?>: </label>
<?php if ( $existing_value != '' ) { ?>
	<input name="<?php echo esc_attr( $date_time_name ); ?>" type="datetime-local" value="<?php echo esc_attr( $existing_value ); ?>">
<?php } else { ?>
	<input name="<?php echo esc_attr( $date_time_name ); ?>" type="datetime-local" value="<?php echo esc_attr( $date_time ); ?>">
<?php } ?>
<ol>
	<li><?php _e( 'Leave this field empty or clear values if the Room should not have a fixed start time', 'video-conferencing-with-bbb-pro' ); ?></li>
	<li><?php _e( 'The timezone is picked from', 'video-conferencing-with-bbb-pro' ); ?> <a rel="noopener" target="_blank" href="<?php echo esc_attr( admin_url( 'options-general.php' ) ); ?>">
	<?php _e( 'Settings -> General -> Timezone', 'video-conferencing-with-bbb-pro' ); ?>
	</a></li>
</ol>
