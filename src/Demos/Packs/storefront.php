<?php
/**
 * Demo pack: "Storefront", a shop landing page (works without WooCommerce too).
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Demos\Pack as P;

defined( 'ABSPATH' ) || exit;

return array(
	'slug'        => 'storefront',
	'title'       => __( 'Storefront', 'wee-builder-pro' ),
	'description' => __( 'A shop landing page with a hero, product grid and offer popup. Product blocks appear when WooCommerce is active.', 'wee-builder-pro' ),
	'needs'       => array(),
	'pages'       => array(
		array(
			'key'   => 'home',
			'title' => __( 'Shop home', 'wee-builder-pro' ),
			'front' => true,
			'tree'  => P::tree(
				array(
					P::row(
						array(
							array(
								P::el( 'heading', array( 'text' => __( 'New season, new favourites', 'wee-builder-pro' ), 'level' => 'h1' ), array( 'cssClass' => 'wee-fx-fade-in' ) ),
								P::el( 'text', array( 'html' => __( 'Hand-picked products with free delivery over a minimum order.', 'wee-builder-pro' ) ) ),
								P::el( 'button', array( 'text' => __( 'Shop now', 'wee-builder-pro' ), 'url' => '/shop/' ) ),
							),
						)
					),
					P::row( array( array( P::el( 'posts-grid', array() ) ) ) ),
					P::row( array( array( P::el( 'popup', array( 'title' => __( 'Welcome offer', 'wee-builder-pro' ), 'body' => '<p>' . esc_html__( 'Get 10% off your first order.', 'wee-builder-pro' ) . '</p>', 'trigger' => 'delay', 'delay' => 8, 'again' => 'day' ) ) ) ) ),
				)
			),
		),
	),
	'templates'   => array(
		array(
			'title' => __( 'Storefront header', 'wee-builder-pro' ),
			'type'  => 'header',
			'tree'  => P::tree( array( P::row( array( array( P::el( 'site-logo', array() ) ), array( P::el( 'search', array() ) ), array( P::el( 'nav-menu', array() ) ) ) ) ) ),
		),
	),
);
