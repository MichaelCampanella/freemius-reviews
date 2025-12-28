<?php

/**
 * Admin settings page for Freemius Reviews.
 */

if (! defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

/**
 * Render settings page.
 */
function fbk_fr_render_settings_page()
{
	if (! current_user_can('manage_options')) {
		return;
	}

	// Handle "clear credentials" action.
	if (
		isset($_POST['fbk_fr_clear_credentials'])
		&& check_admin_referer('fbk_fr_clear_credentials_action', 'fbk_fr_clear_credentials_nonce')
	) {
		delete_option(FBK_FR_OPTION_PRODUCT_ID);
		delete_option(FBK_FR_OPTION_API_TOKEN);

		// Show an admin notice that credentials were cleared.
		add_settings_error(
			'fbk_fr_settings',
			'fbk_fr_credentials_cleared',
			__('Freemius credentials cleared. You can enter new values now.', 'freemius-reviews'),
			'updated'
		);
	}

	// Always read the current values after a potential clear action.
	$product_id = get_option(FBK_FR_OPTION_PRODUCT_ID, '');
	$api_token  = get_option(FBK_FR_OPTION_API_TOKEN, '');

	// Determine whether fields should be disabled (greyed out).
	$fbk_fr_fields_disabled = (! empty($product_id) || ! empty($api_token));

	// Load selected review IDs (for editor/front-end display).
	$selected_review_ids = get_option(FBK_FR_OPTION_SELECTED_REVIEWS, array());
	if (! is_array($selected_review_ids)) {
		$selected_review_ids = array();
	}

	// Track last time reviews were manually refreshed in the admin.
	$last_synced = get_option('fbk_fr_last_synced', '');

	// Handle "save selected reviews" action (separate from Settings API to avoid wiping credentials).
	if (
		isset($_POST['fbk_fr_save_selected_reviews'])
		&& check_admin_referer('fbk_fr_save_selected_reviews_action', 'fbk_fr_save_selected_reviews_nonce')
	) {
		$raw_selection = isset($_POST[FBK_FR_OPTION_SELECTED_REVIEWS])
			? $_POST[FBK_FR_OPTION_SELECTED_REVIEWS]
			: array();

		if (function_exists('fbk_fr_sanitize_selected_reviews')) {
			$sanitized = fbk_fr_sanitize_selected_reviews($raw_selection);
		} else {
			$sanitized = array();
		}

		update_option(FBK_FR_OPTION_SELECTED_REVIEWS, $sanitized);
		$selected_review_ids = $sanitized;

		add_settings_error(
			'fbk_fr_settings',
			'fbk_fr_reviews_saved',
			__('Selected reviews updated.', 'freemius-reviews'),
			'updated'
		);
	}

	// Handle "refresh reviews" action (clears cached API results so new reviews can be fetched).
	if (
		isset($_POST['fbk_fr_refresh_reviews'])
		&& check_admin_referer('fbk_fr_refresh_reviews_action', 'fbk_fr_refresh_reviews_nonce')
	) {
		// Best-effort cache clearing.
		if (function_exists('fbk_fr_clear_reviews_cache')) {
			// Preferred: central cache invalidation helper (if implemented in api.php).
			fbk_fr_clear_reviews_cache($product_id);
		} else {
			// Fallback: delete the most common transient keys used by this plugin.
			if (! empty($product_id)) {
				$pid = preg_replace('/[^0-9]/', '', (string) $product_id);

				$keys_to_delete = array(
					'fbk_fr_reviews_' . $pid,
					'fbk_fr_reviews_' . $pid . '_0',
					'fbk_fr_reviews_' . $pid . '_1',
					'fbk_fr_reviews_' . $pid . '_0_5',
					'fbk_fr_reviews_' . $pid . '_1_5',
				);

				foreach ($keys_to_delete as $key) {
					delete_transient($key);
				}
			}
		}

		// Store last synced timestamp for display.
		$last_synced = current_time('mysql');
		update_option('fbk_fr_last_synced', $last_synced);

		add_settings_error(
			'fbk_fr_settings',
			'fbk_fr_reviews_refreshed',
			__('Reviews cache cleared. Fresh reviews will be fetched on the next load.', 'freemius-reviews'),
			'updated'
		);
	}
?>
	<div class="fbk-wrap">
		<?php settings_errors('fbk_fr_settings'); ?>
		<h1>Freemius Reviews by FolioBlocks </h1>
		<div class="fbk-settings-wrap">
			<div class="fbk-settings-left">
				<div class="fbk-dashboard-box">
					<h2>Enter Credentials:</h2>

					<div class="fbk-fr-credentials-actions">
						<form method="post" action="options.php">
							<?php settings_fields('fbk_fr_settings'); ?>
							<table class="form-table" role="presentation">
								<tr>
									<th scope="row"><label for="fbk_fr_product_id">Freemius Product ID</label></th>
									<td>
										<input type="text" id="fbk_fr_product_id" name="<?php echo esc_attr(FBK_FR_OPTION_PRODUCT_ID); ?>" value="<?php echo esc_attr($product_id); ?>" class="regular-text" <?php echo $fbk_fr_fields_disabled ? 'disabled="disabled"' : ''; ?> />
										<p class="description">
											<?php if ($fbk_fr_fields_disabled) : ?>
												<?php esc_html_e('Product ID is saved. Clear credentials to change it.', 'freemius-reviews'); ?>
											<?php else : ?>
												<?php esc_html_e('The Freemius product ID for FolioBlocks.', 'freemius-reviews'); ?>
											<?php endif; ?>
										</p>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="fbk_fr_api_token">API Bearer Token</label></th>
									<td>
										<input type="password" id="fbk_fr_api_token" name="<?php echo esc_attr(FBK_FR_OPTION_API_TOKEN); ?>" value="<?php echo esc_attr($api_token); ?>" class="regular-text" <?php echo $fbk_fr_fields_disabled ? 'disabled="disabled"' : ''; ?> />
										<p class="description">
											<?php if ($fbk_fr_fields_disabled) : ?>
												<?php esc_html_e('API token is saved. Clear credentials to change it.', 'freemius-reviews'); ?>
											<?php else : ?>
												<?php esc_html_e('Get this from the Freemius Developer Dashboard → Product → Settings → API Token.', 'freemius-reviews'); ?>
											<?php endif; ?>
										</p>
									</td>
								</tr>
							</table>
							<div class="fbk-fr-credentials-buttons">
								<?php submit_button(null, 'primary', 'submit', false); ?>
								<?php if ($fbk_fr_fields_disabled) : ?>
									<button
										type="submit"
										class="button button-secondary"
										form="fbk-fr-clear-credentials-form"
										onclick="return confirm('<?php echo esc_js(__('Clear stored Freemius credentials? You will need to re-enter them.', 'freemius-reviews')); ?>');"
									>
										<?php esc_html_e('Clear credentials', 'freemius-reviews'); ?>
									</button>
								<?php endif; ?>
							</div>
							<?php if ($fbk_fr_fields_disabled) : ?>
								<p class="description fbk-fr-clear-description"><?php esc_html_e('* Clear credentials will remove the stored product ID and API token so you can enter new values.', 'freemius-reviews'); ?></p>
							<?php endif; ?>
						</form>
						<?php if ($fbk_fr_fields_disabled) : ?>
							<form id="fbk-fr-clear-credentials-form" method="post" style="display:none;">
								<?php wp_nonce_field('fbk_fr_clear_credentials_action', 'fbk_fr_clear_credentials_nonce'); ?>
								<input type="hidden" name="fbk_fr_clear_credentials" value="1" />
							</form>
						<?php endif; ?>
					</div>
				</div>
			</div>
			<div class="fbk-settings-right">
				<div class="fbk-dashboard-box">
				<h2>Found this useful?</h2>
				<p>Found this free plugin useful? Then check out our main project.</p>
						</div>
			</div>
		</div>
		<div class="fbk-dashboard-box">
			<div class="fbk-fr-reviews-header">
				<h2>Reviews:</h2>
				<?php if (! empty($last_synced)) : ?>
				<p class="description fbk-fr-last-synced">
					<?php echo esc_html(sprintf(__('Last refreshed: %s', 'freemius-reviews'), $last_synced)); ?>
				</p>
				<?php endif; ?>
				<form method="post" class="fbk-fr-refresh-form">
					<?php wp_nonce_field('fbk_fr_refresh_reviews_action', 'fbk_fr_refresh_reviews_nonce'); ?>
					<input type="hidden" name="fbk_fr_refresh_reviews" value="1" />
					<?php submit_button(__('Refresh reviews', 'freemius-reviews'), 'secondary', 'submit', false); ?>
				</form>
			</div>
			
			<p>Below is a listing of the reviews fetched from Freemius for this product. Select the reviews you wish to display on the front-end and save.</p>
			<?php
			// Fetch a small sample of reviews to preview in the settings page.
			$fbk_fr_reviews = fbk_fr_get_reviews(5, false);

			if (is_wp_error($fbk_fr_reviews)) :
			?>
				<div class="notice notice-error">
					<p><strong>Freemius Reviews error:</strong> <?php echo esc_html($fbk_fr_reviews->get_error_message()); ?></p>
				</div>
			<?php
			elseif (empty($fbk_fr_reviews)) :
			?>
				<p>No reviews found yet. Once reviews are available in Freemius, they will appear here.</p>
			<?php
			else :
			?>
				<form method="post">
					<?php wp_nonce_field('fbk_fr_save_selected_reviews_action', 'fbk_fr_save_selected_reviews_nonce'); ?>
					<input type="hidden" name="fbk_fr_save_selected_reviews" value="1" />
					<!-- Hidden field ensures option is present even if no checkboxes are checked -->
					<input type="hidden" name="<?php echo esc_attr(FBK_FR_OPTION_SELECTED_REVIEWS); ?>[]" value="" />
					<div class="fbk-fr-reviews-actions" aria-label="Review selection controls">
						<a id="fbk-fr-select-all"><?php esc_html_e('Select all', 'freemius-reviews'); ?></a> &vert;
						<a id="fbk-fr-clear-all"><?php esc_html_e('Clear all', 'freemius-reviews'); ?></a> &vert;
						<span class="fbk-fr-selected-count" id="fbk-fr-selected-count"></span>
					</div>
					<div class="fbk-fr-reviews-grid">
						<?php foreach ($fbk_fr_reviews as $review) :
							$title       = isset($review['title']) ? $review['title'] : '';
							$text        = isset($review['text']) ? $review['text'] : '';
							$name        = isset($review['name']) ? $review['name'] : '';
							$job_title   = isset($review['job_title']) ? $review['job_title'] : '';
							$company     = isset($review['company']) ? $review['company'] : '';
							$company_url = isset($review['company_url']) ? $review['company_url'] : '';
							$profile_url = isset($review['profile_url']) ? $review['profile_url'] : '';
							$picture     = isset($review['picture']) ? $review['picture'] : '';
							// Fallback: use WordPress default avatar ("Mystery Man") when no picture is provided.
							if (empty($picture)) {
								$picture = get_avatar_url(
									0,
									array(
										'default' => 'mystery',
										'size'    => 96,
									)
								);
							}
							$created     = isset($review['created']) ? $review['created'] : '';
							$is_verified = isset($review['is_verified']) ? (bool) $review['is_verified'] : false;
							$rate        = isset($review['rate']) ? (int) $review['rate'] : 0; // 0–100
							$stars       = $rate ? round($rate / 20) : 0; // convert to 0–5 stars.
							$id          = isset($review['id']) ? (int) $review['id'] : 0;
							$is_selected = $id && in_array($id, $selected_review_ids, true);
						?>
						<div class="fbk-fr-review">
							<div class="fbk-fr-review-select">
								<label>
									<input
										type="checkbox"
										name="<?php echo esc_attr(FBK_FR_OPTION_SELECTED_REVIEWS); ?>[]"
										value="<?php echo esc_attr($id); ?>"
										<?php checked($is_selected); ?>
									/>
									<?php esc_html_e('Show on site', 'freemius-reviews'); ?>
								</label>
							</div>
							<div class="fbk-fr-review-header">
								<?php if ($picture) : ?>
									<img class="fbk-fr-review-avatar" src="<?php echo esc_url($picture); ?>" alt="<?php echo esc_attr($name); ?>" />
								<?php endif; ?>

								<div class="fbk-fr-review-title-block">
									<?php if ($title) : ?>
										<figcaption class="fbk-fr-review-title"><?php echo esc_html($title); ?></figcaption>
									<?php endif; ?>

									<div class="fbk-fr-review-meta-top">
										<?php if ($name) : ?>
											<span class="fbk-fr-review-name"><?php echo esc_html($name); ?></span>
										<?php endif; ?>

										<?php if ($job_title) : ?>
											<span class="fbk-fr-review-job">&nbsp;&middot;&nbsp;<?php echo esc_html($job_title); ?></span>
										<?php endif; ?>

										<?php if ($company) : ?>
											<span class="fbk-fr-review-company">
												&nbsp;&middot;&nbsp;
												<?php if ($company_url) : ?>
													<a href="<?php echo esc_url($company_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($company); ?></a>
												<?php else : ?>
													<?php echo esc_html($company); ?>
												<?php endif; ?>
											</span>
										<?php endif; ?>

										<?php if ($is_verified) : ?>
											<span class="fbk-fr-review-verified"><?php esc_html_e('Verified user', 'freemius-reviews'); ?></span>
										<?php endif; ?>
									</div>
								</div>
							</div>

							<?php if ($text) : ?>
								<p class="fbk-fr-review-text"><?php echo esc_html($text); ?></p>
							<?php endif; ?>

							<div class="fbk-fr-review-footer">
								<?php if ($stars > 0) : ?>
									<span class="fbk-fr-review-stars">
										<?php
										for ($i = 0; $i < 5; $i++) {
											echo $i < $stars ? '★' : '☆';
										}
										?>
									</span>
								<?php endif; ?>

								<?php if ($created) : ?>
									<span class="fbk-fr-review-date"><?php echo esc_html($created); ?></span>
								<?php endif; ?>

								<?php if ($profile_url) : ?>
									<a class="fbk-fr-review-profile" href="<?php echo esc_url($profile_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('View profile', 'freemius-reviews'); ?></a>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
					</div>
					<?php submit_button(__('Save selected reviews', 'freemius-reviews'), 'primary', 'submit', false); ?>
				</form>
			<?php endif; ?>
		</div>
	</div>
	<script>
	(function () {
		const root = document.querySelector('.fbk-wrap');
		if (!root) return;

		const selectAllBtn = root.querySelector('#fbk-fr-select-all');
		const clearAllBtn  = root.querySelector('#fbk-fr-clear-all');
		const countEl      = root.querySelector('#fbk-fr-selected-count');
		const checkboxes   = root.querySelectorAll('.fbk-fr-reviews-grid input[type="checkbox"][name$="[]"]');

		if (!countEl || !checkboxes.length) return;

		function updateCount() {
			let selected = 0;
			checkboxes.forEach(cb => {
				if (cb.checked) selected++;
			});
			countEl.textContent = selected ? `${selected} selected` : '';
		}

		if (selectAllBtn) {
			selectAllBtn.addEventListener('click', function () {
				checkboxes.forEach(cb => { cb.checked = true; });
				updateCount();
			});
		}

		if (clearAllBtn) {
			clearAllBtn.addEventListener('click', function () {
				checkboxes.forEach(cb => { cb.checked = false; });
				updateCount();
			});
		}

		checkboxes.forEach(cb => {
			cb.addEventListener('change', updateCount);
		});

		updateCount();
	})();
	</script>
<?php
}
