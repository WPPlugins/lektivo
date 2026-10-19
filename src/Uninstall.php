<?php
/**
 * Plugin uninstall cleanup.
 *
 * Hooked to Freemius `after_uninstall` so Freemius can report the uninstall
 * event. WordPress-style root `uninstall.php` must not ship in the package.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

namespace Lektivo;

/**
 * Removes Lektivo data when the plugin is deleted.
 *
 * @since 1.0.1
 */
final class Uninstall {

	/**
	 * Custom post types owned by Lektivo.
	 *
	 * @since 1.0.1
	 * @var list<string>
	 */
	private const POST_TYPES = array(
		'lektivo_course',
		'lektivo_instructor',
		'lektivo_location',
		'lektivo_schedule',
		'lektivo_testimonial',
	);

	/**
	 * Taxonomies owned by Lektivo.
	 *
	 * @since 1.0.1
	 * @var list<string>
	 */
	private const TAXONOMIES = array(
		'lektivo_course_category',
		'lektivo_difficulty',
		'lektivo_style',
		'lektivo_semester',
	);

	/**
	 * Removes all Lektivo data from the database.
	 *
	 * Deletes custom post types and their meta, custom taxonomies and their
	 * term meta, and plugin options. Safe to call more than once.
	 *
	 * @since 1.0.1
	 * @return void
	 */
	public static function run(): void {
		global $wpdb;

		foreach ( self::POST_TYPES as $post_type ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$post_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} WHERE post_type = %s",
					$post_type
				)
			);

			foreach ( $post_ids as $post_id ) {
				wp_delete_post( (int) $post_id, true );
			}
		}

		// Remove any leftover Lektivo post meta (including orphans).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
				$wpdb->esc_like( '_lektivo_' ) . '%'
			)
		);

		foreach ( self::TAXONOMIES as $taxonomy ) {
			// Taxonomies may not be registered during uninstall; register temporarily
			// so term APIs can resolve and delete them cleanly.
			register_taxonomy( $taxonomy, array() );

			$term_ids = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'fields'     => 'ids',
				)
			);

			if ( is_wp_error( $term_ids ) ) {
				continue;
			}

			foreach ( $term_ids as $term_id ) {
				wp_delete_term( (int) $term_id, $taxonomy );
			}
		}

		// Remove any leftover Lektivo term meta (including orphans).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE %s",
				$wpdb->esc_like( '_lektivo_' ) . '%'
			)
		);

		self::delete_options();

		flush_rewrite_rules();
	}

	/**
	 * Deletes Lektivo options and related transients.
	 *
	 * @since 1.0.1
	 * @return void
	 */
	public static function delete_options(): void {
		global $wpdb;

		$like_patterns = array(
			$wpdb->esc_like( 'lektivo_' ) . '%',
			$wpdb->esc_like( '_transient_lektivo_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_lektivo_' ) . '%',
			$wpdb->esc_like( '_site_transient_lektivo_' ) . '%',
			$wpdb->esc_like( '_site_transient_timeout_lektivo_' ) . '%',
		);

		foreach ( $like_patterns as $like ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$option_names = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
					$like
				)
			);

			foreach ( $option_names as $option_name ) {
				delete_option( $option_name );
			}
		}

		if ( is_multisite() ) {
			foreach ( $like_patterns as $like ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$option_names = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
						$like
					)
				);

				foreach ( $option_names as $option_name ) {
					delete_site_option( $option_name );
				}
			}
		}
	}
}
