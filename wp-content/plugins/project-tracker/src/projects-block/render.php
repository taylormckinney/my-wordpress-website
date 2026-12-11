<?php
/**
 * Renders a dynamic card block for the Projects Custom Post Type.
 *
 * The following variables are exposed to the file:
 *     $attributes (array): The block attributes.
 *     $content (string): The block default content.
 *     $block (WP_Block): The block instance.
 *
 */

$display_mode = sanitize_key($attributes['displayMode'] ?? 'list');
$queryParams = array(
	'post_type' => 'project',
);

$filter_taxonomy = sanitize_key($attributes['filterTaxonomy'] ?? '');
$filter_term_id = absint($attributes['filterTermId'] ?? 0);
$card_background_color = sanitize_hex_color($attributes['cardBackgroundColor'] ?? '');

?>
<div <?php echo get_block_wrapper_attributes(); ?>>

	<?php
	//conditionally add query params, otherwise defaults to listing all 'projects'
	if ($display_mode === 'single') {
		$project_id = absint($attributes['projectId'] ?? 0); //normalizes to integer, if attribute is empty, defaults to 0
		//default to project ID from block attributes (user selection in editor), but if empty, use the post ID (displaying on single 'project')
		if (!$project_id) {
			$project_id = absint($block->context['postId'] ?? 0);
			//if still empty, default to 0
		}
		$queryParams['p'] = $project_id;
	} else if ($display_mode === 'archive') {
		// Prefer the current taxonomy term when this block is used on a project taxonomy archive.
		if (is_tax()) {
			$current_term = get_queried_object();
			if ($current_term instanceof WP_Term && is_object_in_taxonomy('project', $current_term->taxonomy)) {
				$queryParams['tax_query'] = array(
					array(
						'taxonomy' => $current_term->taxonomy,
						'field' => 'term_id',
						'terms' => $current_term->term_id,
					),
				);
			}
		}

		// Otherwise apply the taxonomy selection configured in the Site Editor.
		if (
			empty($queryParams['tax_query'])
			&& $filter_term_id
			&& is_object_in_taxonomy('project', $filter_taxonomy)
		) {
			$queryParams['tax_query'] = array(
				array(
					'taxonomy' => $filter_taxonomy,
					'field' => 'term_id',
					'terms' => $filter_term_id,
				),
			);
		}
	}

	$query = new WP_Query($queryParams);
	if ($query->have_posts()) {
		while ($query->have_posts()) {
			$query->the_post();
			// Render the project card template part for each project
			$tasks_list = get_post_meta(get_the_ID(), 'tasks', true);
			$skills_list = get_post_meta(get_the_ID(), 'skills', true);
			$status_terms = wp_get_post_terms(get_the_ID(), 'project_status');
			$category_terms = wp_get_post_terms(get_the_ID(), 'project_category');

			//for task progress, count the number of completed tasks. if no tasks, default to 0
			$completedCount = !empty($tasks_list) ? count(
				array_filter(
					$tasks_list,
					static function ($task) {
						return isset($task['completed']) && $task['completed'] === true;
					}
				)
			) : 0;

			$post_content = get_the_content();
			$blocks = parse_blocks($post_content);
			$description = '';

			//extract description from content blocks, if a block with class 'project-description' exists
			foreach ($blocks as $block) {
				$classes = $block['attrs']['className'] ?? '';
				if (
					'core/group' === $block['blockName']
					&& false !== strpos($classes, 'project-description-group')
				) {
					foreach ($block['innerBlocks'] as $innerBlock) {
						if ('core/paragraph' === $innerBlock['blockName']) {
							$description = $innerBlock['innerHTML'];
							break 2; //exit both loops once description is found
						}
					}
				}
			}


			?>
			<div class="project-card" <?php if ($card_background_color): ?>
					style="background-color: <?php echo esc_attr($card_background_color); ?>" <?php endif; ?>>
				<h2 class="project-title"><a href="<?php the_permalink(); ?>"><?php echo the_title(); ?></a></h2>
				<div class="project-info">
					<div class="project-categories">
						<?php foreach ($category_terms as $cat_term): ?>
							<span class="project-category"><?php echo esc_html($cat_term->name); ?></span>
						<?php endforeach; ?>
					</div>
					<span class="project-status <?php echo !empty($status_terms) ? 'project-status__' . esc_attr($status_terms[0]->slug) : ''; ?>">
						<?php echo !empty($status_terms) ? $status_terms[0]->name : 'Unknown status'; ?>
					</span>
					
					<div class="progress-container">
						<div class="progress-bar" role="progressbar"
							style="width: <?php echo $tasks_list ? ($completedCount / count($tasks_list)) * 100 : 0; ?>%;">
							<?php echo !empty($tasks_list) ? '<b>' . $completedCount . ' / ' . count($tasks_list) . '</b> tasks completed' : 'No tasks found.'; ?>
						</div>
					</div>

				</div>
				<?php if (!empty($description)): ?>
					<div class="project-description">
						<?php echo $description; ?>
					</div>
				<?php endif; ?>
			</div>
			<?php
		}
	} else {
		echo '<p>' . esc_html__('No projects found.', 'project-tracker') . '</p>';
	}
	wp_reset_postdata();
	?>

</div>