<ul class="bbb-pro-countdown" id="countdowns-<?php echo esc_attr( $room_id ); ?>" data-meeting-time="<?php echo esc_attr( $start_time ) ?>" data-meeting-id="<?php echo esc_attr( $room_id ); ?>">
<h3 class="countdown-title"><?php echo esc_html__( 'Starting in', 'bigbluebuttonpro' ); ?> </h3>
	<li>
		<span class="days">00</span>
		<p class="days_ref" data-translate-plural="<?php echo esc_attr__( 'days', 'bigbluebuttonpro' ); ?>" data-translate-single="<?php echo esc_html__( 'day', 'bigbluebuttonpro' ); ?>">
			<?php echo esc_html__( 'days', 'bigbluebuttonpro' ); ?>
		</p>
	</li>
	<li class="seperator">:</li>
	<li>
		<span class="hours">00</span>
		<p class="hours_ref" data-translate-plural="<?php echo esc_attr__( 'hours', 'bigbluebuttonpro' ); ?>" data-translate-single="<?php echo esc_html__( 'hour', 'bigbluebuttonpro' ); ?>">
			<?php echo esc_html__( 'hours', 'bigbluebuttonpro' ); ?>
		</p>
	</li>
	<li class="seperator">:</li>
	<li>
		<span class="minutes">00</span>
		<p class="minutes_ref" data-translate-plural="<?php echo esc_attr__( 'minutes', 'bigbluebuttonpro' ); ?>" data-translate-single="<?php echo esc_html__( 'minute', 'bigbluebuttonpro' ); ?>">
			<?php echo esc_html__( 'minutes', 'bigbluebuttonpro' ); ?>
		</p>
	</li>
	<li class="seperator">:</li>
	<li>
		<span class="seconds">00</span>
		<p class="seconds_ref" data-translate-plural="<?php echo esc_attr__( 'seconds', 'bigbluebuttonpro' ); ?>" data-translate-single="<?php echo esc_html__( 'second', 'bigbluebuttonpro' ); ?>">
			<?php echo esc_html__( 'seconds', 'bigbluebuttonpro' ); ?>
		</p>
	</li>
</ul>
