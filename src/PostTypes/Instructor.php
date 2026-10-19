<?php
/**
 * Instructor post type.
 *
 * @package Lektivo\PostTypes
 */

declare( strict_types=1 );

namespace Lektivo\PostTypes;

/**
 * Registers the lektivo_instructor custom post type and its meta fields.
 *
 * @since 0.1.0
 */
class Instructor {

	/**
	 * Registers WordPress hooks for the Instructor post type.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_meta' ) );
	}

	/**
	 * Registers the lektivo_instructor custom post type.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_post_type(): void {
		$labels = array(
			'name'               => __( 'Instructors', 'lektivo' ),
			'singular_name'      => __( 'Instructor', 'lektivo' ),
			'add_new_item'       => __( 'Add New Instructor', 'lektivo' ),
			'edit_item'          => __( 'Edit Instructor', 'lektivo' ),
			'new_item'           => __( 'New Instructor', 'lektivo' ),
			'view_item'          => __( 'View Instructor', 'lektivo' ),
			'view_items'         => __( 'View Instructors', 'lektivo' ),
			'search_items'       => __( 'Search Instructors', 'lektivo' ),
			'not_found'          => __( 'No instructors found.', 'lektivo' ),
			'not_found_in_trash' => __( 'No instructors found in Trash.', 'lektivo' ),
			'all_items'          => __( 'All Instructors', 'lektivo' ),
			'menu_name'          => __( 'Instructors', 'lektivo' ),
		);

		register_post_type(
			'lektivo_instructor',
			array(
				'labels'       => $labels,
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => true,
				'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
				'menu_icon'    => 'dashicons-groups',
				'rewrite'      => array( 'slug' => 'instructors' ),
			)
		);
	}

	/**
	 * Registers meta fields for lektivo_instructor posts.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_meta(): void {
		$string_fields = array(
			'_lektivo_instructor_role'        => __( 'Role or title of the instructor, e.g. "Lead Instructor".', 'lektivo' ),
			'_lektivo_instructor_email'       => __( 'Contact email address for the instructor.', 'lektivo' ),
			'_lektivo_instructor_specialties' => __( 'JSON-encoded array of instructor specialties.', 'lektivo' ),
		);

		foreach ( $string_fields as $key => $description ) {
			register_post_meta(
				'lektivo_instructor',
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
