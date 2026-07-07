<!-- Credits: https://www.themeineed.com -->
<div class="vertical-align-wrap bbb-frontend-module">
	<div class="vertical-align-middle">
		<div class="auth-box">
			<div class="left">
				<div class="content">
					<div class="card">
					<div class="card-header">
						<div class="header">
							<h3 class="card-title lead"><?php esc_html_e( 'Moderator Login', 'video-conferencing-with-bbb-pro' ); ?></h3>
						</div>
					</div>
					<?php if ( isset( $_GET['bbb-error'] ) ) : ?>
						<div class="alert alert-danger alert-dismissible" role="alert">
							<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">×</span></button>
							<i class="fa fa-times-circle"></i> <?php echo esc_html( wp_strip_all_tags( $_GET['bbb-error'] ) ); ?>
						</div>
					<?php endif; ?>
					<div class="card-body">			
						<form class="form-auth-small" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'bbb-pro-mod-login-form-nonce', 'bbb-pro-mod-login-form-nonce' ); ?>
							<input type="hidden" name="action" value="mod_login_form">
							<input type="hidden" name="current_url" value="<?php echo esc_url( get_permalink() ); ?>">
							<div class="form-group">
								<label for="signin-email" class="control-label sr-only"><?php esc_html_e( 'Username or Email', 'video-conferencing-with-bbb-pro' ); ?></label>
								<input type="text" class="form-control" name="mod_login" id="signin-email" placeholder="<?php esc_html_e( 'Username or Email', 'video-conferencing-with-bbb-pro' ); ?>">
							</div>
							<div class="form-group">
								<label for="signin-password" class="control-label sr-only"><?php esc_html_e( 'Password', 'video-conferencing-with-bbb-pro' ); ?></label>
								<input type="password" class="form-control" name="mod_pass" id="signin-password" placeholder="<?php esc_html_e( 'Password', 'video-conferencing-with-bbb-pro' ); ?>">
							</div>
							<div class="form-group clearfix">
								<label class="fancy-checkbox element-left">
									<input type="checkbox" name="mod_remember" value="1">
									<span><?php esc_html_e( 'Remember me', 'video-conferencing-with-bbb-pro' ); ?></span>
								</label>
							</div>
							<button type="submit" class="btn btn-primary btn-lg btn-block"><?php esc_html_e( 'LOGIN', 'video-conferencing-with-bbb-pro' ); ?></button>
							<div class="bottom">
								<span class="helper-text"><i class="fa fa-lock"></i> <a rel="noopener" href="<?php echo esc_url( wp_lostpassword_url( $redirect ) ); ?>"><?php esc_html_e( 'Forgot password?', 'video-conferencing-with-bbb-pro' ); ?></a></span>
							</div>
						</form>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
