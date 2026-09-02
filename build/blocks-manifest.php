<?php
// This file is generated. Do not modify it manually.
return array(
	'dhali-breadcrumbs' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'create-block/dhali-breadcrumbs',
		'version' => '0.1.0',
		'title' => 'Dhali Breadcrumbs',
		'category' => 'widgets',
		'icon' => 'ellipsis',
		'description' => 'Example block scaffolded with Create Block tool.',
		'example' => array(
			
		),
		'attributes' => array(
			'crumbsSeparator' => array(
				'type' => 'string',
				'default' => '>'
			),
			'separatorSpacing' => array(
				'type' => 'number',
				'default' => 6
			)
		),
		'supports' => array(
			'html' => false,
			'color' => array(
				'text' => true,
				'background' => true,
				'link' => true
			),
			'spacing' => array(
				'padding' => true,
				'margin' => true
			),
			'align' => array(
				'left',
				'center',
				'right',
				'wide',
				'full'
			),
			'typography' => array(
				'fontSize' => true,
				'fontFamily' => true,
				'fontWeight' => true,
				'fontStyle' => true,
				'lineHeight' => true,
				'textTransform' => true,
				'letterSpacing' => true,
				'textDecoration' => true
			)
		),
		'textdomain' => 'dhali-breadcrumbs',
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css',
		'render' => 'file:./render.php',
		'viewScript' => 'file:./view.js'
	)
);
