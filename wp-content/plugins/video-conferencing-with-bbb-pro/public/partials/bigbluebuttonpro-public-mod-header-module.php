<div class="row">
	<div class="col-12 col-lg-12">
		<nav class="navbar navbar-expand navbar-primary navbar-dark">
			<!-- Left navbar links -->
			<ul class="navbar-nav">
			<li class="nav-item d-none d-sm-inline-block <?php echo esc_attr( 'manage' == $nav_active ? 'nav-active' : '' ); ?>">
				<a rel="noopener" href="<?php echo esc_url( $module_link ); ?>" class="nav-link">
					<?php echo esc_html__( 'BBB Rooms', 'video-conferencing-with-bbb-pro' ); ?>
				</a>
			</li>
			<?php if ( Bigbluebuttonpro_Helper::is_current_user_in_allowed_roles() || current_user_can( 'add_bbb_rooms' ) ) : ?>
			<li class="nav-item d-none d-sm-inline-block <?php echo esc_attr( 'add' == $nav_active ? 'nav-active' : '' ); ?>">
				<a rel="noopener" href="<?php echo esc_url( add_query_arg( 'frontend_module_add_room', '1', $module_link ) ); ?>" class="nav-link"><?php echo esc_html__( 'Add New Room', 'video-conferencing-with-bbb-pro' ); ?></a>
			</li>
			<?php endif; ?>
			</ul>

			<!-- Right navbar links -->
			<ul class="navbar-nav ml-auto">
			<li class="nav-item">
				<a class="nav-link" data-widget="fullscreen" href="#" role="button">
				<i class="fas fa-expand-arrows-alt"></i>
				</a>
			</li>
			</ul>
		</nav>
	</div>
</div>
