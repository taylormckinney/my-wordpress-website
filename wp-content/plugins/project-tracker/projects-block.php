<?php
/**
 * Plugin Name:       Projects Block
 * Description:       Projects Block for tracking and displaying projects.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Author:            The WordPress Contributors
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       project-tracker
 *
 * @package ProjectTracker
 */
require_once plugin_dir_path(__FILE__) . "/project-post-type.php";
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
/**
 * Registers the block(s) metadata from the `blocks-manifest.php` and registers the block type(s)
 * based on the registered block metadata. Behind the scenes, it registers also all assets so they can be enqueued
 * through the block editor in the corresponding context.
 *
 * @see https://make.wordpress.org/core/2025/03/13/more-efficient-block-type-registration-in-6-8/
 * @see https://make.wordpress.org/core/2024/10/17/new-block-type-registration-apis-to-improve-performance-in-wordpress-6-7/
 */
function create_block_projects_block_block_init() {
	wp_register_block_types_from_metadata_collection( __DIR__ . '/build', __DIR__ . '/build/blocks-manifest.php' );
}
add_action( 'init', 'create_block_projects_block_block_init' );
/**
 * Enqueues projects-block-editor.js script, which modifies the page editor for Projects.
 * @return void
 */
function enqueue_projects_block_assets() {
	//only enqueue the script on the project post type edit screen
	$screen = get_current_screen();
    if (!$screen || 'project' !== $screen->post_type) {
        return;
    }
    $script_path = plugin_dir_path(__FILE__) . 'projects-block-editor.js';
    wp_enqueue_script(
        'project-status-editor',
        plugin_dir_url(__FILE__) . 'projects-block-editor.js',
        array(
            'wp-api-fetch',
            'wp-components',
            'wp-data',
            'wp-edit-post',
            'wp-editor',
            'wp-element',
            'wp-plugins',
        ),
        file_exists($script_path) ? filemtime($script_path) : false,
        true
    );
}
add_action('enqueue_block_editor_assets', 'enqueue_projects_block_assets');
