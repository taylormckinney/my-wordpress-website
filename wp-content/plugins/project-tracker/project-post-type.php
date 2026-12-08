<?php
/**
 * Plugin Name:       Projects Custom Post Type
 * Description:       Projects Custom Post Type for tracking and displaying projects.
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
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

add_action('init', 'register_project_post_type');
/**
 * Registers 'Project' custom post type.
 * @return void
 */
function register_project_post_type()
{
	register_post_type('project', array(
		'labels' => array(
			'name' => __('Projects', 'project-tracker'),
			'singular_name' => __('Project', 'project-tracker'),
			'add_new' => __('Add New Project', 'project-tracker'),
			'add_new_item' => __('Add New Project', 'project-tracker'),
			'edit_item' => __('Edit Project', 'project-tracker'),
			'new_item' => __('New Project', 'project-tracker'),
			'view_item' => __('View Project', 'project-tracker'),
			'search_items' => __('Search Projects', 'project-tracker'),
			'not_found' => __('No projects found', 'project-tracker'),
			'not_found_in_trash' => __('No projects found in Trash', 'project-tracker'),
		),
		'public' => true,
		'has_archive' => true,
		'show_in_rest' => true,
		'supports' => array('title', 'editor', 'thumbnail', 'custom-fields'),
		'rewrite' => array('slug' => 'projects'),
		'menu_icon' => 'dashicons-hammer',
		'template' => array(
			array(
				'core/heading',
				array(
					'level' => 2,
					'content' => __('Description', 'project-tracker'),
				)
			),
			array(
				'core/paragraph',
				array(
					'placeholder' => __('Describe the project...', 'project-tracker'),
				)
			),
			array(
				'core/heading',
				array(
					'level' => 2,
					'content' => __('Notes', 'project-tracker'),
				)
			),
			array(
				'core/paragraph',
				array(
					'placeholder' => __('Add notes...', 'project-tracker'),
				)
			),
			array(
				'core/heading',
				array(
					'level' => 2,
					'content' => __('To-Do', 'project-tracker'),
				)
			),
			array(
				'project-tracker/tasks-block',
				array(),
			),
			array(
				'core/heading',
				array(
					'level' => 2,
					'content' => __('Relevant Skills', 'project-tracker'),
				)
			),
			array(
				'skills-plugin/skills-block',
				array(
					'skillsList' => array('Relevant Skills here'),
				)
			),
			array(
				'core/paragraph',
				array(),
			),
		),
	));
}

add_action('init', 'register_projects_taxonomies');

/**
 * Registers 'Project' custom taxonomies.
 * @return void
 */
function register_projects_taxonomies()
{
	$categoryArgs = array(
		'labels' => array(
			'name' => __('Project Category', 'project-tracker'),
			'singular_name' => __('Project Category', 'project-tracker'),
			'plural_name' => __('Project Categories', 'project-tracker'),
		),
		'public' => true,
		'hierarchical' => true,
		'show_in_rest' => true,
		'show_ui' => true,

	);
	register_taxonomy('project_category', 'project', $categoryArgs);

	$statusArgs = array(
		'labels' => array(
			'name' => __('Project Status', 'project-tracker'),
			'singular_name' => __('Project Status', 'project-tracker'),
			'plural_name' => __('Project Statuses', 'project-tracker'),
		),
		'public' => true,
		'hierarchical' => false,
		'show_in_rest' => true,
		'show_ui' => true,
		'meta_box_cb' => false,
	);
	register_taxonomy('project_status', 'project', $statusArgs);
}

add_action('init', 'register_projects_meta');
function register_projects_meta()
{
	register_meta(
		'post',
		'skills',
		array(
			'type' => 'array',
			'single' => true,
			'show_in_rest' => array(
				'schema' => array(
					'type' => 'array',
					'items' => array(
						'type' => 'string',
					),
				),
			),
			'object_subtype' => 'project'
		)
	);

	register_meta(
		'post',
		'tasks',
		array(
        'type' => 'array',
        'single' => true,
        'show_in_rest' => array(
            'schema' => array(
                'type' => 'array',
                'items' => array(
                    'type' => 'object',
                    'properties' => array(
                        'title' => array( 'type' => 'string' ),
                        'details' => array( 'type' => 'string' ),
                        'completed' => array( 'type' => 'boolean' ),
                        'priority' => array( 
							'type' => 'string',
							'enum' => array( 'low', 'medium', 'high') 
						),
                    ),
                ),
            ),
        ),
        'object_subtype' => 'project',
    ));

	register_meta(
		'post',
		'completed_date',
		array(
			'type' => 'string',
			'default' => '',
			'single' => true,
			'show_in_rest' => true,
			'object_subtype' => 'project'
		)
	);

}

add_action('add_meta_boxes_project', 'add_project_status_meta_box');
function add_project_status_meta_box()
{
	add_meta_box(
		'project_statusdiv',
		__('Project Status', 'project-tracker'),
		'project_status_meta_box',
		'project',
		'side',
		'default'
	);
}

function project_tracker_get_project_status_options()
{
	return array(
		'Not Started',
		'In Progress',
		'Completed',
		'On Hold',
		'Cancelled',
	);
}
/**
 * 
 * Renders custom dropdown selector for project status w/pre-set values in Site Editor. 
 * @param mixed $post
 * @return void
 */
function project_status_meta_box($post)
{
	wp_nonce_field('save_project_status', 'project_status_nonce');

	$assigned_terms = wp_get_object_terms(
		$post->ID,
		'project_status',
		array('fields' => 'names')
	);
	$current_status = !is_wp_error($assigned_terms) && !empty($assigned_terms)
		? $assigned_terms[0]
		: 0;
	?>
	<label for="project_status_term">
		<?php esc_html_e('Status', 'project-tracker'); ?>
	</label>
	<select name="project_status_term" id="project_status_term" class="widefat">
		<option value=""><?php esc_html_e('Select a status', 'project-tracker'); ?></option>
		<?php foreach (project_tracker_get_project_status_options() as $status) : ?>
			<option
				value="<?php echo esc_attr($status); ?>"
				<?php selected($current_status, $status); ?>
			>
				<?php echo esc_html($status); ?>
			</option>
		<?php endforeach; ?>
	</select>
	<?php
}

add_action('save_post_project', 'save_project_status_meta_box');
/**
 * Checks nonce, user permissions, status validity, then saves the selected term to project_status taxonomy for post.
 * @param mixed $post_id
 * @return void
 */
function save_project_status_meta_box($post_id)
{
	if (
		!isset($_POST['project_status_nonce'])
		|| !wp_verify_nonce(
			sanitize_text_field(wp_unslash($_POST['project_status_nonce'])),
			'save_project_status'
		)
	) {
		return;
	}

	if (
		defined('DOING_AUTOSAVE') && DOING_AUTOSAVE
		|| wp_is_post_revision($post_id)
		|| !current_user_can('edit_post', $post_id)
		|| !isset($_POST['project_status_term'])
	) {
		return;
	}

	$status = sanitize_text_field(wp_unslash($_POST['project_status_term']));
	if ($status && !in_array($status, project_tracker_get_project_status_options(), true)) {
		return;
	}


	$result = wp_set_object_terms($post_id, $status ? $status : array(), 'project_status', false);
	if (is_wp_error($result)) {
		error_log('Could not save project status: ' . $result->get_error_message());
	}
}

add_action('enqueue_block_editor_assets', 'hide_project_status_editor_panel');
/**
 * Hides the default Project Status editor panel in the block editor for the 'project' post type.
 * @return void
 */
function hide_project_status_editor_panel()
{
	$screen = get_current_screen();
	if (!$screen || 'project' !== $screen->post_type) {
		return;
	}

	wp_add_inline_script(
		'wp-edit-post',
		"wp.domReady( function() {
			wp.data.dispatch( 'core/edit-post' ).removeEditorPanel( 'taxonomy-panel-project_status' );
		} );"
	);
}