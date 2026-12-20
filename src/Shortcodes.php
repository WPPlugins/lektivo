<?php
/**
 * Shortcode wrappers for Lektivo Gutenberg blocks.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

namespace Lektivo;

use Lektivo\Blocks\CourseList;
use Lektivo\Blocks\InstructorGrid;
use Lektivo\Blocks\ScheduleViewer;

/**
 * Registers Classic Editor shortcodes that call the same render helpers as blocks.
 *
 * Each shortcode maps snake_case attributes onto the block attribute schema and
 * delegates to the block class `render()` method so markup and behaviour stay
 * in one place.
 *
 * @since 1.3.0
 */
class Shortcodes {

	/**
	 * Shortcode tag → block name map.
	 *
	 * @since 1.3.0
	 * @var array<string, string>
	 */
	public const TAGS = array(
		'lektivo_course_list'     => 'lektivo/course-list',
		'lektivo_instructor_grid' => 'lektivo/instructor-grid',
		'lektivo_schedule_viewer' => 'lektivo/schedule-viewer',
	);

	/**
	 * Plugin root directory.
	 *
	 * @since 1.3.0
	 * @var string
	 */
	private string $plugin_dir;

	/**
	 * Sets the plugin root directory path.
	 *
	 * @since 1.3.0
	 */
	public function __construct() {
		$this->plugin_dir = dirname( __DIR__ );
	}

	/**
	 * Registers WordPress hooks for shortcodes.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_shortcodes' ) );
	}

	/**
	 * Registers the shortcodes.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'lektivo_course_list', array( $this, 'render_course_list' ) );
		add_shortcode( 'lektivo_instructor_grid', array( $this, 'render_instructor_grid' ) );
		add_shortcode( 'lektivo_schedule_viewer', array( $this, 'render_schedule_viewer' ) );
	}

	/**
	 * Renders the Course List shortcode.
	 *
	 * @since 1.3.0
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_course_list( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'columns'            => '1',
				'show_image'         => 'true',
				'show_excerpt'       => 'true',
				'show_difficulty'    => 'true',
				'show_style'         => 'true',
				'show_pricing'       => 'true',
				'posts_per_page'     => '12',
				'course_category'    => '0',
				'difficulty'         => '0',
				'style'              => '0',
				'semester_id'        => '0',
				'order_by'           => 'title',
				'group_by_lifecycle' => 'false',
				'lifecycle_filter'   => 'all',
				'booking_policy'     => CourseLifecycle::DEFAULT_BOOKING_POLICY,
				'show_past_section'  => 'false',
			),
			(array) $atts,
			'lektivo_course_list'
		);

		$attributes = array(
			'columns'          => absint( $atts['columns'] ),
			'showImage'        => self::to_bool( $atts['show_image'], true ),
			'showExcerpt'      => self::to_bool( $atts['show_excerpt'], true ),
			'showDifficulty'   => self::to_bool( $atts['show_difficulty'], true ),
			'showStyle'        => self::to_bool( $atts['show_style'], true ),
			'showPricing'      => self::to_bool( $atts['show_pricing'], true ),
			'postsPerPage'     => absint( $atts['posts_per_page'] ),
			'courseCategory'   => absint( $atts['course_category'] ),
			'difficulty'       => absint( $atts['difficulty'] ),
			'style'            => absint( $atts['style'] ),
			'semesterId'       => (int) $atts['semester_id'],
			'orderBy'          => sanitize_key( $atts['order_by'] ),
			'groupByLifecycle' => self::to_bool( $atts['group_by_lifecycle'], false ),
			'lifecycleFilter'  => sanitize_key( $atts['lifecycle_filter'] ),
			'bookingPolicy'    => sanitize_key( $atts['booking_policy'] ),
			'showPastSection'  => self::to_bool( $atts['show_past_section'], false ),
		);

		return $this->render_block_markup( 'lektivo/course-list', $attributes, CourseList::class );
	}

	/**
	 * Renders the Instructor Grid shortcode.
	 *
	 * @since 1.3.0
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_instructor_grid( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'columns'          => '3',
				'show_image'       => 'true',
				'show_role'        => 'true',
				'show_specialties' => 'true',
				'show_email'       => 'false',
				'posts_per_page'   => '12',
				'order_by'         => 'title',
			),
			(array) $atts,
			'lektivo_instructor_grid'
		);

		$attributes = array(
			'columns'         => absint( $atts['columns'] ),
			'showImage'       => self::to_bool( $atts['show_image'], true ),
			'showRole'        => self::to_bool( $atts['show_role'], true ),
			'showSpecialties' => self::to_bool( $atts['show_specialties'], true ),
			'showEmail'       => self::to_bool( $atts['show_email'], false ),
			'postsPerPage'    => absint( $atts['posts_per_page'] ),
			'orderBy'         => sanitize_key( $atts['order_by'] ),
		);

		return $this->render_block_markup( 'lektivo/instructor-grid', $attributes, InstructorGrid::class );
	}

	/**
	 * Renders the Schedule Viewer shortcode.
	 *
	 * Renders the same markup as the block.
	 *
	 * @since 1.3.0
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_schedule_viewer( $atts = array() ): string {
		$defaults = array(
			'semester_id' => '0',
		);

		$atts = shortcode_atts( $defaults, (array) $atts, 'lektivo_schedule_viewer' );

		$attributes = array(
			'semesterId' => absint( $atts['semester_id'] ),
		);

		return $this->render_block_markup( 'lektivo/schedule-viewer', $attributes, ScheduleViewer::class );
	}

	/**
	 * Renders via render_block() when registered, else the PHP render helper.
	 *
	 * Preferring render_block() enqueues block styles the same way embedded
	 * Gutenberg blocks do. The direct render fallback keeps tests working when
	 * the compiled block.json under build/blocks/ is missing.
	 *
	 * @since 1.3.0
	 * @param string               $block_name  Block name (e.g. lektivo/course-list).
	 * @param array<string, mixed> $attributes  Normalized block attributes.
	 * @param class-string         $block_class Block class with a render() method.
	 * @return string
	 */
	private function render_block_markup( string $block_name, array $attributes, string $block_class ): string {
		if ( \WP_Block_Type_Registry::get_instance()->is_registered( $block_name ) ) {
			return render_block(
				array(
					'blockName'    => $block_name,
					'attrs'        => $attributes,
					'innerBlocks'  => array(),
					'innerHTML'    => '',
					'innerContent' => array(),
				)
			);
		}

		$block = new $block_class();

		return (string) $block->render( $attributes );
	}

	/**
	 * Parses a shortcode boolean attribute.
	 *
	 * @since 1.3.0
	 * @param mixed $value         Raw attribute value.
	 * @param bool  $default_value Fallback when the value is empty or unrecognized.
	 * @return bool
	 */
	public static function to_bool( $value, bool $default_value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( null === $value || '' === $value ) {
			return $default_value;
		}

		$normalized = strtolower( trim( (string) $value ) );

		if ( in_array( $normalized, array( '1', 'true', 'yes', 'on' ), true ) ) {
			return true;
		}

		if ( in_array( $normalized, array( '0', 'false', 'no', 'off' ), true ) ) {
			return false;
		}

		return $default_value;
	}
}
