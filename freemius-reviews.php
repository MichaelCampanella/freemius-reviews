<?php
/**
 * Plugin Name:       Freemius Reviews
 * Description:       Display Freemius reviews in your WordPress site using a block.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Author:            FolioBlocks
 * Author URI:        https://folioblocks.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       freemius-reviews
 *
 * @package CreateBlock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! defined( 'FBK_FR_PLUGIN_URL' ) ) {
	define( 'FBK_FR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

function fbk_freemius_reviews_block_init() {

	if ( function_exists( 'wp_register_block_types_from_metadata_collection' ) ) {
		wp_register_block_types_from_metadata_collection( __DIR__ . '/build', __DIR__ . '/build/blocks-manifest.php' );
		return;
	}

	if ( function_exists( 'wp_register_block_metadata_collection' ) ) {
		wp_register_block_metadata_collection( __DIR__ . '/build', __DIR__ . '/build/blocks-manifest.php' );
	}

	$manifest_data = require __DIR__ . '/build/blocks-manifest.php';
	foreach ( array_keys( $manifest_data ) as $block_type ) {
		register_block_type( __DIR__ . "/build/{$block_type}" );
	}
}
add_action( 'init', 'fbk_freemius_reviews_block_init' );


/**
 * Option keys.
 */
const FBK_FR_OPTION_PRODUCT_ID = 'fbk_fr_product_id';
const FBK_FR_OPTION_API_TOKEN  = 'fbk_fr_api_token';

/**
 * Admin settings (menu + settings registration).
 */
require_once __DIR__ . '/admin/settings.php';
require_once __DIR__ . '/admin/settings-page.php';
require_once __DIR__ . '/includes/api.php';

// Register REST route for selected reviews
add_action( 'rest_api_init', function () {
	register_rest_route(
		'fbk-fr/v1',
		'/selected-reviews',
		array(
			'methods'  => 'GET',
			'callback' => 'fbk_fr_rest_get_selected_reviews',
			'permission_callback' => '__return_true',
		)
	);
} );

/**
 * REST callback to get selected reviews.
 *
 * @return WP_REST_Response
 */
function fbk_fr_rest_get_selected_reviews() {
	$reviews = fbk_fr_get_selected_reviews();

	// Public endpoint: only expose the fields needed for rendering.
	$allowed_keys = array(
		'id',
		'rate',
		'title',
		'text',
		'name',
		'picture',
		'job_title',
		'company',
		'company_url',
		'is_verified',
	);

	$clean = array();

	if ( is_array( $reviews ) ) {
		foreach ( $reviews as $review ) {
			if ( ! is_array( $review ) ) {
				continue;
			}

			$item = array();
			foreach ( $allowed_keys as $k ) {
				if ( array_key_exists( $k, $review ) ) {
					$item[ $k ] = $review[ $k ];
				}
			}

			$item['id']          = isset( $item['id'] ) ? (int) $item['id'] : 0;
			$item['rate']        = isset( $item['rate'] ) ? (int) $item['rate'] : 0;
			$item['is_verified'] = ! empty( $item['is_verified'] );

			foreach ( array( 'title', 'text', 'name', 'job_title', 'company' ) as $text_key ) {
				if ( isset( $item[ $text_key ] ) ) {
					$item[ $text_key ] = wp_kses_post( (string) $item[ $text_key ] );
				}
			}

			if ( isset( $item['company_url'] ) ) {
				$item['company_url'] = esc_url_raw( (string) $item['company_url'] );
			}

			if ( isset( $item['picture'] ) ) {
				$item['picture'] = esc_url_raw( (string) $item['picture'] );
			}

			$clean[] = $item;
		}
	}

	return rest_ensure_response( array_values( $clean ) );
}