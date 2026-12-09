<?php
/**
 * Shared helpers.
 *
 * @package Tuckaway
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The three things Tuckaway can hide, mapped to their post meta keys.
 *
 * @return array<string,string> Part name => meta key.
 */
function tuckaway_parts() {
	return array(
		'title' => '_tuckaway_hide_title',
		'image' => '_tuckaway_hide_image',
		'meta'  => '_tuckaway_hide_meta',
	);
}

/**
 * Post types that get the Tuckaway box.
 *
 * @return string[]
 */
function tuckaway_post_types() {
	$types = get_post_types( array( 'public' => true ), 'names' );
	unset( $types['attachment'] );

	/**
	 * Filters the post types Tuckaway works on.
	 *
	 * @param string[] $types Post type names.
	 */
	return array_values( (array) apply_filters( 'tuckaway_post_types', array_values( $types ) ) );
}

/**
 * Which parts are hidden for a post.
 *
 * @param int $post_id Post ID.
 * @return array<string,bool> Part name => hidden.
 */
function tuckaway_get_flags( $post_id ) {
	$flags = array();
	foreach ( tuckaway_parts() as $part => $key ) {
		$flags[ $part ] = (bool) get_post_meta( $post_id, $key, true );
	}

	/**
	 * Filters which parts are hidden for a post.
	 *
	 * @param array<string,bool> $flags   Part name => hidden.
	 * @param int                $post_id Post ID.
	 */
	$flags = (array) apply_filters( 'tuckaway_flags', $flags, $post_id );

	return array(
		'title' => ! empty( $flags['title'] ),
		'image' => ! empty( $flags['image'] ),
		'meta'  => ! empty( $flags['meta'] ),
	);
}

/**
 * Registers the post meta so it is typed, sanitized and permission-checked.
 */
function tuckaway_register_meta() {
	foreach ( tuckaway_post_types() as $post_type ) {
		foreach ( tuckaway_parts() as $key ) {
			register_post_meta(
				$post_type,
				$key,
				array(
					'type'              => 'boolean',
					'single'            => true,
					'default'           => false,
					'show_in_rest'      => true,
					'sanitize_callback' => 'rest_sanitize_boolean',
					'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}
}

/**
 * Cleans a list of CSS selectors typed by an administrator.
 *
 * Only selector characters are kept, so nothing typed here can close the
 * style rule or start a new one.
 *
 * @param string $value Raw input.
 * @return string Comma-separated selectors.
 */
function tuckaway_sanitize_selectors( $value ) {
	$value = wp_strip_all_tags( (string) $value );
	$value = preg_replace( '/[^A-Za-z0-9 _\-.#,>:\[\]="\'()*+~^$|]/', '', $value );
	$list  = array_filter( array_map( 'trim', explode( ',', (string) $value ) ) );

	return implode( ', ', array_slice( $list, 0, 20 ) );
}

/**
 * Extra selectors saved on the Tools screen.
 *
 * @return array<string,string> Part name => selector list.
 */
function tuckaway_extra_selectors() {
	$saved = get_option( 'tuckaway_selectors', array() );
	$out   = array();
	foreach ( array_keys( tuckaway_parts() ) as $part ) {
		$out[ $part ] = isset( $saved[ $part ] ) ? tuckaway_sanitize_selectors( $saved[ $part ] ) : '';
	}
	return $out;
}
