<?php
/**
 * Safely resolve a linked post for public display.
 *
 * @package Lektivo
 */

declare(strict_types=1);

namespace Lektivo;

/**
 * Linked-post access helper used by templates and schedule rendering.
 *
 * @since 1.2.0
 */
final class LinkedPost {

	/**
	 * Returns a linked post only when it exists, matches the expected type,
	 * and is publicly readable (publish, or current user can read_post).
	 *
	 * @since 1.2.0
	 * @param int    $post_id   Linked post ID.
	 * @param string $post_type Expected post type slug.
	 * @return \WP_Post|null
	 */
	public static function get( int $post_id, string $post_type ): ?\WP_Post {
		if ( $post_id <= 0 || '' === $post_type ) {
			return null;
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return null;
		}

		if ( $post_type !== $post->post_type ) {
			return null;
		}

		if ( 'trash' === $post->post_status || 'auto-draft' === $post->post_status ) {
			return null;
		}

		if ( 'publish' === $post->post_status ) {
			return $post;
		}

		if ( current_user_can( 'read_post', $post->ID ) ) {
			return $post;
		}

		return null;
	}
}
