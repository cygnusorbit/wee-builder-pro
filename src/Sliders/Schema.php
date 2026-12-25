<?php
/**
 * Field lists for a slider and a slide, in Avada's order and wording.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Sliders;

defined( 'ABSPATH' ) || exit;

final class Schema {

	/** Slider settings (Name and Shortcode are the term itself). */
	public static function slider(): array {
		return array(
			'size'              => array( 'pair', __( 'Slider Size', 'wee-builder-pro' ), __( 'Enter a pixel value for width and height, ex: 1000px', 'wee-builder-pro' ), array( '100%', '400px' ) ),
			'content_width'     => array( 'text', __( 'Slider Content Max Width', 'wee-builder-pro' ), __( 'Controls the content width. In pixels, ex: 850px. Leave blank for site width.', 'wee-builder-pro' ), '' ),
			'full_screen'       => array( 'toggle', __( 'Full Screen Slider', 'wee-builder-pro' ), __( 'Turn this on if you want full width and height of the screen.', 'wee-builder-pro' ), 0 ),
			'parallax'          => array( 'toggle', __( 'Parallax Scrolling Effect', 'wee-builder-pro' ), __( 'Turn this on to enable a parallax scrolling effect. This only works when assigning the slider in page options and does not for the element.', 'wee-builder-pro' ), 0 ),
			'indicator'         => array( 'select', __( 'Slider Indicator', 'wee-builder-pro' ), __( 'Choose do you want to display pagination circles or scroll down indicator.', 'wee-builder-pro' ), 'none', array( 'none' => __( 'None', 'wee-builder-pro' ), 'scroll' => __( 'Scroll Down Indicator', 'wee-builder-pro' ), 'pagination' => __( 'Pagination Circles', 'wee-builder-pro' ) ) ),
			'indicator_color'   => array( 'text', __( 'Slider Indicator Color', 'wee-builder-pro' ), __( 'Select a color for the slider indicator icon. Hex color code, ex: #fff. Default: #fff', 'wee-builder-pro' ), '' ),
			'nav_arrows'        => array( 'toggle', __( 'Display Navigation Arrows', 'wee-builder-pro' ), __( 'Turn this on to display the navigation arrows.', 'wee-builder-pro' ), 1 ),
			'arrow_size'        => array( 'text', __( 'Navigation Arrow Size', 'wee-builder-pro' ), __( 'Enter a pixel value for the arrow size, ex: 14px', 'wee-builder-pro' ), '25px' ),
			'box_size'          => array( 'pair', __( 'Navigation Box Size', 'wee-builder-pro' ), __( 'Enter a pixel value for width and height, ex: 40px', 'wee-builder-pro' ), array( '63px', '63px' ) ),
			'speed'             => array( 'text', __( 'Slideshow Speed', 'wee-builder-pro' ), __( 'Controls the speed of the slideshow. 1000 = 1 second.', 'wee-builder-pro' ), '7000' ),
			'loop'              => array( 'toggle', __( 'Slide Loop', 'wee-builder-pro' ), __( 'Turn this on to have the slider loop infinitely.', 'wee-builder-pro' ), 0 ),
			'autoplay'          => array( 'toggle', __( 'Autoplay', 'wee-builder-pro' ), __( 'Turn this on to autoplay the slides.', 'wee-builder-pro' ), 1 ),
			'orderby'           => array( 'select', __( 'Order By', 'wee-builder-pro' ), __( 'Defines how the slides should be ordered.', 'wee-builder-pro' ), 'date', array( 'date' => __( 'Date', 'wee-builder-pro' ), 'ID' => __( 'ID', 'wee-builder-pro' ), 'title' => __( 'Title', 'wee-builder-pro' ), 'modified' => __( 'Modified', 'wee-builder-pro' ), 'rand' => __( 'Random', 'wee-builder-pro' ) ) ),
			'order'             => array( 'select', __( 'Order', 'wee-builder-pro' ), __( 'Defines the sorting order of the slides.', 'wee-builder-pro' ), 'DESC', array( 'DESC' => __( 'Descending', 'wee-builder-pro' ), 'ASC' => __( 'Ascending', 'wee-builder-pro' ) ) ),
			'animation'         => array( 'select', __( 'Animation', 'wee-builder-pro' ), __( 'The type of animation when slides rotate.', 'wee-builder-pro' ), 'fade', array( 'fade' => __( 'Fade', 'wee-builder-pro' ), 'slide' => __( 'Slide', 'wee-builder-pro' ) ) ),
			'animation_speed'   => array( 'text', __( 'Animation Speed', 'wee-builder-pro' ), __( 'Controls the speed of the slide transition from slide to slide. 1000 = 1 second.', 'wee-builder-pro' ), '600' ),
			'typo_sensitivity'  => array( 'text', __( 'Responsive Typography Sensitivity', 'wee-builder-pro' ), __( 'Enter a value between 0 and 1. ex: 0.1.', 'wee-builder-pro' ), '1' ),
			'min_font_factor'   => array( 'text', __( 'Minimum Font Size Factor', 'wee-builder-pro' ), __( 'The minimum font-size of elements affected by responsive typography is body font-size multiplied by this factor.', 'wee-builder-pro' ), '1.5' ),
		);
	}

	/** Slide options: key => array( type, label, help, default, choices, show-if ). */
	public static function slide(): array {
		$yes_no  = array( 'yes' => __( 'Yes', 'wee-builder-pro' ), 'no' => __( 'No', 'wee-builder-pro' ) );
		$sep     = array( 'none' => __( 'None', 'wee-builder-pro' ), 'single-solid' => __( 'Single Solid', 'wee-builder-pro' ), 'single-dashed' => __( 'Single Dashed', 'wee-builder-pro' ), 'single-dotted' => __( 'Single Dotted', 'wee-builder-pro' ), 'double-solid' => __( 'Double Solid', 'wee-builder-pro' ), 'double-dashed' => __( 'Double Dashed', 'wee-builder-pro' ), 'double-dotted' => __( 'Double Dotted', 'wee-builder-pro' ), 'underline-solid' => __( 'Underline Solid', 'wee-builder-pro' ), 'underline-dashed' => __( 'Underline Dashed', 'wee-builder-pro' ), 'underline-dotted' => __( 'Underline Dotted', 'wee-builder-pro' ) );
		$sizes   = array( '1' => 'H1', '2' => 'H2', '3' => 'H3', '4' => 'H4', '5' => 'H5', '6' => 'H6', 'div' => 'DIV' );
		$video   = 'type:self-hosted-video youtube vimeo';
		$self    = 'type:self-hosted-video';
		$center  = 'content_alignment:center';
		$upload  = __( 'Add your %s video file. This is optional, only MP4 is required to render your video with cross-browser compatibility. Using videos in a 16:9 aspect ratio is recommended.', 'wee-builder-pro' );

		return array(
			'type'                => array( 'buttons', __( 'Background Type', 'wee-builder-pro' ), __( 'Select an image or video slide. If using an image, please select the image in the "Featured Image" box on the right hand side.', 'wee-builder-pro' ), 'image', array( 'image' => __( 'Image', 'wee-builder-pro' ), 'self-hosted-video' => __( 'Self-Hosted Video', 'wee-builder-pro' ), 'youtube' => 'Youtube', 'vimeo' => 'Vimeo' ) ),
			'_video'              => array( 'heading', __( 'Video Options', 'wee-builder-pro' ), '', '', array(), $video ),
			'youtube_id'          => array( 'text', __( 'Youtube Video ID', 'wee-builder-pro' ), __( 'For example the Video ID for https://www.youtube.com/watch?v=x3UjX7_Qvbc is x3UjX7_Qvbc', 'wee-builder-pro' ), '', array(), 'type:youtube' ),
			'vimeo_id'            => array( 'text', __( 'Vimeo Video ID', 'wee-builder-pro' ), __( 'For example the Video ID for http://vimeo.com/75230326 is 75230326', 'wee-builder-pro' ), '', array(), 'type:vimeo' ),
			'mp4'                 => array( 'upload', __( 'Video MP4 Upload', 'wee-builder-pro' ), __( 'Add your MP4 video file. This format must be included to render your video with cross-browser compatibility. WebM and OGV are optional. Using videos in a 16:9 aspect ratio is recommended.', 'wee-builder-pro' ), '', array(), $self ),
			'webm'                => array( 'upload', __( 'Video WebM Upload', 'wee-builder-pro' ), sprintf( $upload, 'WebM' ), '', array(), $self ),
			'ogv'                 => array( 'upload', __( 'Video OGV Upload', 'wee-builder-pro' ), sprintf( $upload, 'OGV' ), '', array(), $self ),
			'preview_image'       => array( 'upload', __( 'Video Preview Image', 'wee-builder-pro' ), __( 'IMPORTANT: This field must be used for self hosted videos. Self hosted videos do not work correctly on mobile devices. The preview image will be seen in place of your video on older browsers or mobile devices.', 'wee-builder-pro' ), '', array(), $self ),
			'aspect_ratio'        => array( 'text', __( 'Video Aspect Ratio', 'wee-builder-pro' ), __( 'The video will be resized to maintain this aspect ratio, this is to prevent the video from showing any black bars. Enter an aspect ratio here such as: "16:9", "4:3" or "16:10". The default is "16:9"', 'wee-builder-pro' ), '', array(), $video ),
			'video_display'       => array( 'select', __( 'Video Display Mode', 'wee-builder-pro' ), __( 'If set to cover, the video will fill the entire slider area. If set to contain, the video will display such that both its width and its height can fit inside the slider area.', 'wee-builder-pro' ), 'cover', array( 'cover' => __( 'Cover', 'wee-builder-pro' ), 'contain' => __( 'Contain', 'wee-builder-pro' ) ), $video ),
			'video_bg_color'      => array( 'color', __( 'Video Color Overlay', 'wee-builder-pro' ), __( 'Select a color to show over the video as an overlay.', 'wee-builder-pro' ), '', array(), $video ),
			'mute_video'          => array( 'buttons', __( 'Mute Video', 'wee-builder-pro' ), '', 'yes', $yes_no, $video ),
			'autoplay_video'      => array( 'buttons', __( 'Autoplay Video', 'wee-builder-pro' ), '', 'yes', $yes_no, $video ),
			'loop_video'          => array( 'buttons', __( 'Loop Video', 'wee-builder-pro' ), '', 'yes', $yes_no, $video ),
			'hide_video_controls' => array( 'buttons', __( 'Hide Video Controls', 'wee-builder-pro' ), __( 'If this is set to yes, autoplay must be enabled, otherwise the video can\'t play. For YouTube and Vimeo videos, in order to ensure the controls are always fully visible, the Video Display Mode should be set to "contain".', 'wee-builder-pro' ), 'yes', $yes_no, $video ),
			'_content'            => array( 'heading', __( 'Content Options', 'wee-builder-pro' ), '', '' ),
			'content_alignment'   => array( 'buttons', __( 'Content Alignment', 'wee-builder-pro' ), __( 'Select how the heading, caption and buttons will be aligned.', 'wee-builder-pro' ), 'left', array( 'left' => __( 'Left', 'wee-builder-pro' ), 'center' => __( 'Center', 'wee-builder-pro' ), 'right' => __( 'Right', 'wee-builder-pro' ) ) ),
			'heading'             => array( 'html', __( 'Heading Area', 'wee-builder-pro' ), __( 'Enter the heading for your slide. This field can take HTML markup.', 'wee-builder-pro' ), '' ),
			'heading_separator'   => array( 'select', __( 'Heading Separator', 'wee-builder-pro' ), __( 'Choose the heading separator you want to use.', 'wee-builder-pro' ), 'none', $sep, $center ),
			'heading_size'        => array( 'buttons', __( 'Title Size', 'wee-builder-pro' ), __( 'Choose the title size you want to use. The size you choose will utilize the font family and letter spacing typography settings in Theme Options for that specific size. Font size is set below. Default: H2', 'wee-builder-pro' ), '2', $sizes ),
			'heading_font_size'   => array( 'text', __( 'Heading Font Size', 'wee-builder-pro' ), __( 'Enter heading font size without px unit. In pixels, ex: 50 instead of 50px. Default: 60', 'wee-builder-pro' ), '' ),
			'heading_color'       => array( 'color', __( 'Heading Color', 'wee-builder-pro' ), __( 'Select a color for the heading font. Default: #fff', 'wee-builder-pro' ), '' ),
			'heading_bg'          => array( 'buttons', __( 'Heading Background', 'wee-builder-pro' ), __( 'Select this option if you would like a semi-transparent background behind your heading.', 'wee-builder-pro' ), 'yes', $yes_no ),
			'heading_bg_color'    => array( 'color', __( 'Heading Background Color', 'wee-builder-pro' ), __( 'Select a color for the heading background. Default: #000', 'wee-builder-pro' ), '' ),
			'caption'             => array( 'html', __( 'Caption Area', 'wee-builder-pro' ), __( 'Enter the caption for your slide. This field can take HTML markup.', 'wee-builder-pro' ), '' ),
			'caption_separator'   => array( 'select', __( 'Caption Separator', 'wee-builder-pro' ), __( 'Choose the caption separator you want to use.', 'wee-builder-pro' ), 'none', $sep, $center ),
			'caption_size'        => array( 'buttons', __( 'Caption Size', 'wee-builder-pro' ), __( 'Choose the caption size you want to use. The size you choose will utilize the font family and letter spacing typography settings in Theme Options for that specific size. Font size is set below. Default: H3', 'wee-builder-pro' ), '3', $sizes ),
			'caption_font_size'   => array( 'text', __( 'Caption Font Size', 'wee-builder-pro' ), __( 'Enter caption font size without px unit. In pixels, ex: 24 instead of 24px. Default: 24', 'wee-builder-pro' ), '' ),
			'caption_color'       => array( 'color', __( 'Caption Color', 'wee-builder-pro' ), __( 'Select a color for the caption font. Default: #fff', 'wee-builder-pro' ), '' ),
			'caption_bg'          => array( 'buttons', __( 'Caption Background', 'wee-builder-pro' ), __( 'Select this option if you would like a semi-transparent background behind your caption.', 'wee-builder-pro' ), 'yes', $yes_no ),
			'caption_bg_color'    => array( 'color', __( 'Caption Background Color', 'wee-builder-pro' ), __( 'Select a color for the caption background. Default: #000', 'wee-builder-pro' ), '' ),
			'_link'               => array( 'heading', __( 'Link Options', 'wee-builder-pro' ), '', '' ),
			'link_type'           => array( 'buttons', __( 'Slide Link Type', 'wee-builder-pro' ), __( 'Select how the slide will link.', 'wee-builder-pro' ), 'button', array( 'button' => __( 'Button', 'wee-builder-pro' ), 'full' => __( 'Full Slide', 'wee-builder-pro' ) ) ),
			'slide_link'          => array( 'url', __( 'Slide Link', 'wee-builder-pro' ), __( 'Please enter your URL that will be used to link the full slide.', 'wee-builder-pro' ), '', array(), 'link_type:full' ),
			'slide_target'        => array( 'buttons', __( 'Open Slide Link In New Window', 'wee-builder-pro' ), '', 'yes', $yes_no, 'link_type:full' ),
		);
	}

	/** One posted value, cleaned for its field type. */
	public static function clean( array $field, mixed $value ): mixed {
		$type    = $field[0];
		$default = $field[3];

		if ( 'toggle' === $type ) {
			return empty( $value ) ? 0 : 1;
		}
		if ( 'pair' === $type ) {
			$value = is_array( $value ) ? array_values( $value ) : array();
			return array( sanitize_text_field( (string) ( $value[0] ?? $default[0] ) ), sanitize_text_field( (string) ( $value[1] ?? $default[1] ) ) );
		}
		$value = is_scalar( $value ) ? (string) $value : '';

		switch ( $type ) {
			case 'select':
			case 'buttons':
				return array_key_exists( $value, $field[4] ) ? $value : $default;
			case 'html':
				return wp_kses_post( $value );
			case 'url':
			case 'upload':
				return esc_url_raw( $value );
			case 'color':
				return (string) sanitize_hex_color( $value );
			default:
				return sanitize_text_field( $value );
		}
	}
}
