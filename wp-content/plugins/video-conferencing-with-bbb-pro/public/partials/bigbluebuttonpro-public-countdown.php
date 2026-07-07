<ul class="bbb-pro-countdown" id="countdowns-<?php echo esc_attr( $room_id ); ?>" data-meeting-time="<?php echo esc_attr( $start_time ) ?>" data-meeting-id="<?php echo esc_attr( $room_id ); ?>">
<h3 class="countdown-title"><?php echo esc_html__( 'Starting in', 'video-conferencing-with-bbb-pro' ); ?> </h3>
	<li>
		<span class="days">00</span>
		<p class="days_ref" data-translate-plural="<?php echo esc_attr__( 'days', 'video-conferencing-with-bbb-pro' ); ?>" data-translate-single="<?php echo esc_html__( 'day', 'video-conferencing-with-bbb-pro' ); ?>">
			<?php echo esc_html__( 'days', 'video-conferencing-with-bbb-pro' ); ?>
		</p>
	</li>
	<li class="seperator">:</li>
	<li>
		<span class="hours">00</span>
		<p class="hours_ref" data-translate-plural="<?php echo esc_attr__( 'hours', 'video-conferencing-with-bbb-pro' ); ?>" data-translate-single="<?php echo esc_html__( 'hour', 'video-conferencing-with-bbb-pro' ); ?>">
			<?php echo esc_html__( 'hours', 'video-conferencing-with-bbb-pro' ); ?>
		</p>
	</li>
	<li class="seperator">:</li>
	<li>
		<span class="minutes">00</span>
		<p class="minutes_ref" data-translate-plural="<?php echo esc_attr__( 'minutes', 'video-conferencing-with-bbb-pro' ); ?>" data-translate-single="<?php echo esc_html__( 'minute', 'video-conferencing-with-bbb-pro' ); ?>">
			<?php echo esc_html__( 'minutes', 'video-conferencing-with-bbb-pro' ); ?>
		</p>
	</li>
	<li class="seperator">:</li>
	<li>
		<span class="seconds">00</span>
		<p class="seconds_ref" data-translate-plural="<?php echo esc_attr__( 'seconds', 'video-conferencing-with-bbb-pro' ); ?>" data-translate-single="<?php echo esc_html__( 'second', 'video-conferencing-with-bbb-pro' ); ?>">
			<?php echo esc_html__( 'seconds', 'video-conferencing-with-bbb-pro' ); ?>
		</p>
	</li>
</ul>
