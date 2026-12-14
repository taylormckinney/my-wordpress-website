<?php
// This file is generated. Do not modify it manually.
return array(
	'projects-block' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'project-tracker/projects-block',
		'version' => '0.1.0',
		'title' => 'Projects Block',
		'category' => 'widgets',
		'icon' => 'hammer',
		'description' => 'Projects Block for tracking and displaying projects.',
		'example' => array(
			
		),
		'attributes' => array(
			'displayMode' => array(
				'type' => 'string',
				'default' => 'list'
			),
			'projectId' => array(
				'type' => 'string',
				'default' => ''
			),
			'filterTaxonomy' => array(
				'type' => 'string',
				'default' => ''
			),
			'filterTermId' => array(
				'type' => 'string',
				'default' => ''
			),
			'cardBackgroundColor' => array(
				'type' => 'string',
				'default' => '#DECDF5'
			)
		),
		'usesContext' => array(
			'postId',
			'postType'
		),
		'supports' => array(
			'html' => false,
			'align' => true,
			'shadow' => true,
			'color' => array(
				'backgroundColor' => true,
				'gradients' => true,
				'heading' => true
			),
			'dimensions' => array(
				'aspectRatio' => true,
				'height' => true,
				'minHeight' => true,
				'minWidth' => true,
				'width' => true
			),
			'typography' => array(
				'fontSize' => true,
				'lineHeight' => true,
				'textAlign' => true,
				'textShadow' => true
			)
		),
		'textdomain' => 'project-tracker',
		'editorScript' => 'file:./index.js',
		'style' => 'file:./style-index.css',
		'render' => 'file:./render.php',
		'viewScript' => 'file:./view.js'
	),
	'tasks-block' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'project-tracker/tasks-block',
		'version' => '0.1.0',
		'title' => 'Tasks Block',
		'category' => 'widgets',
		'icon' => 'list-view',
		'description' => 'Block to track current to-do items for projects.',
		'example' => array(
			
		),
		'usesContext' => array(
			'postId'
		),
		'supports' => array(
			'html' => false,
			'color' => array(
				'backgroundColor' => true,
				'gradients' => true,
				'heading' => true
			),
			'align' => true
		),
		'textdomain' => 'project-tracker',
		'editorScript' => 'file:./index.js',
		'style' => 'file:./style-index.css',
		'viewScript' => 'file:./view.js',
		'render' => 'file:./render.php'
	)
);
