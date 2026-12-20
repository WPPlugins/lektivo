<?php
/**
 * Course difficulty level range (from taxonomy term + optional to meta).
 *
 * @package Lektivo
 */

declare( strict_types=1 );

namespace Lektivo;

use Lektivo\Taxonomies\Difficulty;

/**
 * Resolves from/to difficulty for courses, display labels, and filter matching.
 *
 * @since 1.4.0
 */
final class CourseDifficulty {

	/**
	 * Post meta storing the optional upper (to) difficulty term ID.
	 *
	 * @since 1.4.0
	 */
	public const META_TO = '_lektivo_course_difficulty_to';

	/**
	 * Returns the course "from" difficulty term (lowest sort order when several are assigned).
	 *
	 * @since 1.4.0
	 * @param int $post_id Course post ID.
	 * @return \WP_Term|null
	 */
	public static function get_from_term( int $post_id ): ?\WP_Term {
		$terms = get_the_terms( $post_id, 'lektivo_difficulty' );
		if ( ! is_array( $terms ) || array() === $terms ) {
			return null;
		}

		$sorted = self::sort_terms_by_sort_order( $terms );

		return $sorted[0];
	}

	/**
	 * Returns the stored "to" difficulty term ID when valid.
	 *
	 * @since 1.4.0
	 * @param int $post_id Course post ID.
	 * @return int
	 */
	public static function get_to_term_id( int $post_id ): int {
		$to_id = (int) get_post_meta( $post_id, self::META_TO, true );
		if ( $to_id <= 0 ) {
			return 0;
		}

		$term = get_term( $to_id, 'lektivo_difficulty' );
		if ( ! $term instanceof \WP_Term ) {
			return 0;
		}

		return (int) $term->term_id;
	}

	/**
	 * Returns the from difficulty term ID, or 0 when unset.
	 *
	 * @since 1.4.0
	 * @param int $post_id Course post ID.
	 * @return int
	 */
	public static function get_from_term_id( int $post_id ): int {
		$from = self::get_from_term( $post_id );

		return null === $from ? 0 : (int) $from->term_id;
	}

	/**
	 * Display label: single level name or a from–to range.
	 *
	 * @since 1.4.0
	 * @param int $post_id Course post ID.
	 * @return string
	 */
	/**
	 * Footer markup for difficulty: linked term list, range with two links.
	 *
	 * Single-level output matches {@see get_the_term_list()} for this taxonomy.
	 *
	 * @since 1.4.0
	 * @param int $post_id Course post ID.
	 * @return string HTML or empty string when no level is set.
	 */
	public static function get_footer_term_list_markup( int $post_id ): string {
		$from = self::get_from_term( $post_id );
		if ( null === $from ) {
			return '';
		}

		$to_id = self::get_to_term_id( $post_id );
		if ( $to_id <= 0 || $to_id === (int) $from->term_id ) {
			$list = get_the_term_list(
				$post_id,
				'lektivo_difficulty',
				'<p class="lektivo-terms">',
				', ',
				'</p>'
			);
			if ( is_wp_error( $list ) || ! is_string( $list ) ) {
				return '';
			}

			return $list;
		}

		$to = get_term( $to_id, 'lektivo_difficulty' );
		if ( ! $to instanceof \WP_Term ) {
			$list = get_the_term_list(
				$post_id,
				'lektivo_difficulty',
				'<p class="lektivo-terms">',
				', ',
				'</p>'
			);
			if ( is_wp_error( $list ) || ! is_string( $list ) ) {
				return '';
			}

			return $list;
		}

		$from_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( get_term_link( $from ) ),
			esc_html( $from->name )
		);
		$to_link   = sprintf(
			'<a href="%s">%s</a>',
			esc_url( get_term_link( $to ) ),
			esc_html( $to->name )
		);
		$separator = esc_html( __( ' – ', 'lektivo' ) );

		return '<p class="lektivo-terms">' . $from_link . $separator . $to_link . '</p>';
	}

	/**
	 * Adds a {@see posts_clauses} filter so difficulty archive filters scan all matching posts.
	 *
	 * @since 1.4.0
	 * @param int $filter_term_id Selected difficulty term ID.
	 * @return \Closure Removable filter callback.
	 */
	public static function build_posts_clauses_filter( int $filter_term_id ): \Closure {
		return static function ( array $clauses, \WP_Query $query ) use ( $filter_term_id ): array {
			$query_term = (int) $query->get( 'lektivo_difficulty_filter_term' );
			if ( $query_term !== $filter_term_id || $filter_term_id <= 0 ) {
				return $clauses;
			}

			global $wpdb;

			$filter_order = Difficulty::get_sort_order( $filter_term_id );
			$meta_to      = self::META_TO;
			$meta_sort    = '_lektivo_difficulty_sort_order';

			$clauses['join'] .= " LEFT JOIN (
				SELECT tr.object_id AS post_id, MIN( COALESCE( CAST( tm.meta_value AS UNSIGNED ), 0 ) ) AS from_sort
				FROM {$wpdb->term_relationships} AS tr
				INNER JOIN {$wpdb->term_taxonomy} AS tt
					ON tr.term_taxonomy_id = tt.term_taxonomy_id
					AND tt.taxonomy = 'lektivo_difficulty'
				LEFT JOIN {$wpdb->termmeta} AS tm
					ON tt.term_id = tm.term_id
					AND tm.meta_key = '{$meta_sort}'
				GROUP BY tr.object_id
			) AS lektivo_diff_from ON lektivo_diff_from.post_id = {$wpdb->posts}.ID
			LEFT JOIN {$wpdb->postmeta} AS lektivo_diff_to_pm
				ON lektivo_diff_to_pm.post_id = {$wpdb->posts}.ID
				AND lektivo_diff_to_pm.meta_key = '{$meta_to}'
			LEFT JOIN {$wpdb->termmeta} AS lektivo_diff_to_tm
				ON lektivo_diff_to_tm.term_id = CAST( lektivo_diff_to_pm.meta_value AS UNSIGNED )
				AND lektivo_diff_to_tm.meta_key = '{$meta_sort}'";

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $filter_order is an integer from absint path.
			$clauses['where'] .= $wpdb->prepare(
				' AND lektivo_diff_from.from_sort IS NOT NULL
				AND lektivo_diff_from.from_sort <= %d
				AND COALESCE( CAST( lektivo_diff_to_tm.meta_value AS UNSIGNED ), lektivo_diff_from.from_sort ) >= %d',
				$filter_order,
				$filter_order
			);

			return $clauses;
		};
	}

	/**
	 * Display label: single level name or a from–to range (plain text).
	 *
	 * @since 1.4.0
	 * @param int $post_id Course post ID.
	 * @return string
	 */
	public static function get_display_name( int $post_id ): string {
		$from = self::get_from_term( $post_id );
		if ( null === $from ) {
			return '';
		}

		$to_id = self::get_to_term_id( $post_id );
		if ( $to_id <= 0 || $to_id === (int) $from->term_id ) {
			return (string) $from->name;
		}

		$to = get_term( $to_id, 'lektivo_difficulty' );
		if ( ! $to instanceof \WP_Term ) {
			return (string) $from->name;
		}

		return (string) $from->name
			. __( ' – ', 'lektivo' )
			. (string) $to->name;
	}

	/**
	 * Sort order used for category_difficulty sorting (from level).
	 *
	 * @since 1.4.0
	 * @param int $post_id Course post ID.
	 * @return int
	 */
	public static function get_from_sort_order( int $post_id ): int {
		$from = self::get_from_term( $post_id );
		if ( null === $from ) {
			return 999;
		}

		return Difficulty::get_sort_order( (int) $from->term_id );
	}

	/**
	 * Whether a filter term falls within the course difficulty range (inclusive).
	 *
	 * @since 1.4.0
	 * @param int $post_id          Course post ID.
	 * @param int $filter_term_id   Selected difficulty filter term ID.
	 * @return bool
	 */
	public static function matches_difficulty_filter( int $post_id, int $filter_term_id ): bool {
		if ( $filter_term_id <= 0 ) {
			return true;
		}

		$from_order   = self::get_from_sort_order( $post_id );
		$to_order     = self::get_to_sort_order( $post_id );
		$filter_order = Difficulty::get_sort_order( $filter_term_id );

		return $filter_order >= $from_order && $filter_order <= $to_order;
	}

	/**
	 * Persists from (taxonomy) and optional to (meta) difficulty for a course.
	 *
	 * @since 1.4.0
	 * @param int $post_id        Course post ID.
	 * @param int $from_term_id   From difficulty term ID (0 clears).
	 * @param int $to_term_id     To difficulty term ID (0 or same as from clears meta).
	 * @return void
	 */
	public static function save_difficulty_range( int $post_id, int $from_term_id, int $to_term_id ): void {
		if ( $from_term_id <= 0 ) {
			wp_set_object_terms( $post_id, array(), 'lektivo_difficulty', false );
			delete_post_meta( $post_id, self::META_TO );
			return;
		}

		wp_set_object_terms( $post_id, array( $from_term_id ), 'lektivo_difficulty', false );

		if ( $to_term_id <= 0 || $to_term_id === $from_term_id ) {
			delete_post_meta( $post_id, self::META_TO );
			return;
		}

		$from_order = Difficulty::get_sort_order( $from_term_id );
		$to_order   = Difficulty::get_sort_order( $to_term_id );
		if ( $to_order < $from_order ) {
			delete_post_meta( $post_id, self::META_TO );
			return;
		}

		update_post_meta( $post_id, self::META_TO, $to_term_id );
	}

	/**
	 * Upper bound sort order for filters (from when to is unset).
	 *
	 * @since 1.4.0
	 * @param int $post_id Course post ID.
	 * @return int
	 */
	private static function get_to_sort_order( int $post_id ): int {
		$to_id = self::get_to_term_id( $post_id );
		if ( $to_id <= 0 ) {
			return self::get_from_sort_order( $post_id );
		}

		return Difficulty::get_sort_order( $to_id );
	}

	/**
	 * Orders difficulty terms by configured sort order (easy → hard).
	 *
	 * @since 1.4.0
	 * @param array<int, \WP_Term> $terms Assigned difficulty terms.
	 * @return array<int, \WP_Term>
	 */
	private static function sort_terms_by_sort_order( array $terms ): array {
		usort(
			$terms,
			static function ( \WP_Term $a, \WP_Term $b ): int {
				$order_a = Difficulty::get_sort_order( (int) $a->term_id );
				$order_b = Difficulty::get_sort_order( (int) $b->term_id );
				if ( $order_a !== $order_b ) {
					return $order_a - $order_b;
				}

				return (int) $a->term_id - (int) $b->term_id;
			}
		);

		return $terms;
	}
}
