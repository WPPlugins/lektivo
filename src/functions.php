<?php
/**
 * Lektivo global template helper functions.
 *
 * Thin wrappers around Lektivo\Helpers static methods. These are the
 * public API consumed by plugin templates and child-theme overrides.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lektivo_get_linked_post' ) ) {
	/**
	 * Returns a linked post only when it is safe to show publicly.
	 *
	 * @since 1.2.0
	 * @param int    $post_id   Linked post ID.
	 * @param string $post_type Expected post type slug.
	 * @return \WP_Post|null
	 */
	function lektivo_get_linked_post( int $post_id, string $post_type ): ?\WP_Post {
		return \Lektivo\LinkedPost::get( $post_id, $post_type );
	}
}

if ( ! function_exists( 'lektivo_classes' ) ) {
	/**
	 * Builds a class attribute value for Lektivo markup.
	 *
	 * Delegates to the legacy CourseKit compat layer when present so older
	 * themes that still style the previous class names keep working. New
	 * themes should target `lektivo-*` / `wp-block-lektivo-*` only.
	 *
	 * @since 1.2.0
	 * @param string $classes Space-separated class list.
	 * @return string
	 */
	function lektivo_classes( string $classes ): string {
		if ( class_exists( \Lektivo\Compat\LegacyCourseKit::class ) ) {
			return \Lektivo\Compat\LegacyCourseKit::dualize_class_list( $classes );
		}

		$parts = preg_split( '/\s+/', trim( $classes ) );
		if ( ! is_array( $parts ) ) {
			return '';
		}

		return implode( ' ', array_values( array_filter( $parts ) ) );
	}
}

if ( ! function_exists( 'lektivo_get_pricing_tiers' ) ) {
	/**
	 * Returns the decoded pricing tiers array for a course post.
	 *
	 * @since 0.1.0
	 * @param int $post_id     Course or schedule post ID.
	 * @param int $schedule_id Optional schedule for course-level fallback resolution.
	 * @return array<int, array{label: string, price: string}>
	 */
	function lektivo_get_pricing_tiers( int $post_id, int $schedule_id = 0 ): array {
		return \Lektivo\Helpers::get_pricing_tiers( $post_id, $schedule_id );
	}
}

if ( ! function_exists( 'lektivo_get_day_name' ) ) {
	/**
	 * Returns the localized day name for a 0-based day integer.
	 *
	 * @since 0.1.0
	 * @param int $day 0 = Monday, 6 = Sunday.
	 * @return string
	 */
	function lektivo_get_day_name( int $day ): string {
		return \Lektivo\Helpers::get_day_name( $day );
	}
}

if ( ! function_exists( 'lektivo_get_booking_url' ) ) {
	/**
	 * Returns the effective booking URL for a schedule post.
	 *
	 * Falls back to the linked course's booking URL when the schedule has
	 * no booking URL of its own.
	 *
	 * @since 0.1.0
	 * @param int $schedule_id Schedule post ID.
	 * @return string
	 */
	function lektivo_get_booking_url( int $schedule_id ): string {
		return \Lektivo\Helpers::get_booking_url( $schedule_id );
	}
}

if ( ! function_exists( 'lektivo_get_current_semester' ) ) {
	/**
	 * Returns data about the public bookable (or nearest) semester.
	 *
	 * Prefers `_lektivo_semester_booking_opens` (latest open ≤ today; equal dates
	 * break ties by higher term_id), then falls back to optional calendar
	 * start/end meta. Display dates may be empty.
	 *
	 * @since 0.2.0
	 * @return array{term_id: int, name: string, start: string, end: string, week_start: int, week_end: int, holidays: string}|null
	 */
	function lektivo_get_current_semester(): ?array {
		return \Lektivo\Helpers::get_current_semester();
	}
}

if ( ! function_exists( 'lektivo_get_schedules_for_instructor' ) ) {
	/**
	 * Returns published schedule posts taught by an instructor.
	 *
	 * @since 0.2.0
	 * @param int      $instructor_id    Instructor post ID.
	 * @param int|null $semester_term_id Optional lektivo_semester term ID to filter by.
	 * @return array<int, \WP_Post>
	 */
	function lektivo_get_schedules_for_instructor( int $instructor_id, ?int $semester_term_id = null ): array {
		return \Lektivo\Helpers::get_schedules_for_instructor( $instructor_id, $semester_term_id );
	}
}

if ( ! function_exists( 'lektivo_query_courses' ) ) {
	/**
	 * Queries published courses matching archive filter values.
	 *
	 * @since 0.2.0
	 * @param array{category?: int, difficulty?: int, style?: int, instructor?: int, location?: int} $filters Active filters.
	 * @param array<string, mixed>                                                                   $args    Optional WP_Query overrides.
	 * @return array<int, \WP_Post>
	 */
	function lektivo_query_courses( array $filters, array $args = array() ): array {
		return \Lektivo\CourseQuery::query( $filters, $args );
	}
}

if ( ! function_exists( 'lektivo_render_course_archive_holidays' ) ) {
	/**
	 * Renders semester holidays/breaks notices for the course archive header area.
	 *
	 * @since 1.4.0
	 * @param array<int, int> $course_ids Course post IDs shown on the archive page.
	 * @return string Rendered HTML or empty string.
	 */
	function lektivo_render_course_archive_holidays( array $course_ids ): string {
		$courses = array();
		foreach ( $course_ids as $course_id ) {
			$course_id = (int) $course_id;
			if ( $course_id <= 0 ) {
				continue;
			}

			$post = get_post( $course_id );
			if ( $post instanceof \WP_Post ) {
				$courses[] = $post;
			}
		}

		$semester_filter = -1;
		$active          = \Lektivo\CourseQuery::get_active_filters();
		if ( (int) ( $active['semester'] ?? 0 ) > 0 ) {
			$semester_filter = (int) $active['semester'];
		}

		return \Lektivo\Helpers::render_course_list_holidays_notices( $semester_filter, $courses );
	}
}

if ( ! function_exists( 'lektivo_render_course_grid' ) ) {
	/**
	 * Renders a grid of course cards identical to the lektivo/course-list block.
	 *
	 * Wraps the shared card markup in the same outer container the block uses
	 * (`wp-block-lektivo-course-list`) so themes style the cards once and get
	 * a consistent look everywhere — blocks, patterns, and future themes.
	 *
	 * @since 0.2.0
	 * @param array<int, int|\WP_Post>                                                                                                      $courses Course IDs or post objects, in display order.
	 * @param array{columns?: int, showDifficulty?: bool, showExcerpt?: bool, showPricing?: bool, bookingPolicy?: string, semesterId?: int} $options Display options (defaults match Course List / archive).
	 * @return string Rendered HTML, or empty string when there are no courses.
	 */
	function lektivo_render_course_grid( array $courses, array $options = array() ): string {
		$columns = isset( $options['columns'] ) ? (int) $options['columns'] : 1;
		$grid    = \Lektivo\CourseCard::render_grid( $courses, $columns, $options );

		if ( '' === $grid ) {
			return '';
		}

		$wrapper = esc_attr( lektivo_classes( 'wp-block-lektivo-course-list' ) );

		return '<div class="' . $wrapper . '" data-lektivo-filter-results="courses">' . $grid . '</div>';
	}
}

if ( ! function_exists( 'lektivo_render_course_sidebar' ) ) {
	/**
	 * Renders the course sidebar panel for single course templates.
	 *
	 * @since 0.2.0
	 * @param int $post_id Course post ID. Defaults to the current post in the loop.
	 * @return string Rendered HTML, or empty string when unavailable.
	 */
	function lektivo_render_course_sidebar( int $post_id = 0 ): string {
		if ( $post_id <= 0 ) {
			$post_id = (int) get_the_ID();
		}
		if ( $post_id <= 0 ) {
			$post_id = (int) get_queried_object_id();
		}

		return \Lektivo\CourseCard::render_sidebar( $post_id );
	}
}

if ( ! function_exists( 'lektivo_get_location_address_line' ) ) {
	/**
	 * Returns a single-line formatted address for a location post.
	 *
	 * @since 0.2.0
	 * @param int $post_id Location post ID.
	 * @return string
	 */
	function lektivo_get_location_address_line( int $post_id ): string {
		return \Lektivo\Helpers::get_location_address_line( $post_id );
	}
}

if ( ! function_exists( 'lektivo_get_template' ) ) {
	/**
	 * Loads a Lektivo template, allowing theme overrides.
	 *
	 * @since 0.1.0
	 * @param string $template_name Template file name (e.g. "single-lektivo_course.php").
	 * @return void
	 */
	function lektivo_get_template( string $template_name ): void {
		$file = \Lektivo\Helpers::locate_template( $template_name );
		if ( '' !== $file ) {
			load_template( $file, false );
		}
	}
}

if ( ! function_exists( 'lektivo_get_header' ) ) {
	/**
	 * Outputs the theme header with block-theme compatibility.
	 *
	 * Block themes (FSE) have no header.php. Calling get_header() on them
	 * falls through to wp-includes/theme-compat/header.php, which fires a
	 * deprecation warning. This wrapper detects block themes and pre-renders
	 * both the header and footer block template parts via do_blocks() *before*
	 * wp_head() runs, so that block-generated inline styles (per-instance
	 * layout classes, wp-block-heading-inline-css, etc.) are registered in
	 * time to appear in <head>. The pre-rendered footer HTML is stored in a
	 * global for lektivo_get_footer() to output.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	function lektivo_get_header(): void {
		if ( wp_is_block_theme() ) {
			// Pre-render template parts first so do_blocks() registers all
			// block-generated styles before wp_head() outputs the <head>.
			$header_tpl  = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
			$header_html = ( $header_tpl && ! empty( $header_tpl->content ) )
				? do_blocks( $header_tpl->content )
				: '';

			$footer_tpl  = get_block_template( get_stylesheet() . '//footer', 'wp_template_part' );
			$footer_html = ( $footer_tpl && ! empty( $footer_tpl->content ) )
				? do_blocks( $footer_tpl->content )
				: '';

			global $lektivo_block_footer_html;
			$lektivo_block_footer_html = $footer_html;

			?>
<!DOCTYPE html>
<html <?php echo get_language_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
<head>
			<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
			<?php
			wp_body_open();
			?>
<div class="wp-site-blocks">
<header class="wp-block-template-part">
			<?php echo $header_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</header>
<div class="is-layout-constrained wp-block-group lektivo-content-area" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50);">
			<?php
		} else {
			get_header();
		}
	}
}

if ( ! function_exists( 'lektivo_get_footer' ) ) {
	/**
	 * Outputs the theme footer with block-theme compatibility.
	 *
	 * Pair with lektivo_get_header(). For block themes, outputs the
	 * pre-rendered footer HTML (collected in lektivo_get_header() so block
	 * styles appear in <head>) and closes the document. For classic themes,
	 * delegates to get_footer().
	 *
	 * @since 0.1.0
	 * @return void
	 */
	function lektivo_get_footer(): void {
		if ( wp_is_block_theme() ) {
			global $lektivo_block_footer_html;
			?>
</div><!-- .lektivo-content-area -->
<footer class="wp-block-template-part">
			<?php echo $lektivo_block_footer_html ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</footer>
</div><!-- .wp-site-blocks -->
			<?php
			wp_footer();
			?>
</body>
</html>
			<?php
		} else {
			get_footer();
		}
	}
}
