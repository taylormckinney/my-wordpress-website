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

