<?php
/**
 * Course lifecycle (upcoming, running, past) derived from schedules and semesters.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

namespace Lektivo;

use Lektivo\Helpers;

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
	 * Resolves which published schedule row drives booking for a course card.
	 *
	 * When the list is scoped to a term, returns the course schedule in that term
	 * (highest schedule post ID on ties). Otherwise prefers the open bookable term
	 * (latest open-for-booking date), then the next term to open, among non-past
	 * terms; schedules without a semester keep legacy single-schedule behaviour.
	 *
	 * @since 1.4.0
	 * @param int         $course_id   Course post ID.
	 * @param int         $semester_id lektivo_semester term ID (0 = auto).
	 * @param string|null $today       Optional YYYY-MM-DD.
	 * @return int Schedule post ID, or 0 when none.
	 */
	public static function get_booking_schedule_id( int $course_id, int $semester_id = 0, ?string $today = null ): int {
		if ( $course_id <= 0 ) {
			return 0;
		}

		$explicit_today = $today;
		$today          = self::resolve_today( $today );

		static $cache = array();

		$cache_key = $course_id . ':' . $semester_id . ':' . $today;
		if ( isset( $cache[ $cache_key ] ) ) {
			return $cache[ $cache_key ];
		}

		$schedules = self::get_published_schedule_ids( $course_id );
		if ( empty( $schedules ) ) {
			$cache[ $cache_key ] = 0;
			return 0;
		}

		if ( $semester_id > 0 ) {
			$cache[ $cache_key ] = self::pick_schedule_in_term( $schedules, $semester_id );
			return $cache[ $cache_key ];
		}

		$grouped = self::group_schedules_by_term( $schedules );

		if ( empty( $grouped['terms'] ) ) {
			$cache[ $cache_key ] = self::pick_highest_schedule_id( $grouped['unassigned'] );
			return $cache[ $cache_key ];
		}

		$non_past = array();
		foreach ( $grouped['terms'] as $term_id => $schedule_ids ) {
			if ( self::PHASE_PAST !== self::get_semester_phase( $term_id, $today, $explicit_today ) ) {
				$non_past[ $term_id ] = $schedule_ids;
			}
		}

		if ( ! empty( $non_past ) ) {
			$open_terms = array();
			foreach ( $non_past as $term_id => $schedule_ids ) {
				if ( self::is_schedule_term_booking_open( $term_id, $today, $explicit_today ) ) {
					$open_terms[ $term_id ] = $schedule_ids;
				}
			}

			if ( ! empty( $open_terms ) ) {
				$term_id             = self::select_term_by_latest_booking_opens( array_keys( $open_terms ), $today, $explicit_today );
				$cache[ $cache_key ] = self::pick_highest_schedule_id( $open_terms[ $term_id ] );
				return $cache[ $cache_key ];
			}

			$next_term           = self::select_next_to_open_term( array_keys( $non_past ), $today, $explicit_today );
			$cache[ $cache_key ] = self::pick_highest_schedule_id( $non_past[ $next_term ] );
			return $cache[ $cache_key ];
		}

		$past_terms          = $grouped['terms'];
		$past_term           = self::select_term_by_latest_end_date( array_keys( $past_terms ), $today );
		$cache[ $cache_key ] = self::pick_highest_schedule_id( $past_terms[ $past_term ] );

		return $cache[ $cache_key ];
	}

	/**
	 * Whether the book-now control should link out for this course.
	 *
	 * @since 1.1.0
	 * @param int         $course_id      Course post ID.
	 * @param string      $booking_policy always or upcoming_only.
	 * @param int         $semester_id    Optional list term (0 = auto).
	 * @param string|null $today          Optional YYYY-MM-DD.
	 * @return bool
	 */
	public static function is_booking_link_enabled(
		int $course_id,
		string $booking_policy,
		int $semester_id = 0,
		?string $today = null
	): bool {
		$explicit_today = $today;
		$today          = self::resolve_today( $today );
		$schedule_id    = self::get_booking_schedule_id( $course_id, $semester_id, $explicit_today );

		if ( $schedule_id <= 0 ) {
			return self::is_legacy_course_booking_link_enabled( $course_id, $booking_policy, $today );
		}

		$term_id = self::get_primary_semester_for_schedule( $schedule_id );

		if ( $term_id <= 0 ) {
			return self::is_legacy_schedule_booking_link_enabled( $course_id, $schedule_id, $booking_policy, $today );
		}

		if ( self::PHASE_PAST === self::get_semester_phase( $term_id, $today, $explicit_today ) ) {
			return false;
		}

		if ( self::BOOKING_UPCOMING_ONLY === $booking_policy
			&& self::PHASE_RUNNING === self::get_course_phase( $course_id, $today ) ) {
			return false;
		}

		if ( ! self::is_schedule_term_booking_open( $term_id, $today, $explicit_today ) ) {
			return false;
		}

		return '' !== Helpers::get_booking_url( $schedule_id );
	}

	/**
	 * Returns a status label for the card footer when booking is disabled by policy.
	 *
	 * @since 1.1.0
	 * @param int         $course_id      Course post ID.
	 * @param string      $booking_policy always or upcoming_only.
	 * @param int         $semester_id    Optional list term (0 = auto).
	 * @param string|null $today          Optional YYYY-MM-DD.
	 * @return string Empty when the book link should show instead.
	 */
	public static function get_booking_status_label(
		int $course_id,
		string $booking_policy,
		int $semester_id = 0,
		?string $today = null
	): string {
		$explicit_today = $today;
		if ( self::is_booking_link_enabled( $course_id, $booking_policy, $semester_id, $today ) ) {
			return '';
		}

		$today = self::resolve_today( $today );
		$phase = self::get_course_phase( $course_id, $today );

		if ( self::BOOKING_UPCOMING_ONLY === $booking_policy && self::PHASE_RUNNING === $phase ) {
			return __( 'In progress', 'lektivo' );
		}

		$schedule_id = self::get_booking_schedule_id( $course_id, $semester_id, $explicit_today );
		if ( $schedule_id > 0 ) {
			$term_id = self::get_primary_semester_for_schedule( $schedule_id );
			if ( $term_id > 0 ) {
				if ( self::PHASE_PAST === self::get_semester_phase( $term_id, $today, $explicit_today ) ) {
					return __( 'Course has ended', 'lektivo' );
				}

				if ( ! self::is_schedule_term_booking_open( $term_id, $today, $explicit_today ) ) {
					return __( 'Booking opens soon', 'lektivo' );
				}

				return '';
			}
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
	 * @since 1.4.0 Optional explicit calendar day for booking-open instant comparisons.
	 * @param int         $term_id               Semester term ID.
	 * @param string|null $today                 Optional YYYY-MM-DD.
	 * @param string|null $explicit_calendar_day Optional caller-pinned day for booking switch-over.
	 * @return string upcoming, running, past, or unknown.
	 */
	public static function get_semester_phase( int $term_id, ?string $today = null, ?string $explicit_calendar_day = null ): string {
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

		if ( '' !== $opens ) {
			$opens_instant = Helpers::booking_opens_instant( $opens );
			$booking_now   = Helpers::booking_reference_datetime( $explicit_calendar_day );
			if ( null !== $opens_instant && $opens_instant > $booking_now ) {
				return self::PHASE_UPCOMING;
			}
		}

		if ( '' !== $start && $start > $today ) {
			return self::PHASE_UPCOMING;
		}

		if ( '' !== $start && '' !== $end && $start <= $today && $today <= $end ) {
			return self::PHASE_RUNNING;
		}

		if ( self::is_semester_booking_open( $term_id, $today, $explicit_calendar_day ) ) {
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
	 * @since 1.4.0 Compares booking-opens instants in the site timezone.
	 * @param int         $term_id               Semester term ID.
	 * @param string      $today                 YYYY-MM-DD for calendar rules.
	 * @param string|null $explicit_calendar_day Optional caller-pinned day.
	 * @return bool
	 */
	public static function is_semester_booking_open(
		int $term_id,
		string $today, // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		?string $explicit_calendar_day = null
	): bool {
		unset( $today );
		$opens = (string) get_term_meta( $term_id, '_lektivo_semester_booking_opens', true );
		return Helpers::is_booking_opens_effective( $opens, $explicit_calendar_day );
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
	 * Localized semester status for the wp-admin term list table.
	 *
	 * @since 1.4.0
	 * @param int         $term_id Semester term ID.
	 * @param string|null $today   Optional YYYY-MM-DD.
	 * @return string
	 */
	public static function get_semester_admin_status_label( int $term_id, ?string $today = null ): string {
		if ( $term_id <= 0 ) {
			return '—';
		}

		$today = self::resolve_today( $today );
		$phase = self::get_semester_phase( $term_id, $today, $today );

		switch ( $phase ) {
			case self::PHASE_PAST:
				return __( 'Ended', 'lektivo' );
			case self::PHASE_RUNNING:
				return __( 'Running', 'lektivo' );
			case self::PHASE_UPCOMING:
				if ( self::is_semester_booking_open( $term_id, $today, $today ) ) {
					return __( 'Open for booking', 'lektivo' );
				}

				$opens = (string) get_term_meta( $term_id, '_lektivo_semester_booking_opens', true );
				if ( '' === $opens ) {
					$range = Helpers::get_semester_date_range( $term_id );
					if ( '' !== $range['start'] && $range['start'] <= $today ) {
						return __( 'Open for booking', 'lektivo' );
					}
				}

				return __( 'Upcoming', 'lektivo' );
			default:
				return '—';
		}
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
	 * @since 1.4.0
	 * @param int $course_id Course post ID.
	 * @return array<int, int>
	 */
	public static function get_course_semester_term_ids( int $course_id ): array {
		return self::get_schedule_semester_ids( $course_id );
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

	/**
	 * Returns today's date for lifecycle and booking, optionally filtered.
	 *
	 * @since 1.4.0
	 * @param string|null $today Explicit YYYY-MM-DD or null for site today.
	 * @return string
	 */
	private static function resolve_today( ?string $today ): string {
		if ( null !== $today && '' !== $today ) {
			return $today;
		}

		/** This filter is documented in Lektivo\Helpers::get_current_semester(). */
		return (string) apply_filters( 'lektivo_current_date', wp_date( 'Y-m-d' ) );
	}

	/**
	 * Whether a semester term is open for booking on a card (#45 rule).
	 *
	 * Uses open-for-booking when set; otherwise term start date; otherwise not open.
	 *
	 * @since 1.4.0
	 * @param int         $term_id               Semester term ID.
	 * @param string      $today                 YYYY-MM-DD.
	 * @param string|null $explicit_calendar_day Optional caller-pinned day.
	 * @return bool
	 */
	private static function is_schedule_term_booking_open(
		int $term_id,
		string $today,
		?string $explicit_calendar_day = null
	): bool {
		$opens = (string) get_term_meta( $term_id, '_lektivo_semester_booking_opens', true );
		if ( '' !== $opens ) {
			return Helpers::is_booking_opens_effective( $opens, $explicit_calendar_day );
		}

		$range = Helpers::get_semester_date_range( $term_id );
		if ( '' !== $range['start'] ) {
			return $range['start'] <= $today;
		}

		return false;
	}

	/**
	 * Legacy booking enablement when the course has no schedule rows.
	 *
	 * @since 1.4.0
	 * @param int    $course_id      Course post ID.
	 * @param string $booking_policy Booking policy slug.
	 * @param string $today          YYYY-MM-DD.
	 * @return bool
	 */
	private static function is_legacy_course_booking_link_enabled( int $course_id, string $booking_policy, string $today ): bool {
		$booking_url = (string) get_post_meta( $course_id, '_lektivo_course_booking_url', true );
		if ( '' === $booking_url ) {
			return false;
		}

		$phases = self::collect_schedule_phases( $course_id, $today );

		if ( self::PHASE_PAST === self::primary_phase_from( $phases ) ) {
			return false;
		}

		if ( self::BOOKING_UPCOMING_ONLY === $booking_policy
			&& self::PHASE_RUNNING === self::get_course_phase( $course_id, $today ) ) {
			return false;
		}

		if ( empty( $phases ) || in_array( self::PHASE_UNKNOWN, $phases, true ) ) {
			return true;
		}

		return self::BOOKING_ALWAYS === $booking_policy;
	}

	/**
	 * Legacy booking enablement for schedules not assigned to a semester.
	 *
	 * @since 1.4.0
	 * @param int    $course_id      Course post ID.
	 * @param int    $schedule_id    Schedule post ID.
	 * @param string $booking_policy Booking policy slug.
	 * @param string $today          YYYY-MM-DD.
	 * @return bool
	 */
	private static function is_legacy_schedule_booking_link_enabled(
		int $course_id,
		int $schedule_id,
		string $booking_policy,
		string $today
	): bool {
		if ( '' === Helpers::get_booking_url( $schedule_id ) ) {
			return false;
		}

		$phases = self::collect_schedule_phases( $course_id, $today );

		if ( self::PHASE_PAST === self::primary_phase_from( $phases ) ) {
			return false;
		}

		if ( self::BOOKING_UPCOMING_ONLY === $booking_policy
			&& self::PHASE_RUNNING === self::get_course_phase( $course_id, $today ) ) {
			return false;
		}

		if ( empty( $phases ) || in_array( self::PHASE_UNKNOWN, $phases, true ) ) {
			return true;
		}

		return self::BOOKING_ALWAYS === $booking_policy;
	}

	/**
	 * Published schedule post IDs linked to a course.
	 *
	 * @since 1.4.0
	 * @param int $course_id Course post ID.
	 * @return array<int, int>
	 */
	private static function get_published_schedule_ids( int $course_id ): array {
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
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Booking resolver per course.
				'meta_query'     => array(
					array(
						'key'   => '_lektivo_schedule_course_id',
						'value' => $course_id,
						'type'  => 'NUMERIC',
					),
				),
			)
		);

		if ( ! is_array( $schedule_ids ) ) {
			$cache[ $course_id ] = array();
			return array();
		}

		$schedule_ids = array_values(
			array_filter(
				array_map( 'intval', $schedule_ids ),
				static fn( int $id ): bool => $id > 0
			)
		);

		$cache[ $course_id ] = $schedule_ids;

		return $schedule_ids;
	}

	/**
	 * Groups schedule IDs by semester term, collecting unassigned rows separately.
	 *
	 * @since 1.4.0
	 * @param array<int, int> $schedule_ids Schedule post IDs.
	 * @return array{terms: array<int, array<int, int>>, unassigned: array<int, int>}
	 */
	private static function group_schedules_by_term( array $schedule_ids ): array {
		$terms      = array();
		$unassigned = array();

		foreach ( $schedule_ids as $schedule_id ) {
			$term_id = self::get_primary_semester_for_schedule( $schedule_id );
			if ( $term_id <= 0 ) {
				$unassigned[] = $schedule_id;
				continue;
			}

			if ( ! isset( $terms[ $term_id ] ) ) {
				$terms[ $term_id ] = array();
			}

			$terms[ $term_id ][] = $schedule_id;
		}

		return array(
			'terms'      => $terms,
			'unassigned' => $unassigned,
		);
	}

	/**
	 * Returns the first lektivo_semester term ID on a schedule.
	 *
	 * @since 1.4.0
	 * @param int $schedule_id Schedule post ID.
	 * @return int
	 */
	private static function get_primary_semester_for_schedule( int $schedule_id ): int {
		$assigned = wp_get_object_terms( $schedule_id, 'lektivo_semester', array( 'fields' => 'ids' ) );
		if ( is_wp_error( $assigned ) || empty( $assigned ) ) {
			return 0;
		}

		return (int) $assigned[0];
	}

	/**
	 * Picks the schedule in a term with the highest post ID.
	 *
	 * @since 1.4.0
	 * @param array<int, int> $schedule_ids Schedule post IDs.
	 * @param int             $term_id      Semester term ID.
	 * @return int
	 */
	private static function pick_schedule_in_term( array $schedule_ids, int $term_id ): int {
		$matches = array();

		foreach ( $schedule_ids as $schedule_id ) {
			if ( self::get_primary_semester_for_schedule( $schedule_id ) === $term_id ) {
				$matches[] = $schedule_id;
			}
		}

		return self::pick_highest_schedule_id( $matches );
	}

	/**
	 * Returns the highest schedule post ID from a list.
	 *
	 * @since 1.4.0
	 * @param array<int, int> $schedule_ids Schedule post IDs.
	 * @return int
	 */
	private static function pick_highest_schedule_id( array $schedule_ids ): int {
		if ( empty( $schedule_ids ) ) {
			return 0;
		}

		return (int) max( array_map( 'intval', $schedule_ids ) );
	}

	/**
	 * Picks the term with the latest open-for-booking date among candidates.
	 *
	 * @since 1.4.0
	 * @param array<int, int> $term_ids              Term IDs to consider.
	 * @param string          $today                 YYYY-MM-DD.
	 * @param string|null     $explicit_calendar_day Optional caller-pinned day.
	 * @return int
	 */
	private static function select_term_by_latest_booking_opens(
		array $term_ids,
		string $today, // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		?string $explicit_calendar_day = null
	): int {
		unset( $today );
		$best_id    = 0;
		$best_opens = '';
		$now        = Helpers::booking_reference_datetime( $explicit_calendar_day );

		foreach ( $term_ids as $term_id ) {
			$term_id = (int) $term_id;
			$opens   = (string) get_term_meta( $term_id, '_lektivo_semester_booking_opens', true );
			if ( '' === $opens ) {
				$range = Helpers::get_semester_date_range( $term_id );
				$opens = $range['start'];
			}

			$instant = Helpers::booking_opens_instant( $opens );
			if ( null === $instant || $instant > $now ) {
				continue;
			}

			$is_newer_open = '' === $best_opens || Helpers::compare_booking_opens_stored( $opens, $best_opens ) > 0;
			$is_same_open  = '' !== $best_opens
				&& 0 === Helpers::compare_booking_opens_stored( $opens, $best_opens )
				&& $term_id > $best_id;

			if ( $is_newer_open || $is_same_open ) {
				$best_id    = $term_id;
				$best_opens = $opens;
			}
		}

		if ( $best_id > 0 ) {
			return $best_id;
		}

		return (int) max( $term_ids );
	}

	/**
	 * Picks the non-past term that opens next (earliest booking-opens or start).
	 *
	 * @since 1.4.0
	 * @param array<int, int> $term_ids              Term IDs to consider.
	 * @param string          $today                 YYYY-MM-DD.
	 * @param string|null     $explicit_calendar_day Optional caller-pinned day.
	 * @return int
	 */
	private static function select_next_to_open_term(
		array $term_ids,
		string $today, // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		?string $explicit_calendar_day = null
	): int {
		unset( $today );
		$best_id    = 0;
		$best_opens = '';
		$now        = Helpers::booking_reference_datetime( $explicit_calendar_day );

		foreach ( $term_ids as $term_id ) {
			$term_id = (int) $term_id;
			$opens   = (string) get_term_meta( $term_id, '_lektivo_semester_booking_opens', true );
			if ( '' === $opens ) {
				$range = Helpers::get_semester_date_range( $term_id );
				$opens = $range['start'];
			}

			$instant = Helpers::booking_opens_instant( $opens );
			if ( null === $instant ) {
				continue;
			}

			if ( $instant <= $now ) {
				continue;
			}

			if ( '' === $best_opens
				|| Helpers::compare_booking_opens_stored( $opens, $best_opens ) < 0
				|| ( 0 === Helpers::compare_booking_opens_stored( $opens, $best_opens ) && $term_id > $best_id )
			) {
				$best_id    = $term_id;
				$best_opens = $opens;
			}
		}

		if ( $best_id > 0 ) {
			return $best_id;
		}

		return (int) max( $term_ids );
	}

	/**
	 * Picks the past term with the latest end date for ended-state cards.
	 *
	 * @since 1.4.0
	 * @param array<int, int> $term_ids Term IDs to consider.
	 * @param string          $today    YYYY-MM-DD (unused; reserved for symmetry).
	 * @return int
	 */
	private static function select_term_by_latest_end_date( array $term_ids, string $today ): int { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		$best_id  = 0;
		$best_end = '';

		foreach ( $term_ids as $term_id ) {
			$term_id = (int) $term_id;
			$range   = Helpers::get_semester_date_range( $term_id );
			$end     = $range['end'];
			if ( '' === $end ) {
				continue;
			}

			if ( '' === $best_end || $end > $best_end || ( $end === $best_end && $term_id > $best_id ) ) {
				$best_id  = $term_id;
				$best_end = $end;
			}
		}

		if ( $best_id > 0 ) {
			return $best_id;
		}

		return (int) max( $term_ids );
	}
}
