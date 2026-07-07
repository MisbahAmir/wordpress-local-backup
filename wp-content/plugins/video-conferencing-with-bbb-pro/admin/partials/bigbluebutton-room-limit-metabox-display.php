<label><?php echo esc_html( $label ); ?>: </label>
<?php if ( '' != $existing_value ) { ?>
	<input name="<?php echo esc_attr( $name ); ?>" type="number" value="<?php echo esc_attr( $existing_value ); ?>">
	<p>
		<?php echo esc_html( $default_msg ); ?>
	</p>
<?php } else { ?>
	<input name="<?php echo esc_attr( $name ); ?>" type="number">
	<p>
		<?php echo esc_html( $default_msg ); ?>
	</p>
<?php } ?>
