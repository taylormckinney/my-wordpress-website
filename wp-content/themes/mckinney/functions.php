<?php
//ensure global styles are enqueued
add_action('wp_enqueue_scripts', function () {
	if (!wp_style_is('global-styles', 'registered')) {
		wp_register_style('global-styles', false, array('wp-block-library'));
	}
}, 0);

//enqueue theme's stylesheet
add_action('wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'mckinney-style',
		get_stylesheet_uri()
	);
});

//Modifies the page title for Archive pages related to project (CPT) taxonomies 
add_filter( 'get_the_archive_title', function ( $title ) {
    if ( is_tax( 'project_status' ) || is_tax('project_category') ) {
        return single_term_title( '', false ) . ' Projects';
    }

    return $title;
} );


//add human-readable title & description to custom template parts
//TODO: finish for all custom parts once finished building
add_filter( 'get_block_templates', function ( $templates, $query, $template_type ) {
    if ( 'wp_template' !== $template_type ) {
        return $templates;
    }

    $labels = array(
        'taxonomy-artist' => array(
            'title'       => __( 'Artist Archives', 'mckinney' ),
            'description' => __( 'Displays projects grouped by artist.', 'mckinney' ),
        ),
        'taxonomy-concert_month' => array(
            'title'       => __( 'Concert Month Archives', 'mckinney' ),
            'description' => __( 'Displays concerts grouped by month.', 'mckinney' ),
        ),
    );

    foreach ( $templates as $template ) {
        if ( isset( $labels[ $template->slug ] ) ) {
            $template->title       = $labels[ $template->slug ]['title'];
            $template->description = $labels[ $template->slug ]['description'];
        }
    }

    return $templates;
}, 10, 3 );
