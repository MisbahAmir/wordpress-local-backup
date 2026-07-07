<?php

/**
 * Provide a public-facing view for the plugin
 *
 * This file is used to markup the public-facing aspects of the plugin.
 *
 * @link       elearningevolve.com
 * @since      1.0.0
 *
 * @package    Bigbluebuttonpro
 * @subpackage Bigbluebuttonpro/public/partials
 */
?>
<div class="bbb-iframe-wrap">
	<iframe class="bbb-iframe"
		allowfullscreen=""
		webkitallowfullscreen=""
		data-hj-allow-iframe=""
		mozallowfullscreen=""
		msallowfullscreen=""
		oallowfullscreen="" allowusermedia allow="geolocation *; microphone *; camera *; display-capture *;"
		src="<?php echo esc_url_raw( $room_join_url ); ?>" 
		scrolling="yes">
	</iframe>
</div>
