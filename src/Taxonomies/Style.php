<?php
/**
 * Course Style taxonomy.
 *
 * @package Lektivo\Taxonomies
 */

declare( strict_types=1 );

namespace Lektivo\Taxonomies;

/**
 * Registers the lektivo_style non-hierarchical taxonomy for courses.
 *
 * @since 0.1.0
 */
class Style {

	/**
	 * Registers WordPress hooks for the Course Style taxonomy.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_taxonomy' ) );
	}

	/**
	 * Registers the lektivo_style taxonomy.
	 *
	 * Non-hierarchical (tag-style), shown in REST for block editor support.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_taxonomy(): void {
		$labels = array(
			'name'          => __( 'Course Styles', 'lektivo' ),
			'singular_name' => __( 'Course Style', 'lektivo' ),
			'search_items'  => __( 'Search Styles', 'lektivo' ),
			'all_items'     => __( 'All Styles', 'lektivo' ),
			'edit_item'     => __( 'Edit Style', 'lektivo' ),
			'update_item'   => __( 'Update Style', 'lektivo' ),
			'add_new_item'  => __( 'Add New Style', 'lektivo' ),
			'new_item_name' => __( 'New Style Name', 'lektivo' ),
			'not_found'     => __( 'No styles found.', 'lektivo' ),
			'menu_name'     => __( 'Styles', 'lektivo' ),
		);

		register_taxonomy(
			'lektivo_style',
			'lektivo_course',
			array(
				'labels'            => $labels,
				'hierarchical'      => false,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'style' ),
			)
		);
	}
}
