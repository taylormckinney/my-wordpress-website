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

	if ($display_mode === 'list') {
		$status_filter_terms = get_terms(
			array(
				'taxonomy' => 'project_status',
				'hide_empty' => true,
			)
		);
		$category_filter_terms = get_terms(
			array(
				'taxonomy' => 'project_category',
				'hide_empty' => true,
			)
		);

		if (is_wp_error($status_filter_terms)) {
			error_log('Project Tracker: Could not load project status filters: ' . $status_filter_terms->get_error_message());
			$status_filter_terms = array();
		}

		if (is_wp_error($category_filter_terms)) {
			error_log('Project Tracker: Could not load project category filters: ' . $category_filter_terms->get_error_message());
			$category_filter_terms = array();
		}
		?>
		<div class="projects-filters" role="group" aria-label="Filter projects">
			<div class="projects-filter-group" data-filter-group="status">
				<span class="projects-filter-label">Filter by status</span>
				<div class="projects-filter-options">
					<button type="button" data-filter-value="" aria-pressed="true">All statuses</button>
					<?php foreach ($status_filter_terms as $term): ?>
						<button type="button" data-filter-value="<?php echo esc_attr($term->slug); ?>"
							aria-pressed="false"><?php echo esc_html($term->name); ?></button>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="projects-filter-group" data-filter-group="category">
				<span class="projects-filter-label">Filter by category</span>
				<div class="projects-filter-options">
					<button type="button" data-filter-value="" aria-pressed="true">All categories</button>
					<?php foreach ($category_filter_terms as $term): ?>
						<button type="button" data-filter-value="<?php echo esc_attr($term->slug); ?>"
							aria-pressed="false"><?php echo esc_html($term->name); ?></button>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}

	$query = new WP_Query($queryParams);
	if ($query->have_posts()) {
		while ($query->have_posts()) {
			$query->the_post();
			//Retrieving and/or calculating values from metadata & taxonomies:
			$tasks_list = get_post_meta(get_the_ID(), 'tasks', true);
			$skills_list = get_post_meta(get_the_ID(), 'skills', true);
			$status_terms = wp_get_post_terms(get_the_ID(), 'project_status');
			$category_terms = wp_get_post_terms(get_the_ID(), 'project_category');
			$project_status_slugs = is_array($status_terms)
				? array_map(
					static function ($term) {
						return $term instanceof WP_Term ? $term->slug : '';
					},
					$status_terms
				)
				: array();
			$project_category_slugs = is_array($category_terms)
				? array_map(
					static function ($term) {
						return $term instanceof WP_Term ? $term->slug : '';
					},
					$category_terms
				)
				: array();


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
					<div class="project-card"
						<?php if ($display_mode === 'list'): ?>
							data-project-statuses="<?php echo esc_attr(implode(' ', array_filter($project_status_slugs))); ?>"
							data-project-categories="<?php echo esc_attr(implode(' ', array_filter($project_category_slugs))); ?>"
						<?php endif; ?>
						<?php if ($card_background_color): ?>
							style="background-color: <?php echo esc_attr($card_background_color); ?>" <?php endif; ?>>
						<h2 class="project-title"><a href="<?php the_permalink(); ?>"><?php echo the_title(); ?></a></h2>
						<div class="project-info">
							<div class="project-categories">
								<?php foreach (is_array($category_terms) ? $category_terms : array() as $cat_term):
								//double check category terms were successfully returned 
									$category_link = get_term_link($cat_term);
									if (is_wp_error($category_link)) {
										error_log(
											sprintf(
												'Project Tracker: Could not generate a link for project category term %d: %s',
												$cat_term->term_id,
												$category_link->get_error_message()
											)
										);
										continue;
									}
									?>
									<a class="project-category" href="<?php echo esc_url($category_link); ?>"
										title="<?php echo esc_attr(sprintf('See all %s projects', $cat_term->name)); ?>">
										<?php echo esc_html($cat_term->name); ?>
									</a>
								<?php endforeach; ?>
							</div>
							<?php
							//double check terms returned successfully/response is not WP_Error
							$status_term = is_array($status_terms) && !empty($status_terms) && $status_terms[0] instanceof WP_Term
								? $status_terms[0]
								: null;
							$status_link = $status_term ? get_term_link($status_term) : null;
							if (is_wp_error($status_link)) {
								error_log(
									sprintf(
										'Project Tracker: Could not generate a link for project status term %d: %s',
										$status_term->term_id,
										$status_link->get_error_message()
									)
								);
								$status_link = null;
							}
							if ($status_term): ?>
								<?php if ($status_link): ?>
									<a class="project-status project-status__<?php echo esc_attr($status_term->slug); ?>"
										href="<?php echo esc_url($status_link); ?>"
										title="<?php echo esc_attr(sprintf('See all %s projects', $status_term->name)); ?>">
										<?php echo esc_html($status_term->name); ?>
									</a>
								<?php else: ?>
									<span class="project-status project-status__<?php echo esc_attr($status_term->slug); ?>">
										<?php echo esc_html($status_term->name); ?>
									</span>
								<?php endif; ?>
							<?php else: ?>
								<span class="project-status">Unknown status</span>
							<?php endif; ?>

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