<?php
/**
 * Template helper utilities.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

namespace Lektivo;

/**
 * Static helpers used by plugin templates and global convenience functions.
 *
 * @since 0.1.0
 */
class Helpers {

	/**
	 * English weekday names indexed 0 (Monday) through 6 (Sunday).
	 *
	 * Source strings for gettext and for detecting when a translation is missing.
	 *
	 * @since 1.3.1
	 * @return array<int, string>
	 */
	private static function day_names_english(): array {
		return array(
			0 => 'Monday',
			1 => 'Tuesday',
			2 => 'Wednesday',
			3 => 'Thursday',
			4 => 'Friday',
			5 => 'Saturday',
			6 => 'Sunday',
		);
	}

	/**
	 * Maps Lektivo Monday=0 indexing to WordPress Sunday=0 weekday index.
	 *
	 * @since 1.3.1
	 * @param int $day Day integer where 0 = Monday and 6 = Sunday.
	 * @return int WordPress weekday index 0–6 (Sunday = 0).
	 */
	private static function to_wp_weekday_index( int $day ): int {
		return ( min( 6, max( 0, $day ) ) + 1 ) % 7;
	}

	/**
	 * Day names indexed 0 (Monday) through 6 (Sunday).
	 *
	 * Literal `__()` calls keep strings extractable for the POT. When the
	 * lektivo `.mo` is missing, falls back to WordPress `$wp_locale` so sites
	 * with a core language pack still get localized weekdays.
	 *
	 * @since 0.1.0
	 * @return array<int, string>
	 */
	public static function day_names(): array {
		$names = array(
			0 => __( 'Monday', 'lektivo' ),
			1 => __( 'Tuesday', 'lektivo' ),
			2 => __( 'Wednesday', 'lektivo' ),
			3 => __( 'Thursday', 'lektivo' ),
			4 => __( 'Friday', 'lektivo' ),
			5 => __( 'Saturday', 'lektivo' ),
			6 => __( 'Sunday', 'lektivo' ),
		);

		$english = self::day_names_english();
		foreach ( $names as $day => $label ) {
			if ( $label !== $english[ $day ] ) {
				continue;
			}
			$wp_name = self::wp_locale_weekday( $day );
			if ( '' !== $wp_name ) {
				$names[ $day ] = $wp_name;
			}
		}

		return $names;
	}

	/**
	 * Plural day names indexed 0 (Monday) through 6 (Sunday).
	 *
	 * Used in course/session info (e.g. "Thursdays" / "Torsdagar").
	 *
	 * @since 1.3.1
	 * @return array<int, string>
	 */
	public static function day_names_plural(): array {
		return array(
			0 => __( 'Mondays', 'lektivo' ),
			1 => __( 'Tuesdays', 'lektivo' ),
			2 => __( 'Wednesdays', 'lektivo' ),
			3 => __( 'Thursdays', 'lektivo' ),
			4 => __( 'Fridays', 'lektivo' ),
			5 => __( 'Saturdays', 'lektivo' ),
			6 => __( 'Sundays', 'lektivo' ),
		);
	}

	/**
	 * Returns the localized day name for a 0-based day integer.
	 *
	 * @since 0.1.0
	 * @param int $day Day integer where 0 = Monday and 6 = Sunday.
	 * @return string
	 */
	public static function get_day_name( int $day ): string {
		$names = self::day_names();
		return $names[ min( 6, max( 0, $day ) ) ];
	}

	/**
	 * Returns the localized plural day name for a 0-based day integer.
	 *
	 * @since 1.3.1
	 * @param int $day Day integer where 0 = Monday and 6 = Sunday.
	 * @return string
	 */
	public static function get_day_name_plural( int $day ): string {
		$names = self::day_names_plural();
		return $names[ min( 6, max( 0, $day ) ) ] ?? '';
	}

	/**
	 * Returns a short localized weekday abbreviation (e.g. "mon", "mån").
	 *
	 * Prefers WordPress `$wp_locale` abbreviations when they match the
	 * localized full day name, otherwise the first three characters of the
	 * localized day name. Always lowercased for compact timetable headers
	 * (CSS may uppercase for display).
	 *
	 * @since 0.3.0
	 * @param int $day Day integer where 0 = Monday and 6 = Sunday.
	 * @return string
	 */
	public static function day_name_short( int $day ): string {
		$day   = min( 6, max( 0, $day ) );
		$label = self::get_day_name( $day );
		if ( '' === $label ) {
			return '';
		}

		$wp_abbrev = self::wp_locale_weekday_abbrev( $day, $label );
		if ( '' !== $wp_abbrev ) {
			return self::lowercase( $wp_abbrev );
		}

		$short = function_exists( 'mb_substr' )
			? mb_substr( $label, 0, 3 )
			: substr( $label, 0, 3 );

		return self::lowercase( $short );
	}

	/**
	 * Full weekday name from WordPress locale data, or empty when unavailable.
	 *
	 * @since 1.3.1
	 * @param int $day Day integer where 0 = Monday and 6 = Sunday.
	 * @return string
	 */
	private static function wp_locale_weekday( int $day ): string {
		global $wp_locale;

		if ( ! isset( $wp_locale ) || ! $wp_locale instanceof \WP_Locale ) {
			return '';
		}

		$name = $wp_locale->get_weekday( self::to_wp_weekday_index( $day ) );
		return is_string( $name ) ? $name : '';
	}

	/**
	 * Weekday abbreviation from WordPress locale when it matches `$full_label`.
	 *
	 * @since 1.3.1
	 * @param int    $day        Day integer where 0 = Monday and 6 = Sunday.
	 * @param string $full_label Localized full day name already chosen for display.
	 * @return string
	 */
	private static function wp_locale_weekday_abbrev( int $day, string $full_label ): string {
		global $wp_locale;

		if ( ! isset( $wp_locale ) || ! $wp_locale instanceof \WP_Locale ) {
			return '';
		}

		$wp_full = $wp_locale->get_weekday( self::to_wp_weekday_index( $day ) );
		if ( ! is_string( $wp_full ) || $wp_full !== $full_label ) {
			return '';
		}

		$abbrev = $wp_locale->get_weekday_abbrev( $wp_full );
		return is_string( $abbrev ) ? $abbrev : '';
	}

	/**
	 * Lowercases a string with multibyte support when available.
	 *
	 * @since 1.3.1
	 * @param string $value Input string.
	 * @return string
	 */
	private static function lowercase( string $value ): string {
		return function_exists( 'mb_strtolower' )
			? mb_strtolower( $value )
			: strtolower( $value );
	}

	/**
	 * Decodes the JSON-encoded pricing tiers for a course post.
	 *
	 * @since 0.1.0
	 * @param int $post_id The course post ID.
	 * @return array<int, array{label: string, price: string}>
	 */
	public static function get_pricing_tiers( int $post_id ): array {
		$raw = (string) get_post_meta( $post_id, '_lektivo_course_pricing', true );
		if ( '' === $raw ) {
			return array();
		}
		$tiers = json_decode( $raw, true );
		return is_array( $tiers ) ? $tiers : array();
	}

	/**
	 * Returns the effective booking URL for a schedule.
	 *
	 * Uses the schedule's own booking URL when set, otherwise falls back to
	 * the booking URL of the linked course.
	 *
	 * @since 0.1.0
	 * @param int $schedule_id The schedule post ID.
	 * @return string
	 */
	public static function get_booking_url( int $schedule_id ): string {
		$url = (string) get_post_meta( $schedule_id, '_lektivo_schedule_booking_url', true );
		if ( '' !== $url ) {
			return $url;
		}

		$course_id = (int) get_post_meta( $schedule_id, '_lektivo_schedule_course_id', true );
		if ( $course_id > 0 ) {
			$url = (string) get_post_meta( $course_id, '_lektivo_course_booking_url', true );
		}

		return $url;
	}

	/**
	 * Returns highlights (bullet points) for a course as an array of strings.
	 *
	 * @since 0.2.0
	 * @param int $post_id The course post ID.
	 * @return array<int, string>
	 */
	public static function get_highlights( int $post_id ): array {
		$raw = (string) get_post_meta( $post_id, '_lektivo_course_highlights', true );
		if ( '' === $raw ) {
			return array();
		}
		$lines = explode( "\n", $raw );
		$lines = array_map( 'trim', $lines );
		return array_values( array_filter( $lines, fn( string $line ): bool => '' !== $line ) );
	}

	/**
	 * Locates a template file using the theme-override lookup chain.
	 *
	 * Lookup order:
	 *  1. Active theme:  theme/lektivo/{template-name}
	 *  2. Parent theme:  parent-theme/lektivo/{template-name}
	 *  3. Plugin default: plugin/templates/{template-name}
	 *
	 * @since 0.1.0
	 * @param string $template_name File name relative to lektivo/ (e.g. "single-lektivo_course.php").
	 * @return string Absolute path to the template, or empty string if not found.
	 */
	public static function locate_template( string $template_name ): string {
		$child_path  = get_stylesheet_directory() . '/lektivo/' . $template_name;
		$parent_path = get_template_directory() . '/lektivo/' . $template_name;
		$plugin_path = dirname( __DIR__, 1 ) . '/templates/' . $template_name;

		if ( file_exists( $child_path ) ) {
			return $child_path;
		}

		if ( file_exists( $parent_path ) ) {
			return $parent_path;
		}

		if ( file_exists( $plugin_path ) ) {
			return $plugin_path;
		}

		return '';
	}

	/**
	 * Returns data about the public bookable (or nearest) semester.
	 *
	 * Selection priority:
	 *  1. Among semesters with `_lektivo_semester_booking_opens` ≤ today, choose
	 *     the one with the latest booking-opens date. Equal dates break ties
	 *     by higher `term_id` (most recently created).
	 *  2. Otherwise fall back to calendar start/end: date-in-range → nearest
	 *     upcoming → most recent past (legacy behaviour for sites that have
	 *     not set booking-opens yet).
	 *
	 * Display `start` / `end` / week numbers come from optional term meta via
	 * {@see self::get_semester_date_range()}. They may be empty when unset.
	 *
	 * @since 0.2.0
	 * @return array{term_id: int, name: string, start: string, end: string, week_start: int, week_end: int}|null
	 */
	public static function get_current_semester(): ?array {
		if ( ! taxonomy_exists( 'lektivo_semester' ) ) {
			return null;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'lektivo_semester',
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return null;
		}

		/**
		 * Filters the calendar date used when resolving the current semester.
		 *
		 * Tests and operators can pin this to a YYYY-MM-DD string to verify
		 * booking-opens switch-over without depending on the real clock.
		 *
		 * @since 1.3.0
		 * @param string $today Today as YYYY-MM-DD (site timezone via wp_date).
		 */
		$today = (string) apply_filters( 'lektivo_current_date', wp_date( 'Y-m-d' ) );
		$term  = self::select_semester_by_booking_opens( $terms, $today );

		if ( null === $term ) {
			$term = self::select_semester_by_calendar( $terms, $today );
		}

		if ( null === $term ) {
			return null;
		}

		$range      = self::get_semester_date_range( (int) $term->term_id );
		$week_start = 0;
		$week_end   = 0;

		if ( '' !== $range['start'] && '' !== $range['end'] ) {
			$week_start = (int) gmdate( 'W', (int) strtotime( $range['start'] ) );
			$week_end   = (int) gmdate( 'W', (int) strtotime( $range['end'] ) );
		}

		return array(
			'term_id'    => (int) $term->term_id,
			'name'       => $term->name,
			'start'      => $range['start'],
			'end'        => $range['end'],
			'week_start' => $week_start,
			'week_end'   => $week_end,
		);
	}

	/**
	 * Returns optional display start/end dates for a semester term.
	 *
	 * Prefers `_lektivo_semester_start_date` / `_lektivo_semester_end_date` when both
	 * are set. Schedule posts currently store weekday + time only (no calendar
	 * session dates), so a range cannot be derived from schedules yet — in
	 * that case both values are empty and callers should omit date/week copy.
	 *
	 * @since 0.4.0
	 * @param int $term_id lektivo_semester term ID.
	 * @return array{start: string, end: string}
	 */
	public static function get_semester_date_range( int $term_id ): array {
		if ( $term_id <= 0 ) {
			return array(
				'start' => '',
				'end'   => '',
			);
		}

		$start = (string) get_term_meta( $term_id, '_lektivo_semester_start_date', true );
		$end   = (string) get_term_meta( $term_id, '_lektivo_semester_end_date', true );

		if ( '' !== $start && '' !== $end ) {
			return array(
				'start' => $start,
				'end'   => $end,
			);
		}

		return array(
			'start' => '',
			'end'   => '',
		);
	}

	/**
	 * Picks the semester with the latest booking-opens date that is ≤ today.
	 *
	 * When two or more eligible terms share the same booking-opens date, the
	 * higher `term_id` wins (most recently created) so the outcome does not
	 * depend on `get_terms()` iteration order.
	 *
	 * @since 0.4.0
	 * @param array<int, \WP_Term> $terms All semester terms.
	 * @param string               $today Today as YYYY-MM-DD.
	 * @return \WP_Term|null
	 */
	private static function select_semester_by_booking_opens( array $terms, string $today ): ?\WP_Term {
		$best_term  = null;
		$best_opens = '';

		foreach ( $terms as $term ) {
			$opens = (string) get_term_meta( $term->term_id, '_lektivo_semester_booking_opens', true );
			if ( '' === $opens || $opens > $today ) {
				continue;
			}

			$is_newer_open = null === $best_term || $opens > $best_opens;
			$is_same_open  = null !== $best_term
				&& $opens === $best_opens
				&& (int) $term->term_id > (int) $best_term->term_id;

			if ( $is_newer_open || $is_same_open ) {
				$best_term  = $term;
				$best_opens = $opens;
			}
		}

		return $best_term;
	}

	/**
	 * Legacy calendar selection: in-range → upcoming → most recent past.
	 *
	 * @since 0.4.0
	 * @param array<int, \WP_Term> $terms All semester terms.
	 * @param string               $today Today as YYYY-MM-DD.
	 * @return \WP_Term|null
	 */
	private static function select_semester_by_calendar( array $terms, string $today ): ?\WP_Term {
		$dated = array();

		foreach ( $terms as $term ) {
			$start = (string) get_term_meta( $term->term_id, '_lektivo_semester_start_date', true );
			$end   = (string) get_term_meta( $term->term_id, '_lektivo_semester_end_date', true );
			if ( '' === $start || '' === $end ) {
				continue;
			}

			$dated[] = array(
				'term'  => $term,
				'start' => $start,
				'end'   => $end,
			);
		}

		if ( empty( $dated ) ) {
			return null;
		}

		usort(
			$dated,
			static fn( array $a, array $b ): int => strcmp( $a['start'], $b['start'] )
		);

		$current  = null;
		$upcoming = null;

		foreach ( $dated as $entry ) {
			if ( $entry['start'] <= $today && $today <= $entry['end'] ) {
				$current = $entry['term'];
				break;
			}

			if ( $entry['start'] > $today && null === $upcoming ) {
				$upcoming = $entry['term'];
			}
		}

		if ( null !== $current ) {
			return $current;
		}

		if ( null !== $upcoming ) {
			return $upcoming;
		}

		$last = end( $dated );
		return false === $last ? null : $last['term'];
	}

	/**
	 * Returns published schedule posts taught by an instructor.
	 *
	 * Optionally restricts results to a single semester term.
	 *
	 * @since 0.2.0
	 * @param int      $instructor_id    The instructor post ID.
	 * @param int|null $semester_term_id Optional lektivo_semester term ID to filter by.
	 * @return array<int, \WP_Post> Schedule posts.
	 */
	public static function get_schedules_for_instructor( int $instructor_id, ?int $semester_term_id = null ): array {
		if ( $instructor_id <= 0 ) {
			return array();
		}

		$args = array(
			'post_type'      => 'lektivo_schedule',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Filtering schedules by their linked instructor.
			'meta_query'     => array(
				array(
					'key'   => '_lektivo_schedule_instructor_id',
					'value' => $instructor_id,
					'type'  => 'NUMERIC',
				),
			),
		);

		if ( null !== $semester_term_id && $semester_term_id > 0 ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Filtering schedules by semester term.
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'lektivo_semester',
					'field'    => 'term_id',
					'terms'    => $semester_term_id,
				),
			);
		}

		$schedules = get_posts( $args );

		return is_array( $schedules ) ? $schedules : array();
	}

	/**
	 * Returns a single-line formatted address for a location post.
	 *
	 * Combines street address and city when both are set.
	 *
	 * @since 0.2.0
	 * @param int $post_id The location post ID.
	 * @return string
	 */
	public static function get_location_address_line( int $post_id ): string {
		$address = (string) get_post_meta( $post_id, '_lektivo_location_address', true );
		$city    = (string) get_post_meta( $post_id, '_lektivo_location_city', true );

		if ( '' !== $address && '' !== $city ) {
			return $address . ', ' . $city;
		}

		return '' !== $address ? $address : $city;
	}

	/**
	 * Markup appended to links that open in a new tab.
	 *
	 * Includes a translated screen-reader cue and a visible indicator (#62).
	 *
	 * @since 1.3.3
	 * @return string Escaped HTML suffix for the link contents.
	 */
	public static function new_tab_link_suffix(): string {
		return '<span class="screen-reader-text"> '
			. esc_html__( '(opens in a new tab)', 'lektivo' )
			. '</span>'
			. '<span class="lektivo-new-tab" aria-hidden="true">&#8599;</span>';
	}
}
