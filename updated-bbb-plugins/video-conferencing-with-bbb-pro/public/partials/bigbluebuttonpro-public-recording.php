<?php if ( ! isset( $_REQUEST['is_download'] ) ) : ?>
<div class="recording-container-wrap bbb-iframe-wrap">
	<iframe class="recording-iframe bbb-iframe"
		allowfullscreen=""
		webkitallowfullscreen=""
		data-hj-allow-iframe=""
		mozallowfullscreen=""
		msallowfullscreen=""
		oallowfullscreen=""
		src="<?php echo esc_url_raw( $recording_url ); ?>" 
		scrolling="yes">
	</iframe>
</div>
<?php endif; ?>
