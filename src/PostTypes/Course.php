<?php
/**
 * Course post type.
 *
 * @package Lektivo\PostTypes
 */

declare( strict_types=1 );

namespace Lektivo\PostTypes;

/**
 * Registers the lektivo_course custom post type and its meta fields.
 *
 * @since 0.1.0
 */
class Course {

	/**
	 * Registers WordPress hooks for the Course post type.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_meta' ) );
	}

	/**
	 * Registers the lektivo_course custom post type.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_post_type(): void {
		$labels = array(
			'name'               => __( 'Courses', 'lektivo' ),
			'singular_name'      => __( 'Course', 'lektivo' ),
			'add_new_item'       => __( 'Add New Course', 'lektivo' ),
			'edit_item'          => __( 'Edit Course', 'lektivo' ),
			'new_item'           => __( 'New Course', 'lektivo' ),
			'view_item'          => __( 'View Course', 'lektivo' ),
			'view_items'         => __( 'View Courses', 'lektivo' ),
			'search_items'       => __( 'Search Courses', 'lektivo' ),
			'not_found'          => __( 'No courses found.', 'lektivo' ),
			'not_found_in_trash' => __( 'No courses found in Trash.', 'lektivo' ),
			'all_items'          => __( 'All Courses', 'lektivo' ),
			'menu_name'          => __( 'Courses', 'lektivo' ),
		);

		register_post_type(
			'lektivo_course',
			array(
				'labels'       => $labels,
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => true,
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),
				'menu_icon'    => 'dashicons-welcome-learn-more',
				'rewrite'      => array( 'slug' => 'courses' ),
			)
		);
	}

	/**
	 * Registers meta fields for lektivo_course posts.
	 *
	 * All string fields are stored as plain strings; the pricing field stores
	 * a JSON-encoded array of label/price pairs.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_meta(): void {
		$string_fields = array(
			'_lektivo_course_booking_url' => __( 'External booking URL for the course.', 'lektivo' ),
			'_lektivo_course_pricing'     => __( 'JSON-encoded pricing tiers (label/price pairs).', 'lektivo' ),
			'_lektivo_course_duration'    => __( 'Course duration text, e.g. "55 min" or "10 weeks".', 'lektivo' ),
			'_lektivo_course_highlights'  => __( 'Bullet-point highlights, one per line.', 'lektivo' ),
		);

		$auth = function () {
			return current_user_can( 'edit_posts' );
		};

		foreach ( $string_fields as $key => $description ) {
			register_post_meta(
				'lektivo_course',
				$key,
				array(
					'type'          => 'string',
					'description'   => $description,
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => $auth,
				)
			);
		}

		$integer_fields = array(
			'_lektivo_course_sessions_count'   => __( 'Number of sessions in the course.', 'lektivo' ),
			'_lektivo_course_max_participants' => __( 'Maximum number of participants.', 'lektivo' ),
			'_lektivo_course_difficulty_to'    => __( 'Optional upper difficulty level (term ID); 0 means single level.', 'lektivo' ),
		);

		foreach ( $integer_fields as $key => $description ) {
			register_post_meta(
				'lektivo_course',
				$key,
				array(
					'type'          => 'integer',
					'description'   => $description,
					'single'        => true,
					'show_in_rest'  => true,
					'default'       => 0,
					'auth_callback' => $auth,
				)
			);
		}
	}
}
