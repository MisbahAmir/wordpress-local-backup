<label><?php echo esc_html( $entry_pre_upload_presentation_label ); ?>: </label>
<?php if ( '' != $existing_value ) { ?>
	<input name="<?php echo esc_attr( $entry_pre_upload_presentation_name ); ?>" type="url" value="<?php echo esc_attr( $existing_value ); ?>">
	<p>
		<?php echo esc_html( $default_msg ); ?> 
		<a href="<?php echo esc_url( $default_url ); ?>" target="_blank" rel="noopener">
			<?php echo esc_html( $default_url ); ?>
		</a>
	</p>
<?php } else { ?>
	<input name="<?php echo esc_attr( $entry_pre_upload_presentation_name ); ?>" type="url">
	<p>
		<?php echo esc_html( $default_msg ); ?> 
		<a href="<?php echo esc_url( $default_url ); ?>" target="_blank" rel="noopener">
			<?php echo esc_html( $default_url ); ?>
		</a>
	</p>
<?php } ?>
