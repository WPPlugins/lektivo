<?php
/**
 * Normalized schedule entry DTO.
 *
 * @package Lektivo\Schedule
 */

declare(strict_types=1);

namespace Lektivo\Schedule;

/**
 * Flat, render-ready representation of a single lektivo_schedule post.
 *
 * Produced by ScheduleQuery and consumed by ScheduleGridBuilder. Keeps the
 * view layer free of WordPress post/meta lookups.
 *
 * @since 0.3.0
 */
readonly class ScheduleEntry {

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 * @param int    $id               Schedule post ID.
	 * @param int    $day_of_week      0 = Monday through 6 = Sunday.
	 * @param int    $start_minutes    Minutes from midnight.
	 * @param int    $end_minutes      Minutes from midnight.
	 * @param string $start_time       Start time as HH:MM.
	 * @param string $end_time         End time as HH:MM.
	 * @param int    $location_id      Linked location post ID (0 if unset).
	 * @param string $location_name    Location title for display.
	 * @param int    $course_id        Linked course post ID (0 if unset).
	 * @param string $course_title     Course title for display.
	 * @param string $course_url       Course permalink.
	 * @param int    $instructor_id    Linked instructor post ID (0 if unset).
	 * @param string $instructor_name  Instructor title for display.
	 * @param string $booking_url       Effective booking URL.
	 * @param string $room              Optional room name.
	 * @param string $difficulty_color  Hex accent from the linked course difficulty.
	 * @param string $difficulty_name   Difficulty term name for the linked course.
	 */
	public function __construct(
		public int $id,
		public int $day_of_week,
		public int $start_minutes,
		public int $end_minutes,
		public string $start_time,
		public string $end_time,
		public int $location_id,
		public string $location_name,
		public int $course_id,
		public string $course_title,
		public string $course_url,
		public int $instructor_id,
		public string $instructor_name,
		public string $booking_url,
		public string $room = '',
		public string $difficulty_color = '#D4A843',
		public string $difficulty_name = '',
	) {}

	/**
	 * Parses an HH:MM or HH:MM:SS time string into minutes from midnight.
	 *
	 * Optional seconds are accepted (e.g. from `<input type="time">`) but
	 * ignored for slot placement.
	 *
	 * @since 0.3.0
	 * @param string $time Time string.
	 * @return int Minutes from midnight, or 0 when invalid.
	 */
	public static function time_to_minutes( string $time ): int {
		if ( 1 !== preg_match( '/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $time, $matches ) ) {
			return 0;
		}

		$hours   = (int) $matches[1];
		$minutes = (int) $matches[2];

		if ( $hours > 23 || $minutes > 59 ) {
			return 0;
		}

		return ( $hours * 60 ) + $minutes;
	}

	/**
	 * Formats minutes from midnight as HH:MM.
	 *
	 * @since 0.3.0
	 * @param int $minutes Minutes from midnight.
	 * @return string
	 */
	public static function minutes_to_time( int $minutes ): string {
		$minutes = max( 0, $minutes );

		return sprintf( '%02d:%02d', intdiv( $minutes, 60 ) % 24, $minutes % 60 );
	}
}
