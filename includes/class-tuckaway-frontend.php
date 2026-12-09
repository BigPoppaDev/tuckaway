<?php
/**
 * Front-end hiding.
 *
 * Three layers, so it holds up across themes:
 * 1. Block themes: the matching core blocks are not rendered.
 * 2. Classic themes: the title and featured image are removed from the output.
 * 3. A small CSS fallback, limited to the page being viewed, for leftovers
 *    such as an empty heading or a theme's author and date line.
 *
 * @package Tuckaway
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies the per-post choices on the front end.
 */
class Tuckaway_Frontend {

	/**
	 * ID of the post being viewed, or 0 when nothing should be hidden.
	 *
	 * @var int
	 */
	private $post_id = 0;

	/**
	 * Parts hidden for the post being viewed.
	 *
	 * @var array<string,bool>
	 */
	private $flags = array(
		'title' => false,
		'image' => false,
		'meta'  => false,
	);

	/**
	 * True once the document head has been printed.
	 *
	 * The featured image is left alone until then, so SEO plugins can still
	 * read it for social sharing tags.
	 *
	 * @var bool
	 */
	private $head_done = false;

	/**
	 * Registers hooks.
	 */
	public function hooks() {
		add_action( 'wp', array( $this, 'setup' ) );
	}

	/**
	 * Works out what to hide once the main query is known.
	 */
	public function setup() {
		if ( is_admin() || is_feed() || is_embed() || ! is_singular() ) {
			return;
		}

		$post_id = (int) get_queried_object_id();
		if ( ! $post_id || ! in_array( get_post_type( $post_id ), tuckaway_post_types(), true ) ) {
			return;
		}

		$flags = tuckaway_get_flags( $post_id );
		if ( ! in_array( true, $flags, true ) ) {
			return;
		}

		$this->post_id = $post_id;
		$this->flags   = $flags;

		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'styles' ), 20 );
		add_filter( 'render_block', array( $this, 'render_block' ), 10, 3 );
		add_action( 'wp_head', array( $this, 'mark_head_done' ), PHP_INT_MAX );

		if ( $flags['title'] ) {
			add_filter( 'the_title', array( $this, 'the_title' ), 10, 2 );
		}

		if ( $flags['image'] ) {
			add_filter( 'has_post_thumbnail', array( $this, 'has_post_thumbnail' ), 10, 2 );
			add_filter( 'post_thumbnail_html', array( $this, 'post_thumbnail_html' ), 10, 2 );
		}
	}

	/**
	 * Notes that the head is finished.
	 */
	public function mark_head_done() {
		$this->head_done = true;
	}

	/**
	 * Adds a body class for each hidden part.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public function body_class( $classes ) {
		foreach ( $this->flags as $part => $hidden ) {
			if ( $hidden ) {
				$classes[] = 'tuckaway-hide-' . $part;
			}
		}
		return $classes;
	}

	/**
	 * Empties the main title in classic themes.
	 *
	 * Limited to the main loop, so menus, widgets, breadcrumbs and the
	 * browser tab title keep the real title.
	 *
	 * @param string $title   Post title.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	public function the_title( $title, $post_id = 0 ) {
		if ( (int) $post_id === $this->post_id && in_the_loop() && is_main_query() ) {
			return '';
		}
		return $title;
	}

	/**
	 * Reports no featured image for the post being viewed, so themes skip
	 * their image wrapper as well.
	 *
	 * @param bool             $has_thumbnail Whether the post has a featured image.
	 * @param int|WP_Post|null $post          Post ID or object.
	 * @return bool
	 */
	public function has_post_thumbnail( $has_thumbnail, $post = null ) {
		if ( ! $this->head_done ) {
			return $has_thumbnail;
		}

		$post = get_post( $post );
		if ( $post && (int) $post->ID === $this->post_id ) {
			return false;
		}
		return $has_thumbnail;
	}

	/**
	 * Removes the featured image markup for the post being viewed.
	 *
	 * @param string $html    Image markup.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	public function post_thumbnail_html( $html, $post_id = 0 ) {
		if ( $this->head_done && (int) $post_id === $this->post_id ) {
			return '';
		}
		return $html;
	}

	/**
	 * Skips the matching core blocks in block themes.
	 *
	 * @param string        $content  Block output.
	 * @param array         $block    Parsed block.
	 * @param WP_Block|null $instance Block instance.
	 * @return string
	 */
	public function render_block( $content, $block, $instance = null ) {
		if ( empty( $block['blockName'] ) || ! $instance instanceof WP_Block ) {
			return $content;
		}

		$name = $block['blockName'];

		// Groups carry no post context, so they are judged by what is left in them.
		if ( 'core/group' === $name ) {
			return $this->flags['meta'] ? $this->tidy_group( $content, $block ) : $content;
		}

		// Blocks inside a comment belong to the comment, not the post.
		if ( isset( $instance->context['commentId'] ) ) {
			return $content;
		}

		$context_id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;
		if ( $context_id !== $this->post_id ) {
			return $content;
		}

		$map = $this->block_map();
		if ( ! isset( $map[ $name ] ) || empty( $this->flags[ $map[ $name ] ] ) ) {
			return $content;
		}

		return '';
	}

	/**
	 * Core blocks mapped to the part they belong to.
	 *
	 * @return array<string,string>
	 */
	private function block_map() {
		return array(
			'core/post-title'            => 'title',
			'core/post-featured-image'   => 'image',
			'core/post-date'             => 'meta',
			'core/post-author'           => 'meta',
			'core/post-author-name'      => 'meta',
			'core/post-author-biography' => 'meta',
			'core/avatar'                => 'meta',
		);
	}

	/**
	 * Cleans up a group once its date or author blocks are gone.
	 *
	 * Block themes often put a short separator or label next to the date
	 * and author, such as a dot or the word "by". Left alone, those would
	 * sit on the page with nothing beside them. This removes the ones at
	 * the edge of the group that were next to a hidden block, and drops
	 * the group if nothing is left in it.
	 *
	 * @param string $content Rendered group.
	 * @param array  $block   Parsed group block.
	 * @return string
	 */
	private function tidy_group( $content, $block ) {
		$map      = $this->block_map();
		$children = array();

		foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $inner ) {
			if ( empty( $inner['blockName'] ) ) {
				continue;
			}
			if ( isset( $map[ $inner['blockName'] ] ) && 'meta' === $map[ $inner['blockName'] ] ) {
				$children[] = 'hidden';
			} elseif ( 'core/paragraph' === $inner['blockName'] ) {
				$children[] = 'text';
			} else {
				$children[] = 'other';
			}
		}

		if ( ! in_array( 'hidden', $children, true ) ) {
			return $content;
		}

		// If a date or author block is still in the output, it belongs to
		// another post or a comment and was not hidden. Leave the group alone.
		if ( preg_match( '/wp-block-(post-date|post-author|avatar)/', (string) $content ) ) {
			return $content;
		}

		$leading  = $this->edge_run( $children );
		$trailing = in_array( 'other', $children, true ) ? $this->edge_run( array_reverse( $children ) ) : 0;
		for ( $i = 0; $i < $leading; $i++ ) {
			$next = $this->strip_label( (string) $content, '/^(\s*<[a-z0-9]+\b[^>]*>)\s*(<p\b[^>]*>(?:(?!<\/p>).){0,300}<\/p>)/is', '$1' );
			if ( null === $next ) {
				break;
			}
			$content = $next;
		}

		for ( $i = 0; $i < $trailing; $i++ ) {
			$next = $this->strip_label( (string) $content, '/(<p\b[^>]*>(?:(?!<\/p>).){0,300}<\/p>)\s*(<\/[a-z0-9]+>\s*)$/is', '$2' );
			if ( null === $next ) {
				break;
			}
			$content = $next;
		}

		if ( preg_match( '/^\s*<([a-z0-9]+)\b[^>]*>\s*<\/\1>\s*$/i', (string) $content ) ) {
			return '';
		}

		return (string) $content;
	}

	/**
	 * Removes one short paragraph at the edge of a group.
	 *
	 * Only a paragraph whose visible text is a few characters long counts,
	 * so real sentences are never touched.
	 *
	 * @param string $content Rendered group.
	 * @param string $pattern Pattern with the paragraph and the part to keep.
	 * @param string $keep    Which capture to keep, as $1 or $2.
	 * @return string|null New content, or null when nothing was removed.
	 */
	private function strip_label( $content, $pattern, $keep ) {
		if ( ! preg_match( $pattern, $content, $match ) ) {
			return null;
		}

		$paragraph = '$1' === $keep ? $match[2] : $match[1];
		$text      = trim( html_entity_decode( wp_strip_all_tags( $paragraph ), ENT_QUOTES, 'UTF-8' ) );
		$length    = function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
		if ( $length > 24 ) {
			return null;
		}

		$kept = '$1' === $keep ? $match[1] : $match[2];
		return str_replace( $match[0], $kept, $content );
	}

	/**
	 * Counts the short text blocks at the start of a list of children that
	 * sit in an unbroken run with at least one hidden block.
	 *
	 * @param string[] $children Each child as hidden, text or other.
	 * @return int
	 */
	private function edge_run( $children ) {
		$text   = 0;
		$hidden = false;

		foreach ( $children as $child ) {
			if ( 'other' === $child ) {
				break;
			}
			if ( 'hidden' === $child ) {
				$hidden = true;
			} else {
				++$text;
			}
		}

		return $hidden ? $text : 0;
	}

	/**
	 * Prints the CSS fallback.
	 */
	public function styles() {
		$css = $this->css();
		if ( '' === $css ) {
			return;
		}

		wp_register_style( 'tuckaway', false, array(), TUCKAWAY_VERSION );
		wp_enqueue_style( 'tuckaway' );
		wp_add_inline_style( 'tuckaway', $css );
	}

	/**
	 * Builds the CSS fallback for the post being viewed.
	 *
	 * @return string
	 */
	private function css() {
		$id    = $this->post_id;
		$extra = tuckaway_extra_selectors();
		$rules = array();

		if ( $this->flags['title'] ) {
			$selectors = array(
				'h1.entry-title',
				'h1.page-title',
				'h1.post-title',
				'h1.wp-block-post-title',
				'.page-header-title',
				// A header left with nothing but the emptied title.
				'.post-' . $id . ' .entry-header:not(:has(> *:not(h1)))',
			);
			$rules[]   = $this->rule( 'title', $selectors, $extra['title'] );
		}

		if ( $this->flags['image'] ) {
			$selectors = array(
				'.post-' . $id . ' > .post-thumbnail:empty',
				'.post-' . $id . ' .entry-header .post-thumbnail:empty',
				'.post-' . $id . ' .featured-image:empty',
			);
			$rules[]   = $this->rule( 'image', $selectors, $extra['image'] );
		}

		if ( $this->flags['meta'] ) {
			$pieces    = array(
				'.entry-header .entry-meta',
				'.entry-meta .posted-on',
				'.entry-meta .byline',
				'.entry-footer .posted-on',
				'.entry-footer .byline',
				'.post-meta',
				'.posted-on',
				'.byline',
				'.entry-byline',
			);
			$selectors = array();
			foreach ( $pieces as $piece ) {
				$selectors[] = '.post-' . $id . ' ' . $piece;
				$selectors[] = '#post-' . $id . ' ' . $piece;
			}
			$rules[] = $this->rule( 'meta', $selectors, $extra['meta'] );
		}

		return implode( "\n", array_filter( $rules ) );
	}

	/**
	 * Builds one CSS rule, scoped to this page by its body class.
	 *
	 * @param string   $part      Part name.
	 * @param string[] $selectors Built-in selectors.
	 * @param string   $extra     Extra selectors from the Tools screen.
	 * @return string
	 */
	private function rule( $part, $selectors, $extra ) {
		/**
		 * Filters the CSS selectors hidden for a part.
		 *
		 * @param string[] $selectors Selectors, without the body class.
		 * @param string   $part      title, image or meta.
		 * @param int      $post_id   Post being viewed.
		 */
		$selectors = (array) apply_filters( 'tuckaway_selectors', $selectors, $part, $this->post_id );

		if ( '' !== $extra ) {
			$selectors = array_merge( $selectors, array_map( 'trim', explode( ',', $extra ) ) );
		}

		$scoped = array();
		foreach ( $selectors as $selector ) {
			$selector = tuckaway_sanitize_selectors( $selector );
			if ( '' !== $selector ) {
				$scoped[] = 'body.tuckaway-hide-' . $part . ' ' . $selector;
			}
		}

		if ( ! $scoped ) {
			return '';
		}

		return implode( ',', $scoped ) . '{display:none!important}';
	}
}
