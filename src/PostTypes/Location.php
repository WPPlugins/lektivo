<?php
/**
 * Location post type.
 *
 * @package Lektivo\PostTypes
 */

declare( strict_types=1 );

namespace Lektivo\PostTypes;

/**
 * Registers the lektivo_location custom post type and its meta fields.
 *
 * @since 0.1.0
 */
class Location {

	/**
	 * Registers WordPress hooks for the Location post type.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_meta' ) );
	}

	/**
	 * Registers the lektivo_location custom post type.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_post_type(): void {
		$labels = array(
			'name'               => __( 'Locations', 'lektivo' ),
			'singular_name'      => __( 'Location', 'lektivo' ),
			'add_new_item'       => __( 'Add New Location', 'lektivo' ),
			'edit_item'          => __( 'Edit Location', 'lektivo' ),
			'new_item'           => __( 'New Location', 'lektivo' ),
			'view_item'          => __( 'View Location', 'lektivo' ),
			'view_items'         => __( 'View Locations', 'lektivo' ),
			'search_items'       => __( 'Search Locations', 'lektivo' ),
			'not_found'          => __( 'No locations found.', 'lektivo' ),
			'not_found_in_trash' => __( 'No locations found in Trash.', 'lektivo' ),
			'all_items'          => __( 'All Locations', 'lektivo' ),
			'menu_name'          => __( 'Locations', 'lektivo' ),
		);

		register_post_type(
			'lektivo_location',
			array(
				'labels'       => $labels,
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => true,
				'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
				'menu_icon'    => 'dashicons-location',
				'rewrite'      => array( 'slug' => 'locations' ),
			)
		);
	}

	/**
	 * Registers meta fields for lektivo_location posts.
	 *
	 * String fields store address components, a JSON-encoded room list,
	 * and coordinates for map display.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_meta(): void {
		$string_fields = array(
			'_lektivo_location_address'     => __( 'Street address of the location.', 'lektivo' ),
			'_lektivo_location_city'        => __( 'City where the location is situated.', 'lektivo' ),
			'_lektivo_location_rooms'       => __( 'JSON-encoded array of room names at the location.', 'lektivo' ),
			'_lektivo_location_coordinates' => __( 'Map coordinates as "lat, lng" (e.g. "59.3293, 18.0686").', 'lektivo' ),
		);

		foreach ( $string_fields as $key => $description ) {
			register_post_meta(
				'lektivo_location',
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
