<?php
/**
 * Renders the project task list.
 *
 * @var WP_Block $block      Block instance.
 */
$post_id = isset( $block->context['postId'] )
	? absint( $block->context['postId'] )
	: absint( get_the_ID() );
$tasks = get_post_meta( $post_id, 'tasks', true );
// ensure that $tasks is an array, even if the post meta is empty or not an array
if ( ! is_array( $tasks ) ) {
	$tasks = array();
}
// filter out any non-array tasks (in case of corrupted data) & normalize array index
$tasks = array_values(
	array_filter(
		$tasks,
		static function ( $task ) {
			return is_array( $task );
		}
	)
);

$can_edit_tasks = $post_id && current_user_can( 'edit_post', $post_id );
$wrapper_attributes = array(
	'data-tasks' => wp_json_encode( $tasks ),
);
// add REST API data attributes if user can edit tasks (to make API call)
if ( $can_edit_tasks ) {
	$wrapper_attributes['data-rest-url']   = rest_url( 'wp/v2/project/' . $post_id );
	$wrapper_attributes['data-rest-nonce'] = wp_create_nonce( 'wp_rest' );
}
?>
<div <?php echo get_block_wrapper_attributes( $wrapper_attributes ); ?>>
	<?php if ( $can_edit_tasks ) : //only render edit actions for users who can edit tasks ?>
		<div class="task-list-actions">
			<button type="button" class="task-action" data-action="edit">
				<?php esc_html_e( 'Edit to-do list', 'project-tracker' ); ?>
			</button>
			<button type="button" class="task-action" data-action="add" hidden>
				<?php esc_html_e( 'Add task', 'project-tracker' ); ?>
			</button>
			<button type="button" class="task-action" data-action="save" hidden>
				<?php esc_html_e( 'Save', 'project-tracker' ); ?>
			</button>
			<button type="button" class="task-action" data-action="cancel" hidden>
				<?php esc_html_e( 'Cancel', 'project-tracker' ); ?>
			</button>
		</div>
	<?php endif; ?>
	<p class="task-status" role="status" aria-live="polite" hidden><</p>
	<div class="task-items">
		<?php foreach ( $tasks as $index => $task ) :
			$task_id = wp_unique_id( 'project-task-' ); //used to connect checkbox and details for a task; only unique to this render
			$title   = isset( $task['title'] ) && is_string( $task['title'] ) ? $task['title'] : '';
			$details = isset( $task['details'] ) && is_string( $task['details'] ) ? $task['details'] : '';
			$priority = isset( $task['priority'] ) && is_string( $task['priority'] ) && in_array( $task['priority'], array( 'low', 'medium', 'high' ) ) ? $task['priority'] : '';
			?>
			<div class="task-item" data-task-index="<?php echo esc_attr( $index ); ?>">
				<div class="task-heading">
					<input
						class="task-completed"
						type="checkbox"
						id="<?php echo esc_attr( $task_id ); ?>"
						<?php checked( ! empty( $task['completed'] ) ); ?>
						<?php disabled( ! $can_edit_tasks ); //checkbox disabled if user cannot edit tasks ?>
					/>
					<button
						type="button"
						class="task-toggle"
						aria-expanded="false"
						aria-controls="<?php echo esc_attr( $task_id ); ?>-details"
					>
						<span class="task-title<?php echo ! empty( $task['completed'] ) ? ' task-marked-complete' : ''; ?>">
							<?php echo esc_html( $title ); ?>
						</span>
					</button>
					<p class="task-priority<?php echo empty( $task['completed'] ) && $priority ? ' task-priority__' . esc_attr( $priority ) : ''; ?>">
						<?php echo esc_html( $priority ); ?>
					</p>
				</div>
				<p class="task-details" id="<?php echo esc_attr( $task_id ); ?>-details" hidden><?php echo esc_html( $details ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>
</div>
