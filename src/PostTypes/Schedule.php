<?php
/**
 * Schedule post type.
 *
 * @package Lektivo\PostTypes
 */

declare( strict_types=1 );

namespace Lektivo\PostTypes;

/**
 * Registers the lektivo_schedule custom post type and its meta fields.
 *
 * Schedules are pure structured data linking a Course, Instructor, and
 * Location to a recurring time slot. They intentionally omit editor and
 * thumbnail support — all meaningful content lives in meta fields.
 *
 * @since 0.1.0
 */
class Schedule {

	/**
	 * Registers WordPress hooks for the Schedule post type.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_meta' ) );
	}

	/**
	 * Registers the lektivo_schedule custom post type.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_post_type(): void {
		$labels = array(
			'name'               => __( 'Schedules', 'lektivo' ),
			'singular_name'      => __( 'Schedule', 'lektivo' ),
			'add_new_item'       => __( 'Add New Schedule', 'lektivo' ),
			'edit_item'          => __( 'Edit Schedule', 'lektivo' ),
			'new_item'           => __( 'New Schedule', 'lektivo' ),
			'view_item'          => __( 'View Schedule', 'lektivo' ),
			'view_items'         => __( 'View Schedules', 'lektivo' ),
			'search_items'       => __( 'Search Schedules', 'lektivo' ),
			'not_found'          => __( 'No schedules found.', 'lektivo' ),
			'not_found_in_trash' => __( 'No schedules found in Trash.', 'lektivo' ),
			'all_items'          => __( 'All Schedules', 'lektivo' ),
			'menu_name'          => __( 'Schedules', 'lektivo' ),
		);

		register_post_type(
			'lektivo_schedule',
			array(
				'labels'       => $labels,
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => true,
				'supports'     => array( 'title', 'custom-fields' ),
				'menu_icon'    => 'dashicons-calendar-alt',
				'rewrite'      => array( 'slug' => 'schedules' ),
			)
		);
	}

	/**
	 * Registers meta fields for lektivo_schedule posts.
	 *
	 * Integer fields link to other post types or encode the day of the week.
	 * String fields store time values and optional override URLs.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_meta(): void {
		$integer_fields = array(
			'_lektivo_schedule_course_id'      => __( 'Links to a Course post.', 'lektivo' ),
			'_lektivo_schedule_instructor_id'  => __( 'Links to an Instructor post.', 'lektivo' ),
			'_lektivo_schedule_location_id'    => __( 'Links to a Location post.', 'lektivo' ),
			'_lektivo_schedule_day_of_week'    => __( 'Day of week, 0 = Monday through 6 = Sunday.', 'lektivo' ),
			'_lektivo_schedule_sessions_count' => __( 'Number of sessions for this schedule.', 'lektivo' ),
		);

		foreach ( $integer_fields as $key => $description ) {
			register_post_meta(
				'lektivo_schedule',
				$key,
				array(
					'type'         => 'integer',
					'description'  => $description,
					'single'       => true,
					'show_in_rest' => true,
					'default'      => 0,
				)
			);
		}

		$string_fields = array(
			'_lektivo_schedule_start_time'  => __( 'Start time in HH:MM format.', 'lektivo' ),
			'_lektivo_schedule_end_time'    => __( 'End time in HH:MM format.', 'lektivo' ),
			'_lektivo_schedule_booking_url' => __( 'Override booking URL; falls back to the course booking URL.', 'lektivo' ),
			'_lektivo_schedule_room'        => __( 'Room name at the location.', 'lektivo' ),
			'_lektivo_schedule_duration'    => __( 'Duration text for this schedule, e.g. "55 min" or "10 weeks".', 'lektivo' ),
			'_lektivo_schedule_pricing'     => __( 'JSON-encoded pricing tiers (label/price pairs) for this schedule.', 'lektivo' ),
		);

		foreach ( $string_fields as $key => $description ) {
			register_post_meta(
				'lektivo_schedule',
				$key,
				array(
					'type'         => 'string',
					'description'  => $description,
					'single'       => true,
					'show_in_rest' => true,
				)
			);
		}
	}
}
