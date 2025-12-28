<?php
/**
 * Server-side rendering for the Freemius Reviews block.
 *
 * This file outputs the wrapper markup + CSS variables and renders the review
 * cards from the saved `reviewsSnapshot` attribute. `view.js` can be used only
 * for optional interactivity (e.g. slider behavior), but no frontend fetch is required.
 */

defined( 'ABSPATH' ) || exit;

// Helpers.
$bool = static function ( $v ) {
	return (bool) $v;
};

$sanitize_hex_or_empty = static function ( $color ) {
	$color = is_string( $color ) ? trim( $color ) : '';
	if ( '' === $color ) {
		return '';
	}
	// Allow hex colors and transparent.
	if ( 'transparent' === strtolower( $color ) ) {
		return 'transparent';
	}
	return sanitize_hex_color( $color ) ?: '';
};

$attrs = isset( $attributes ) && is_array( $attributes ) ? $attributes : array();

$view_mode = isset( $attrs['viewMode'] ) ? sanitize_key( $attrs['viewMode'] ) : '';
$view_mode = in_array( $view_mode, array( 'masonry', 'slider' ), true ) ? $view_mode : 'masonry';

$gap = isset( $attrs['gap'] ) ? (int) $attrs['gap'] : 16;
$gap = max( 0, min( 96, $gap ) );

$cols_desktop = isset( $attrs['columnsDesktop'] ) ? (int) $attrs['columnsDesktop'] : 3;
$cols_tablet  = isset( $attrs['columnsTablet'] ) ? (int) $attrs['columnsTablet'] : 2;
$cols_mobile  = isset( $attrs['columnsMobile'] ) ? (int) $attrs['columnsMobile'] : 1;

$cols_desktop = max( 1, min( 12, $cols_desktop ) );
$cols_tablet  = max( 1, min( 12, $cols_tablet ) );
$cols_mobile  = max( 1, min( 12, $cols_mobile ) );

$card_background = $sanitize_hex_or_empty( $attrs['cardBackground'] ?? '#f9f9f9' );
$heading_color   = $sanitize_hex_or_empty( $attrs['headingColor'] ?? '#000000' );
$text_color      = $sanitize_hex_or_empty( $attrs['textColor'] ?? '#111827' );
$author_color    = $sanitize_hex_or_empty( $attrs['authorColor'] ?? '#6B7280' );
$stars_color     = $sanitize_hex_or_empty( $attrs['starsColor'] ?? '#F69D0A' );
$verified_color  = $sanitize_hex_or_empty( $attrs['verifiedColor'] ?? '#047857' );

$border_width = isset( $attrs['cardBorderWidth'] ) ? (float) $attrs['cardBorderWidth'] : 0;
$border_width = is_numeric( $border_width ) ? (float) $border_width : 0;
$border_width = max( 0, min( 40, $border_width ) );

$border_color = $attrs['cardBorderColor'] ?? 'transparent';
$border_color = is_string( $border_color ) ? trim( $border_color ) : 'transparent';
$border_color = ( '' === $border_color ) ? 'transparent' : $border_color;
// Allow hex or transparent only.
$border_color = ( 'transparent' === strtolower( $border_color ) ) ? 'transparent' : ( sanitize_hex_color( $border_color ) ?: 'transparent' );

$card_shadow = isset( $attrs['shadow'] ) ? sanitize_key( $attrs['shadow'] ) : 'subtle';
$card_shadow = in_array( $card_shadow, array( 'off', 'subtle', 'strong' ), true ) ? $card_shadow : 'subtle';

$reviews_snapshot = $attrs['reviewsSnapshot'] ?? array();
$reviews_snapshot = is_array( $reviews_snapshot ) ? $reviews_snapshot : array();

// Normalize to a flat list of associative arrays.
$reviews = array();
foreach ( $reviews_snapshot as $item ) {
	if ( is_array( $item ) ) {
		$reviews[] = $item;
	}
}

$render_stars = static function ( $rate ) {
	// Freemius returns `rate` as 0–100. Convert to 0–5 (same as editor).
	$value = (int) round( ( (float) ( $rate ?? 0 ) ) / 20 );
	$value = max( 0, min( 5, $value ) );

	$stars = '';
	for ( $i = 0; $i < 5; $i++ ) {
		$stars .= ( $i < $value ) ? '★' : '☆';
		if ( $i < 4 ) {
			$stars .= ' ';
		}
	}

	return '<span class="fbk-fr-stars" aria-label="' . esc_attr( (string) $value . ' / 5' ) . '">' . esc_html( $stars ) . '</span>';
};

$render_verified_icon = static function () {
	// Simple inline SVG check (keeps frontend free of WP Icon components).
	return '<svg class="fbk-fr-card__verified-icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9.0 16.2L4.8 12.0 3.4 13.4 9.0 19.0 21.0 7.0 19.6 5.6z"></path></svg>';
};

// Content toggles.
$show_avatar   = $bool( $attrs['showAvatar'] ?? true );
$show_name     = $bool( $attrs['showName'] ?? true );
$show_job      = $bool( $attrs['showJobTitle'] ?? true );
$show_company  = $bool( $attrs['showCompany'] ?? true );
$show_verified = $bool( $attrs['showVerified'] ?? true );
$show_rating   = $bool( $attrs['showRating'] ?? true );

// Border radius can be number or an object (linked/per-corner). We expose a linked var and (optionally) corners.
$radius = $attrs['borderRadius'] ?? null;
$base_radius = '';
$corner = array( 'tl' => '', 'tr' => '', 'br' => '', 'bl' => '' );

if ( is_numeric( $radius ) ) {
	$base_radius = ( (float) $radius ) . 'px';
} elseif ( is_array( $radius ) ) {
	// Linked value in WP controls is typically stored under `value`.
	if ( isset( $radius['value'] ) && is_string( $radius['value'] ) && '' !== trim( $radius['value'] ) ) {
		$base_radius = trim( $radius['value'] );
	} else {
		$corner['tl'] = isset( $radius['topLeft'] ) ? trim( (string) $radius['topLeft'] ) : '';
		$corner['tr'] = isset( $radius['topRight'] ) ? trim( (string) $radius['topRight'] ) : '';
		$corner['br'] = isset( $radius['bottomRight'] ) ? trim( (string) $radius['bottomRight'] ) : '';
		$corner['bl'] = isset( $radius['bottomLeft'] ) ? trim( (string) $radius['bottomLeft'] ) : '';

		$base_radius = $corner['tl'] ?: $corner['tr'] ?: $corner['br'] ?: $corner['bl'] ?: '12px';
	}
}

$style = array();

if ( $heading_color ) {
	$style[] = '--fbk-fr-heading:' . $heading_color;
}
if ( $text_color ) {
	$style[] = '--fbk-fr-text:' . $text_color;
}
if ( $author_color ) {
	$style[] = '--fbk-fr-author:' . $author_color;
}
if ( $verified_color ) {
	$style[] = '--fbk-fr-verified:' . $verified_color;
}
if ( $stars_color ) {
	$style[] = '--fbk-fr-stars:' . $stars_color;
}
if ( $card_background ) {
	$style[] = '--fbk-fr-background:' . $card_background;
}

$style[] = '--fbk-fr-card-border-width:' . $border_width . 'px';
$style[] = '--fbk-fr-card-border-color:' . $border_color;
$style[] = '--fbk-fr-card-border-style:solid';

if ( $base_radius ) {
	$style[] = '--fbk-fr-card-radius:' . $base_radius;
}
// If we have per-corner values, also expose them.
if ( is_array( $radius ) && empty( $radius['value'] ) ) {
	if ( $corner['tl'] ) {
		$style[] = '--fbk-fr-card-radius-tl:' . $corner['tl'];
	}
	if ( $corner['tr'] ) {
		$style[] = '--fbk-fr-card-radius-tr:' . $corner['tr'];
	}
	if ( $corner['br'] ) {
		$style[] = '--fbk-fr-card-radius-br:' . $corner['br'];
	}
	if ( $corner['bl'] ) {
		$style[] = '--fbk-fr-card-radius-bl:' . $corner['bl'];
	}
}

$wrapper_attrs = get_block_wrapper_attributes(
	array(
		'class' => 'fbk-fr-block',
		'style' => implode( ';', $style ),
	)
);

?>
<div <?php echo $wrapper_attrs; ?>
	data-view-mode="<?php echo esc_attr( $view_mode ); ?>"
	data-card-shadow="<?php echo esc_attr( $card_shadow ); ?>"
	data-show-avatar="<?php echo $show_avatar ? '1' : '0'; ?>"
	data-show-name="<?php echo $show_name ? '1' : '0'; ?>"
	data-show-job-title="<?php echo $show_job ? '1' : '0'; ?>"
	data-show-company="<?php echo $show_company ? '1' : '0'; ?>"
	data-show-verified="<?php echo $show_verified ? '1' : '0'; ?>"
	data-show-rating="<?php echo $show_rating ? '1' : '0'; ?>"
	data-gap="<?php echo esc_attr( (string) $gap ); ?>"
	data-cols-desktop="<?php echo esc_attr( (string) $cols_desktop ); ?>"
	data-cols-tablet="<?php echo esc_attr( (string) $cols_tablet ); ?>"
	data-cols-mobile="<?php echo esc_attr( (string) $cols_mobile ); ?>"
>
	<div class="fbk-fr-frontend" aria-live="polite">
		<?php if ( empty( $reviews ) ) : ?>
			<div class="fbk-fr-frontend__empty">
				<?php echo esc_html__( 'No reviews selected yet.', 'freemius-reviews' ); ?>
			</div>
		<?php else : ?>
			<div class="fbk-fr-frontend__content" data-count="<?php echo esc_attr( (string) count( $reviews ) ); ?>">
				<div class="fbk-fr-preview" data-view-mode="<?php echo esc_attr( $view_mode ); ?>">
					<?php if ( 'slider' === $view_mode ) : ?>
						<div class="fbk-fr-slider" style="<?php echo esc_attr( '--fbk-fr-gap:' . (int) $gap . 'px' ); ?>">
							<div class="fbk-fr-slider__track">
								<?php foreach ( $reviews as $review ) : ?>
									<?php
									$name        = isset( $review['name'] ) ? (string) $review['name'] : '';
									$title       = isset( $review['title'] ) ? (string) $review['title'] : '';
									$text        = isset( $review['text'] ) ? (string) $review['text'] : '';
									$job_title   = isset( $review['job_title'] ) ? (string) $review['job_title'] : '';
									$company     = isset( $review['company'] ) ? (string) $review['company'] : '';
									$company_url = isset( $review['company_url'] ) ? (string) $review['company_url'] : '';
									$picture     = isset( $review['picture'] ) ? (string) $review['picture'] : '';
									$picture     = $picture ? $picture : 'https://secure.gravatar.com/avatar/?s=96&d=mm&r=g';

									$is_verified = ! empty( $review['is_verified'] );
									$rate        = $review['rate'] ?? 0;

									$review_id = isset( $review['id'] ) ? (string) $review['id'] : '';
									?>
									<div class="fbk-fr-slider__slide" data-review-id="<?php echo esc_attr( $review_id ); ?>">
										<div class="fbk-fr-card">
											<div class="fbk-fr-card-inner">
												<div class="fbk-fr-card__header">
													<?php if ( $show_avatar ) : ?>
														<div class="fbk-fr-card__avatar">
															<img
																src="<?php echo esc_url( $picture ); ?>"
																alt="<?php echo esc_attr( $name ? $name : __( 'Reviewer avatar', 'freemius-reviews' ) ); ?>"
																loading="lazy"
																decoding="async"
															/>
														</div>
													<?php endif; ?>

													<div class="fbk-fr-card__meta">
														<?php if ( $show_rating ) : ?>
															<div class="fbk-fr-card__rating">
																<?php echo $render_stars( $rate ); ?>
															</div>
														<?php endif; ?>

														<?php if ( '' !== trim( $title ) ) : ?>
															<div class="fbk-fr-card__title"><?php echo esc_html( $title ); ?></div>
														<?php endif; ?>

														<div class="fbk-fr-card__byline">
															<?php if ( $show_name && '' !== trim( $name ) ) : ?>
																<span class="fbk-fr-card__name"><?php echo esc_html( $name ); ?></span>
															<?php endif; ?>

															<?php if ( $show_job && '' !== trim( $job_title ) ) : ?>
																<span class="fbk-fr-card__job">
																	<?php echo ( $show_name && '' !== trim( $name ) ) ? esc_html( ' · ' ) : ''; ?>
																	<?php echo esc_html( $job_title ); ?>
																</span>
															<?php endif; ?>

															<?php if ( $show_company && '' !== trim( $company ) ) : ?>
																<span class="fbk-fr-card__company">
																	<?php
																	$needs_dot = ( $show_name && '' !== trim( $name ) ) || ( $show_job && '' !== trim( $job_title ) );
																	echo $needs_dot ? esc_html( ' · ' ) : '';
																	?>
																	<?php if ( '' !== trim( $company_url ) ) : ?>
																		<a href="<?php echo esc_url( $company_url ); ?>" target="_blank" rel="noreferrer noopener">
																			<?php echo esc_html( $company ); ?>
																		</a>
																	<?php else : ?>
																		<?php echo esc_html( $company ); ?>
																	<?php endif; ?>
																</span>
															<?php endif; ?>

															<?php if ( $show_verified && $is_verified ) : ?>
																<span class="fbk-fr-card__verified">
																	<?php echo $render_verified_icon(); ?>
																	<?php echo esc_html__( 'Verified Customer', 'freemius-reviews' ); ?>
																</span>
															<?php endif; ?>
														</div>
													</div>
												</div>
											</div>

											<?php if ( '' !== trim( $text ) ) : ?>
												<div class="fbk-fr-card__text"><?php echo esc_html( $text ); ?></div>
											<?php endif; ?>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php else : ?>
						<div
							class="fbk-fr-masonry"
							style="<?php echo esc_attr( '--fbk-fr-gap:' . (int) $gap . 'px;--fbk-fr-cols:' . (int) $cols_desktop . ';--fbk-fr-cols-tablet:' . (int) $cols_tablet . ';--fbk-fr-cols-mobile:' . (int) $cols_mobile . ';' ); ?>"
						>
							<?php foreach ( $reviews as $review ) : ?>
								<?php
								$name        = isset( $review['name'] ) ? (string) $review['name'] : '';
								$title       = isset( $review['title'] ) ? (string) $review['title'] : '';
								$text        = isset( $review['text'] ) ? (string) $review['text'] : '';
								$job_title   = isset( $review['job_title'] ) ? (string) $review['job_title'] : '';
								$company     = isset( $review['company'] ) ? (string) $review['company'] : '';
								$company_url = isset( $review['company_url'] ) ? (string) $review['company_url'] : '';
								$picture     = isset( $review['picture'] ) ? (string) $review['picture'] : '';
								$picture     = $picture ? $picture : 'https://secure.gravatar.com/avatar/?s=96&d=mm&r=g';

								$is_verified = ! empty( $review['is_verified'] );
								$rate        = $review['rate'] ?? 0;

								$review_id = isset( $review['id'] ) ? (string) $review['id'] : '';
								?>
								<div class="fbk-fr-card" data-review-id="<?php echo esc_attr( $review_id ); ?>">
									<div class="fbk-fr-card-inner">
										<div class="fbk-fr-card__header">
											<?php if ( $show_avatar ) : ?>
												<div class="fbk-fr-card__avatar">
													<img
														src="<?php echo esc_url( $picture ); ?>"
														alt="<?php echo esc_attr( $name ? $name : __( 'Reviewer avatar', 'freemius-reviews' ) ); ?>"
														loading="lazy"
														decoding="async"
													/>
												</div>
											<?php endif; ?>

											<div class="fbk-fr-card__meta">
												<?php if ( $show_rating ) : ?>
													<div class="fbk-fr-card__rating">
														<?php echo $render_stars( $rate ); ?>
													</div>
												<?php endif; ?>

												<?php if ( '' !== trim( $title ) ) : ?>
													<div class="fbk-fr-card__title"><?php echo esc_html( $title ); ?></div>
												<?php endif; ?>

												<div class="fbk-fr-card__byline">
													<?php if ( $show_name && '' !== trim( $name ) ) : ?>
														<span class="fbk-fr-card__name"><?php echo esc_html( $name ); ?></span>
													<?php endif; ?>

													<?php if ( $show_job && '' !== trim( $job_title ) ) : ?>
														<span class="fbk-fr-card__job">
															<?php echo ( $show_name && '' !== trim( $name ) ) ? esc_html( ' · ' ) : ''; ?>
															<?php echo esc_html( $job_title ); ?>
														</span>
													<?php endif; ?>

													<?php if ( $show_company && '' !== trim( $company ) ) : ?>
														<span class="fbk-fr-card__company">
															<?php
															$needs_dot = ( $show_name && '' !== trim( $name ) ) || ( $show_job && '' !== trim( $job_title ) );
															echo $needs_dot ? esc_html( ' · ' ) : '';
															?>
															<?php if ( '' !== trim( $company_url ) ) : ?>
																<a href="<?php echo esc_url( $company_url ); ?>" target="_blank" rel="noreferrer noopener">
																	<?php echo esc_html( $company ); ?>
																</a>
															<?php else : ?>
																<?php echo esc_html( $company ); ?>
															<?php endif; ?>
														</span>
													<?php endif; ?>

													<?php if ( $show_verified && $is_verified ) : ?>
														<span class="fbk-fr-card__verified">
															<?php echo $render_verified_icon(); ?>
															<?php echo esc_html__( 'Verified Customer', 'freemius-reviews' ); ?>
														</span>
													<?php endif; ?>
												</div>
											</div>
										</div>
									</div>

									<?php if ( '' !== trim( $text ) ) : ?>
										<div class="fbk-fr-card__text"><?php echo esc_html( $text ); ?></div>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>
