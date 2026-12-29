<?php
/**
 * Loop Grid: a list of posts where every card is a "Loop item" template
 * designed with the builder (and its dynamic tags).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

use WeeBuilder\Document;
use WeeBuilder\Frontend;
use WeeBuilder\Render\Renderer;
use WeeBuilderPro\Dynamic\Tags;
use WeeBuilderPro\Templates\PostType;
use WP_Query;

defined( 'ABSPATH' ) || exit;

class LoopGrid extends ThemeElement {

	public const MAX_POSTS = 24;

	/**
	 * A loop inside a loop item would never end.
	 */
	protected static int $depth = 0;

	/**
	 * Whether the edited card has its place. wee-patch-1395.
	 */
	private static bool $card_placed = false;

	public function type(): string {
		return 'loop-grid';
	}

	public function label(): string {
		return __( 'Loop Grid', 'wee-builder-pro' );
	}

	public function style_groups(): array {
		return array( 'spacing', 'color', 'align' );
	}

	/**
	 * Published loop item templates: id => title.
	 *
	 * @return array<string,string>
	 */
	public static function template_options(): array {
		$out = array( '0' => __( '— Default card —', 'wee-builder-pro' ) );

		$ids = get_posts(
			array(
				'post_type'        => PostType::NAME,
				'post_status'      => 'publish',
				'numberposts'      => 100,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_key'         => PostType::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'       => 'loop_item', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);

		foreach ( $ids as $id ) {
			$out[ (string) $id ] = get_the_title( (int) $id );
		}

		return $out;
	}

	/**
	 * Post types a grid may list: id => label.
	 *
	 * @return array<string,string>
	 */
	public static function post_type_options(): array {
		$out = array();

		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' !== $type->name ) {
				$out[ $type->name ] = $type->labels->name;
			}
		}

		return $out;
	}

	public function schema(): array {
		$panel = array(
			array(
				'key'     => 'source',
				'label'   => __( 'Posts from', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'current' => __( 'The current page (archive, search, blog)', 'wee-builder-pro' ),
					'custom'  => __( 'A custom query', 'wee-builder-pro' ),
				),
				'default' => 'custom',
			),
			array(
				'key'     => 'template',
				'label'   => __( 'Loop item template', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => self::template_options(),
				'default' => '0',
			),
			array(
				'key'     => 'postType',
				'label'   => __( 'Post type', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => self::post_type_options(),
				'default' => 'post',
			),
			array(
				'key'     => 'number',
				'label'   => __( 'Number of posts', 'wee-builder-pro' ),
				'type'    => 'number',
				'min'     => 1,
				'max'     => self::MAX_POSTS,
				'step'    => 1,
				'default' => 6,
			),
			array(
				'key'     => 'offset',
				'label'   => __( 'Skip the first posts', 'wee-builder-pro' ),
				'type'    => 'number',
				'min'     => 0,
				'max'     => self::MAX_POSTS,
				'step'    => 1,
				'default' => 0,
			),
			array(
				'key'     => 'orderby',
				'label'   => __( 'Order by', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'date'          => __( 'Date', 'wee-builder-pro' ),
					'modified'      => __( 'Last updated', 'wee-builder-pro' ),
					'title'         => __( 'Title', 'wee-builder-pro' ),
					'menu_order'    => __( 'Menu order', 'wee-builder-pro' ),
					'comment_count' => __( 'Comments', 'wee-builder-pro' ),
					'rand'          => __( 'Random', 'wee-builder-pro' ),
				),
				'default' => 'date',
			),
			array(
				'key'     => 'order',
				'label'   => __( 'Order', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'DESC' => __( 'Newest first', 'wee-builder-pro' ),
					'ASC'  => __( 'Oldest first', 'wee-builder-pro' ),
				),
				'default' => 'DESC',
			),
			array(
				'key'     => 'columns',
				'label'   => __( 'Columns', 'wee-builder-pro' ),
				'type'    => 'number',
				'min'     => 1,
				'max'     => 12,
				'step'    => 1,
				'default' => 3,
			),
			array(
				'key'     => 'columnsTablet',
				'label'   => __( 'Columns on tablet', 'wee-builder-pro' ),
				'type'    => 'number',
				'min'     => 1,
				'max'     => 12,
				'step'    => 1,
				'default' => '',
			),
			array(
				'key'     => 'columnsMobile',
				'label'   => __( 'Columns on mobile', 'wee-builder-pro' ),
				'type'    => 'number',
				'min'     => 1,
				'max'     => 12,
				'step'    => 1,
				'default' => '',
			),
			array(
				'key'     => 'gap',
				'label'   => __( 'Gap', 'wee-builder-pro' ),
				'type'    => 'number',
				'min'     => 0,
				'max'     => 80,
				'step'    => 2,
				'unit'    => 'px',
				'default' => 24,
			),
			array(
				'key'     => 'accentField',
				'label'   => __( 'Accent colour from custom field', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => '',
			),
			array(
				'key'     => 'filterTaxonomy',
				'label'   => __( 'Filter tabs by taxonomy (slug, e.g. category)', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => '',
			),
			array(
				'key'     => 'lines',
				'label'   => __( 'Hairlines between items', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
			// wee-patch-899: equal height cards.
			array(
				'key'     => 'equalHeight',
				'label'   => __( 'Equal height cards', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
			array(
				'key'     => 'stickyFilter',
				'label'   => __( 'Keep the filter tabs stuck to the top while scrolling', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
			array(
				'key'     => 'paginate',
				'label'   => __( 'Show pagination (current page only)', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			array(
				'key'     => 'empty',
				'label'   => __( 'Text when there are no posts', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => __( 'Nothing found.', 'wee-builder-pro' ),
			),
		);

		// wee-patch-1454: panel groups. Subclasses (Product Loop) lay out their own.
		if ( self::class !== get_class( $this ) || ! method_exists( self::class, 'panel_layout' ) ) {
			return $panel;
		}

		$help = array(
			'source' => __( 'Current page follows the archive, search or blog being viewed.', 'wee-builder-pro' ),
			'paginate' => __( 'Current page only.', 'wee-builder-pro' ),
			'accentField' => __( 'Custom field holding each accent colour.', 'wee-builder-pro' ),
			'filterTaxonomy' => __( 'Slug, e.g. category. Empty = no tabs.', 'wee-builder-pro' ),
		);
		foreach ( $panel as $i => $field ) {
			if ( isset( $help[ $field['key'] ] ) ) {
				$panel[ $i ]['help'] = $help[ $field['key'] ];
			}
			if ( 'source' === $field['key'] ) {
				$panel[ $i ]['options'] = array( 'current' => __( 'Current page', 'wee-builder-pro' ), 'custom' => __( 'Custom query', 'wee-builder-pro' ) );
			}
			if ( 'template' === $field['key'] ) {
				$panel[ $i ]['options']['0'] = __( 'Default', 'wee-builder-pro' );
			}
		}

		return self::panel_layout(
			$panel,
			array(
				__( 'Posts', 'wee-builder-pro' ) => array(
					'source' => array( 1, '' ),
					'template' => array( 1, __( 'Item template', 'wee-builder-pro' ) ),
					'postType' => array( 1, '' ),
					'number' => array( 2, __( 'How many', 'wee-builder-pro' ) ),
					'offset' => array( 2, __( 'Skip first', 'wee-builder-pro' ) ),
					'orderby' => array( 1, '' ),
					'order' => array( 1, '' ),
				),
				__( 'Layout and paging', 'wee-builder-pro' ) => array(
					'columns' => array( 3, '' ),
					'columnsTablet' => array( 3, __( 'Tablet', 'wee-builder-pro' ) ),
					'columnsMobile' => array( 3, __( 'Mobile', 'wee-builder-pro' ) ),
					'paginate' => array( 1, __( 'Pagination', 'wee-builder-pro' ) ),
					'empty' => array( 1, __( 'Empty text', 'wee-builder-pro' ) ),
					'accentField' => array( 1, __( 'Accent field', 'wee-builder-pro' ) ),
				),
				__( 'Filter tabs', 'wee-builder-pro' ) => array(
					'filterTaxonomy' => array( 1, __( 'Taxonomy', 'wee-builder-pro' ) ),
					'stickyFilter' => array( 1, __( 'Stick while scrolling', 'wee-builder-pro' ) ),
				),
				__( 'Design', 'wee-builder-pro' ) => array(
					'gap' => array( 1, '' ),
					'equalHeight' => array( 1, '' ),
					'lines' => array( 1, __( 'Lines between items', 'wee-builder-pro' ) ),
				),
			)
		);
	}

	/**
	 * The posts to list.
	 *
	 * @param array<string,mixed> $node Node.
	 * @return array{posts:array<int,\WP_Post>,pages:int,paged:int}
	 */
	public function posts( array $node ): array {
		$number = $this->content( $node, 'number' );
		$number = is_numeric( $number ) ? max( 1, min( self::MAX_POSTS, (int) $number ) ) : 6;
		$offset = $this->content( $node, 'offset' );
		$offset = is_numeric( $offset ) ? max( 0, min( self::MAX_POSTS, (int) $offset ) ) : 0;

		if ( 'current' === $this->string( $node, 'source' ) && ! Scope::is_preview() ) {
			global $wp_query;

			$posts = $wp_query instanceof WP_Query ? array_values( array_filter( $wp_query->posts, static fn( $p ): bool => $p instanceof \WP_Post ) ) : array();

			return array(
				'posts' => array_slice( $posts, 0, self::MAX_POSTS ),
				'pages' => $wp_query instanceof WP_Query ? (int) $wp_query->max_num_pages : 1,
				'paged' => max( 1, (int) get_query_var( 'paged' ) ),
			);
		}

		$types   = self::post_type_options();
		$type    = $this->string( $node, 'postType' );
		$orderby = $this->string( $node, 'orderby' );
		$order   = 'ASC' === $this->string( $node, 'order' ) ? 'ASC' : 'DESC';

		$query = new WP_Query(
			array(
				'post_type'           => isset( $types[ $type ] ) ? $type : 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => $number,
				'offset'              => $offset,
				'orderby'             => in_array( $orderby, array( 'date', 'modified', 'title', 'menu_order', 'comment_count', 'rand' ), true ) ? $orderby : 'date',
				'order'               => $order,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);

		return array(
			'posts' => array_values( $query->posts ),
			'pages' => 1,
			'paged' => 1,
		);
	}

	public function render( array $node, string $children_html ): string {
		if ( self::$depth > 0 ) {
			return '';
		}

		$found = $this->posts( $node );

		// wee-patch-1395: the card being edited is shown once, in its first grid.
		$card   = (int) $this->string( $node, 'template' );
		$edited = $card > 0 && ! self::$card_placed && class_exists( '\WeeBuilder\Canvas\PagePreview' ) && \WeeBuilder\Canvas\PagePreview::is_target( $card );

		if ( $edited ) {
			$shown = \WeeBuilderPro\Frontend\CanvasHost::post( $card );

			if ( $shown ) {
				$found['posts']    = array( $shown );
				self::$card_placed = true;
			} else {
				$edited = false;
			}
		}

		if ( array() === $found['posts'] ) {
			return '<div class="wee-loop-grid wee-loop-grid--empty">' . esc_html( $this->string( $node, 'empty' ) ) . '</div>';
		}

		$template = (int) $this->string( $node, 'template' );
		$template = $edited || ( $template > 0 && PostType::NAME === get_post_type( $template ) && 'publish' === get_post_status( $template ) && Document::is_enabled( $template ) ) ? $template : 0;
		$columns  = $this->content( $node, 'columns' );
		$columns  = is_numeric( $columns ) ? max( 1, min( 12, (int) $columns ) ) : 3;
		$cols_t   = $this->content( $node, 'columnsTablet' );
		$cols_t   = is_numeric( $cols_t ) ? max( 1, min( 12, (int) $cols_t ) ) : 0;
		$cols_m   = $this->content( $node, 'columnsMobile' );
		$cols_m   = is_numeric( $cols_m ) ? max( 1, min( 12, (int) $cols_m ) ) : 0;
		$gap      = $this->content( $node, 'gap' );
		$gap      = is_numeric( $gap ) ? max( 0, min( 80, (int) $gap ) ) : 24;

		++self::$depth;

		try {
			$cards  = '';
			$accent = trim( $this->string( $node, 'accentField' ) );
			$index  = 0;
			$ftax   = sanitize_key( $this->string( $node, 'filterTaxonomy' ) );
			$ftax   = '' !== $ftax && taxonomy_exists( $ftax ) ? $ftax : '';
			$fterms = array();
			$skinned = false;

			foreach ( $found['posts'] as $post ) {
				++$index;
				$inner = Scope::in_loop(
					$post,
					fn(): string => $template > 0 ? Frontend::embed( $template, true ) : $this->card( $post ),
					$index
				);

				$style = '--wee-i:' . $index . ';';

				if ( '' !== $accent && Tags::meta_allowed( $accent, $post ) ) {
					$color = self::safe_color( get_post_meta( $post->ID, $accent, true ) );
					$style .= '' !== $color ? '--wee-accent:' . $color . ';' : '';
				}

				// wee-patch-1307: Page Options > Loop Grid of this post. Empty fields keep the card design.
				$skin    = self::item_skin( (int) $post->ID );
				$style  .= $skin['style'];
				$skinned = $skinned || '' !== $skin['classes'];

				$terms_attr = '';

				if ( '' !== $ftax ) {
					$slugs = array();

					foreach ( (array) wp_get_post_terms( $post->ID, $ftax ) as $term ) {
						if ( $term instanceof \WP_Term ) {
							$slugs[]                  = $term->slug;
							$fterms[ $term->slug ] = $term->name;
						}
					}

					$terms_attr = ' data-wee-terms="' . esc_attr( implode( ' ', $slugs ) ) . '"';
				}

				$cards .= '<article class="wee-loop-item' . $skin['classes'] . '" data-wee-index="' . $index . '" style="' . esc_attr( $style ) . '"' . $terms_attr . '>' . $inner . '</article>';
			}
		} finally {
			--self::$depth;
		}

		$lines = true === $this->content( $node, 'lines' );
		$html  = ( $skinned ? self::skin_css( $template ) : '' ) . self::filter_bar( $fterms, true === $this->content( $node, 'stickyFilter' ) ) . self::grid_css() . '<div class="wee-loop-grid' . ( $lines ? ' wee-loop-grid--lines' : '' ) . ( true === $this->content( $node, 'equalHeight' ) ? ' wee-loop-grid--equal' : '' ) . ( $columns >= 6 ? ' wee-loop-grid--dense' : '' ) . '" style="--wee-cols:' . $columns . ( $cols_t ? ';--wee-cols-t:' . $cols_t : '' ) . ( $cols_m ? ';--wee-cols-m:' . $cols_m : '' ) . ';gap:' . $gap . 'px">' . $cards . '</div>';

		if ( true === $this->content( $node, 'paginate' ) && 'current' === $this->string( $node, 'source' ) && $found['pages'] > 1 && ! Scope::is_preview() ) {
			$links = paginate_links(
				array(
					'total'   => $found['pages'],
					'current' => $found['paged'],
					'type'    => 'list',
				)
			);

			if ( is_string( $links ) && '' !== $links ) {
				$html .= self::base_css() . '<nav class="wee-loop-pagination" aria-label="' . esc_attr__( 'Pagination', 'wee-builder-pro' ) . '">' . $links . '</nav>';
			}
		}

		return $html;
	}

	/**
	 * wee-patch-1307: what a post's "Loop Grid" Page Options add to its card.
	 *
	 * @return array{style:string,classes:string}
	 */
	private static function item_skin( int $post_id ): array {
		$options = get_post_meta( $post_id, 'weelloow_page_options', true );
		$options = is_array( $options ) ? $options : array();
		$color   = self::safe_color( $options['lg_color'] ?? '' );
		$style   = '' !== $color ? '--wee-accent:' . $color . ';' : '';
		$classes = '';

		// wee-patch-1450: the title highlight has its own color; empty keeps the Card Color.
		$highlight = self::safe_color( $options['lg_hl_color'] ?? '' );
		$style    .= '' !== $highlight ? '--wee-hl:' . $highlight . ';' : '';

		foreach ( array( 'logo', 'bg' ) as $part ) {
			$url = esc_url_raw( (string) ( $options[ 'lg_' . $part ] ?? '' ) );

			if ( '' !== $url ) {
				$style   .= '--wee-loop-' . $part . ':url("' . str_replace( array( '"', '\\' ), array( '%22', '%5C' ), $url ) . '");';
				$classes .= ' wee-loop-item--' . $part;
			}
		}

		return array(
			'style'   => $style,
			'classes' => $classes,
		);
	}

	/**
	 * wee-patch-1307: where the logo and background go in a card design. The containers holding the
	 * "first letter of the title" tag are used: the first is the picture area, the last the logo tile.
	 */
	private static function skin_css( int $template ): string {
		static $printed = array();

		if ( $template <= 0 || isset( $printed[ $template ] ) ) {
			return '';
		}

		$printed[ $template ] = true;
		$document             = Document::load( $template );
		$root                 = is_array( $document['root'] ?? null ) ? $document['root'] : array();
		$spots                = array();
		self::initial_spots( $root, '', $spots );

		$pick = static fn( string $id ): string => '.' . Renderer::NODE_CLASS_PREFIX . preg_replace( '/[^A-Za-z0-9_-]/', '', $id );
		$area = $spots ? $spots[0]['container'] : (string) ( $root[0]['id'] ?? '' );
		$css  = '';

		// wee-patch-1433: a one-tile card paints its column instead, so no square layer shows behind rounded corners.
		if ( '' !== $area && 1 !== count( $spots ) ) {
			$css .= '.wee-loop-item--bg ' . $pick( $area ) . '{background-image:var(--wee-loop-bg)!important;background-size:cover!important;background-position:center!important;background-repeat:no-repeat!important}';
		}

		if ( $spots ) {
			$tile = $spots[ count( $spots ) - 1 ];
			// wee-patch-1409: the logo goes over the tile; a column colour inside the container hid a container background.
			$box  = '.wee-loop-item--logo ' . $pick( $tile['container'] );
			// wee-patch-1433: the logo takes the corners of whichever box is rounded: the container or its column.
			if ( ! self::has_radius( $root, $tile['container'] ) ) {
				$box .= ' > .wee-column';
			}
			$css .= $box . '{position:relative!important}';
			$css .= $box . '::after{content:"";position:absolute;inset:0;background:var(--wee-loop-logo) center/contain no-repeat;border-radius:inherit;pointer-events:none}';

			// A card with one tile only: its Background Image shows when it has no logo.
			if ( 1 === count( $spots ) ) {
				$css .= '.wee-loop-item--bg:not(.wee-loop-item--logo) ' . $pick( $area ) . ' > .wee-column{background-image:var(--wee-loop-bg)!important;background-size:cover!important;background-position:center!important}';
				$css .= '.wee-loop-item--bg ' . $pick( $spots[0]['node'] ) . '{visibility:hidden}';
			}
			$css .= '.wee-loop-item--logo ' . $pick( $tile['node'] ) . '{visibility:hidden}';

			if ( count( $spots ) > 1 ) {
				$css .= '.wee-loop-item--bg ' . $pick( $spots[0]['node'] ) . '{visibility:hidden}';
			}
		}

		return '' !== $css ? '<style>' . $css . '</style>' : '';
	}

	/**
	 * wee-patch-1433: whether the node with this id sets its own corner radius.
	 *
	 * @param array<int,mixed> $nodes Nodes.
	 */
	private static function has_radius( array $nodes, string $id ): bool {
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}

			if ( ( $node['id'] ?? '' ) === $id ) {
				return ! empty( $node['style']['desktop']['borderRadius'] );
			}

			if ( is_array( $node['children'] ?? null ) && self::has_radius( $node['children'], $id ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param array<int,mixed>                              $nodes     Nodes.
	 * @param string                                        $container Nearest container id.
	 * @param array<int,array{container:string,node:string}> $spots     Found, in page order.
	 */
	private static function initial_spots( array $nodes, string $container, array &$spots ): void {
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}

			$inside   = 'container' === ( $node['type'] ?? '' ) ? (string) ( $node['id'] ?? '' ) : $container;
			$bindings = is_array( $node['advanced']['dynamic'] ?? null ) ? $node['advanced']['dynamic'] : array();

			foreach ( $bindings as $binding ) {
				if ( is_array( $binding ) && 'title_initial' === ( $binding['tag'] ?? '' ) && '' !== $inside ) {
					$spots[] = array(
						'container' => $inside,
						'node'      => (string) ( $node['id'] ?? '' ),
					);
					break;
				}
			}

			if ( is_array( $node['children'] ?? null ) ) {
				self::initial_spots( $node['children'], $inside, $spots );
			}
		}
	}

	/**
	 * Filter tabs: All + one button per term; the first call also prints the small script and styles.
	 *
	 * @param array<string,string> $terms slug => name.
	 */
	/**
	 * Responsive columns and the hairline variant; printed once per page.
	 */
	private static function grid_css(): string {
		static $printed = false;

		if ( $printed ) {
			return '';
		}

		$printed = true;

		return '<style>.wee-loop-grid{display:grid;grid-template-columns:repeat(var(--wee-cols,3),minmax(0,1fr))}'
			. '.wee-loop-grid--equal>.wee-loop-item{display:flex}.wee-loop-grid--equal>.wee-loop-item>.wee-builder{display:flex;flex:1;min-width:0}.wee-loop-grid--equal>.wee-loop-item>.wee-builder>*{flex:1;min-width:0}'
			. '.wee-loop-grid--lines{border-top:1px solid var(--wee-color-line,#2a2b30);border-left:1px solid var(--wee-color-line,#2a2b30)}'
			. '.wee-loop-grid--lines>.wee-loop-item{border-right:1px solid var(--wee-color-line,#2a2b30);border-bottom:1px solid var(--wee-color-line,#2a2b30);min-width:0}'
			. '.wee-loop-grid--lines a.wee-column:hover{transform:none}'
			. '[data-wee-filter][data-sticky]{position:sticky;top:var(--wee-sticky-top,49px);z-index:5;margin:0;padding:8px 12px;border:1px solid var(--wee-color-line,#2a2b30);border-bottom:0;background:color-mix(in srgb,var(--wee-color-bg,#121316) 70%,transparent);-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px)}'
			. '@media(max-width:1024px){.wee-loop-grid{grid-template-columns:repeat(var(--wee-cols-t,min(var(--wee-cols,3),2)),minmax(0,1fr))}.wee-loop-grid--dense{grid-template-columns:repeat(6,80px);justify-content:start}}'
			. '@media(max-width:640px){.wee-loop-grid{grid-template-columns:repeat(var(--wee-cols-m,1),minmax(0,1fr))}.wee-loop-grid--dense{grid-template-columns:repeat(4,72px);justify-content:start;gap:12px!important}}</style>';
	}

	private static function filter_bar( array $terms, bool $sticky = false ): string {
		static $printed = false;

		if ( array() === $terms ) {
			return '';
		}

		$bar = '<div class="wee-loop-filter" data-wee-filter' . ( $sticky ? ' data-sticky="1"' : '' ) . ' role="group" aria-label="' . esc_attr__( 'Filter', 'wee-builder-pro' ) . '"><button type="button" data-term="*" aria-pressed="true">' . esc_html__( 'All', 'wee-builder-pro' ) . '</button>';

		foreach ( $terms as $slug => $name ) {
			$bar .= '<button type="button" data-term="' . esc_attr( (string) $slug ) . '" aria-pressed="false">' . esc_html( (string) $name ) . '</button>';
		}

		$bar .= '</div>';

		if ( ! $printed ) {
			$printed = true;
			$bar    .= '<style>.wee-loop-filter{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 20px}.wee-loop-filter button{font:inherit;font-size:12px;letter-spacing:.08em;text-transform:uppercase;padding:8px 14px;border:1px solid currentColor;border-radius:8px;background:transparent;color:inherit;cursor:pointer;opacity:.7}.wee-loop-filter button[aria-pressed=true]{opacity:1;background:var(--wee-color-text,#fff);border-color:var(--wee-color-text,#fff);color:var(--wee-color-bg,#000)}.wee-loop-filter button:focus-visible{outline:2px solid currentColor;outline-offset:2px}.wee-loop-item[hidden]{display:none}</style>'
				. '<script>(function(){document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-wee-filter] button");if(!b){return}var bar=b.parentNode,g=bar.nextElementSibling,t=b.getAttribute("data-term");while(g&&!g.classList.contains("wee-loop-grid")){g=g.nextElementSibling}if(!g){return}bar.querySelectorAll("button").forEach(function(x){x.setAttribute("aria-pressed",x===b?"true":"false")});g.querySelectorAll(".wee-loop-item").forEach(function(i){i.hidden=!(t==="*"||(" "+(i.getAttribute("data-wee-terms")||"")+" ").indexOf(" "+t+" ")>-1)})})})();</script>';
		}

		return $bar;
	}

	/**
	 * A colour that is safe inside a style attribute: #hex, rgb(a)() or hsl(a)(); anything else is dropped.
	 *
	 * @param mixed $value Raw custom field value.
	 */
	public static function safe_color( mixed $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$value = trim( $value );

		if ( 1 === preg_match( '/\A#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})\z/', $value ) ) {
			return $value;
		}

		if ( 1 === preg_match( '/\A(?:rgb|hsl)a?\(\s*[0-9.%]+(?:\s*[, \/]\s*[0-9.%]+(?:deg)?){2,3}\s*\)\z/', $value ) ) {
			return $value;
		}

		return '';
	}

	/**
	 * The card used when no loop item template is chosen.
	 *
	 * @param \WP_Post $post Post.
	 */
	protected function card( \WP_Post $post ): string {
		$thumb = has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, 'medium_large' ) : '';

		return '<a class="wee-loop-card" href="' . esc_url( (string) get_permalink( $post ) ) . '">'
			. $thumb
			. '<span class="wee-loop-card__title">' . esc_html( get_the_title( $post ) ) . '</span></a>';
	}

	/** wee-patch-1380: these settings are on the Style tab (the split Avada makes). */
	public function look_fields(): array {
		return array( 'gap', 'equalHeight', 'lines' );
	}
}
