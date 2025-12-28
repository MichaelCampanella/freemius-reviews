<?php
// This file is generated. Do not modify it manually.
return array(
	'freemius-reviews' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'freemius-reviews/freemius-reviews',
		'version' => '1.1.0',
		'title' => 'Freemius Review Block',
		'category' => 'widgets',
		'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 113" role="img" aria-hidden="true" focusable="false"><path fill="currentColor" d="M.0039 37.0445c0-.8913.46992-1.7167 1.23644-2.1716L57.844 1.27972C58.7957.714927 60 1.4008 60 2.50744V24.8709c0 .8913-.4696 1.7167-1.2361 2.1716L2.16018 60.6356C1.20851 61.2004.003896 60.5146.003896 59.4079z"/><path fill="currentColor" d="M0 69.8138c0-.8872.465527-1.7093 1.22632-2.1656l37.11318-22.2608c.9515-.5708 2.162.1147 2.162 1.2243v22.3575c0 .8872-.4656 1.7093-1.2264 2.1656L2.162 93.3956C1.21042 93.9664 0 93.2809 0 92.1713z"/><path fill="currentColor" d="M2.35478 102.309c-1.01504-.496-1.0781-1.919.88902-2.5038L21.8935 87.9298c.9515-.575 2.1661.1101 2.1661 1.2219v21.4893c0 1.056-1.1067 1.747-2.0551 1.283z"/></svg>',
		'description' => 'This block allows you to display Freemius product reviews on your website',
		'example' => array(
			
		),
		'supports' => array(
			'html' => false,
			'align' => array(
				'wide',
				'full'
			),
			'spacing' => array(
				'margin' => true,
				'padding' => true
			),
			'color' => array(
				'background' => false,
				'text' => false
			),
			'typography' => array(
				'fontSize' => false
			)
		),
		'attributes' => array(
			'isConfigured' => array(
				'type' => 'boolean',
				'default' => false
			),
			'selectedReviewIds' => array(
				'type' => 'array',
				'default' => array(
					
				)
			),
			'reviewsSnapshot' => array(
				'type' => 'array',
				'default' => array(
					
				)
			),
			'viewMode' => array(
				'type' => 'string',
				'default' => ''
			),
			'columnsDesktop' => array(
				'type' => 'number',
				'default' => 3
			),
			'columnsTablet' => array(
				'type' => 'number',
				'default' => 2
			),
			'columnsMobile' => array(
				'type' => 'number',
				'default' => 1
			),
			'gap' => array(
				'type' => 'number',
				'default' => 16
			),
			'showAvatar' => array(
				'type' => 'boolean',
				'default' => true
			),
			'showName' => array(
				'type' => 'boolean',
				'default' => true
			),
			'showJobTitle' => array(
				'type' => 'boolean',
				'default' => true
			),
			'showCompany' => array(
				'type' => 'boolean',
				'default' => true
			),
			'showVerified' => array(
				'type' => 'boolean',
				'default' => true
			),
			'showRating' => array(
				'type' => 'boolean',
				'default' => true
			),
			'textAlign' => array(
				'type' => 'string',
				'default' => 'left'
			),
			'shadow' => array(
				'type' => 'string',
				'default' => 'subtle'
			),
			'borderRadius' => array(
				'type' => 'object'
			),
			'cardBackground' => array(
				'type' => 'string',
				'default' => '#f9f9f9'
			),
			'cardBorderWidth' => array(
				'type' => 'number',
				'default' => 0
			),
			'cardBorderColor' => array(
				'type' => 'string',
				'default' => 'transparent'
			),
			'headingColor' => array(
				'type' => 'string',
				'default' => '#000'
			),
			'textColor' => array(
				'type' => 'string',
				'default' => '#111827'
			),
			'authorColor' => array(
				'type' => 'string',
				'default' => '#6B7280'
			),
			'starsColor' => array(
				'type' => 'string',
				'default' => '#F69D0A'
			),
			'verifiedColor' => array(
				'type' => 'string',
				'default' => '#047857'
			)
		),
		'textdomain' => 'freemius-reviews',
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css',
		'render' => 'file:./render.php',
		'viewScript' => 'file:./view.js'
	)
);
