<div id="ceb-modal" class="ceb-modal is-hidden">

	<div class="ceb-modal-overlay"></div>

	<div class="ceb-modal-content">

		<button class="ceb-close">&times;</button>

		<h2 class="ceb-title"><?php esc_html_e( 'Create Your Exam', 'ceb' ); ?></h2>
		<p class="ceb-sub-title">Build <strong>targeted</strong> practice exams here. Full-length exams are available in your dashboard.</p>

		<!-- EXAM TYPE -->
		<div class="ceb-section">
			<label class="ceb-label">
				<?php esc_html_e( 'Exam Type', 'ceb' ); ?>
				<span
					class="dashicons dashicons-editor-help"
					title="<?php echo esc_attr( "Tutor: shows an explanation after each question. If toggled off, you will see all explanations at the end.\nTimed: adds a time limit on the exam.", 'ceb' ); ?>"
				></span>
			</label>

			<div class="ceb-switch-group">

				<label class="ceb-switch">
					<span class="ceb-switch-label"><?php esc_html_e( 'Tutor', 'ceb' ); ?></span>
					<input type="checkbox" class="ceb-toggle" data-type="tutor" checked>
					<span class="ceb-slider"></span>
				</label>

				<label class="ceb-switch">
					<span class="ceb-switch-label"><?php esc_html_e( 'Timed', 'ceb' ); ?></span>
					<input type="checkbox" class="ceb-toggle" data-type="timed">
					<span class="ceb-slider"></span>
				</label>

				<div class="ceb-time-input-wrap" style="display:none; align-items:center; gap:8px; margin-top:8px;">
					<label style="font-size:13px; color:#555;"><?php esc_html_e( 'Time Limit (minutes):', 'ceb' ); ?></label>
					<input
						type="number"
						min="1"
						max="600"
						value="60"
						class="ceb-input ceb-time-limit"
						style="width:80px;"
					>
				</div>

			</div>
		</div>

		<!-- QUESTION POOL -->
		<div class="ceb-section">
			<label class="ceb-label">
				<?php esc_html_e( 'Question Pool', 'ceb' ); ?>
				<span
					class="dashicons dashicons-editor-help"
					title="<?php echo esc_attr( "Unanswered: Questions that are new / unanswered.\nAnswered Incorrectly: Questions that you have answered incorrectly.\nAnswered Correctly: Questions that you have answered correctly.", 'ceb' ); ?>"
				></span>
			</label>

			<div class="ceb-checkbox-group ceb-pool-filters">

				<label>
					<input type="checkbox" value="unused">
					<?php esc_html_e( 'Unanswered', 'ceb' ); ?>
					<span class="count ceb-count is-loading" data-pool-count="unused">—</span>
				</label>

				<label>
					<input type="checkbox" value="incorrect">
					<?php esc_html_e( 'Answered Incorrectly', 'ceb' ); ?>
					<span class="count ceb-count is-loading" data-pool-count="incorrect">—</span>

				</label>

				<!-- <label>
					<input type="checkbox" value="flagged">
					<?php esc_html_e( 'Flagged', 'ceb' ); ?>
					<span class="count ceb-count is-loading" data-pool-count="flagged">—</span>

				</label> -->

				<label>
					<input type="checkbox" value="correct">
					<?php esc_html_e( 'Answered Correctly', 'ceb' ); ?>
					<span class="count ceb-count is-loading" data-pool-count="correct">—</span>

				</label>

				<label>
					<input type="checkbox" value="all">
					<?php esc_html_e( 'All', 'ceb' ); ?>
				
					<span class="count ceb-count is-loading" data-pool-count="all">—</span>

				</label>

			</div>
		</div>

		<!-- QUESTION CATEGORIES -->
		<div class="ceb-section">
			<label class="ceb-label">
				<?php esc_html_e( 'Question Categories', 'ceb' ); ?>
				<span
					class="dashicons dashicons-editor-help"
					title="<?php echo esc_attr( 'The number of available questions for each category will update based on what you select.', 'ceb' ); ?>"
				></span>
			</label>

			<div class="ceb-category-grid">

				<div class="ceb-category">
					<strong><?php esc_html_e( 'Top Level', 'ceb' ); ?></strong>
					<div class="ceb-category-list" data-category-level="top"></div>
				</div>

				<div class="ceb-category">
					<strong><?php esc_html_e( 'Middle Level', 'ceb' ); ?></strong>
					<div class="ceb-category-list" data-category-level="middle"></div>
				</div>

				<div class="ceb-category">
					<strong><?php esc_html_e( 'Lowest Level', 'ceb' ); ?></strong>
					<div class="ceb-category-list" data-category-level="bottom"></div>
				</div>

			</div>
		</div>
		<!-- QUESTION LIST + CLONE -->
		<div class="ceb-section">
			<label class="ceb-label">
				<?php esc_html_e( 'Questions', 'ceb' ); ?>
			</label>
			<div class="ceb-question-list" data-ceb-question-list>
				<p class="ceb-question-list-empty"><?php esc_html_e( 'Loading questions...', 'ceb' ); ?></p>
			</div>
		</div>
		<!-- NUMBER OF QUESTIONS -->
		<div class="ceb-section sec-noq">
			<label class="ceb-label"><?php esc_html_e( 'Number of Questions', 'ceb' ); ?></label>
			<div class="extra-info">
			<p>You can have a maximum number of 100 questions per test.</p>
</div>

			<input
				type="number"
				min="1"
				max="100"
				value="0"
				class="ceb-input ceb-question-count"
			>

			

			<small class="ceb-helper ceb-timer-message" style="display:none;">
				<?php esc_html_e( 'This test has a time limit of', 'ceb' ); ?>
				<strong><span class="ceb-timer-value">60</span> minutes</strong>
			</small>
		</div>

		<!-- CTA -->
		<div class="ceb-footer">
			<button class="ceb-start" disabled>
				<?php esc_html_e( 'Create Your Exam', 'ceb' ); ?>
			</button>
		</div>
		
		<div class="ceb-loader">
			<div class="ceb-spinner"></div>
			<p>Creating your exam…</p>
		</div>

	</div>
</div>
