<?php
/**
 * RSS: items from any feed URL (cached by WordPress, fetched with the safe HTTP API).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class WpRss extends WpElement {

	public function type(): string {
		return 'wp-rss';
	}

	public function label(): string {
		return __( 'RSS', 'wee-builder-pro' );
	}

	/** wee-patch-1465: compact panel groups, short labels and choices. */
	public function schema(): array {
		if ( ! method_exists( $this, 'panel_apply' ) ) {
			return $this->raw_schema();
		}

		return self::panel_apply(
			$this->raw_schema(),
			array(
				__( 'Feed', 'wee-builder-pro' ) => array(
					'title' => array( 1, '' ),
					'titleTag' => array( 1, '' ),
					'url' => array( 1, '' ),
					'items' => array( 1, __( 'Items', 'wee-builder-pro' ) ),
				),
				__( 'Show', 'wee-builder-pro' ) => array(
					'showSummary' => array( 2, __( 'Summary', 'wee-builder-pro' ) ),
					'showAuthor' => array( 2, __( 'Author', 'wee-builder-pro' ) ),
					'showDate' => array( 2, __( 'Date', 'wee-builder-pro' ) ),
				),
				__( 'List', 'wee-builder-pro' ) => array(
					'listStyle' => array( 1, '' ),
					'gap' => array( 1, __( 'Spacing', 'wee-builder-pro' ) ),
					'linkColor' => array( 1, '' ),
				),
			),
			array(),
			array(),
		);
	}

	protected function raw_schema(): array {
		return array_merge(
			$this->head_fields(),
			array(
				array( 'key' => 'url', 'label' => __( 'Feed URL', 'wee-builder-pro' ), 'type' => 'url', 'default' => '' ),
				$this->f_number( 'items', __( 'Number of items', 'wee-builder-pro' ), 5, 1, 20 ),
				$this->f_toggle( 'showSummary', __( 'Show summary', 'wee-builder-pro' ), false ),
				$this->f_toggle( 'showAuthor', __( 'Show author', 'wee-builder-pro' ), false ),
				$this->f_toggle( 'showDate', __( 'Show date', 'wee-builder-pro' ), false ),
			),
			$this->list_fields()
		);
	}

	public function placeholder( array $node ): string {
		return '' === $this->string( $node, 'url' ) ? __( 'RSS: enter a feed URL in the settings.', 'wee-builder-pro' ) : __( 'RSS: the feed has no items right now.', 'wee-builder-pro' );
	}

	public function render( array $node, string $children_html ): string {
		$url = esc_url_raw( $this->string( $node, 'url' ), array( 'http', 'https' ) );

		if ( '' === $url || ! function_exists( 'fetch_feed' ) ) {
			return '';
		}

		$feed = fetch_feed( $url );

		if ( is_wp_error( $feed ) ) {
			return '';
		}

		$html = '';

		foreach ( $feed->get_items( 0, $this->int( $node, 'items', 5, 1, 20 ) ) as $item ) {
			$link  = esc_url( (string) $item->get_link() );
			$title = trim( wp_strip_all_tags( (string) $item->get_title() ) );
			$title = '' === $title ? __( '(no title)', 'wee-builder-pro' ) : $title;
			$html .= '<li>' . ( '' === $link ? esc_html( $title ) : '<a href="' . $link . '" rel="noopener">' . esc_html( $title ) . '</a>' );

			if ( $this->flag( $node, 'showDate' ) && '' !== (string) $item->get_date( 'U' ) ) {
				$html .= ' <span class="wee-wp__date">' . esc_html( date_i18n( get_option( 'date_format' ), (int) $item->get_date( 'U' ) ) ) . '</span>';
			}

			if ( $this->flag( $node, 'showAuthor' ) && null !== $item->get_author() ) {
				$html .= ' <cite class="wee-wp__author">' . esc_html( (string) $item->get_author()->get_name() ) . '</cite>';
			}

			if ( $this->flag( $node, 'showSummary' ) ) {
				$html .= '<div class="wee-wp__summary">' . esc_html( wp_trim_words( wp_strip_all_tags( (string) $item->get_description() ), 30 ) ) . '</div>';
			}

			$html .= '</li>';
		}

		return $this->shell( $node, 'rss', $html );
	}
}
