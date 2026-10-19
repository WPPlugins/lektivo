<?php
/**
 * Frontend asset enqueuing.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

namespace Lektivo;

/**
 * Enqueues the plugin's public stylesheet on Lektivo post type pages.
 *
 * The stylesheet is only loaded on singular views and archives for our custom
 * post types so it does not affect the rest of the site.
 *
 * @since 0.1.0
 */
class Assets {

	/**
	 * Post types managed by this plugin.
	 *
	 * @since 0.1.0
	 * @var array<int, string>
	 */
	private const CPT_SLUGS = array( 'lektivo_course', 'lektivo_instructor', 'lektivo_location', 'lektivo_schedule' );

	/**
	 * Registers WordPress hooks.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueues the public stylesheet when viewing a Lektivo post type page.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function enqueue(): void {
		if ( ! is_singular( self::CPT_SLUGS ) && ! is_post_type_archive( self::CPT_SLUGS ) ) {
			return;
		}

		wp_enqueue_style(
			'lektivo-public',
			plugins_url( 'assets/css/lektivo-public.css', dirname( __DIR__, 1 ) . '/lektivo.php' ),
			array(),
			'1.2.0'
		);
	}
}
