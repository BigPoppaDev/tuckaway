<?php
/**
 * Removes Tuckaway's data when the plugin is deleted.
 *
 * @package Tuckaway
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_post_meta_by_key( '_tuckaway_hide_title' );
delete_post_meta_by_key( '_tuckaway_hide_image' );
delete_post_meta_by_key( '_tuckaway_hide_meta' );
delete_option( 'tuckaway_selectors' );
