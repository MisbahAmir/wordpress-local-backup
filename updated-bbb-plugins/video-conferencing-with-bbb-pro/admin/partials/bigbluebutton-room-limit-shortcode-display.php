<div class="tooltip" onclick="copyToClipboard(this)" onmouseout="copyClipboardExit(this)"
	data-value='[bigbluebutton token="<?php echo esc_attr( $token ); ?>" room_limit="50"]'>
	<span class="tooltiptext shortcode-tooltip"><?php esc_html_e( 'Copy Shortcode', 'bigbluebutton' ); ?></span>
	<input type="text" disabled value='[bigbluebutton token="<?php echo esc_attr( $token ); ?>" room_limit="50"]'/>
	<span class="bbb-dashicon dashicons dashicons-admin-page"></span>
</div>
<br />
<ol>
	<li><?php echo esc_html( $default_msg ); ?></li>
	<li><?php echo esc_html( $default_msg_2 ); ?></li>
</ol>
