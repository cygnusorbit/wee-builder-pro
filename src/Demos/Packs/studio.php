<?php
/**
 * Demo pack: "Studio", a small agency site (home, about, contact, header, footer).
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Demos\Pack as P;

defined( 'ABSPATH' ) || exit;

return array(
	'slug'        => 'studio',
	'title'       => __( 'Studio', 'wee-builder-pro' ),
	'description' => __( 'A clean agency site: hero, services, about page, contact form, header and footer.', 'wee-builder-pro' ),
	'needs'       => array(),
	'pages'       => array(
		array(
			'key'   => 'home',
			'title' => __( 'Home', 'wee-builder-pro' ),
			'front' => true,
			'tree'  => P::tree(
				array(
					P::row(
						array(
							array(
								P::el( 'heading', array( 'text' => __( 'We design websites people remember', 'wee-builder-pro' ), 'level' => 'h1' ), array( 'cssClass' => 'wee-fx-fade-up' ) ),
								P::el( 'text', array( 'html' => __( 'A small studio for brands that want a calm, fast and beautiful web presence.', 'wee-builder-pro' ) ) ),
								P::el( 'button', array( 'text' => __( 'Start a project', 'wee-builder-pro' ), 'url' => '/contact/' ) ),
							),
						)
					),
					P::row(
						array(
							array( P::el( 'icon-box', array( 'title' => __( 'Design', 'wee-builder-pro' ), 'description' => __( 'Interfaces with a clear point of view.', 'wee-builder-pro' ) ) ) ),
							array( P::el( 'icon-box', array( 'title' => __( 'Build', 'wee-builder-pro' ), 'description' => __( 'Fast, accessible, easy to edit.', 'wee-builder-pro' ) ) ) ),
							array( P::el( 'icon-box', array( 'title' => __( 'Grow', 'wee-builder-pro' ), 'description' => __( 'Search-friendly pages that convert.', 'wee-builder-pro' ) ) ) ),
						)
					),
					P::row( array( array( P::el( 'slider', array( 'slides' => array( array( 'title' => 'One', 'image' => array( 'id' => 0, 'url' => '', 'alt' => '' ), 'caption' => '<p>' . esc_html__( 'Work you can be proud of.', 'wee-builder-pro' ) . '</p>' ), array( 'title' => 'Two', 'image' => array( 'id' => 0, 'url' => '', 'alt' => '' ), 'caption' => '<p>' . esc_html__( 'Results you can measure.', 'wee-builder-pro' ) . '</p>' ) ) ) ) ) ) ),
				)
			),
		),
		array(
			'key'   => 'about',
			'title' => __( 'About', 'wee-builder-pro' ),
			'tree'  => P::tree(
				array(
					P::row(
						array(
							array(
								P::el( 'heading', array( 'text' => __( 'About the studio', 'wee-builder-pro' ), 'level' => 'h1' ) ),
								P::el( 'text', array( 'html' => __( 'We are a team of designers and developers who care about the details.', 'wee-builder-pro' ) ) ),
							),
						)
					),
				)
			),
		),
		array(
			'key'   => 'contact',
			'title' => __( 'Contact', 'wee-builder-pro' ),
			'tree'  => P::tree(
				array(
					P::row(
						array(
							array(
								P::el( 'heading', array( 'text' => __( 'Tell us about your project', 'wee-builder-pro' ), 'level' => 'h1' ) ),
								P::el( 'form', array() ),
							),
						)
					),
				)
			),
		),
	),
	'templates'   => array(
		array(
			'title' => __( 'Studio header', 'wee-builder-pro' ),
			'type'  => 'header',
			'tree'  => P::tree( array( P::row( array( array( P::el( 'site-logo', array() ) ), array( P::el( 'nav-menu', array() ) ), array( P::el( 'off-canvas', array( 'label' => __( 'Menu', 'wee-builder-pro' ) ) ) ) ) ) ) ),
		),
		array(
			'title' => __( 'Studio footer', 'wee-builder-pro' ),
			'type'  => 'footer',
			'tree'  => P::tree( array( P::row( array( array( P::el( 'text', array( 'html' => __( '&copy; Studio. All rights reserved.', 'wee-builder-pro' ) ) ) ), array( P::el( 'social-icons', array() ) ) ) ) ) ),
		),
	),
);
