<?php
/**
 * Tools screen: import from older plugins, and extra selectors.
 *
 * @package Tuckaway
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tools > Tuckaway.
 */
class Tuckaway_Tools {

	const PAGE       = 'tuckaway';
	const BATCH      = 200;
	const MAX_ROUNDS = 25;

	/**
	 * Registers hooks.
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'admin_post_tuckaway_import', array( $this, 'handle_import' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TUCKAWAY_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Older plugins whose per-page choices can be copied over.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	private function sources() {
		return array(
			'title-remover'       => array(
				'label'   => 'Title Remover',
				'old_key' => 'wptr_hide_title',
				'part'    => 'title',
				'value'   => array( '0', '' ),
				'compare' => 'NOT IN',
			),
			'hide-title'          => array(
				'label'   => 'Hide Title',
				'old_key' => 'dojodigital_toggle_title',
				'part'    => 'title',
				'value'   => array( '0', '' ),
				'compare' => 'NOT IN',
			),
			'hide-featured-image' => array(
				'label'   => 'Hide Featured Image',
				'old_key' => '_hide_featured',
				'part'    => 'image',
				'value'   => array( '1' ),
				'compare' => 'IN',
			),
		);
	}

	/**
	 * Finds posts that have a choice saved by an older plugin and no
	 * Tuckaway choice yet.
	 *
	 * @param array<string,mixed> $source One entry from sources().
	 * @param int                 $limit  How many IDs to fetch.
	 * @return WP_Query
	 */
	private function query( $source, $limit ) {
		$parts = tuckaway_parts();

		return new WP_Query(
			array(
				'post_type'              => tuckaway_post_types(),
				'post_status'            => 'any',
				'posts_per_page'         => $limit,
				'fields'                 => 'ids',
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one-off admin import.
				'meta_query'             => array(
					'relation' => 'AND',
					array(
						'key'     => $source['old_key'],
						'value'   => $source['value'],
						'compare' => $source['compare'],
					),
					array(
						'key'     => $parts[ $source['part'] ],
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
	}

	/**
	 * Adds the Tools screen.
	 */
	public function menu() {
		add_management_page(
			__( 'Tuckaway', 'tuckaway' ),
			__( 'Tuckaway', 'tuckaway' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Registers the extra selectors option.
	 */
	public function register_setting() {
		register_setting(
			'tuckaway',
			'tuckaway_selectors',
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( $this, 'sanitize_option' ),
			)
		);
	}

	/**
	 * Cleans the extra selectors before saving.
	 *
	 * @param mixed $value Submitted value.
	 * @return array<string,string>
	 */
	public function sanitize_option( $value ) {
		$clean = array();
		foreach ( array_keys( tuckaway_parts() ) as $part ) {
			$clean[ $part ] = isset( $value[ $part ] ) && is_string( $value[ $part ] ) ? tuckaway_sanitize_selectors( $value[ $part ] ) : '';
		}
		return $clean;
	}

	/**
	 * Adds a link on the Plugins screen.
	 *
	 * @param string[] $links Action links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'tools.php?page=' . self::PAGE ) ),
			esc_html__( 'Tools', 'tuckaway' )
		);
		return $links;
	}

	/**
	 * Copies choices from an older plugin. Nothing is deleted.
	 */
	public function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tuckaway' ), 403 );
		}

		check_admin_referer( 'tuckaway_import' );

		$sources = $this->sources();
		$slug    = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';

		if ( ! isset( $sources[ $slug ] ) ) {
			wp_safe_redirect( admin_url( 'tools.php?page=' . self::PAGE ) );
			exit;
		}

		$source = $sources[ $slug ];
		$parts  = tuckaway_parts();
		$done   = 0;
		$more   = 0;

		for ( $round = 0; $round < self::MAX_ROUNDS; $round++ ) {
			$query = $this->query( $source, self::BATCH );
			if ( ! $query->posts ) {
				break;
			}
			foreach ( $query->posts as $post_id ) {
				update_post_meta( (int) $post_id, $parts[ $source['part'] ], 1 );
				++$done;
			}
			$more = max( 0, (int) $query->found_posts - count( $query->posts ) );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'              => self::PAGE,
					'tuckaway_imported' => $done,
					'tuckaway_left'     => $more,
				),
				admin_url( 'tools.php' )
			)
		);
		exit;
	}

	/**
	 * Prints the Tools screen.
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$extra = tuckaway_extra_selectors();

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Tuckaway', 'tuckaway' ) . '</h1>';

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only, values are cast to integers.
		if ( isset( $_GET['tuckaway_imported'] ) ) {
			$imported = absint( $_GET['tuckaway_imported'] );
			$left     = isset( $_GET['tuckaway_left'] ) ? absint( $_GET['tuckaway_left'] ) : 0;

			echo '<div class="notice notice-success"><p>';
			echo esc_html(
				sprintf(
					/* translators: %s: number of pages. */
					_n( 'Copied the setting for %s page.', 'Copied the setting for %s pages.', $imported, 'tuckaway' ),
					number_format_i18n( $imported )
				)
			);
			if ( $left ) {
				echo ' ' . esc_html(
					sprintf(
						/* translators: %s: number of pages. */
						_n( '%s more is waiting. Run the import again.', '%s more are waiting. Run the import again.', $left, 'tuckaway' ),
						number_format_i18n( $left )
					)
				);
			}
			echo '</p></div>';
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		echo '<h2>' . esc_html__( 'Import from another plugin', 'tuckaway' ) . '</h2>';
		echo '<p>' . esc_html__( 'If you used one of these plugins, Tuckaway can copy its per-page choices. The old settings are left in place, so you can switch back.', 'tuckaway' ) . '</p>';

		echo '<table class="widefat striped" style="max-width:720px"><thead><tr>';
		echo '<th>' . esc_html__( 'Plugin', 'tuckaway' ) . '</th>';
		echo '<th>' . esc_html__( 'Pages to copy', 'tuckaway' ) . '</th>';
		echo '<th></th></tr></thead><tbody>';

		foreach ( $this->sources() as $slug => $source ) {
			$count = (int) $this->query( $source, 1 )->found_posts;

			echo '<tr><td>' . esc_html( $source['label'] ) . '</td>';
			echo '<td>' . esc_html( number_format_i18n( $count ) ) . '</td><td>';

			if ( $count ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
				wp_nonce_field( 'tuckaway_import' );
				echo '<input type="hidden" name="action" value="tuckaway_import" />';
				echo '<input type="hidden" name="source" value="' . esc_attr( $slug ) . '" />';
				submit_button( __( 'Copy settings', 'tuckaway' ), 'secondary', 'submit', false );
				echo '</form>';
			} else {
				echo esc_html__( 'Nothing to copy', 'tuckaway' );
			}

			echo '</td></tr>';
		}

		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Extra selectors', 'tuckaway' ) . '</h2>';
		echo '<p>' . esc_html__( 'Most themes need nothing here. If your theme still shows something after you tick its box, add the CSS selector for it. Separate several with commas.', 'tuckaway' ) . '</p>';

		echo '<form method="post" action="options.php">';
		settings_fields( 'tuckaway' );
		echo '<table class="form-table" role="presentation"><tbody>';

		$fields = array(
			'title' => __( 'Title', 'tuckaway' ),
			'image' => __( 'Featured image', 'tuckaway' ),
			'meta'  => __( 'Author and date', 'tuckaway' ),
		);

		foreach ( $fields as $part => $label ) {
			$id = 'tuckaway_selectors_' . $part;
			printf(
				'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="text" class="regular-text code" id="%1$s" name="tuckaway_selectors[%3$s]" value="%4$s" placeholder="%5$s" /></td></tr>',
				esc_attr( $id ),
				esc_html( $label ),
				esc_attr( $part ),
				esc_attr( $extra[ $part ] ),
				esc_attr( '.my-theme-class' )
			);
		}

		echo '</tbody></table>';
		submit_button();
		echo '</form></div>';
	}
}
