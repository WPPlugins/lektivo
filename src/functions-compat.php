<?php
/**
 * Deprecated coursekit_* function wrappers for companion themes.
 *
 * Loaded after src/functions.php. Emits _deprecated_function() only when
 * WP_DEBUG is on so public visitors never see notices.
 *
 * @package Lektivo
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Triggers a deprecation notice only when WP_DEBUG is enabled.
 *
 * @since 1.2.0
 * @param string $function_name  Deprecated function name.
 * @param string $replacement Replacement function name.
 * @return void
 */
function lektivo_maybe_deprecate_coursekit_function( string $function_name, string $replacement ): void {
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core deprecation helper.
		_deprecated_function( $function_name, '1.2.0', $replacement );
	}
}

if ( ! function_exists( 'coursekit_get_pricing_tiers' ) ) {
	/**
	 * Deprecated wrapper for lektivo_get_pricing_tiers().
	 *
	 * @deprecated 1.2.0 Use lektivo_get_pricing_tiers().
	 * @param int $post_id Course post ID.
	 * @return array<int, array{label: string, price: string}>
	 */
	function coursekit_get_pricing_tiers( int $post_id ): array {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_get_pricing_tiers' );
		return lektivo_get_pricing_tiers( $post_id );
	}
}

if ( ! function_exists( 'coursekit_get_day_name' ) ) {
	/**
	 * Deprecated wrapper for lektivo_get_day_name().
	 *
	 * @deprecated 1.2.0 Use lektivo_get_day_name().
	 * @param int $day 0 = Monday, 6 = Sunday.
	 * @return string
	 */
	function coursekit_get_day_name( int $day ): string {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_get_day_name' );
		return lektivo_get_day_name( $day );
	}
}

if ( ! function_exists( 'coursekit_get_booking_url' ) ) {
	/**
	 * Deprecated wrapper for lektivo_get_booking_url().
	 *
	 * @deprecated 1.2.0 Use lektivo_get_booking_url().
	 * @param int $schedule_id Schedule post ID.
	 * @return string
	 */
	function coursekit_get_booking_url( int $schedule_id ): string {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_get_booking_url' );
		return lektivo_get_booking_url( $schedule_id );
	}
}

if ( ! function_exists( 'coursekit_get_current_semester' ) ) {
	/**
	 * Deprecated wrapper for lektivo_get_current_semester().
	 *
	 * @deprecated 1.2.0 Use lektivo_get_current_semester().
	 * @return array{term_id: int, name: string, start: string, end: string, week_start: int, week_end: int}|null
	 */
	function coursekit_get_current_semester(): ?array {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_get_current_semester' );
		return lektivo_get_current_semester();
	}
}

if ( ! function_exists( 'coursekit_get_schedules_for_instructor' ) ) {
	/**
	 * Deprecated wrapper for lektivo_get_schedules_for_instructor().
	 *
	 * @deprecated 1.2.0 Use lektivo_get_schedules_for_instructor().
	 * @param int      $instructor_id Instructor post ID.
	 * @param int|null $semester_term_id Optional semester term ID.
	 * @return array<int, \WP_Post>
	 */
	function coursekit_get_schedules_for_instructor( int $instructor_id, ?int $semester_term_id = null ): array {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_get_schedules_for_instructor' );
		return lektivo_get_schedules_for_instructor( $instructor_id, $semester_term_id );
	}
}

if ( ! function_exists( 'coursekit_query_courses' ) ) {
	/**
	 * Deprecated wrapper for lektivo_query_courses().
	 *
	 * @deprecated 1.2.0 Use lektivo_query_courses().
	 * @param array{category?: int, difficulty?: int, style?: int, instructor?: int, location?: int} $filters Active filters.
	 * @param array<string, mixed>                                                                   $args    WP_Query overrides.
	 * @return array<int, \WP_Post>
	 */
	function coursekit_query_courses( array $filters, array $args = array() ): array {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_query_courses' );
		return lektivo_query_courses( $filters, $args );
	}
}

if ( ! function_exists( 'coursekit_render_course_grid' ) ) {
	/**
	 * Deprecated wrapper for lektivo_render_course_grid().
	 *
	 * @deprecated 1.2.0 Use lektivo_render_course_grid().
	 * @param array<int, int|\WP_Post>                                                            $courses Courses.
	 * @param array{columns?: int, showDifficulty?: bool, showExcerpt?: bool, showPricing?: bool} $options Options.
	 * @return string
	 */
	function coursekit_render_course_grid( array $courses, array $options = array() ): string {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_render_course_grid' );
		return lektivo_render_course_grid( $courses, $options );
	}
}

if ( ! function_exists( 'coursekit_render_course_sidebar' ) ) {
	/**
	 * Deprecated wrapper for lektivo_render_course_sidebar().
	 *
	 * @deprecated 1.2.0 Use lektivo_render_course_sidebar().
	 * @param int $post_id Course post ID.
	 * @return string
	 */
	function coursekit_render_course_sidebar( int $post_id = 0 ): string {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_render_course_sidebar' );
		return lektivo_render_course_sidebar( $post_id );
	}
}

if ( ! function_exists( 'coursekit_get_location_address_line' ) ) {
	/**
	 * Deprecated wrapper for lektivo_get_location_address_line().
	 *
	 * @deprecated 1.2.0 Use lektivo_get_location_address_line().
	 * @param int $post_id Location post ID.
	 * @return string
	 */
	function coursekit_get_location_address_line( int $post_id ): string {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_get_location_address_line' );
		return lektivo_get_location_address_line( $post_id );
	}
}

if ( ! function_exists( 'coursekit_get_template' ) ) {
	/**
	 * Deprecated wrapper for lektivo_get_template().
	 *
	 * @deprecated 1.2.0 Use lektivo_get_template().
	 * @param string $template_name Template file name.
	 * @return void
	 */
	function coursekit_get_template( string $template_name ): void {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_get_template' );
		lektivo_get_template( $template_name );
	}
}

if ( ! function_exists( 'coursekit_get_header' ) ) {
	/**
	 * Deprecated wrapper for lektivo_get_header().
	 *
	 * @deprecated 1.2.0 Use lektivo_get_header().
	 * @return void
	 */
	function coursekit_get_header(): void {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_get_header' );
		lektivo_get_header();
	}
}

if ( ! function_exists( 'coursekit_get_footer' ) ) {
	/**
	 * Deprecated wrapper for lektivo_get_footer().
	 *
	 * @deprecated 1.2.0 Use lektivo_get_footer().
	 * @return void
	 */
	function coursekit_get_footer(): void {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_get_footer' );
		lektivo_get_footer();
	}
}

if ( ! function_exists( 'coursekit_get_linked_post' ) ) {
	/**
	 * Deprecated wrapper for lektivo_get_linked_post().
	 *
	 * @deprecated 1.2.0 Use lektivo_get_linked_post().
	 * @param int    $post_id   Post ID.
	 * @param string $post_type Expected post type.
	 * @return \WP_Post|null
	 */
	function coursekit_get_linked_post( int $post_id, string $post_type ): ?\WP_Post {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_get_linked_post' );
		return lektivo_get_linked_post( $post_id, $post_type );
	}
}

if ( ! function_exists( 'coursekit_fs' ) ) {
	/**
	 * Deprecated Freemius helper alias.
	 *
	 * Soft alias so themes checking coursekit_fs() do not fatal after rename.
	 *
	 * @deprecated 1.2.0 Use lektivo_fs().
	 * @return \Freemius|null
	 */
	function coursekit_fs() {
		lektivo_maybe_deprecate_coursekit_function( __FUNCTION__, 'lektivo_fs' );
		return function_exists( 'lektivo_fs' ) ? lektivo_fs() : null;
	}
}
