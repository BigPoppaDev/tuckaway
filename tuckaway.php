<?php
/**
 * Plugin Name:       Tuckaway – Hide Title, Featured Image & Post Meta
 * Description:       Hide the title, featured image, or author and date on any single post or page, one checkbox each. Works with classic and block themes.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            BigPoppaDev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tuckaway
 *
 * @package Tuckaway
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TUCKAWAY_VERSION', '1.0.0' );
define( 'TUCKAWAY_FILE', __FILE__ );
define( 'TUCKAWAY_DIR', plugin_dir_path( __FILE__ ) );

require_once TUCKAWAY_DIR . 'includes/functions.php';
require_once TUCKAWAY_DIR . 'includes/class-tuckaway-frontend.php';

add_action( 'init', 'tuckaway_register_meta' );

add_action(
	'plugins_loaded',
	static function () {
		( new Tuckaway_Frontend() )->hooks();

		if ( is_admin() ) {
			require_once TUCKAWAY_DIR . 'includes/class-tuckaway-admin.php';
			require_once TUCKAWAY_DIR . 'includes/class-tuckaway-tools.php';
			( new Tuckaway_Admin() )->hooks();
			( new Tuckaway_Tools() )->hooks();
		}
	}
);
