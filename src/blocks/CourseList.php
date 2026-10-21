<?php
/**
 * Course List block registration and server-side rendering.
 *
 * @package Lektivo\Blocks
 */

declare( strict_types=1 );

namespace Lektivo\Blocks;

use Lektivo\CourseCard;
use Lektivo\CourseLifecycle;
use Lektivo\CourseQuery;
use Lektivo\Helpers;

/**
 * Registers and renders the lektivo/course-list dynamic block.
 *
 * Block metadata lives in build/blocks/course-list/block.json (compiled from
 * src/blocks/course-list/block.json by @wordpress/scripts). If the compiled
 * build is not present (e.g. in CI before npm run build), registration is
 * skipped gracefully so PHP tests still run.
 *
 * @since 0.1.0
 */
class CourseList {

	/**
	 * Plugin root directory (two levels up from this file).
	 *
	 * @since 0.1.0
	 * @var string
	 */
	private string $plugin_dir;

	/**
	 * Sets the plugin root directory path.
	 *
	 * @since 0.1.0
	 */
	public function __construct() {
		$this->plugin_dir = dirname( __DIR__, 2 );
	}

	/**
	 * Registers WordPress hooks for the block.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_block' ) );
		add_filter( 'render_block_data', array( $this, 'migrate_legacy_semester_attribute' ) );
	}

	/**
	 * Preserves all-terms behaviour for Course List blocks saved before 1.3.0.
	 *
	 * Blocks that never stored `semesterId` used to list every published course.
	 * New inserts write `semesterId: 0` (current term) from the editor so the
	 * value is present in the serialized comment. `semesterId` has no block.json
	 * default on purpose: Gutenberg omits attributes that equal their default,
	 * which would make a saved "Current term" block look like legacy content.
	 *
	 * Legacy content without the attribute is rewritten to `-1` (all terms) so
	 * upgrades do not empty the list when courses lack semester-tagged schedules.
	 *
	 * Runs on `render_block_data` before attribute defaults are applied, so a
	 * missing key is still detectable on the frontend without re-saving.
	 *
	 * @since 1.3.0
	 * @param array<string, mixed> $parsed_block Parsed block data.
	 * @return array<string, mixed>
	 */
	public function migrate_legacy_semester_attribute( array $parsed_block ): array {
		if ( ( $parsed_block['blockName'] ?? '' ) !== 'lektivo/course-list' ) {
			return $parsed_block;
		}

		if ( ! isset( $parsed_block['attrs'] ) || ! is_array( $parsed_block['attrs'] ) ) {
			$parsed_block['attrs'] = array();
		}

		if ( ! array_key_exists( 'semesterId', $parsed_block['attrs'] ) ) {
			$parsed_block['attrs']['semesterId'] = -1;
		}

		return $parsed_block;
	}

	/**
	 * Registers the lektivo/course-list block type.
	 *
	 * Reads block metadata from the compiled block.json and attaches the PHP
	 * render callback. Also loads JS translations for the editor UI.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_block(): void {
		$block_dir = $this->plugin_dir . '/build/blocks/course-list';

		if ( ! file_exists( $block_dir . '/block.json' ) ) {
			return;
		}

		register_block_type(
			$block_dir,
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);

		wp_set_script_translations(
			'lektivo-course-list-editor-script',
			'lektivo',
			$this->plugin_dir . '/languages'
		);
	}

	/**
	 * Renders the course list on the frontend.
	 *
	 * Queries lektivo_course posts using block attributes and optional archive URL
	 * filters, then returns the HTML for the course grid.
	 *
	 * @since 0.1.0
	 * @param array<string, mixed> $attributes Block attributes from block.json.
	 * @param string               $content    Inner block content (unused).
	 * @param \WP_Block|null       $block      The block instance.
	 * @return string Rendered HTML.
	 */
	public function render( array $attributes, string $content = '', $block = null ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		$columns            = max( 1, min( 3, absint( $attributes['columns'] ?? 1 ) ) );
		$show_excerpt       = (bool) ( $attributes['showExcerpt'] ?? true );
		$show_difficulty    = (bool) ( $attributes['showDifficulty'] ?? true );
		$show_pricing       = (bool) ( $attributes['showPricing'] ?? true );
		$posts_per_page     = absint( $attributes['postsPerPage'] ?? 12 );
		$order_by_raw       = $attributes['orderBy'] ?? 'title';
		$order_by           = in_array( $order_by_raw, array( 'title', 'date', 'category_difficulty', 'schedule' ), true )
			? (string) $order_by_raw
			: 'title';
		$group_by_lifecycle = (bool) ( $attributes['groupByLifecycle'] ?? false );
		$lifecycle_filter   = (string) ( $attributes['lifecycleFilter'] ?? 'all' );
		$booking_policy_raw = (string) ( $attributes['bookingPolicy'] ?? CourseLifecycle::DEFAULT_BOOKING_POLICY );
		$booking_policy     = CourseLifecycle::BOOKING_UPCOMING_ONLY === $booking_policy_raw
			? CourseLifecycle::BOOKING_UPCOMING_ONLY
			: CourseLifecycle::DEFAULT_BOOKING_POLICY;
		$show_past_section  = (bool) ( $attributes['showPastSection'] ?? true );

		$phase_filter_active = in_array(
			$lifecycle_filter,
			array(
				CourseLifecycle::PHASE_UPCOMING,
				CourseLifecycle::PHASE_RUNNING,
				CourseLifecycle::PHASE_PAST,
			),
			true
		);

		$query_limit = $posts_per_page > 0 ? $posts_per_page : 100;
		if ( $group_by_lifecycle || $phase_filter_active ) {
			// Grouping and phase filters run after the query, so the pool must
			// include every published match — not only the first postsPerPage.
			$query_limit = -1;
		}

		$filters = $this->resolve_filters( $attributes );
		$courses = CourseQuery::query(
			$filters,
			array(
				'posts_per_page' => $query_limit,
			)
		);

		if ( ! $group_by_lifecycle ) {
			$courses = CourseQuery::filter_by_lifecycle( $courses, $lifecycle_filter );
		}

		if ( empty( $courses ) ) {
			$empty_wrapper = get_block_wrapper_attributes(
				array(
					'data-lektivo-filter-results' => 'courses',
				)
			);
			return '<div ' . $empty_wrapper . '>'
				. '<p class="lektivo-course-list__empty">'
				. esc_html__( 'No courses found.', 'lektivo' )
				. '</p>'
				. '</div>';
		}

		$courses = CourseQuery::sort_courses( $courses, $order_by );

		// After a full-set phase filter, re-apply the display limit.
		if ( ! $group_by_lifecycle && $phase_filter_active && $posts_per_page > 0 ) {
			$courses = array_slice( $courses, 0, $posts_per_page );
		}

		$options = array(
			'showDifficulty' => $show_difficulty,
			'showExcerpt'    => $show_excerpt,
			'showPricing'    => $show_pricing,
			'bookingPolicy'  => $booking_policy,
			'semesterId'     => (int) ( $filters['semester'] ?? 0 ),
		);

		$wrapper_attributes = get_block_wrapper_attributes(
			array(
				'class'                       => $group_by_lifecycle ? 'lektivo-course-list--grouped' : '',
				'data-lektivo-filter-results' => 'courses',
			)
		);

		$inner = $group_by_lifecycle
			? $this->render_grouped( $courses, $columns, $options, $show_past_section )
			: CourseCard::render_grid( $courses, $columns, $options );

		return '<div ' . $wrapper_attributes . '>' . $inner . '</div>';
	}

	/**
	 * Renders lifecycle sections: upcoming grid first, running in a disclosure.
	 *
	 * When exactly one of upcoming, running, or past has courses, returns a
	 * plain grid with no section heading or disclosure — headings only help
	 * when more than one group is present.
	 *
	 * @since 1.1.0
	 * @param array<int, \WP_Post>       $courses           Sorted course posts.
	 * @param int                        $columns           Grid columns.
	 * @param array<string, bool|string> $options           CourseCard options.
	 * @param bool                       $show_past_section Whether to include past courses.
	 * @return string
	 */
	private function render_grouped( array $courses, int $columns, array $options, bool $show_past_section ): string {
		$groups = CourseLifecycle::group_courses( $courses );

		$upcoming = $groups[ CourseLifecycle::PHASE_UPCOMING ];
		$running  = array_merge(
			$groups[ CourseLifecycle::PHASE_RUNNING ],
			$groups[ CourseLifecycle::PHASE_UNKNOWN ]
		);
		$past     = $groups[ CourseLifecycle::PHASE_PAST ];

		if ( ! $show_past_section ) {
			$past = array();
		}

		$non_empty = array_filter(
			array(
				CourseLifecycle::PHASE_UPCOMING => $upcoming,
				CourseLifecycle::PHASE_RUNNING  => $running,
				CourseLifecycle::PHASE_PAST     => $past,
			)
		);

		if ( 1 === count( $non_empty ) ) {
			return CourseCard::render_grid( reset( $non_empty ), $columns, $options );
		}

		if ( empty( $upcoming ) ) {
			return $this->render_stacked_sections(
				array(
					CourseLifecycle::PHASE_RUNNING => $running,
					CourseLifecycle::PHASE_PAST    => $past,
				),
				$columns,
				$options
			);
		}

		$html = CourseCard::render_grid( $upcoming, $columns, $options );

		if ( ! empty( $running ) ) {
			$html .= $this->render_running_disclosure( $running, $columns, $options );
		}

		if ( ! empty( $past ) ) {
			$html .= $this->render_lifecycle_section(
				CourseLifecycle::PHASE_PAST,
				$past,
				$columns,
				$options
			);
		}

		return $html;
	}

	/**
	 * Renders running courses inside a native details/summary disclosure.
	 *
	 * @since 1.1.0
	 * @param array<int, \WP_Post>       $running Running course posts.
	 * @param int                        $columns Grid columns.
	 * @param array<string, bool|string> $options CourseCard options.
	 * @return string
	 */
	private function render_running_disclosure( array $running, int $columns, array $options ): string {
		$count = count( $running );

		return '<details class="lektivo-course-list__disclosure lektivo-course-list__disclosure--running">'
			. '<summary class="lektivo-course-list__disclosure-summary">'
			. esc_html( CourseLifecycle::get_running_disclosure_label( $count ) )
			. '</summary>'
			. '<div class="lektivo-course-list__disclosure-content">'
			. CourseCard::render_grid( $running, $columns, $options )
			. '</div>'
			. '</details>';
	}

	/**
	 * Renders one lifecycle section with a heading and course grid.
	 *
	 * @since 1.1.0
	 * @param string                     $phase   Lifecycle phase slug.
	 * @param array<int, \WP_Post>       $courses Course posts for the phase.
	 * @param int                        $columns Grid columns.
	 * @param array<string, bool|string> $options CourseCard options.
	 * @return string
	 */
	private function render_lifecycle_section( string $phase, array $courses, int $columns, array $options ): string {
		if ( empty( $courses ) ) {
			return '';
		}

		$section_options                 = $options;
		$section_options['headingLevel'] = 3;

		return '<section class="lektivo-course-list__section lektivo-course-list__section--'
			. esc_attr( $phase ) . '">'
			. '<h2 class="lektivo-course-list__section-heading">'
			. esc_html( CourseLifecycle::get_section_heading( $phase ) )
			. '</h2>'
			. CourseCard::render_grid( $courses, $columns, $section_options )
			. '</section>';
	}

	/**
	 * Renders lifecycle sections stacked vertically (no tabs).
	 *
	 * @since 1.1.0
	 * @param array<string, array<int, \WP_Post>> $sections Phase => courses.
	 * @param int                                 $columns  Grid columns.
	 * @param array<string, bool|string>          $options  CourseCard options.
	 * @return string
	 */
	private function render_stacked_sections( array $sections, int $columns, array $options ): string {
		$html = '';

		foreach ( $sections as $phase => $phase_courses ) {
			$html .= $this->render_lifecycle_section( (string) $phase, $phase_courses, $columns, $options );
		}

		return $html;
	}

	/**
	 * Merges block attribute filters with active archive URL filters.
	 *
	 * URL filters take precedence over block attributes when set. Semester
	 * defaults to the current bookable term unless the block is set to all
	 * terms (`semesterId` −1) or a specific term.
	 *
	 * @since 0.2.0
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return array{category: int, difficulty: int, style: int, instructor: int, location: int, semester: int}
	 */
	private function resolve_filters( array $attributes ): array {
		$filters = array(
			'category'   => absint( $attributes['courseCategory'] ?? 0 ),
			'difficulty' => absint( $attributes['difficulty'] ?? 0 ),
			'style'      => absint( $attributes['style'] ?? 0 ),
			'instructor' => 0,
			'location'   => 0,
			'semester'   => $this->resolve_semester_id( $attributes ),
		);

		return $filters;
	}

	/**
	 * Resolves the semester term ID from block attributes or the current term.
	 *
	 * Attribute values:
	 * - `0` — current bookable term via {@see Helpers::get_current_semester()}
	 * - `-1` — all terms (no semester filter)
	 * - `> 0` — lock to that semester term ID
	 *
	 * When auto mode cannot resolve a current term, returns `0` (no filter),
	 * matching {@see ScheduleQuery::get_entries()} soft fallback.
	 *
	 * @since 1.3.0
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return int Semester term ID for CourseQuery, or 0 when not filtering.
	 */
	private function resolve_semester_id( array $attributes ): int {
		$semester_id = (int) ( $attributes['semesterId'] ?? 0 );

		if ( -1 === $semester_id ) {
			return 0;
		}

		if ( $semester_id > 0 ) {
			return $semester_id;
		}

		$current = Helpers::get_current_semester();

		return ( null !== $current && isset( $current['term_id'] ) )
			? (int) $current['term_id']
			: 0;
	}
}
