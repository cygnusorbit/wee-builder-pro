<?php
/**
 * Off Canvas settings: tabs, fields, choices and help text as on the reference,
 * with reading and cleaning of the saved values.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\OffCanvas;

use WeeBuilderPro\Conditions\Rules;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const META = '_wee_off_canvas';

	/** @return array<string,string> */
	private static function yn(): array {
		return array( 'yes' => __( 'Yes', 'wee-builder-pro' ), 'no' => __( 'No', 'wee-builder-pro' ) );
	}

	/** One field: type, label, help, choices, default, "show when" rules. */
	private static function f( string $type, string $label, string $desc = '', array $options = array(), string $default = '', array $show = array() ): array {
		return compact( 'type', 'label', 'desc', 'options', 'default', 'show' );
	}

	/** @return array<string,array{label:string,fields:array<string,array>}> */
	public static function tabs(): array {
		static $tabs = null;
		if ( null !== $tabs ) {
			return $tabs;
		}
		$t      = 'wee-builder-pro';
		$yn     = self::yn();
		$popup  = array( 'type' => array( 'popup' ) );
		$bar    = array( 'type' => array( 'sliding-bar' ) );
		$start  = array( 'flex-start' => __( 'Start', $t ), 'center' => __( 'Center', $t ), 'flex-end' => __( 'End', $t ) );
		$top    = array( 'flex-start' => __( 'Top', $t ), 'center' => __( 'Center', $t ), 'flex-end' => __( 'Bottom', $t ) );
		$spread = array( 'flex-start' => __( 'Start', $t ), 'center' => __( 'Center', $t ), 'flex-end' => __( 'End', $t ), 'space-between' => __( 'Space Between', $t ), 'space-around' => __( 'Space Around', $t ), 'space-evenly' => __( 'Space Evenly', $t ) );
		$pos    = array();
		foreach ( array( 'left top' => __( 'Left Top', $t ), 'left center' => __( 'Left Center', $t ), 'left bottom' => __( 'Left Bottom', $t ), 'right top' => __( 'Right Top', $t ), 'right center' => __( 'Right Center', $t ), 'right bottom' => __( 'Right Bottom', $t ), 'center top' => __( 'Center Top', $t ), 'center center' => __( 'Center Center', $t ), 'center bottom' => __( 'Center Bottom', $t ) ) as $k => $v ) {
			$pos[ $k ] = $v;
		}
		$repeat = array( 'no-repeat' => __( 'No Repeat', $t ), 'repeat' => __( 'Repeat Vertically and Horizontally', $t ), 'repeat-x' => __( 'Repeat Horizontally', $t ), 'repeat-y' => __( 'Repeat Vertically', $t ) );
		$size   = array( 'auto' => __( 'Auto', $t ), 'cover' => __( 'Cover', $t ), 'contain' => __( 'Contain', $t ), 'custom' => __( 'Custom', $t ) );
		$blend  = array( 'none' => __( 'Disabled', $t ), 'multiply' => __( 'Multiply', $t ), 'screen' => __( 'Screen', $t ), 'overlay' => __( 'Overlay', $t ), 'darken' => __( 'Darken', $t ), 'lighten' => __( 'Lighten', $t ), 'color-dodge' => __( 'Color Dodge', $t ), 'color-burn' => __( 'Color Burn', $t ), 'hard-light' => __( 'Hard Light', $t ), 'soft-light' => __( 'Soft Light', $t ), 'difference' => __( 'Difference', $t ), 'exclusion' => __( 'Exclusion', $t ), 'hue' => __( 'Hue', $t ), 'saturation' => __( 'Saturation', $t ), 'color' => __( 'Color', $t ), 'luminosity' => __( 'Luminosity', $t ) );
		$dir    = array( 'down' => __( 'Top', $t ), 'right' => __( 'Right', $t ), 'up' => __( 'Bottom', $t ), 'left' => __( 'Left', $t ), 'static' => __( 'Static', $t ) );
		$ease   = array( 'ease' => __( 'Ease', $t ), 'linear' => __( 'Linear', $t ), 'ease-in' => __( 'Ease-in', $t ), 'ease-out' => __( 'Ease-out', $t ), 'ease-in-out' => __( 'Ease-in-out', $t ) );
		$enter  = array( '' => __( 'None', $t ), 'bounce' => __( 'Bounce', $t ), 'fade' => __( 'Fade', $t ), 'flash' => __( 'Flash', $t ), 'rubberBand' => __( 'Rubberband', $t ), 'shake' => __( 'Shake', $t ), 'slide' => __( 'Slide', $t ), 'slideShort' => __( 'Slide Short', $t ), 'zoom' => __( 'Zoom', $t ), 'flipinx' => __( 'Flip Vertically', $t ), 'flipiny' => __( 'Flip Horizontally', $t ), 'lightspeedin' => __( 'Light Speed', $t ) );
		$exit   = array( '' => __( 'None', $t ), 'bounce' => __( 'Bounce', $t ), 'fade' => __( 'Fade', $t ), 'slide' => __( 'Slide', $t ), 'slideShort' => __( 'Slide Short', $t ), 'zoom' => __( 'Zoom', $t ), 'flipOutX' => __( 'Flip Vertically', $t ), 'flipOutY' => __( 'Flip Horizontally', $t ), 'lightSpeedOut' => __( 'Light Speed', $t ) );
		$bar_an = array( 'slideShort' => __( 'Slide', $t ), 'bounce' => __( 'Bounce', $t ), 'fade' => __( 'Fade', $t ) );
		$width  = __( 'Set Off Canvas width. Enter value including any valid CSS unit, ex: 800px', $t );
		$height = __( 'Set a custom OFF Canvas height. Enter value including any valid CSS unit, ex: 600px.', $t );
		$hpos   = __( 'Set the horizontal position. "Start" meaning left on LTR, and right on RTL sites, "End" meaning right on LTR, and left on RTL sites.', $t );
		$vpos   = __( 'Select the vertical position.', $t );
		$has_in = $popup + array( 'enter_animation' => array( '!' ) );
		$has_ex = $popup + array( 'exit_animation' => array( '!' ) );
		$roles  = array();
		foreach ( wp_roles()->get_names() as $slug => $name ) {
			$roles[ (string) $slug ] = translate_user_role( $name );
		}
		$image = array( 'background_image' => array( '!' ) );
		$oimg  = array( 'overlay_background_image' => array( '!' ) );
		$shad  = array( 'box_shadow' => array( 'yes' ) );
		$bars  = array( 'oc_scrollbar' => array( 'custom' ) );
		$sec   = __( 'Set the speed of the entrance animation in seconds (0.1 - 5).', $t );
		$sec2  = __( 'Set the speed of the exit animation in seconds (0.1 - 5).', $t );

		$tabs = array(
			'general'    => array(
				'label'  => __( 'General', $t ),
				'fields' => array(
					'type'                       => self::f( 'btn', __( 'Off Canvas Type', $t ), __( 'Select Off Canvas Type. Each Type has a unique set of options.', $t ), array( 'popup' => __( 'Popup', $t ), 'sliding-bar' => __( 'Sliding Bar', $t ) ), 'popup' ),
					'off_canvas_state'           => self::f( 'btn', __( 'Default State', $t ), __( 'Set the default state.', $t ), array( 'closed' => __( 'Closed', $t ), 'opened' => __( 'Open', $t ) ), 'closed', $bar ),
					'position'                   => self::f( 'btn', __( 'Position', $t ), __( 'Set the position of the sliding bar.', $t ), array( 'top' => __( 'Top', $t ), 'right' => __( 'Right', $t ), 'bottom' => __( 'Bottom', $t ), 'left' => __( 'Left', $t ) ), 'left', $bar ),
					'transition'                 => self::f( 'btn', __( 'Transition', $t ), __( 'Set the transition of the sliding bar.', $t ), array( 'overlap' => __( 'Overlap', $t ), 'push' => __( 'Push', $t ) ), 'overlap', $bar ),
					'width'                      => self::f( 'text', __( 'Width', $t ), $width, array(), '', array() ),
					'width_medium'               => self::f( 'text', __( 'Width (tablet)', $t ), $width ),
					'width_small'                => self::f( 'text', __( 'Width (phone)', $t ), $width ),
					'height'                     => self::f( 'btn', __( 'Height', $t ), __( 'Select Off Canvas height.', $t ), array( 'fit' => __( 'Fit With Content', $t ), 'full' => __( 'Full Height', $t ), 'custom' => __( 'Custom Height', $t ) ), 'fit', $popup ),
					'custom_height'              => self::f( 'text', __( 'Custom Height', $t ), $height, array(), '', $popup + array( 'height' => array( 'custom' ) ) ),
					'custom_height_medium'       => self::f( 'text', __( 'Custom Height (tablet)', $t ), $height, array(), '', $popup + array( 'height' => array( 'custom' ) ) ),
					'custom_height_small'        => self::f( 'text', __( 'Custom Height (phone)', $t ), $height, array(), '', $popup + array( 'height' => array( 'custom' ) ) ),
					'horizontal_position'        => self::f( 'btn', __( 'Horizontal Position', $t ), $hpos, $start, 'center', $popup ),
					'horizontal_position_medium' => self::f( 'btn', __( 'Horizontal Position (tablet)', $t ), $hpos, array( '' => __( 'Default', $t ) ) + $start, '', $popup ),
					'horizontal_position_small'  => self::f( 'btn', __( 'Horizontal Position (phone)', $t ), $hpos, array( '' => __( 'Default', $t ) ) + $start, '', $popup ),
					'vertical_position'          => self::f( 'btn', __( 'Vertical Position', $t ), $vpos, $top, 'center', $popup ),
					'vertical_position_medium'   => self::f( 'btn', __( 'Vertical Position (tablet)', $t ), $vpos, array( '' => __( 'Default', $t ) ) + $top, '', $popup ),
					'vertical_position_small'    => self::f( 'btn', __( 'Vertical Position (phone)', $t ), $vpos, array( '' => __( 'Default', $t ) ) + $top, '', $popup ),
					'sb_height'                  => self::f( 'text', __( 'Height', $t ), __( 'Select Off Canvas height. Enter value including any valid CSS unit, ex: 300px.', $t ), array(), '', $bar + array( 'position' => array( 'top', 'bottom' ) ) ),
					'content_layout'             => self::f( 'btn', __( 'Content Layout', $t ), __( 'Choose Content Layout type. Block will not use Flex positioning, but will allow floated elements.', $t ), array( 'column' => __( 'Column', $t ), 'row' => __( 'Row', $t ), 'block' => __( 'Block', $t ) ), 'column' ),
					'align_content'              => self::f( 'select', __( 'Content Alignment', $t ), __( 'Choose how to align Content containers.', $t ), $spread, 'flex-start' ),
					'valign_content'             => self::f( 'btn', __( 'Content Vertical Alignment', $t ), __( 'Choose how to align Content containers vertically.', $t ), $top + array( 'stretch' => __( 'Stretch', $t ) ), 'flex-start', array( 'content_layout' => array( 'row' ) ) ),
					'content_wrap'               => self::f( 'btn', __( 'Wrap Content', $t ), __( '"Wrap" wraps elements onto multiple rows, while "No Wrap" will force elements onto one row.', $t ), array( 'wrap' => __( 'Wrap', $t ), 'nowrap' => __( 'No Wrap', $t ) ), 'wrap', array( 'content_layout' => array( 'row' ) ) ),
					'css_class'                  => self::f( 'text', __( 'CSS Class', $t ), __( 'Add a class to the wrapping HTML element.', $t ) ),
					'css_id'                     => self::f( 'text', __( 'CSS ID', $t ), __( 'Add a unique ID to the wrapping HTML element.', $t ) ),
				),
			),
			'design'     => array(
				'label'  => __( 'Design', $t ),
				'fields' => array(
					'background_color'         => self::f( 'color', __( 'Background Color', $t ), __( 'Choose the background color. Leave empty for default value of #ffffff.', $t ) ),
					'background_image'         => self::f( 'image', __( 'Background Image', $t ), __( 'Upload an image to display in the background.', $t ) ),
					'background_position'      => self::f( 'select', __( 'Background Position', $t ), __( 'Choose how the background image is positioned.', $t ), $pos, 'left top', $image ),
					'background_repeat'        => self::f( 'select', __( 'Background Repeat', $t ), __( 'Select how the background image repeats.', $t ), $repeat, 'repeat', $image ),
					'background_size'          => self::f( 'select', __( 'Background Size', $t ), __( 'Select the background image size.', $t ), $size, 'auto', $image ),
					'background_custom_size'   => self::f( 'text', __( 'Background Custom Size', $t ), __( 'Use any valid CSS value ex. 500px, 50%, 60vw.', $t ), array(), '', $image + array( 'background_size' => array( 'custom' ) ) ),
					'background_blend_mode'    => self::f( 'select', __( 'Background Blend Mode', $t ), __( 'Choose how blending should work for each background layer.', $t ), $blend, 'none', $image ),
					'oc_scrollbar'             => self::f( 'btn', __( 'Scrollbar', $t ), __( 'Hide or customize Off Canvas scrollbar. Styling and support varies depending on the browser.', $t ), array( 'default' => __( 'Default', $t ), 'custom' => __( 'Custom', $t ), 'hidden' => __( 'Hidden', $t ) ), 'default' ),
					'oc_scrollbar_background'  => self::f( 'color', __( 'Scrollbar Background Color', $t ), __( 'Choose the background color of the scrollbar.', $t ), array(), '', $bars ),
					'oc_scrollbar_handle_color' => self::f( 'color', __( 'Scrollbar Handle Color', $t ), __( 'Choose the scrollbar handle color.', $t ), array(), '', $bars ),
					'border_radius'            => self::f( 'corners', __( 'Border Radius', $t ), __( 'Enter values including any valid CSS unit, ex: 10px.', $t ) ),
					'border_width'             => self::f( 'sides', __( 'Border Width', $t ), __( 'Enter values including any valid CSS unit, ex: 10px.', $t ) ),
					'border_color'             => self::f( 'color', __( 'Border Color', $t ), __( 'Set the border color.', $t ) ),
					'margin'                   => self::f( 'sides', __( 'Margin', $t ), __( 'Controls the Off Canvas margin.', $t ) ),
					'padding'                  => self::f( 'sides', __( 'Padding', $t ), __( 'Controls the Off Canvas padding.', $t ) ),
					'z_index'                  => self::f( 'text', __( 'Z-Index', $t ), __( 'Enter the value for z-index CSS property, can be both positive or negative.', $t ) ),
					'box_shadow'               => self::f( 'btn', __( 'Box Shadow', $t ), __( 'Enable/Disable box shadow.', $t ), $yn, 'no' ),
					'box_shadow_position'      => self::f( 'xy', __( 'Box Shadow Position', $t ), __( 'Set the vertical and horizontal position of the box shadow. In pixels, ex. 5px.', $t ), array(), '', $shad ),
					'box_shadow_blur'          => self::f( 'range', __( 'Box Shadow Blur Radius', $t ), __( 'Set the blur radius of the box shadow. In pixels.', $t ), array( 0, 100, 1 ), '0', $shad ),
					'box_shadow_spread'        => self::f( 'range', __( 'Box Shadow Spread Radius', $t ), __( 'Set the spread radius of the box shadow. In pixels.', $t ), array( 0, 100, 1 ), '0', $shad ),
					'box_shadow_color'         => self::f( 'color', __( 'Box Shadow Color', $t ), __( 'Set the color of the box shadow.', $t ), array(), '', $shad ),
				),
			),
			'overlay'    => array(
				'label'  => __( 'Overlay', $t ),
				'fields' => array(
					'overlay'                       => self::f( 'btn', __( 'Overlay', $t ), __( 'Enable/Disable overlay.', $t ), $yn, 'yes' ),
					'overlay_page_scrollbar'        => self::f( 'btn', __( 'Page Scrollbar', $t ), __( 'Enable/Disable page scrollbar when Off Canvas is active.', $t ), $yn, 'yes' ),
					'overlay_background_color'      => self::f( 'color', __( 'Background Color', $t ), __( 'Choose the background color of the overlay. Leave empty for default value of rgba(0,0,0,0.8).', $t ) ),
					'overlay_backdrop_blur'         => self::f( 'range', __( 'Backdrop Blur', $t ), __( 'Set the blur of the page content behind the overlay in pixels. Use a semi-transparent background color for the blur to be visible.', $t ), array( 0, 50, 1 ), '0' ),
					'overlay_background_image'      => self::f( 'image', __( 'Background Image', $t ), __( 'Upload an image to display in the background.', $t ) ),
					'overlay_background_position'   => self::f( 'select', __( 'Background Position', $t ), __( 'Choose how the background image is positioned.', $t ), $pos, 'left top', $oimg ),
					'overlay_background_repeat'     => self::f( 'select', __( 'Background Repeat', $t ), __( 'Select how the background image repeats.', $t ), $repeat, 'repeat', $oimg ),
					'overlay_background_size'       => self::f( 'select', __( 'Background Size', $t ), __( 'Select the background image size.', $t ), $size, 'auto', $oimg ),
					'overlay_background_custom_size' => self::f( 'text', __( 'Background Custom Size', $t ), __( 'Use any valid CSS value ex. 500px, 50%, 60vw.', $t ), array(), '', $oimg + array( 'overlay_background_size' => array( 'custom' ) ) ),
					'overlay_background_blend_mode' => self::f( 'select', __( 'Background Blend Mode', $t ), __( 'Choose how blending should work for each background layer.', $t ), $blend, 'none', $oimg ),
				),
			),
			'close'      => array(
				'label'  => __( 'Close', $t ),
				'fields' => array(
					'overlay_close_on_click'       => self::f( 'btn', __( 'Close On Overlay Click', $t ), __( 'Off Canvas is closed by clicking on overlay.', $t ), $yn, 'yes' ),
					'close_on_anchor_click'        => self::f( 'btn', __( 'Close On Anchor Click', $t ), __( 'Off Canvas is closed when clicking on a scroll-to anchor link.', $t ), $yn, 'no' ),
					'close_on_esc'                 => self::f( 'btn', __( 'Close With ESC Key', $t ), __( 'When enabled, you can use the ESC button to close the Off Canvas.', $t ), $yn, 'yes' ),
					'auto_close_after_time'        => self::f( 'text', __( 'Automatically Close After Time', $t ), __( 'Set time in seconds to close Off Canvas automatically after it has passed, Leave empty to remain open.', $t ) ),
					'close_button'                 => self::f( 'btn', __( 'Close Button', $t ), __( 'Enable/Disable close button.', $t ), $yn, 'yes' ),
					'close_button_position'        => self::f( 'btn', __( 'Position', $t ), __( 'Set close button position.', $t ), array( 'right' => __( 'Right', $t ), 'left' => __( 'Left', $t ) ), 'right' ),
					'show_close_button_after_time' => self::f( 'text', __( 'Show Close Button After Time', $t ), __( 'Set time in seconds to show the close button, Leave empty to immediately show.', $t ) ),
					'close_button_margin'          => self::f( 'sides', __( 'Close Button Margin', $t ), __( 'Set the margin of the close button. Default is 20px from the top and the selected position side. Enter values including any valid CSS unit. Negative values are accepted.', $t ) ),
					'close_button_color'           => self::f( 'color', __( 'Close Icon Color', $t ), __( 'Set the color of the close icon.', $t ) ),
					'close_button_color_hover'     => self::f( 'color', __( 'Close Icon Hover Color', $t ), __( 'Set the hover color of the close icon.', $t ) ),
					'close_icon_size'              => self::f( 'range', __( 'Close Icon Size', $t ), __( 'Set the size of the close icon.', $t ), array( 8, 80, 1 ), '16' ),
					'close_button_custom_icon'     => self::f( 'icon', __( 'Custom Icon', $t ), __( 'Select a custom icon for the close button.', $t ) ),
				),
			),
			'animation'  => array(
				'label'  => __( 'Animation', $t ),
				'fields' => array(
					'enter_animation'           => self::f( 'select', __( 'Entrance Animation', $t ), __( 'Set the Off Canvas entrance animation.', $t ), $enter, '', $popup ),
					'enter_animation_direction' => self::f( 'btn', __( 'Direction Of Entrance Animation', $t ), __( 'Select the direction of the entrance animation.', $t ), $dir, 'static', $has_in ),
					'enter_animation_speed'     => self::f( 'range', __( 'Entrance Animation Speed', $t ), $sec, array( 0.1, 5, 0.1 ), '0.5', $has_in ),
					'enter_animation_timing'    => self::f( 'select', __( 'Timing Of Entrance Animation', $t ), __( 'Select the timing function of the entrance animation.', $t ), $ease, 'ease', $has_in ),
					'exit_animation'            => self::f( 'select', __( 'Exit Animation', $t ), __( 'Set the Off Canvas exit animation.', $t ), $exit, '', $popup ),
					'exit_animation_direction'  => self::f( 'btn', __( 'Direction Of Exit Animation', $t ), __( 'Select the direction of the exit animation.', $t ), $dir, 'static', $has_ex ),
					'exit_animation_speed'      => self::f( 'range', __( 'Exit Animation Speed', $t ), $sec2, array( 0.1, 5, 0.1 ), '0.5', $has_ex ),
					'exit_animation_timing'     => self::f( 'select', __( 'Timing Of Exit Animation', $t ), __( 'Select the timing function of the exit animation.', $t ), $ease, 'ease', $has_ex ),
					'sb_enter_animation'        => self::f( 'btn', __( 'Entrance Animation', $t ), __( 'Set the Off Canvas entrance animation.', $t ), $bar_an, 'slideShort', $bar ),
					'sb_enter_animation_speed'  => self::f( 'range', __( 'Entrance Animation Speed', $t ), $sec, array( 0.1, 5, 0.1 ), '0.5', $bar ),
					'sb_enter_animation_timing' => self::f( 'select', __( 'Timing Of Entrance Animation', $t ), __( 'Select the timing function of the entrance animation.', $t ), $ease, 'ease', $bar ),
					'sb_exit_animation'         => self::f( 'btn', __( 'Exit Animation', $t ), __( 'Set the Off Canvas exit animation.', $t ), $bar_an, 'slideShort', $bar ),
					'sb_exit_animation_speed'   => self::f( 'range', __( 'Exit Animation Speed', $t ), $sec2, array( 0.1, 5, 0.1 ), '0.5', $bar ),
					'sb_exit_animation_timing'  => self::f( 'select', __( 'Timing Of Exit Animation', $t ), __( 'Select the timing function of the exit animation.', $t ), $ease, 'ease', $bar ),
				),
			),
			'conditions' => array(
				'label'  => __( 'Conditions', $t ),
				'fields' => array(
					'conditions_enabled' => self::f( 'btn', __( 'Enable Conditions', $t ), __( 'Set conditions for displaying Off Canvas. NOTE: When this is disabled, Off Canvas can only be displayed using the Off Canvas Toggle menu item or an Off Canvas link.', $t ), $yn, 'no' ),
					'conditions'         => self::f( 'conditions', __( 'Conditions', $t ), __( 'Load Off Canvas on these pages.', $t ), array(), '', array( 'conditions_enabled' => array( 'yes' ) ) ),
				),
			),
			'triggers'   => array(
				'label'  => __( 'Triggers', $t ),
				'fields' => array(
					'on_page_load'          => self::f( 'btn', __( 'On Page Load', $t ), __( 'Display Off Canvas on page load.', $t ), $yn, 'no' ),
					'time_on_page'          => self::f( 'btn', __( 'Time On Page', $t ), __( 'Display Off Canvas after visitor has spent a specific amount of time on the page.', $t ), $yn, 'no' ),
					'time_on_page_duration' => self::f( 'text', __( 'Time On Page Duration', $t ), __( 'Set the time that needs to pass before the Off Canvas will be displayed. In seconds, ex: 5.', $t ), array(), '', array( 'time_on_page' => array( 'yes' ) ) ),
					'on_scroll'             => self::f( 'btn', __( 'On Scroll', $t ), __( 'Display Off Canvas when the visitor has scrolled up or down to a specific position or element.', $t ), $yn, 'no' ),
					'scroll_direction'      => self::f( 'btn', __( 'Scroll Direction', $t ), __( 'Set a scroll direction for triggering the Off Canvas.', $t ), array( 'up' => __( 'Up', $t ), 'down' => __( 'Down', $t ) ), 'up', array( 'on_scroll' => array( 'yes' ) ) ),
					'scroll_to'             => self::f( 'btn', __( 'Scroll To', $t ), __( 'Choose whether the scroll trigger should be relative to position or element on the page.', $t ), array( 'position' => __( 'Position', $t ), 'element' => __( 'Element', $t ) ), 'position', array( 'on_scroll' => array( 'yes' ), 'scroll_direction' => array( 'down' ) ) ),
					'scroll_position'       => self::f( 'text', __( 'Scroll Position', $t ), __( 'Set the scroll position. Enter value including any valid CSS unit, ex: 300px', $t ), array(), '', array( 'on_scroll' => array( 'yes' ), 'scroll_direction' => array( 'down' ), 'scroll_to' => array( 'position' ) ) ),
					'scroll_element'        => self::f( 'text', __( 'Scroll Element', $t ), __( 'Insert element CSS selector like class or ID, ex: .element-class, #element-ID.', $t ), array(), '', array( 'on_scroll' => array( 'yes' ), 'scroll_direction' => array( 'down' ), 'scroll_to' => array( 'element' ) ) ),
					'on_click'              => self::f( 'btn', __( 'On Click', $t ), __( 'Display Off Canvas when visitor clicks on the element.', $t ), $yn, 'no' ),
					'on_click_element'      => self::f( 'text', __( 'Element Selector', $t ), __( 'Insert element CSS selector like class or ID, ex: .element-class, #element-ID.', $t ), array(), '', array( 'on_click' => array( 'yes' ) ) ),
					'exit_intent'           => self::f( 'btn', __( 'Exit Intent', $t ), __( 'Display Off Canvas when visitor intends to close or leave the page.', $t ), $yn, 'no' ),
					'after_inactivity'      => self::f( 'btn', __( 'After Inactivity', $t ), __( 'Display Off Canvas if visitor is inactive for a specific amount of time.', $t ), $yn, 'no' ),
					'inactivity_duration'   => self::f( 'text', __( 'Inactivity Duration', $t ), __( 'Set the time of visitor inactivity that needs to pass before the Off Canvas will be displayed. In seconds, ex: 30.', $t ), array(), '', array( 'after_inactivity' => array( 'yes' ) ) ),
				),
			),
			'rules'      => array(
				'label'  => __( 'Rules', $t ),
				'fields' => array(
					'publish_date_after'         => self::f( 'text', __( 'Published After', $t ), __( 'Controls when the Off-Canvas should be published. Use SQL time format: YYYY-MM-DD HH:MM:SS. E.g: 2016-05-10 12:30:00. Timezone of site is used. Leave empty for no restriction.', $t ) ),
					'publish_date_until'         => self::f( 'text', __( 'Published Until', $t ), __( 'Controls date and time the Off-Canvas should be published until. Use SQL time format: YYYY-MM-DD HH:MM:SS. Timezone of site is used. Leave empty for no restriction.', $t ) ),
					'frequency'                  => self::f( 'select', __( 'Frequency', $t ), __( 'Select display frequency for the Off Canvas.', $t ), array( 'forever' => __( 'Show every time', $t ), 'close' => __( 'Show every time until user closes it', $t ), 'once' => __( 'Show once', $t ), 'xtimes' => __( 'Show up to x times', $t ), 'session' => __( 'Show every session', $t ), 'day' => __( 'Show every day', $t ), 'week' => __( 'Show every week', $t ), 'month' => __( 'Show every month', $t ), 'xdays' => __( 'Show on specific days', $t ) ), 'forever' ),
					'frequency_xdays'            => self::f( 'text', __( 'Number Of Days', $t ), __( 'Set the number of days to display the off canvas.', $t ), array(), '', array( 'frequency' => array( 'xdays' ) ) ),
					'frequency_xtimes'           => self::f( 'text', __( 'Number Of times', $t ), __( 'Set the Off Canvas display count ex: 3.', $t ), array(), '', array( 'frequency' => array( 'xtimes' ) ) ),
					'after_x_page_views'         => self::f( 'btn', __( 'Show After X Page Views', $t ), __( 'Display Off Canvas after visitor views a specific number of pages.', $t ), $yn, 'no' ),
					'number_of_page_views'       => self::f( 'text', __( 'Number Of Page Views', $t ), __( 'Set the number of page views needed to display the Off Canvas, ex: 3.', $t ), array(), '', array( 'after_x_page_views' => array( 'yes' ) ) ),
					'after_x_sessions'           => self::f( 'btn', __( 'Show After X Sessions', $t ), __( 'Display Off Canvas after a specific number of sessions.', $t ), $yn, 'no' ),
					'number_of_sessions'         => self::f( 'text', __( 'Number Of Sessions', $t ), __( 'Set the number of visiting sessions needed to display the Off Canvas, ex: 3.', $t ), array(), '', array( 'after_x_sessions' => array( 'yes' ) ) ),
					'when_arriving_from'         => self::f( 'multi', __( 'Show When Arriving From', $t ), __( 'Choose when Off Canvas should be displayed depending on referring link type.', $t ), array( 'internal' => __( 'Internal Links', $t ), 'external' => __( 'External Links', $t ), 'search' => __( 'Search Engine', $t ) ) ),
					'until_consent_interaction'  => self::f( 'select', __( 'Privacy & Consent Interaction Behavior', $t ), __( '"Display Until Consented" opens the Off Canvas for visitors who have not yet saved their consent choices. "Display Until Consented & Close Off Canvas" also closes it once they save.', $t ), array( 'none' => __( 'None', $t ), 'until_consent' => __( 'Display Until Consented', $t ), 'until_consent_close' => __( 'Display Until Consented & Close Off Canvas', $t ) ), 'none' ),
					'users'                      => self::f( 'btn', __( 'Users', $t ), '', array( 'all' => __( 'All users', $t ), 'logged-in' => __( 'Logged in users', $t ), 'logged-out' => __( 'Logged out users', $t ) ), 'all' ),
					'users_roles'                => self::f( 'multi', __( 'User Roles', $t ), __( 'Display Off Canvas for specific user roles. Leave blank for all.', $t ), $roles, '', array( 'users' => array( 'logged-in' ) ) ),
					'device'                     => self::f( 'multi', __( 'Device', $t ), __( 'Display Off Canvas for specific device types. Leave blank for all.', $t ), array( 'desktop' => __( 'Desktop', $t ), 'tablet' => __( 'Tablet', $t ), 'mobile' => __( 'Mobile', $t ) ) ),
				),
			),
		);

		return $tabs;
	}

	/** @return array<string,array> Every field by key. */
	public static function fields(): array {
		$out = array();
		foreach ( self::tabs() as $tab ) {
			$out += $tab['fields'];
		}
		return $out;
	}

	/** Saved values over the defaults. */
	public static function values( int $id ): array {
		$saved = get_post_meta( $id, self::META, true );
		$saved = is_array( $saved ) ? $saved : array();
		$out   = array();
		foreach ( self::fields() as $key => $f ) {
			$empty = in_array( $f['type'], array( 'sides', 'corners', 'xy', 'multi', 'conditions' ), true ) ? array() : $f['default'];
			$out[ $key ] = $saved[ $key ] ?? $empty;
		}
		return $out;
	}

	/** A CSS value that cannot leave its declaration. */
	public static function css( string $value ): string {
		$value = trim( wp_strip_all_tags( $value ) );
		return 1 === preg_match( '/^[a-zA-Z0-9#%.,()\s+*\/_-]*$/', $value ) ? $value : '';
	}

	/** Clean a posted set of values. */
	public static function sanitize( array $raw ): array {
		$out = array();
		foreach ( self::fields() as $key => $f ) {
			$v = $raw[ $key ] ?? null;
			switch ( $f['type'] ) {
				case 'btn':
				case 'select':
					$v = is_string( $v ) && array_key_exists( $v, $f['options'] ) ? $v : $f['default'];
					break;
				case 'multi':
					$v = array_values( array_intersect( array_keys( $f['options'] ), is_array( $v ) ? array_map( 'strval', $v ) : array() ) );
					break;
				case 'sides':
				case 'corners':
				case 'xy':
					$set = array();
					foreach ( is_array( $v ) ? $v : array() as $side => $one ) {
						if ( in_array( (string) $side, array( 'top', 'right', 'bottom', 'left', 'x', 'y' ), true ) ) {
							$set[ (string) $side ] = self::css( (string) $one );
						}
					}
					$v = array_filter( $set, 'strlen' );
					break;
				case 'conditions':
					$v = Rules::sanitize( array_values( is_array( $v ) ? $v : array() ) );
					break;
				case 'range':
					$v = is_numeric( $v ) ? (string) max( $f['options'][0], min( $f['options'][1], (float) $v ) ) : $f['default'];
					break;
				case 'image':
					$v = esc_url_raw( (string) $v );
					break;
				case 'color':
					$v = self::css( (string) $v );
					break;
				case 'icon':
					$v = sanitize_key( (string) $v );
					break;
				default:
					$v = sanitize_text_field( (string) $v );
			}
			$out[ $key ] = $v;
		}
		return $out;
	}
}
