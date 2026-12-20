<?php
/**
 * Schedule query layer.
 *
 * @package Lektivo\Schedule
 */

declare(strict_types=1);

namespace Lektivo\Schedule;

use Lektivo\CourseDifficulty;
use Lektivo\CourseQuery;
use Lektivo\Helpers;
use Lektivo\LinkedPost;
use Lektivo\Taxonomies\Difficulty;

/**
 * Loads published lektivo_schedule posts and hydrates normalized ScheduleEntry DTOs.
 *
 * @since 0.3.0
 */
class ScheduleQuery {

	/**
	 * Returns schedule entries for a semester, optionally filtered.
	 *
	 * When $semester_term_id is null, uses Helpers::get_current_semester().
	 * When no semester can be resolved, returns all published schedules
	 * (still subject to $filters).
	 *
	 * @since 0.3.0
	 * @param int|null                                                                                    $semester_term_id Optional semester term ID.
	 * @param array{category?: int, difficulty?: int, style?: int, instructor?: int, location?: int}|null $filters Optional archive filters.
	 * @return array<int, ScheduleEntry>
	 */
	public function get_entries( ?int $semester_term_id = null, ?array $filters = null ): array {
		$term_id = $semester_term_id;
		$filters = array_merge(
			array(
				'category'   => 0,
				'difficulty' => 0,
				'style'      => 0,
				'instructor' => 0,
				'location'   => 0,
			),
			null !== $filters ? $filters : array()
		);

		if ( null === $term_id || $term_id <= 0 ) {
			$current = Helpers::get_current_semester();
			$term_id = ( null !== $current && isset( $current['term_id'] ) )
				? (int) $current['term_id']
				: 0;
		}

		$course_ids = $this->course_ids_for_tax_filters( $filters );
		if ( is_array( $course_ids ) && array() === $course_ids ) {
			return array();
		}

		$args = array(
			'post_type'              => 'lektivo_schedule',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		);

		if ( $term_id > 0 ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'lektivo_semester',
					'field'    => 'term_id',
					'terms'    => array( $term_id ),
				),
			);
		}

		$meta_query = array();

		if ( is_array( $course_ids ) ) {
			$meta_query[] = array(
				'key'     => '_lektivo_schedule_course_id',
				'value'   => $course_ids,
				'compare' => 'IN',
				'type'    => 'NUMERIC',
			);
		}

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

		if ( array() !== $meta_query ) {
			if ( count( $meta_query ) > 1 ) {
				$meta_query['relation'] = 'AND';
			}
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		$query = new \WP_Query( $args );
		$posts = $query->posts;
		wp_reset_postdata();

		$entries = array();

		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$entry = $this->hydrate_entry( $post );
			if ( null !== $entry ) {
				$entries[] = $entry;
			}
		}

		return $entries;
	}

	/**
	 * Returns course IDs matching taxonomy filters, or null when unused.
	 *
	 * @since 0.3.0
	 * @param array{category: int, difficulty: int, style: int, instructor: int, location: int} $filters Active filters.
	 * @return array<int, int>|null
	 */
	private function course_ids_for_tax_filters( array $filters ): ?array {
		if ( $filters['category'] <= 0 && $filters['difficulty'] <= 0 && $filters['style'] <= 0 ) {
			return null;
		}

		$courses = CourseQuery::query(
			array(
				'category'   => $filters['category'],
				'difficulty' => $filters['difficulty'],
				'style'      => $filters['style'],
				'instructor' => 0,
				'location'   => 0,
			),
			array(
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		if ( array() === $courses ) {
			return array();
		}

		return array_map( 'intval', $courses );
	}

	/**
	 * Builds a ScheduleEntry from a schedule post.
	 *
	 * @since 0.3.0
	 * @param \WP_Post $post Schedule post.
	 * @return ScheduleEntry|null Null when times are missing or the linked course is unpublished.
	 */
	private function hydrate_entry( \WP_Post $post ): ?ScheduleEntry {
		$start_time = (string) get_post_meta( $post->ID, '_lektivo_schedule_start_time', true );
		$end_time   = (string) get_post_meta( $post->ID, '_lektivo_schedule_end_time', true );

		if ( '' === $start_time || '' === $end_time ) {
			return null;
		}

		$start_minutes = ScheduleEntry::time_to_minutes( $start_time );
		$end_minutes   = ScheduleEntry::time_to_minutes( $end_time );

		if ( $end_minutes <= $start_minutes ) {
			return null;
		}

		$course_id     = (int) get_post_meta( $post->ID, '_lektivo_schedule_course_id', true );
		$instructor_id = (int) get_post_meta( $post->ID, '_lektivo_schedule_instructor_id', true );
		$location_id   = (int) get_post_meta( $post->ID, '_lektivo_schedule_location_id', true );
		$day_of_week   = (int) get_post_meta( $post->ID, '_lektivo_schedule_day_of_week', true );
		$room          = (string) get_post_meta( $post->ID, '_lektivo_schedule_room', true );

		$course_title     = '';
		$course_url       = '';
		$difficulty_color = '#D4A843';
		$difficulty_name  = '';

		$course_post = LinkedPost::get( $course_id, 'lektivo_course' );
		if ( $course_id > 0 && ! $course_post instanceof \WP_Post ) {
			// Linked course missing, wrong type, or not publicly readable.
			return null;
		}

		if ( $course_post instanceof \WP_Post ) {
			$course_title     = (string) $course_post->post_title;
			$course_url       = (string) get_permalink( $course_post );
			$difficulty       = $this->difficulty_for_course( $course_id );
			$difficulty_color = $difficulty['color'];
			$difficulty_name  = $difficulty['name'];
		}

		if ( '' === $course_title ) {
			$course_title = (string) $post->post_title;
		}

		$instructor_post = LinkedPost::get( $instructor_id, 'lektivo_instructor' );
		$instructor_name = $instructor_post instanceof \WP_Post
			? (string) $instructor_post->post_title
			: '';

		$location_post = LinkedPost::get( $location_id, 'lektivo_location' );
		$location_name = $location_post instanceof \WP_Post
			? (string) $location_post->post_title
			: __( 'Unassigned', 'lektivo' );

		return new ScheduleEntry(
			id: $post->ID,
			day_of_week: min( 6, max( 0, $day_of_week ) ),
			start_minutes: $start_minutes,
			end_minutes: $end_minutes,
			start_time: $start_time,
			end_time: $end_time,
			location_id: $location_id,
			location_name: $location_name,
			course_id: $course_id,
			course_title: $course_title,
			course_url: $course_url,
			instructor_id: $instructor_id,
			instructor_name: $instructor_name,
			booking_url: Helpers::get_booking_url( $post->ID ),
			room: $room,
			difficulty_color: $difficulty_color,
			difficulty_name: $difficulty_name,
		);
	}

	/**
	 * Returns difficulty name and accent colour for a course.
	 *
	 * @since 0.3.0
	 * @param int $course_id Course post ID.
	 * @return array{name: string, color: string}
	 */
	private function difficulty_for_course( int $course_id ): array {
		$from = CourseDifficulty::get_from_term( $course_id );
		if ( null === $from ) {
			return array(
				'name'  => '',
				'color' => '#D4A843',
			);
		}

		return array(
			'name'  => CourseDifficulty::get_display_name( $course_id ),
			'color' => Difficulty::get_color( (int) $from->term_id ),
		);
	}
}
