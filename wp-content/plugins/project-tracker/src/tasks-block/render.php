<?php
/**
 * PHP file to use when rendering the block type on the server to show on the front end.
 *
 * The following variables are exposed to the file:
 *     $attributes (array): The block attributes.
 *     $content (string): The block default content.
 *     $block (WP_Block): The block instance.
 *
 * @see https://github.com/WordPress/gutenberg/blob/trunk/docs/reference-guides/block-api/block-metadata.md#render
 */

$tasks = ! empty( $attributes['isEditorPreview'] ) && isset( $attributes['previewTasks'] )
	? $attributes['previewTasks']
	: get_post_meta( get_the_ID(), 'tasks', true );

if ( ! is_array( $tasks ) ) {
	$tasks = array();
}
?>
<div <?php echo get_block_wrapper_attributes(); ?>>
	<?php foreach ( $tasks as $task ) : ?>
		<?php
		if ( ! is_array( $task ) ) {
			continue;
		}

		$task_id = wp_unique_id( 'project-task-' );
		$title   = isset( $task['title'] ) ? $task['title'] : '';
		$details = isset( $task['details'] ) ? $task['details'] : '';
		?>
		<div class="task-item">
			<input
				type="checkbox"
				id="<?php echo esc_attr( $task_id ); ?>"
				<?php checked( ! empty( $task['completed'] ) ); ?>
			/>
			<label for="<?php echo esc_attr( $task_id ); ?>" class="task-title"><?php echo esc_html( $title ); ?></label>
			<p class="task-details"><?php echo esc_html( $details ); ?></p>
		</div>
	<?php endforeach; ?>
</div>