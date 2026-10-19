<?php
/**
 * Course lifecycle (upcoming, running, past) derived from schedules and semesters.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

namespace Lektivo;

/**
 * Derives display phase and booking eligibility from lektivo_schedule rows and lektivo_semester meta.
 *
 * @since 1.1.0
 */
class CourseLifecycle {

	public const PHASE_UPCOMING = 'upcoming';
	public const PHASE_RUNNING  = 'running';
	public const PHASE_PAST     = 'past';
	public const PHASE_UNKNOWN  = 'unknown';

	public const BOOKING_ALWAYS        = 'always';
	public const BOOKING_UPCOMING_ONLY = 'upcoming_only';

	/**
	 * Default booking-button policy for Course List, shortcode, and archive cards.
	 *
	 * Kept in one place so the course archive and a custom page that uses the
	 * Course List block or shortcode evaluate the same courses the same way
	 * without extra configuration (#45).
	 *
	 * @since 1.3.0
	 */
	public const DEFAULT_BOOKING_POLICY = self::BOOKING_ALWAYS;

	/**
	 * Returns the primary lifecycle phase for a course post.
	 *
	 * When a course has schedules in multiple semesters, the most forward-looking
	 * phase wins: upcoming, then running, then past.
	 *
	 * @since 1.1.0
	 * @param int         $course_id Course post ID.
	 * @param string|null $today     Optional YYYY-MM-DD (defaults to site today).
	 * @return string One of upcoming, running, past, or unknown.
	 */
	public static function get_course_phase( int $course_id, ?string $today = null ): string {
		$today = null !== $today ? $today : wp_date( 'Y-m-d' );

		return self::primary_phase_from( self::collect_schedule_phases( $course_id, $today ) );
	}

	/**
	 * Whether the book-now control should link out for this course.
	 *
	 * @since 1.1.0
	 * @param int    $course_id      Course post ID.
	 * @param string $booking_policy always or upcoming_only.
	 * @return bool
	 */
	public static function is_booking_link_enabled( int $course_id, string $booking_policy ): bool {
		$booking_url = (string) get_post_meta( $course_id, '_lektivo_course_booking_url', true );
		if ( '' === $booking_url ) {
			return false;
		}

		$today  = wp_date( 'Y-m-d' );
		$phases = self::collect_schedule_phases( $course_id, $today );

		// Past courses never show a booking link, regardless of policy.
		if ( self::PHASE_PAST === self::primary_phase_from( $phases ) ) {
			return false;
		}

		if ( self::BOOKING_ALWAYS === $booking_policy ) {
			return true;
		}

		if ( self::BOOKING_UPCOMING_ONLY !== $booking_policy ) {
			return true;
		}

		foreach ( self::get_schedule_semester_ids( $course_id ) as $term_id ) {
			if ( self::PHASE_UPCOMING !== self::get_semester_phase( $term_id, $today ) ) {
				continue;
			}

			if ( self::is_semester_booking_open( $term_id, $today ) ) {
				return true;
			}
		}

		// Unknown phase with no semester data: keep legacy book button.
		if ( empty( $phases ) || in_array( self::PHASE_UNKNOWN, $phases, true ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Returns a status label for the card footer when booking is disabled by policy.
	 *
	 * @since 1.1.0
	 * @param int    $course_id      Course post ID.
	 * @param string $booking_policy always or upcoming_only.
	 * @return string Empty when the book link should show instead.
	 */
	public static function get_booking_status_label( int $course_id, string $booking_policy ): string {
		if ( self::is_booking_link_enabled( $course_id, $booking_policy ) ) {
			return '';
		}

		$phase = self::get_course_phase( $course_id );

		if ( self::PHASE_RUNNING === $phase ) {
			return __( 'In progress', 'lektivo' );
		}

		if ( self::PHASE_PAST === $phase ) {
			return __( 'Course has ended', 'lektivo' );
		}

		if ( self::PHASE_UPCOMING === $phase ) {
			return __( 'Booking opens soon', 'lektivo' );
		}

		return '';
	}

	/**
	 * Splits course posts into lifecycle buckets.
	 *
	 * @since 1.1.0
	 * @param array<int, \WP_Post> $courses Course posts.
	 * @return array{upcoming: array<int, \WP_Post>, running: array<int, \WP_Post>, past: array<int, \WP_Post>, unknown: array<int, \WP_Post>}
	 */
	public static function group_courses( array $courses ): array {
		$groups = array(
			self::PHASE_UPCOMING => array(),
			self::PHASE_RUNNING  => array(),
			self::PHASE_PAST     => array(),
			self::PHASE_UNKNOWN  => array(),
		);

		foreach ( $courses as $course ) {
			if ( ! $course instanceof \WP_Post ) {
				continue;
			}

			$phase = self::get_course_phase( (int) $course->ID );
			if ( ! isset( $groups[ $phase ] ) ) {
				$phase = self::PHASE_UNKNOWN;
			}

			$groups[ $phase ][] = $course;
		}

		return $groups;
	}

	/**
	 * Returns the lifecycle phase for a lektivo_semester term relative to today.
	 *
	 * @since 1.1.0
	 * @param int         $term_id Semester term ID.
	 * @param string|null $today   Optional YYYY-MM-DD.
	 * @return string upcoming, running, past, or unknown.
	 */
	public static function get_semester_phase( int $term_id, ?string $today = null ): string {
		if ( $term_id <= 0 ) {
			return self::PHASE_UNKNOWN;
		}

		$today = null !== $today ? $today : wp_date( 'Y-m-d' );
		$opens = (string) get_term_meta( $term_id, '_lektivo_semester_booking_opens', true );
		$range = Helpers::get_semester_date_range( $term_id );
		$start = $range['start'];
		$end   = $range['end'];

		if ( '' !== $end && $end < $today ) {
			return self::PHASE_PAST;
		}

		if ( '' !== $opens && $opens > $today ) {
			return self::PHASE_UPCOMING;
		}

		if ( '' !== $start && $start > $today ) {
			return self::PHASE_UPCOMING;
		}

		if ( '' !== $start && '' !== $end && $start <= $today && $today <= $end ) {
			return self::PHASE_RUNNING;
		}

		if ( self::is_semester_booking_open( $term_id, $today ) ) {
			if ( '' !== $start && $start > $today ) {
				return self::PHASE_UPCOMING;
			}

			if ( '' === $start && '' === $end ) {
				return self::PHASE_RUNNING;
			}

			if ( '' !== $end && $end >= $today ) {
				return self::PHASE_RUNNING;
			}
		}

		if ( '' !== $start || '' !== $end ) {
			return self::PHASE_UNKNOWN;
		}

		return self::PHASE_UNKNOWN;
	}

	/**
	 * Whether booking has opened for a semester (booking-opens on or before today).
	 *
	 * @since 1.1.0
	 * @param int    $term_id Semester term ID.
	 * @param string $today   YYYY-MM-DD.
	 * @return bool
	 */
	public static function is_semester_booking_open( int $term_id, string $today ): bool {
		$opens = (string) get_term_meta( $term_id, '_lektivo_semester_booking_opens', true );
		if ( '' === $opens ) {
			return false;
		}

		return $opens <= $today;
	}

	/**
	 * Localized section heading for a lifecycle phase.
	 *
	 * @since 1.1.0
	 * @param string $phase Phase slug.
	 * @return string
	 */
	public static function get_section_heading( string $phase ): string {
		switch ( $phase ) {
			case self::PHASE_UPCOMING:
				return __( 'Upcoming courses', 'lektivo' );
			case self::PHASE_RUNNING:
				return __( 'Running now', 'lektivo' );
			case self::PHASE_PAST:
				return __( 'Past courses', 'lektivo' );
			default:
				return __( 'Courses', 'lektivo' );
		}
	}

	/**
	 * Accessible summary label for the collapsed running-courses disclosure.
	 *
	 * @since 1.1.0
	 * @param int $count Number of running courses in the disclosure.
	 * @return string
	 */
	public static function get_running_disclosure_label( int $count ): string {
		return sprintf(
			/* translators: %d: number of running courses */
			__( 'Running courses (%d)', 'lektivo' ),
			max( 0, $count )
		);
	}

	/**
	 * Picks the most forward-looking phase from a collected phase list.
	 *
	 * @since 1.1.0
	 * @param array<int, string> $phases Phase slugs from schedule rows.
	 * @return string One of upcoming, running, past, or unknown.
	 */
	private static function primary_phase_from( array $phases ): string {
		if ( empty( $phases ) ) {
			return self::PHASE_UNKNOWN;
		}

		if ( in_array( self::PHASE_UPCOMING, $phases, true ) ) {
			return self::PHASE_UPCOMING;
		}

		if ( in_array( self::PHASE_RUNNING, $phases, true ) ) {
			return self::PHASE_RUNNING;
		}

		if ( in_array( self::PHASE_PAST, $phases, true ) ) {
			return self::PHASE_PAST;
		}

		return self::PHASE_UNKNOWN;
	}

	/**
	 * Collects phases from each schedule row linked to a course.
	 *
	 * @since 1.1.0
	 * @param int    $course_id Course post ID.
	 * @param string $today     YYYY-MM-DD.
	 * @return array<int, string>
	 */
	private static function collect_schedule_phases( int $course_id, string $today ): array {
		$phases = array();

		foreach ( self::get_schedule_semester_ids( $course_id ) as $term_id ) {
			$phases[] = self::get_semester_phase( $term_id, $today );
		}

		return array_values( array_unique( $phases ) );
	}

	/**
	 * Returns lektivo_semester term IDs assigned to published schedules for a course.
	 *
	 * @since 1.1.0
	 * @param int $course_id Course post ID.
	 * @return array<int, int>
	 */
	private static function get_schedule_semester_ids( int $course_id ): array {
		static $cache = array();

		if ( isset( $cache[ $course_id ] ) ) {
			return $cache[ $course_id ];
		}

		$schedule_ids = get_posts(
			array(
				'post_type'      => 'lektivo_schedule',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Lifecycle lookup per course list render.
				'meta_query'     => array(
					array(
						'key'   => '_lektivo_schedule_course_id',
						'value' => $course_id,
						'type'  => 'NUMERIC',
					),
				),
			)
		);

		if ( ! is_array( $schedule_ids ) || empty( $schedule_ids ) ) {
			$cache[ $course_id ] = array();
			return array();
		}

		$term_ids = array();

		foreach ( $schedule_ids as $schedule_id ) {
			$terms = get_the_terms( (int) $schedule_id, 'lektivo_semester' );
			if ( ! is_array( $terms ) || empty( $terms ) ) {
				continue;
			}

			foreach ( $terms as $term ) {
				if ( $term instanceof \WP_Term ) {
					$term_ids[ (int) $term->term_id ] = (int) $term->term_id;
				}
			}
		}

		$cache[ $course_id ] = array_values( $term_ids );

		return $cache[ $course_id ];
	}
}
