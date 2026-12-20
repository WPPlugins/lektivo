<?php
/**
 * Course archive query and filter helpers.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

namespace Lektivo;

/**
 * Builds course queries for blocks, templates and archives.
 *
 * @since 0.2.0
 */
class CourseQuery {

	/**
	 * Cached earliest schedule sort keys per course ID.
	 *
	 * @since 1.1.0
	 * @var array<int, array{day: int, time: string}|null>
	 */
	private static array $schedule_sort_key_cache = array();

	/**
	 * Queries published courses matching the given filters.
	 *
	 * Taxonomy filters are combined with AND logic. Instructor and location
	 * filters match schedules linked to the course (both apply to the same
	 * schedule row when set together).
	 *
	 * @since 0.2.0
	 * @param array{category?: int, difficulty?: int, style?: int, instructor?: int, location?: int, semester?: int} $filters Active filters.
	 * @param array<string, mixed>                                                                                   $args    Optional WP_Query overrides.
	 * @return array<int, \WP_Post>
	 */
	public static function query( array $filters, array $args = array() ): array {
		$filters = array_merge(
			array(
				'category'   => 0,
				'difficulty' => 0,
				'style'      => 0,
				'instructor' => 0,
				'location'   => 0,
				'semester'   => 0,
			),
			$filters
		);

		$schedule_course_ids = self::get_course_ids_for_schedule_filters( $filters );
		if ( is_array( $schedule_course_ids ) && empty( $schedule_course_ids ) ) {
			return array();
		}

		$query_args = array_merge(
			array(
				'post_type'      => 'lektivo_course',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			),
			$args
		);

		if ( is_array( $schedule_course_ids ) ) {
			$query_args['post__in'] = $schedule_course_ids;
		}

		$tax_query = array();

		if ( $filters['category'] > 0 ) {
			$tax_query[] = array(
				'taxonomy' => 'lektivo_course_category',
				'field'    => 'term_id',
				'terms'    => $filters['category'],
			);
		}

		$difficulty_filter = (int) $filters['difficulty'];

		if ( $filters['style'] > 0 ) {
			$tax_query[] = array(
				'taxonomy' => 'lektivo_style',
				'field'    => 'term_id',
				'terms'    => $filters['style'],
			);
		}

		if ( ! empty( $tax_query ) ) {
			if ( count( $tax_query ) > 1 ) {
				$tax_query['relation'] = 'AND';
			}
			$query_args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		$clauses_filter = null;
		if ( $difficulty_filter > 0 ) {
			$query_args['lektivo_difficulty_filter_term'] = $difficulty_filter;
			$clauses_filter                               = CourseDifficulty::build_posts_clauses_filter( $difficulty_filter );
			add_filter( 'posts_clauses', $clauses_filter, 10, 2 );
		}

		$query = new \WP_Query( $query_args );

		if ( null !== $clauses_filter ) {
			remove_filter( 'posts_clauses', $clauses_filter, 10 );
		}

		return is_array( $query->posts ) ? $query->posts : array();
	}

	/**
	 * Sorts course posts for display.
	 *
	 * @since 0.2.0
	 * @param array<int, \WP_Post> $courses  Course posts.
	 * @param string               $order_by One of title, date, category_difficulty, or schedule.
	 * @return array<int, \WP_Post>
	 */
	public static function sort_courses( array $courses, string $order_by ): array {
		if ( 'schedule' === $order_by ) {
			$course_ids = array_map(
				static fn( \WP_Post $course ): int => (int) $course->ID,
				$courses
			);
			self::prime_schedule_sort_keys( $course_ids );

			usort(
				$courses,
				static function ( \WP_Post $a, \WP_Post $b ): int {
					$key_a = self::get_schedule_sort_key( (int) $a->ID );
					$key_b = self::get_schedule_sort_key( (int) $b->ID );

					if ( null === $key_a && null === $key_b ) {
						return strcmp( $a->post_title, $b->post_title );
					}

					if ( null === $key_a ) {
						return 1;
					}

					if ( null === $key_b ) {
						return -1;
					}

					$cmp = self::compare_schedule_sort_keys( $key_a, $key_b );
					if ( 0 !== $cmp ) {
						return $cmp;
					}

					return strcmp( $a->post_title, $b->post_title );
				}
			);

			return $courses;
		}

		if ( 'date' === $order_by ) {
			usort(
				$courses,
				static fn( \WP_Post $a, \WP_Post $b ): int => strcmp(
					$b->post_date,
					$a->post_date
				)
			);

			return $courses;
		}

		if ( 'category_difficulty' === $order_by ) {
			usort(
				$courses,
				static function ( \WP_Post $a, \WP_Post $b ): int {
					$cat_a = self::get_first_term_name( $a->ID, 'lektivo_course_category' );
					$cat_b = self::get_first_term_name( $b->ID, 'lektivo_course_category' );
					$cmp   = strcmp( $cat_a, $cat_b );
					if ( 0 !== $cmp ) {
						return $cmp;
					}

					$order_a = self::get_difficulty_sort_order( $a->ID );
					$order_b = self::get_difficulty_sort_order( $b->ID );
					if ( $order_a !== $order_b ) {
						return $order_a - $order_b;
					}

					return strcmp( $a->post_title, $b->post_title );
				}
			);

			return $courses;
		}

		usort(
			$courses,
			static fn( \WP_Post $a, \WP_Post $b ): int => strcmp(
				$a->post_title,
				$b->post_title
			)
		);

		return $courses;
	}

	/**
	 * Filters course posts by lifecycle phase.
	 *
	 * @since 1.1.0
	 * @param array<int, \WP_Post> $courses Course posts.
	 * @param string               $phase   upcoming, running, past, or all.
	 * @return array<int, \WP_Post>
	 */
	public static function filter_by_lifecycle( array $courses, string $phase ): array {
		if ( 'all' === $phase ) {
			return $courses;
		}

		$allowed = array(
			CourseLifecycle::PHASE_UPCOMING,
			CourseLifecycle::PHASE_RUNNING,
			CourseLifecycle::PHASE_PAST,
		);

		if ( ! in_array( $phase, $allowed, true ) ) {
			return $courses;
		}

		return array_values(
			array_filter(
				$courses,
				static fn( \WP_Post $course ): bool => CourseLifecycle::get_course_phase( (int) $course->ID ) === $phase
			)
		);
	}

	/**
	 * Returns course IDs linked to schedules matching instructor/location filters.
	 *
	 * @since 0.2.0
	 * @param array{category: int, difficulty: int, style: int, instructor: int, location: int, semester: int} $filters Active filters.
	 * @return array<int, int>|null Null when no schedule-based filters are active.
	 */
	private static function get_course_ids_for_schedule_filters( array $filters ): ?array {
		if ( $filters['instructor'] <= 0 && $filters['location'] <= 0 && $filters['semester'] <= 0 ) {
			return null;
		}

		$meta_query = array();

		if ( $filters['instructor'] > 0 ) {
			$meta_query[] = array(
				'key'   => '_lektivo_schedule_instructor_id',
				'value' => $filters['instructor'],
				'type'  => 'NUMERIC',
			);
		}

		if ( $filters['location'] > 0 ) {
			$meta_query[] = array(
				'key'   => '_lektivo_schedule_location_id',
				'value' => $filters['location'],
				'type'  => 'NUMERIC',
			);
		}

		$query_args = array(
			'post_type'      => 'lektivo_schedule',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		);

		if ( count( $meta_query ) > 1 ) {
			$meta_query = array_merge(
				array( 'relation' => 'AND' ),
				$meta_query
			);
		}

		if ( ! empty( $meta_query ) ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Archive filter by linked schedule meta.
			$query_args['meta_query'] = $meta_query;
		}

		if ( $filters['semester'] > 0 ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Archive filter by semester term on schedules.
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => 'lektivo_semester',
					'field'    => 'term_id',
					'terms'    => $filters['semester'],
				),
			);
		}

		$schedule_ids = get_posts( $query_args );

		if ( ! is_array( $schedule_ids ) || empty( $schedule_ids ) ) {
			return array();
		}

		$course_ids = array();

		foreach ( $schedule_ids as $schedule_id ) {
			$course_id = (int) get_post_meta( (int) $schedule_id, '_lektivo_schedule_course_id', true );
			if ( $course_id > 0 ) {
				$course_ids[ $course_id ] = $course_id;
			}
		}

		return array_values( $course_ids );
	}

	/**
	 * Returns the first term name for a post in the given taxonomy.
	 *
	 * @since 0.2.0
	 * @param int    $post_id  Post ID.
	 * @param string $taxonomy Taxonomy slug.
	 * @return string
	 */
	private static function get_first_term_name( int $post_id, string $taxonomy ): string {
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( is_array( $terms ) && ! empty( $terms ) ) {
			return $terms[0]->name;
		}

		return '';
	}

	/**
	 * Returns the difficulty sort_order for a course post.
	 *
	 * @since 0.2.0
	 * @param int $post_id Course post ID.
	 * @return int
	 */
	private static function get_difficulty_sort_order( int $post_id ): int {
		return CourseDifficulty::get_from_sort_order( $post_id );
	}

	/**
	 * Earliest published schedule slot for a course (weekday, then start time).
	 *
	 * @since 1.1.0
	 * @param int $course_id Course post ID.
	 * @return array{day: int, time: string}|null Null when no published schedule exists.
	 */
	private static function get_schedule_sort_key( int $course_id ): ?array {
		if ( ! array_key_exists( $course_id, self::$schedule_sort_key_cache ) ) {
			self::prime_schedule_sort_keys( array( $course_id ) );
		}

		return self::$schedule_sort_key_cache[ $course_id ];
	}

	/**
	 * Loads schedule sort keys for the given course IDs in one query when possible.
	 *
	 * @since 1.1.0
	 * @param array<int, int> $course_ids Course post IDs.
	 * @return void
	 */
	private static function prime_schedule_sort_keys( array $course_ids ): void {
		$missing = array();

		foreach ( $course_ids as $course_id ) {
			$course_id = (int) $course_id;
			if ( $course_id <= 0 || array_key_exists( $course_id, self::$schedule_sort_key_cache ) ) {
				continue;
			}

			$missing[] = $course_id;
		}

		if ( empty( $missing ) ) {
			return;
		}

		foreach ( $missing as $course_id ) {
			self::$schedule_sort_key_cache[ $course_id ] = null;
		}

		$schedules = get_posts(
			array(
				'post_type'      => 'lektivo_schedule',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Batch schedule lookup for sort keys.
				'meta_query'     => array(
					array(
						'key'     => '_lektivo_schedule_course_id',
						'value'   => $missing,
						'compare' => 'IN',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		if ( ! is_array( $schedules ) || empty( $schedules ) ) {
			return;
		}

		foreach ( $schedules as $schedule ) {
			if ( ! $schedule instanceof \WP_Post ) {
				continue;
			}

			$course_id = (int) get_post_meta( $schedule->ID, '_lektivo_schedule_course_id', true );
			if ( $course_id <= 0 || ! in_array( $course_id, $missing, true ) ) {
				continue;
			}

			$key = array(
				'day'  => (int) get_post_meta( $schedule->ID, '_lektivo_schedule_day_of_week', true ),
				'time' => (string) get_post_meta( $schedule->ID, '_lektivo_schedule_start_time', true ),
			);

			$current = self::$schedule_sort_key_cache[ $course_id ];
			if ( null === $current || self::compare_schedule_sort_keys( $key, $current ) < 0 ) {
				self::$schedule_sort_key_cache[ $course_id ] = $key;
			}
		}
	}

	/**
	 * Compares two schedule sort keys (day ascending, then start time).
	 *
	 * @since 1.1.0
	 * @param array{day: int, time: string} $a First key.
	 * @param array{day: int, time: string} $b Second key.
	 * @return int
	 */
	private static function compare_schedule_sort_keys( array $a, array $b ): int {
		if ( $a['day'] !== $b['day'] ) {
			return $a['day'] - $b['day'];
		}

		return strcmp( $a['time'], $b['time'] );
	}
}
