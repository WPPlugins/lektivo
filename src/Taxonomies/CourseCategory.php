<?php
/**
 * Course Category taxonomy.
 *
 * @package Lektivo\Taxonomies
 */

declare( strict_types=1 );

namespace Lektivo\Taxonomies;

/**
 * Registers the lektivo_course_category hierarchical taxonomy for courses.
 *
 * @since 0.1.0
 */
class CourseCategory {

	/**
	 * Registers WordPress hooks for the Course Category taxonomy.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_taxonomy' ) );
	}

	/**
	 * Registers the lektivo_course_category taxonomy.
	 *
	 * Hierarchical (category-style), shown in REST for block editor support.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_taxonomy(): void {
		$labels = array(
			'name'              => __( 'Course Categories', 'lektivo' ),
			'singular_name'     => __( 'Course Category', 'lektivo' ),
			'search_items'      => __( 'Search Categories', 'lektivo' ),
			'all_items'         => __( 'All Categories', 'lektivo' ),
			'parent_item'       => __( 'Parent Category', 'lektivo' ),
			'parent_item_colon' => __( 'Parent Category:', 'lektivo' ),
			'edit_item'         => __( 'Edit Category', 'lektivo' ),
			'update_item'       => __( 'Update Category', 'lektivo' ),
			'add_new_item'      => __( 'Add New Category', 'lektivo' ),
			'new_item_name'     => __( 'New Category Name', 'lektivo' ),
			'menu_name'         => __( 'Categories', 'lektivo' ),
		);

		register_taxonomy(
			'lektivo_course_category',
			'lektivo_course',
			array(
				'labels'            => $labels,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'course-category' ),
			)
		);
	}
}
