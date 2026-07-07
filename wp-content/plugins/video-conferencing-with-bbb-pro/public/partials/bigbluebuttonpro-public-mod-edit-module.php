<div class="bbb-frontend-module">
	<?php require 'bigbluebuttonpro-public-mod-header-module.php'; ?>  
	<section class="content">
		<div class="container-fluid">
			<div class="row">
				<div class="col-12">
					<!-- general form elements -->
					<div class="card card-primary">
						<?php if ( isset( $_GET['bbb-error'] ) ) : ?>
						<div class="alert alert-danger">
							<strong><?php esc_html_e( 'Error:', 'video-conferencing-with-bbb-pro' ); ?> </strong>
							<?php echo esc_html( wp_strip_all_tags( wp_unslash( $_GET['bbb-error'] ) ) ); ?>
						</div>
						<?php endif; ?>
						<?php if ( isset( $_GET['bbb-success'] ) ) : ?>
						<div class="alert alert-success">
							<strong><?php esc_html_e( 'Success:', 'video-conferencing-with-bbb-pro' ); ?> </strong>
							<?php esc_html_e( 'Changes saved!', 'video-conferencing-with-bbb-pro' ); ?>
						</div>
						<?php endif; ?>
						<!-- form start -->
						<form name="bbb_frontend_module_form" id="bbb_frontend_module_form" method="POST">
							<?php if ( 'add' == $nav_active ) : ?>
								<?php wp_nonce_field( 'bbb-frontend-mod-add', 'bbb-frontend-mod-add' ); ?>
							<?php else : ?>
								<?php wp_nonce_field( 'bbb-frontend-mod-edit', 'bbb-frontend-mod-edit' ); ?>
							<?php endif; ?>
							<div class="card-body">
								<div class="form-group">
									<label for="title"><?php esc_html_e( 'Title', 'video-conferencing-with-bbb-pro' ); ?></label>
									<input type="text" name="title" class="form-control" value="<?php echo esc_attr( $title ); ?>" id="title" placeholder="<?php esc_attr_e( 'Enter Title', 'video-conferencing-with-bbb-pro' ); ?>">
								</div>
								<div class="form-group">
									<label for="content"><?php esc_html_e( 'Content', 'video-conferencing-with-bbb-pro' ); ?></label>
									<textarea name="content" id="summernote">
										<?php echo preg_replace( '#<script(.*?)>(.*?)</script>#is', '', $content ); ?>
									</textarea>
								</div>
								<div class="form-group">
									<label for="mod-access"><?php esc_html_e( 'Moderator Access Code', 'video-conferencing-with-bbb-pro' ); ?></label>
									<input type="text" required name="mod_access" class="form-control" value="<?php echo esc_attr( $mod_access ); ?>" id="mod-access" placeholder="<?php esc_attr_e( 'Enter Moderator Access Code', 'video-conferencing-with-bbb-pro' ); ?>">
									<?php if ( 'add' != $nav_active ) : ?>
										<?php esc_html_e( 'Access Code Note', 'video-conferencing-with-bbb-pro' ); ?>
									<?php endif; ?>
								</div>
								<div class="form-group">
									<label for="viewer-access"><?php esc_html_e( 'Viewer Access Code', 'video-conferencing-with-bbb-pro' ); ?></label>
									<input type="text" required name="viewer_access" class="form-control" value="<?php echo esc_attr( $viewer_access ); ?>" id="viewer-access" placeholder="<?php esc_attr_e( 'Enter Viewer Access Code', 'video-conferencing-with-bbb-pro' ); ?>">
									<?php if ( 'add' != $nav_active ) : ?>
										<?php esc_html_e( 'Access Code Note', 'video-conferencing-with-bbb-pro' ); ?>
									<?php endif; ?>
								</div>
								<div class="form-group">
									<label for="start-time"><?php esc_html_e( 'Start time', 'video-conferencing-with-bbb-pro' ); ?></label>
									<input type="datetime-local" name="start_time" class="form-control" value="<?php echo esc_attr( $start_time ); ?>" id="start-time" placeholder="<?php esc_attr_e( 'Enter Start Time', 'video-conferencing-with-bbb-pro' ); ?>">
									<p><?php _e( 'Leave this field empty or clear values if the Room should not have a fixed start time', 'video-conferencing-with-bbb-pro' ); ?></p>
								</div>
								<div class="form-group">
									<label for="room-limit"><?php esc_html_e( 'Room Limit', 'video-conferencing-with-bbb-pro' ); ?></label>
									<input type="text" name="room_limit" class="form-control" value="<?php echo ( $room_limit ? esc_attr( $room_limit ) : '' ); ?>" id="room-limit" placeholder="<?php esc_attr_e( 'Enter Room Limit', 'video-conferencing-with-bbb-pro' ); ?>">
									<?php esc_html_e( 'Set a max participant room limit for this particular room e.g: 10', 'video-conferencing-with-bbb-pro' ); ?>
								</div>
								<div class="form-group">
									<label for="pre-upload-presentation"><?php esc_html_e( 'Pre-upload presentation', 'video-conferencing-with-bbb-pro' ); ?></label>
									<input type="url" name="pre_upload_presentation" class="form-control" value="<?php echo esc_attr( $pre_upload_presentation ); ?>" id="pre-upload-presentation" placeholder="<?php esc_attr_e( 'Enter Pre-upload Presentation Link', 'video-conferencing-with-bbb-pro' ); ?>">
									<p>
										<?php esc_html_e( 'Place an uploaded PDF file link e.g.:', 'video-conferencing-with-bbb-pro' ); ?> 
										<a href="<?php echo esc_url( __( 'https://pdfobject.com/pdf/sample.pdf', 'video-conferencing-with-bbb-pro' ) ); ?>" target="_blank" rel="noopener">
											<?php esc_html_e( 'https://pdfobject.com/pdf/sample.pdf', 'video-conferencing-with-bbb-pro' ); ?>
										</a>
									</p>
								</div>
								<div class="form-check">
									<input type="checkbox" <?php echo ( $recordable == 'true' ? 'checked' : '' ); ?> name="recordable" class="form-check-input" id="recordable">
									<label class="form-check-label" for="recordable"><?php esc_html_e( 'Recordable', 'video-conferencing-with-bbb-pro' ); ?></label>
								</div>
								<div class="form-check">
									<input type="checkbox" name="wait_for_mod" <?php echo ( $wait_for_mod == 'true' ? 'checked' : '' ); ?> class="form-check-input" id="wait-for-mod">
									<label class="form-check-label" for="wait-for-mod"><?php esc_html_e( 'Wait for Moderator', 'video-conferencing-with-bbb-pro' ); ?></label>
								</div>
							</div>
							<div class="card-footer">
							<?php if ( 'add' == $nav_active ) : ?>
								<input type="hidden" name="action" value="frontend_module_add"/>
							<?php else : ?>
								<input type="hidden" name="action" value="frontend_module_edit"/>
							<?php endif; ?>
							<input type="hidden" name="post_id" value="<?php echo ( isset( $_GET['frontend_module_edit_room'] ) ? esc_attr( $_GET['frontend_module_edit_room'] ) : '' ); ?>"/>
							<button type="submit" name="bbb_frontend_module_submit" class="btn btn-primary"><?php esc_html_e( 'Save Changes', 'video-conferencing-with-bbb-pro' ); ?></button>
							</div>
						</form>
					</div>
				</div>
			</div>
		</div>
	</section>
</div>
