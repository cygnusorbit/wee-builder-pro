<?php
/**
 * WordPress Widget: any registered WP_Widget class (core or plugin), like Elementor's WordPress group.
 * The panel shows the widget's own form (see assets/wp-widget-field.js); the widget class sanitizes
 * the settings (WP_Widget::update) and draws the output (WP_Widget::widget). wee-patch-879, 880.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class WpWidget extends WpElement {

	/**
	 * Widget classes that make no sense here.
	 *
	 * @var string[]
	 */
	private const SKIP = array( 'WP_Widget_Block' );

	public function type(): string {
		return 'wp-widget';
	}

	public function label(): string {
		return __( 'WordPress Widget', 'wee-builder-pro' );
	}

	/**
	 * Registered widget classes, class => name ('' => the empty choice).
	 *
	 * @return array<string,string>
	 */
	public static function classes(): array {
		$out = array();

		foreach ( isset( $GLOBALS['wp_widget_factory']->widgets ) && is_array( $GLOBALS['wp_widget_factory']->widgets ) ? $GLOBALS['wp_widget_factory']->widgets : array() as $class => $widget ) {
			if ( $widget instanceof \WP_Widget && ! in_array( (string) $class, self::SKIP, true ) ) {
				$out[ (string) $class ] = wp_strip_all_tags( (string) $widget->name );
			}
		}

		asort( $out );

		return array( '' => __( '— Choose a widget —', 'wee-builder-pro' ) ) + $out;
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'config',
				'label'   => __( 'Widget', 'wee-builder-pro' ),
				'type'    => 'widget',
				'widget'  => 'wee-pro-wp-widget',
				'default' => '',
			),
		);
	}

	public function placeholder( array $node ): string {
		return __( 'WordPress Widget: choose a widget in the settings.', 'wee-builder-pro' );
	}

	public function render( array $node, string $children_html ): string {
		$config = json_decode( $this->string( $node, 'config' ), true );
		$class  = is_array( $config ) && isset( $config['class'] ) && is_string( $config['class'] ) ? $config['class'] : '';

		if ( '' === $class || ! isset( self::classes()[ $class ] ) ) {
			return '';
		}

		$raw   = is_array( $config['instance'] ?? null ) ? $config['instance'] : array();
		$clean = $GLOBALS['wp_widget_factory']->widgets[ $class ]->update( $raw, array() );
		$clean = is_array( $clean ) ? $clean : $raw;

		ob_start();
		the_widget(
			$class,
			$clean,
			array(
				'before_widget' => '<div class="wee-wp wee-wp--widget %s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h3 class="wee-wp__title">',
				'after_title'   => '</h3>',
			)
		);
		$html = (string) ob_get_clean();

		return '' === trim( $html ) ? '' : $html;
	}
}
