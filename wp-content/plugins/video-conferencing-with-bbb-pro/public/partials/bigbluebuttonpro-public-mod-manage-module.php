<div class="bbb-frontend-module">
	<?php require 'bigbluebuttonpro-public-mod-header-module.php'; ?>		  
	<section class="content">
		<div class="container-fluid">
			<div class="row">
				<div class="col-12">
					<div class="card">
						<div class="card-header">
							<h3 class="card-title"><?php echo esc_html__( 'BBB Rooms', 'video-conferencing-with-bbb-pro' ); ?></h3>
						</div>
						<?php if ( isset( $_GET['bbb-success-add'] ) ) : ?>
						<div class="alert alert-success">
							<strong><?php esc_html_e( 'Success:', 'video-conferencing-with-bbb-pro' ); ?> </strong>
							<?php esc_html_e( 'Room Added!', 'video-conferencing-with-bbb-pro' ); ?>
						</div>
						<?php elseif ( isset( $_GET['bbb-success-edit'] ) ) : ?>
							<div class="alert alert-success">
							<strong><?php esc_html_e( 'Success:', 'video-conferencing-with-bbb-pro' ); ?> </strong>
							<?php esc_html_e( 'Room Edited!', 'video-conferencing-with-bbb-pro' ); ?>
						</div>
						<?php endif; ?>
						<!-- /.card-header -->
						<div class="card-body">
							<div id="bbb-room-table_wrapper" class="dataTables_wrapper dt-bootstrap4">
								<div class="row">
									<div class="col-sm-12">
										<table id="bbb-room-table" class="bbb-room-table table table-bordered table-hover dataTable dtr-inline" aria-describedby="bbb-room-table_info">
											<thead>
												<tr>
													<th class="sorting sorting_asc" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-sort="ascending" aria-label="Name"><?php echo esc_html( __( 'Name', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="sorting" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Author"><?php echo esc_html( __( 'Author', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="no-sort" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Invite"><?php echo esc_html( __( 'Invite', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="no-sort" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Invite"><?php echo esc_html( __( 'Shortcode', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="sorting" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Moderator Code"><?php echo esc_html( __( 'Moderator Code', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="sorting" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="User Code"><?php echo esc_html( __( 'User Code', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="sorting" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Start Time"><?php echo esc_html( __( 'Start Time', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="no-sort" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Action"><?php echo esc_html( __( 'Action', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="no-sort" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Manage"><?php echo esc_html( __( 'Manage', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="no-sort" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Manage"><?php echo esc_html( __( 'Recordings', 'video-conferencing-with-bbb-pro' ) ); ?></th>
											</thead>
											<tbody>
												<?php if ( $rooms ) : ?>
													<?php foreach ( $rooms as $key => $room ) : ?>
														<?php $even = $key % 2; ?>
														<?php
														if ( ! metadata_exists( 'post', $room->ID, 'bbb-room-token' ) ) {
															$token = add_post_meta( $room->ID, 'bbb-room-token', 'z' . esc_attr( $room->ID ) );
														} else {
															$token = 'z' . $room->ID;
														}
														?>
														<tr class="<?php echo ( $even ? 'even' : 'odd' ); ?>">
														<td class="dtr-control sorting_1" tabindex="0">
															<a title="<?php esc_html_e( 'Manage Room', 'video-conferencing-with-bbb-pro' ); ?>" rel="noopener" href="<?php echo esc_url( add_query_arg( 'frontend_module_edit_room', $room->ID, $module_link ) ); ?>">
																<?php echo esc_html( $room->post_title ); ?>
															</a>
														</td>
														<!-- <td class="dtr-control sorting_1" tabindex="0"><?php echo esc_html( $room->post_date ); ?></td> -->
														<td class="dtr-control sorting_1" tabindex="0">
															<a href="<?php echo get_edit_profile_url( $room->post_author ); ?>" rel="noopener">
																<?php echo esc_html( get_the_author_meta( 'display_name', $room->post_author ) ); ?>
															</a>
														</td>
														<td>
														<div class="bbb-tooltip" onclick="copyToClipboard(this)" onmouseout="copyClipboardExit(this)" data-value="<?php echo esc_url( get_permalink( $room->ID ) ); ?>">
															<span class="bbb-tooltiptext invite-tooltip">
																<?php esc_html_e( 'Copy Invite URL', 'video-conferencing-with-bbb-pro' ); ?>
															</span>
															<button class="bbb-module-button button button-primary"><span class="bbb-dashicon dashicons dashicons-admin-page"></span><?php esc_html_e( 'Copy', 'video-conferencing-with-bbb-pro' ); ?></button>
														</div>
														</td>
														<td>
															<div class="bbb-tooltip" data-value="[bigbluebutton token=<?php echo esc_attr( $token ); ?>]">
																<span class="bbb-tooltiptext shortcode-tooltip">
																	<?php esc_html_e( 'Click to Copy Shortcode', 'video-conferencing-with-bbb-pro' ); ?>
																</span>
																<span onclick="copyToClipboardShortCode(this)" onmouseout="ExitShortCode(this)">[bigbluebutton token=<?php echo esc_attr( $token ); ?>]</span>
															</div>
														</td>
														<td class="dtr-control sorting_1" tabindex="0">
														<?php
														echo $entry_code = esc_html( get_post_meta( $room->ID, 'bbb-room-moderator-code', true ) );
														?>
														</td>
														<td class="dtr-control sorting_1" tabindex="0">
														<?php
														echo esc_html( get_post_meta( $room->ID, 'bbb-room-viewer-code', true ) );
														?>
														</td>
														<td class="dtr-control sorting_1" tabindex="0">
														<?php
														$is_start_time = get_post_meta( $room->ID, 'bbb-start-time', true );
														if ( $is_start_time ) {
															$is_start_time = strtotime( $is_start_time );
														}

														if ( $is_start_time ) {
															echo esc_html( date_i18n( 'F j, Y, g:i a', esc_attr( $is_start_time ) ) );
														} else {
															_e( 'N/A', 'video-conferencing-with-bbb-pro' );
														}
														?>
														<td class="dtr-control sorting_1" tabindex="0">
															<button title="<?php esc_html_e( 'Start Meeting', 'video-conferencing-with-bbb-pro' ); ?>" onclick="window.open('<?php echo esc_url( wp_nonce_url( admin_url( 'edit.php?post_type=bbb-room&start_bbb_meeting_admin=1&room_id=' . $room->ID . '&code=' . $entry_code ), 'start_meeting' ) ); ?>','_blank')"
																rel="noopener" class="bbb-module-button button button-primary"><?php esc_html_e( 'Start', 'video-conferencing-with-bbb-pro' ); ?></button>
														</td>
														<td class="dtr-control sorting_1" tabindex="0">
															<a title="<?php esc_html_e( 'Manage Room', 'video-conferencing-with-bbb-pro' ); ?>" rel="noopener" href="<?php echo esc_url( add_query_arg( 'frontend_module_edit_room', $room->ID, $module_link ) ); ?>">
																<i class="fas fa-edit fa-pen-to-square"></i>
															</a>
														</td>
														<td class="dtr-control sorting_1" tabindex="0">
															<a target="_blank" title="<?php esc_html_e( 'View Recordings', 'video-conferencing-with-bbb-pro' ); ?>" rel="noopener" href="<?php echo esc_url( add_query_arg( 'view-recording', 1, get_permalink( $room->ID ) ) ); ?>">
																<i class="fas fa-eye"></i>
															</a>
														</td>
													<?php endforeach; ?>
													<?php else : ?>
														<p><?php esc_html_e( 'There are no rooms found', 'video-conferencing-with-bbb-pro' ); ?></p>
												<?php endif; ?>
											</tbody>
											<tfoot>
												<tr>
													<th class="sorting sorting_asc" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-sort="ascending" aria-label="Name"><?php echo esc_html( __( 'Name', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="sorting" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Author"><?php echo esc_html( __( 'Author', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="no-sort" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Invite"><?php echo esc_html( __( 'Invite', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="no-sort" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Invite"><?php echo esc_html( __( 'Shortcode', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="sorting" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Moderator Code"><?php echo esc_html( __( 'Moderator Code', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="sorting" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="User Code"><?php echo esc_html( __( 'User Code', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="sorting" tabindex="0" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Start Time"><?php echo esc_html( __( 'Start Time', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="no-sort" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Action"><?php echo esc_html( __( 'Action', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="no-sort" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Manage"><?php echo esc_html( __( 'Manage', 'video-conferencing-with-bbb-pro' ) ); ?></th>
													<th class="no-sort" aria-controls="bbb-room-table" rowspan="1" colspan="1" aria-label="Manage"><?php echo esc_html( __( 'Recordings', 'video-conferencing-with-bbb-pro' ) ); ?></th>
												</tr>
											</tfoot>
										</table>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>
</div>
