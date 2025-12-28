<?php
/**
 * Freemius Reviews – API client helpers.
 *
 * Handles communication with the Freemius REST API and
 * provides helper functions for fetching reviews with
 * transient caching.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Fetch reviews from Freemius API with transient caching.
 *
 * @param int  $count         Number of reviews to fetch.
 * @param bool $featured_only Whether to fetch only featured reviews (currently unused).
 *
 * @return array|WP_Error     Array of review arrays on success, or WP_Error on failure.
 */
function fbk_fr_get_reviews( $count = 5, $featured_only = false ) {
	// Debug: entry point.
	error_log( '[Freemius Reviews] fbk_fr_get_reviews called. count=' . $count . ' featured_only=' . ( $featured_only ? '1' : '0' ) );

	$product_id = (int) get_option( FBK_FR_OPTION_PRODUCT_ID );
	$api_token  = trim( get_option( FBK_FR_OPTION_API_TOKEN ) );

	// Debug: configuration state (do not log full token).
	error_log( '[Freemius Reviews] product_id=' . $product_id . ' token_present=' . ( empty( $api_token ) ? 'no' : 'yes' ) );

	if ( ! $product_id || empty( $api_token ) ) {
		return new WP_Error( 'fbk_fr_missing_config', 'Freemius API not configured.' );
	}

	// Cache key based on product ID.
	$transient_key = sprintf( 'fbk_fr_reviews_%d', $product_id );

	$cached = get_transient( $transient_key );
	if ( false !== $cached ) {
		$cached_count = is_array( $cached ) ? count( $cached ) : 0;
		error_log( '[Freemius Reviews] cached reviews found in transient ' . $transient_key . ' (count=' . $cached_count . ')' );

		if ( $cached_count > 0 ) {
			if ( is_array( $cached ) ) {
				$sample_count = min( 3, $cached_count );
				for ( $i = 0; $i < $sample_count; $i++ ) {
					$sample = $cached[ $i ];
					if ( is_array( $sample ) ) {
						$keys = implode( ',', array_keys( $sample ) );
						error_log( '[Freemius Reviews] CACHED review[' . $i . '] keys: ' . $keys );
						if ( isset( $sample['id'] ) ) {
							error_log( '[Freemius Reviews] CACHED review[' . $i . '] id=' . $sample['id'] );
						}
						if ( isset( $sample['picture'] ) ) {
							error_log( '[Freemius Reviews] CACHED review[' . $i . '] picture=' . var_export( $sample['picture'], true ) );
						}
					}
				}
			}
			return $cached;
		}

		error_log( '[Freemius Reviews] cached value is empty, ignoring transient and calling API again.' );
	}

	// Build API URL.
	$args = array(
		'per_page' => max( 1, (int) $count ),
	);

	$url = add_query_arg(
		$args,
		sprintf( 'https://api.freemius.com/v1/products/%d/reviews.json', $product_id )
	);

	error_log( '[Freemius Reviews] Requesting URL: ' . $url );

	$response = wp_remote_get(
		$url,
		array(
			'headers' => array(
				'Authorization' => 'Bearer ' . $api_token,
			),
			'timeout' => 10,
		)
	);

	if ( is_wp_error( $response ) ) {
		error_log( '[Freemius Reviews] wp_remote_get error: ' . $response->get_error_message() );
		return $response;
	}

	error_log( '[Freemius Reviews] wp_remote_get completed.' );

	$code = wp_remote_retrieve_response_code( $response );
	$body = wp_remote_retrieve_body( $response );

	error_log( '[Freemius Reviews] HTTP status=' . $code . ' body_length=' . strlen( (string) $body ) );

	if ( 200 !== $code ) {
		return new WP_Error(
			'fbk_fr_http_error',
			'Freemius API error: ' . $code,
			$body
		);
	}

	$data = json_decode( $body, true );
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'fbk_fr_json_error', 'Failed to decode Freemius API response.' );
	}

	// Debug: decoded data structure.
	$error_keys = implode( ',', array_keys( $data ) );
	error_log( '[Freemius Reviews] decoded JSON is array with keys: ' . $error_keys );

	// Handle possible response shapes.
	if ( isset( $data['reviews'] ) ) {
		$reviews = is_array( $data['reviews'] ) ? array_values( $data['reviews'] ) : array( $data['reviews'] );
	} elseif ( isset( $data['data'] ) && is_array( $data['data'] ) ) {
		$reviews = $data['data'];
	} else {
		$reviews = $data;
	}

	if ( ! is_array( $reviews ) ) {
		$reviews = array();
	}

	if ( $count > 0 && count( $reviews ) > $count ) {
		$reviews = array_slice( $reviews, 0, $count );
	}

	error_log(
		'[Freemius Reviews] parsed reviews count=' .
		( is_array( $reviews ) ? count( $reviews ) : 0 ) .
		' storing in transient ' . $transient_key
	);

	if ( is_array( $reviews ) && ! empty( $reviews ) ) {
		$sample_count = min( 3, count( $reviews ) );
		for ( $i = 0; $i < $sample_count; $i++ ) {
			$sample = $reviews[ $i ];
			if ( is_array( $sample ) ) {
				$keys = implode( ',', array_keys( $sample ) );
				error_log( '[Freemius Reviews] review[' . $i . '] keys: ' . $keys );
				if ( isset( $sample['id'] ) ) {
					error_log( '[Freemius Reviews] review[' . $i . '] id=' . $sample['id'] );
				}
				if ( isset( $sample['picture'] ) ) {
					error_log( '[Freemius Reviews] review[' . $i . '] picture=' . var_export( $sample['picture'], true ) );
				}
			}
		}
	}

	set_transient( $transient_key, $reviews, HOUR_IN_SECONDS );

	return $reviews;
}

/**
 * Get selected Freemius reviews with full data.
 *
 * @return array
 */
function fbk_fr_get_selected_reviews() {
	$all_reviews  = fbk_fr_get_reviews(); // already cached
	$selected_ids = get_option( FBK_FR_OPTION_SELECTED_REVIEWS, array() );

	if ( empty( $selected_ids ) || empty( $all_reviews ) ) {
		return array();
	}

	return array_values(
		array_filter(
			$all_reviews,
			function ( $review ) use ( $selected_ids ) {
				return in_array( (int) $review['id'], $selected_ids, true );
			}
		)
	);
}