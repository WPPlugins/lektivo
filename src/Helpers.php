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
	 * Decodes the JSON-encoded pricing tiers for a course or schedule post.
	 *
	 * When a schedule ID is passed, reads schedule meta and falls back to the
	 * linked course. When a course ID is passed with a schedule context, prefers
	 * that schedule's values with course fallback.
	 *
	 * @since 0.1.0
	 * @param int $post_id       Course or schedule post ID (course when using fallback context).
	 * @param int $schedule_id   Preferred schedule (0 = infer from post type or course meta only).
	 * @return array<int, array{label: string, price: string}>
	 */
	public static function get_pricing_tiers( int $post_id, int $schedule_id = 0 ): array {
		if ( $schedule_id > 0 ) {
			return self::decode_pricing_tiers_with_course_fallback( $schedule_id );
		}

		$post = get_post( $post_id );
		if ( $post instanceof \WP_Post && 'lektivo_schedule' === $post->post_type ) {
			return self::decode_pricing_tiers_with_course_fallback( $post_id );
		}

		return self::decode_pricing_json( (string) get_post_meta( $post_id, '_lektivo_course_pricing', true ) );
	}

	/**
	 * Effective session count for display: schedule value, then course fallback.
	 *
	 * @since 1.4.0
	 * @param int $course_id   Course post ID.
	 * @param int $schedule_id Schedule post ID (0 = course meta only).
	 * @return int
	 */
	public static function get_sessions_count( int $course_id, int $schedule_id = 0 ): int {
		if ( $schedule_id > 0 ) {
			$sessions = (int) get_post_meta( $schedule_id, '_lektivo_schedule_sessions_count', true );
			if ( $sessions > 0 ) {
				return $sessions;
			}
		}

		return (int) get_post_meta( $course_id, '_lektivo_course_sessions_count', true );
	}

	/**
	 * Effective duration text: schedule value, then course fallback.
	 *
	 * @since 1.4.0
	 * @param int $course_id   Course post ID.
	 * @param int $schedule_id Schedule post ID (0 = course meta only).
	 * @return string
	 */
	public static function get_duration( int $course_id, int $schedule_id = 0 ): string {
		if ( $schedule_id > 0 ) {
			$duration = (string) get_post_meta( $schedule_id, '_lektivo_schedule_duration', true );
			if ( '' !== $duration ) {
				return $duration;
			}
		}

		return (string) get_post_meta( $course_id, '_lektivo_course_duration', true );
	}

	/**
	 * Whether published schedules resolve to different sessions, duration, or pricing.
	 *
	 * Compares effective values (schedule meta with course fallback). Used to decide
	 * whether the single course template shows one shared block or per-schedule sections.
	 *
	 * @since 1.4.0
	 * @param int                 $course_id      Course post ID.
	 * @param array<int, WP_Post> $schedule_posts Published schedule posts for the course.
	 * @return bool True when at least two schedules differ after fallback resolution.
	 */
	public static function course_schedules_differ_in_session_pricing( int $course_id, array $schedule_posts ): bool {
		$signatures = array();

		foreach ( $schedule_posts as $schedule_post ) {
			if ( ! $schedule_post instanceof \WP_Post ) {
				continue;
			}
			$signatures[] = self::resolved_session_pricing_signature(
				$course_id,
				(int) $schedule_post->ID
			);
		}

		if ( count( $signatures ) < 2 ) {
			return false;
		}

		return count( array_unique( $signatures, SORT_REGULAR ) ) > 1;
	}

	/**
	 * Builds a comparable signature for resolved session, duration, and pricing.
	 *
	 * @since 1.4.0
	 * @param int $course_id   Course post ID.
	 * @param int $schedule_id Schedule post ID.
	 * @return string
	 */
	private static function resolved_session_pricing_signature( int $course_id, int $schedule_id ): string {
		$sessions = self::get_sessions_count( $course_id, $schedule_id );
		$duration = self::get_duration( $course_id, $schedule_id );
		$tiers    = self::get_pricing_tiers( $course_id, $schedule_id );

		return (string) $sessions . "\0" . $duration . "\0" . self::pricing_tiers_signature( $tiers );
	}

	/**
	 * Normalizes pricing tiers for stable comparison.
	 *
	 * @since 1.4.0
	 * @param array<int, array{label: string, price: string}> $tiers Pricing tiers.
	 * @return string
	 */
	private static function pricing_tiers_signature( array $tiers ): string {
		if ( empty( $tiers ) ) {
			return '';
		}

		$normalized = array();
		foreach ( $tiers as $tier ) {
			$normalized[] = array(
				'label' => (string) ( $tier['label'] ?? '' ),
				'price' => (string) ( $tier['price'] ?? '' ),
			);
		}

		return (string) wp_json_encode( $normalized );
	}

	/**
	 * Reads pricing tiers from a schedule post, then the linked course.
	 *
	 * @since 1.4.0
	 * @param int $schedule_id Schedule post ID.
	 * @return array<int, array{label: string, price: string}>
	 */
	private static function decode_pricing_tiers_with_course_fallback( int $schedule_id ): array {
		$raw   = (string) get_post_meta( $schedule_id, '_lektivo_schedule_pricing', true );
		$tiers = self::decode_pricing_json( $raw );
		if ( ! empty( $tiers ) ) {
			return $tiers;
		}

		$course_id = (int) get_post_meta( $schedule_id, '_lektivo_schedule_course_id', true );
		if ( $course_id <= 0 ) {
			return array();
		}

		return self::decode_pricing_json( (string) get_post_meta( $course_id, '_lektivo_course_pricing', true ) );
	}

	/**
	 * Decodes stored JSON pricing tiers into a normalized array.
	 *
	 * @since 1.4.0
	 * @param string $raw JSON-encoded tiers.
	 * @return array<int, array{label: string, price: string}>
	 */
	private static function decode_pricing_json( string $raw ): array {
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
	 * Parses stored open-for-booking term meta to a site-timezone instant.
	 *
	 * Date-only values (`YYYY-MM-DD`) mean 00:00 on that calendar day.
	 *
	 * @since 1.4.0
	 * @param string $stored Raw meta value.
	 * @return \DateTimeImmutable|null Null when unset or invalid.
	 */
	public static function booking_opens_instant( string $stored ): ?\DateTimeImmutable {
		$stored = sanitize_text_field( $stored );
		if ( '' === $stored ) {
			return null;
		}

		$timezone = wp_timezone();

		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $stored ) ) {
			$instant = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $stored . ' 00:00:00', $timezone );
			return false !== $instant ? $instant : null;
		}

		if ( preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $stored ) ) {
			$instant = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $stored, $timezone );
			return false !== $instant ? $instant : null;
		}

		return null;
	}

	/**
	 * Splits stored booking-opens meta into HTML date and time field values.
	 *
	 * @since 1.4.0
	 * @param string $stored Raw meta value.
	 * @return array{date: string, time: string}
	 */
	public static function split_booking_opens_stored( string $stored ): array {
		if ( preg_match( '/^(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2})$/', $stored, $matches ) ) {
			return array(
				'date' => $matches[1],
				'time' => $matches[2],
			);
		}

		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $stored ) ) {
			return array(
				'date' => $stored,
				'time' => '',
			);
		}

		return array(
			'date' => '',
			'time' => '',
		);
	}

	/**
	 * Returns the effective site-local instant for booking switch-over checks.
	 *
	 * Uses {@see lektivo_current_now} when set (`YYYY-MM-DD` or `YYYY-MM-DD HH:MM`).
	 * When only {@see lektivo_current_date} is pinned, treats the moment as the end
	 * of that calendar day so date-only open dates stay open for the whole day.
	 *
	 * @since 1.4.0
	 * @return \DateTimeImmutable
	 */
	public static function current_site_datetime(): \DateTimeImmutable {
		$timezone = wp_timezone();

		/**
		 * Filters the current date-time used for semester booking switch-over.
		 *
		 * @since 1.4.0
		 * @param string|null $now Site-local `YYYY-MM-DD HH:MM`, `YYYY-MM-DD`, or null for the real clock.
		 */
		$filtered_now = apply_filters( 'lektivo_current_now', null );
		if ( is_string( $filtered_now ) && '' !== $filtered_now ) {
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $filtered_now ) ) {
				$filtered_now .= ' 00:00';
			}

			$parsed = self::booking_opens_instant( $filtered_now );
			if ( null !== $parsed ) {
				return $parsed;
			}
		}

		$default_today = wp_date( 'Y-m-d' );
		/** This filter is documented in Lektivo\Helpers::get_current_semester(). */
		$pinned_date = (string) apply_filters( 'lektivo_current_date', $default_today );
		if ( $pinned_date !== $default_today ) {
			$end_of_day = \DateTimeImmutable::createFromFormat(
				'Y-m-d H:i:s',
				$pinned_date . ' 23:59:59',
				$timezone
			);
			if ( false !== $end_of_day ) {
				return $end_of_day;
			}
		}

		return new \DateTimeImmutable( 'now', $timezone );
	}

	/**
	 * Reference instant for booking-open comparisons.
	 *
	 * Uses {@see lektivo_current_now} when set. When callers pass an explicit
	 * calendar day (`YYYY-MM-DD`), that day is treated as whole-day context (end
	 * of day). Otherwise the real site clock applies.
	 *
	 * @since 1.4.0
	 * @param string|null $explicit_calendar_day Optional pinned day from callers.
	 * @return \DateTimeImmutable
	 */
	public static function booking_reference_datetime( ?string $explicit_calendar_day = null ): \DateTimeImmutable {
		/**
		 * This filter is documented in Lektivo\Helpers::current_site_datetime().
		 *
		 * @var string|null $filtered_now
		 */
		$filtered_now = apply_filters( 'lektivo_current_now', null );
		if ( is_string( $filtered_now ) && '' !== $filtered_now ) {
			return self::current_site_datetime();
		}

		if ( null !== $explicit_calendar_day && '' !== $explicit_calendar_day ) {
			$timezone = wp_timezone();
			$end      = \DateTimeImmutable::createFromFormat(
				'Y-m-d H:i:s',
				$explicit_calendar_day . ' 23:59:59',
				$timezone
			);
			if ( false !== $end ) {
				return $end;
			}
		}

		return self::current_site_datetime();
	}

	/**
	 * Whether booking has reached or passed the stored open-for-booking instant.
	 *
	 * @since 1.4.0
	 * @param string                         $stored Raw `_lektivo_semester_booking_opens` value.
	 * @param \DateTimeImmutable|string|null $reference Optional reference instant or explicit calendar day.
	 * @return bool
	 */
	public static function is_booking_opens_effective( string $stored, \DateTimeImmutable|string|null $reference = null ): bool {
		$opens = self::booking_opens_instant( $stored );
		if ( null === $opens ) {
			return false;
		}

		if ( $reference instanceof \DateTimeImmutable ) {
			$moment = $reference;
		} elseif ( is_string( $reference ) && '' !== $reference ) {
			$moment = self::booking_reference_datetime( $reference );
		} else {
			$moment = self::current_site_datetime();
		}

		return $opens <= $moment;
	}

	/**
	 * Compares two stored booking-opens values by effective instant (newest first).
	 *
	 * @since 1.4.0
	 * @param string $left  Stored meta value.
	 * @param string $right Stored meta value.
	 * @return int -1, 0, or 1 like strcmp for the instant ordering.
	 */
	public static function compare_booking_opens_stored( string $left, string $right ): int {
		$left_instant  = self::booking_opens_instant( $left );
		$right_instant = self::booking_opens_instant( $right );

		if ( null === $left_instant && null === $right_instant ) {
			return 0;
		}

		if ( null === $left_instant ) {
			return -1;
		}

		if ( null === $right_instant ) {
			return 1;
		}

		return $left_instant <=> $right_instant;
	}

	/**
	 * Returns data about the public bookable (or nearest) semester.
	 *
	 * Selection priority:
	 *  1. Among semesters with `_lektivo_semester_booking_opens` on or before now, choose
	 *     the one with the latest booking-opens instant. Equal instants break ties
	 *     by higher `term_id` (most recently created).
	 *  2. Otherwise fall back to calendar start/end: date-in-range → nearest
	 *     upcoming → most recent past (legacy behaviour for sites that have
	 *     not set booking-opens yet).
	 *
	 * Display `start` / `end` / week numbers come from optional term meta via
	 * {@see self::get_semester_date_range()}. They may be empty when unset.
	 *
	 * @since 0.2.0
	 * @return array{term_id: int, name: string, start: string, end: string, week_start: int, week_end: int, holidays: string}|null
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

		$term_id = (int) $term->term_id;

		return array(
			'term_id'    => $term_id,
			'name'       => $term->name,
			'start'      => $range['start'],
			'end'        => $range['end'],
			'week_start' => $week_start,
			'week_end'   => $week_end,
			'holidays'   => self::get_semester_holidays( $term_id, $today ),
		);
	}

	/**
	 * Returns holidays/breaks copy for a semester when the term is upcoming or running.
	 *
	 * @since 1.4.0
	 * @param int         $term_id Semester term ID.
	 * @param string|null $today   Optional YYYY-MM-DD for phase detection.
	 * @return string Plain text or empty when past, unknown phase, or unset meta.
	 */
	public static function get_semester_holidays( int $term_id, ?string $today = null ): string {
		if ( $term_id <= 0 ) {
			return '';
		}

		$phase = CourseLifecycle::get_semester_phase( $term_id, $today );
		if ( CourseLifecycle::PHASE_UPCOMING !== $phase && CourseLifecycle::PHASE_RUNNING !== $phase ) {
			return '';
		}

		$stored = (string) get_term_meta( $term_id, '_lektivo_semester_holidays', true );
		$stored = trim( $stored );
		if ( '' === $stored ) {
			return '';
		}

		return $stored;
	}

	/**
	 * Resolves which semester term IDs may surface holidays for a course list.
	 *
	 * @since 1.4.0
	 * @param int                  $semester_filter Block or archive semester (-1 all, 0 current, >0 fixed).
	 * @param array<int, \WP_Post> $courses         Courses in the list (for all-terms scope).
	 * @return array<int, int> Unique term IDs.
	 */
	public static function resolve_holidays_term_scope( int $semester_filter, array $courses ): array {
		if ( $semester_filter > 0 ) {
			return array( $semester_filter );
		}

		if ( 0 === $semester_filter ) {
			$current = self::get_current_semester();
			if ( null === $current ) {
				return array();
			}

			return array( (int) $current['term_id'] );
		}

		$term_ids = array();
		foreach ( $courses as $course ) {
			$course_id = $course instanceof \WP_Post ? (int) $course->ID : (int) $course;
			if ( $course_id <= 0 ) {
				continue;
			}

			foreach ( CourseLifecycle::get_course_semester_term_ids( $course_id ) as $term_id ) {
				$term_ids[ (int) $term_id ] = (int) $term_id;
			}
		}

		ksort( $term_ids );

		return array_values( $term_ids );
	}

	/**
	 * Collects semester term IDs linked to courses that match a lifecycle phase and scope.
	 *
	 * @since 1.4.0
	 * @param string               $phase           upcoming or running.
	 * @param array<int, \WP_Post> $courses         Course posts in the section.
	 * @param int                  $semester_filter Semester filter from the list (-1, 0, or term ID).
	 * @return array<int, int>
	 */
	public static function collect_semester_term_ids_for_phase( string $phase, array $courses, int $semester_filter ): array {
		if ( -1 !== $semester_filter ) {
			$found = array();

			foreach ( self::resolve_holidays_term_scope( $semester_filter, $courses ) as $term_id ) {
				$term_id = (int) $term_id;
				if ( CourseLifecycle::get_semester_phase( $term_id ) !== $phase ) {
					continue;
				}

				if ( '' === self::get_semester_holidays( $term_id ) ) {
					continue;
				}

				$found[ $term_id ] = $term_id;
			}

			ksort( $found );

			return array_values( $found );
		}

		$found = array();

		foreach ( $courses as $course ) {
			$course_id = $course instanceof \WP_Post ? (int) $course->ID : (int) $course;
			if ( $course_id <= 0 ) {
				continue;
			}

			foreach ( CourseLifecycle::get_course_semester_term_ids( $course_id ) as $term_id ) {
				$term_id = (int) $term_id;
				if ( CourseLifecycle::get_semester_phase( $term_id ) !== $phase ) {
					continue;
				}

				if ( '' === self::get_semester_holidays( $term_id ) ) {
					continue;
				}

				$found[ $term_id ] = $term_id;
			}
		}

		ksort( $found );

		return array_values( $found );
	}

	/**
	 * Renders one holidays/breaks notice block.
	 *
	 * @since 1.4.0
	 * @param string $text      Plain notice body (already vetted via {@see get_semester_holidays()}).
	 * @param string $term_name Optional semester name when several notices appear together.
	 * @return string HTML or empty when body is empty.
	 */
	public static function render_semester_holidays_notice( string $text, string $term_name = '' ): string {
		if ( '' === trim( $text ) ) {
			return '';
		}

		$html  = '<div class="lektivo-semester-holidays-notice">';
		$html .= '<h2 class="lektivo-semester-holidays-notice__heading">';
		$html .= esc_html__( 'Holidays / breaks', 'lektivo' );
		$html .= '</h2>';

		if ( '' !== $term_name ) {
			$html .= '<p class="lektivo-semester-holidays-notice__term">';
			$html .= esc_html( $term_name );
			$html .= '</p>';
		}

		$html .= '<div class="lektivo-semester-holidays-notice__body">';
		$html .= nl2br( esc_html( $text ), false );
		$html .= '</div>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Renders holidays notices for the given semester term IDs.
	 *
	 * @since 1.4.0
	 * @param array<int, int> $term_ids Unique semester term IDs (already scoped).
	 * @return string Combined HTML or empty string.
	 */
	public static function render_semester_holidays_notices_for_terms( array $term_ids ): string {
		$entries = array();

		foreach ( $term_ids as $term_id ) {
			$term_id = (int) $term_id;
			$text    = self::get_semester_holidays( $term_id );
			if ( '' === $text ) {
				continue;
			}

			$term = get_term( $term_id, 'lektivo_semester' );
			$name = ( $term instanceof \WP_Term && ! is_wp_error( $term ) ) ? $term->name : '';

			$entries[] = array(
				'text' => $text,
				'name' => $name,
			);
		}

		if ( empty( $entries ) ) {
			return '';
		}

		$show_names = count( $entries ) > 1;
		$html       = '';

		foreach ( $entries as $entry ) {
			$html .= self::render_semester_holidays_notice(
				$entry['text'],
				$show_names ? $entry['name'] : ''
			);
		}

		return $html;
	}

	/**
	 * Renders holidays notices for courses shown at the top of a flat list.
	 *
	 * @since 1.4.0
	 * @param int                  $semester_filter Semester filter (-1, 0, or term ID).
	 * @param array<int, \WP_Post> $courses         Course posts in the list.
	 * @return string
	 */
	public static function render_course_list_holidays_notices( int $semester_filter, array $courses ): string {
		$scope = self::resolve_holidays_term_scope( $semester_filter, $courses );

		if ( -1 === $semester_filter ) {
			$eligible = array();
			foreach ( $scope as $term_id ) {
				if ( '' !== self::get_semester_holidays( (int) $term_id ) ) {
					$eligible[] = (int) $term_id;
				}
			}

			return self::render_semester_holidays_notices_for_terms( $eligible );
		}

		return self::render_semester_holidays_notices_for_terms( $scope );
	}

	/**
	 * Renders holidays notices for a grouped lifecycle section.
	 *
	 * @since 1.4.0
	 * @param string               $phase           upcoming or running.
	 * @param array<int, \WP_Post> $courses         Courses in that section.
	 * @param int                  $semester_filter Semester filter from the block.
	 * @return string
	 */
	public static function render_grouped_section_holidays_notices( string $phase, array $courses, int $semester_filter ): string {
		if ( CourseLifecycle::PHASE_PAST === $phase ) {
			return '';
		}

		$term_ids = self::collect_semester_term_ids_for_phase( $phase, $courses, $semester_filter );

		return self::render_semester_holidays_notices_for_terms( $term_ids );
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
	private static function select_semester_by_booking_opens( array $terms, string $today ): ?\WP_Term { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$best_term  = null;
		$best_opens = '';
		$now        = self::current_site_datetime();

		foreach ( $terms as $term ) {
			$opens   = (string) get_term_meta( $term->term_id, '_lektivo_semester_booking_opens', true );
			$instant = self::booking_opens_instant( $opens );
			if ( null === $instant || $instant > $now ) {
				continue;
			}

			$is_newer_open = null === $best_term || self::compare_booking_opens_stored( $opens, $best_opens ) > 0;
			$is_same_open  = null !== $best_term
				&& 0 === self::compare_booking_opens_stored( $opens, $best_opens )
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
	 * Always includes a translated screen-reader cue. The visible ↗ indicator
	 * (#62) is optional — address-card Directions omit it so themes are not
	 * forced to restyle a separate blue arrow (#74).
	 *
	 * @since 1.3.3
	 * @since 1.4.0 `$with_visible_icon` for callers that only need the SR cue.
	 * @param bool $with_visible_icon Whether to append the visible ↗ span.
	 * @return string Escaped HTML suffix for the link contents.
	 */
	public static function new_tab_link_suffix( bool $with_visible_icon = true ): string {
		$html = '<span class="screen-reader-text"> '
			. esc_html__( '(opens in a new tab)', 'lektivo' )
			. '</span>';

		if ( $with_visible_icon ) {
			$html .= '<span class="lektivo-new-tab" aria-hidden="true">&#8599;</span>';
		}

		return $html;
	}
}
