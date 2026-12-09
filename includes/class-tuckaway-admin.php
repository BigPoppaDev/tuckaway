<?php
/**
 * Editor box and post list labels.
 *
 * @package Tuckaway
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the Tuckaway box to the editor and saves it.
 */
class Tuckaway_Admin {

	/**
	 * Registers hooks.
	 */
	public function hooks() {
		add_action( 'add_meta_boxes', array( $this, 'add_box' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
		add_filter( 'display_post_states', array( $this, 'post_states' ), 10, 2 );
	}

	/**
	 * Checkbox labels, limited to what the post type supports.
	 *
	 * @param string $post_type Post type.
	 * @return array<string,string> Part name => label.
	 */
	private function labels( $post_type ) {
		$labels = array();

		if ( post_type_supports( $post_type, 'title' ) ) {
			$labels['title'] = __( 'Hide the title', 'tuckaway' );
		}
		if ( post_type_supports( $post_type, 'thumbnail' ) ) {
			$labels['image'] = __( 'Hide the featured image', 'tuckaway' );
		}
		$labels['meta'] = __( 'Hide the author and date', 'tuckaway' );

		return $labels;
	}

	/**
	 * Adds the box.
	 *
	 * @param string $post_type Post type.
	 */
	public function add_box( $post_type ) {
		if ( ! in_array( $post_type, tuckaway_post_types(), true ) ) {
			return;
		}

		add_meta_box(
			'tuckaway',
			__( 'Tuckaway', 'tuckaway' ),
			array( $this, 'render_box' ),
			$post_type,
			'side',
			'default'
		);
	}

	/**
	 * Prints the box.
	 *
	 * @param WP_Post $post Post being edited.
	 */
	public function render_box( $post ) {
		wp_nonce_field( 'tuckaway_save_' . $post->ID, 'tuckaway_nonce' );

		$parts = tuckaway_parts();

		echo '<p>' . esc_html__( 'On this page only:', 'tuckaway' ) . '</p>';

		foreach ( $this->labels( $post->post_type ) as $part => $label ) {
			$field = 'tuckaway_' . $part;
			printf(
				'<p><label for="%1$s"><input type="checkbox" id="%1$s" name="%1$s" value="1" %2$s /> %3$s</label></p>',
				esc_attr( $field ),
				checked( (bool) get_post_meta( $post->ID, $parts[ $part ], true ), true, false ),
				esc_html( $label )
			);
		}

		echo '<p class="description">' . esc_html__( 'Search engines, menus and the browser tab still use the title.', 'tuckaway' ) . '</p>';
	}

	/**
	 * Saves the box.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function save( $post_id, $post ) {
		if ( ! isset( $_POST['tuckaway_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['tuckaway_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'tuckaway_save_' . $post_id ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! in_array( $post->post_type, tuckaway_post_types(), true ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$parts = tuckaway_parts();

		foreach ( array_keys( $this->labels( $post->post_type ) ) as $part ) {
			if ( ! empty( $_POST[ 'tuckaway_' . $part ] ) ) {
				update_post_meta( $post_id, $parts[ $part ], 1 );
			} else {
				delete_post_meta( $post_id, $parts[ $part ] );
			}
		}
	}

	/**
	 * Shows what is hidden next to the title in the post list.
	 *
	 * @param string[] $states Post states.
	 * @param WP_Post  $post   Post object.
	 * @return string[]
	 */
	public function post_states( $states, $post ) {
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, tuckaway_post_types(), true ) ) {
			return $states;
		}

		$names = array(
			'title' => __( 'Title hidden', 'tuckaway' ),
			'image' => __( 'Image hidden', 'tuckaway' ),
			'meta'  => __( 'Author and date hidden', 'tuckaway' ),
		);

		foreach ( tuckaway_parts() as $part => $key ) {
			if ( get_post_meta( $post->ID, $key, true ) ) {
				$states[ 'tuckaway_' . $part ] = $names[ $part ];
			}
		}

		return $states;
	}
}
