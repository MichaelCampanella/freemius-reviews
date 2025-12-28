<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'FBK_FR_OPTION_SELECTED_REVIEWS' ) ) {
    define( 'FBK_FR_OPTION_SELECTED_REVIEWS', 'fbk_fr_selected_review_ids' );
}

/**
 * Register settings page under Settings → Freemius Reviews.
 */
function fbk_fr_register_settings_page() {
    add_options_page(
        'Freemius Reviews by FolioBlocks',
        'Freemius Reviews',
        'manage_options',
        'fbk-freemius-reviews',
        'fbk_fr_render_settings_page'
    );
}
add_action( 'admin_menu', 'fbk_fr_register_settings_page' );

/**
 * Register settings.
 */
function fbk_fr_register_settings() {
    register_setting( 'fbk_fr_settings', FBK_FR_OPTION_PRODUCT_ID );
    register_setting( 'fbk_fr_settings', FBK_FR_OPTION_API_TOKEN );

    register_setting(
        'fbk_fr_selection',
        FBK_FR_OPTION_SELECTED_REVIEWS,
        array(
            'type'              => 'array',
            'sanitize_callback' => 'fbk_fr_sanitize_selected_reviews',
            'default'           => array(),
        )
    );
}

/**
 * Enqueue admin CSS for the Freemius Reviews settings page.
 */
function fbk_fr_admin_enqueue_assets( $hook ) {
	// Our settings page hook is: settings_page_{menu_slug}
	// Menu slug is 'fbk-freemius-reviews' from add_options_page().
	if ( 'settings_page_fbk-freemius-reviews' !== $hook ) {
		return;
	}

	wp_enqueue_style(
		'fbk-fr-settings-page',
		FBK_FR_PLUGIN_URL . 'admin/settings-page.css',
		array(),
		'1.0.0'
	);
}
add_action( 'admin_enqueue_scripts', 'fbk_fr_admin_enqueue_assets' );


/**
 * Sanitize selected review IDs.
 *
 * @param mixed $value Raw submitted value.
 * @return array       Array of unique integer review IDs.
 */
function fbk_fr_sanitize_selected_reviews( $value ) {
    if ( ! is_array( $value ) ) {
        return array();
    }

    // Remove empty entries (e.g., from hidden field) and cast to int.
    $ids = array();
    foreach ( $value as $maybe_id ) {
        $maybe_id = (int) $maybe_id;
        if ( $maybe_id > 0 ) {
            $ids[] = $maybe_id;
        }
    }

    return array_values( array_unique( $ids ) );
}
add_action( 'admin_init', 'fbk_fr_register_settings' );
