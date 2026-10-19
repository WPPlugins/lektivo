<?php
/**
 * Template loader.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

namespace Lektivo;

/**
 * Hooks into template_include to serve plugin-provided templates for
 * Lektivo post types, with a WooCommerce-style theme override system.
 *
 * Themes can override any template by placing a file at:
 *   theme/lektivo/{template-name}.php
 *
 * @since 0.1.0
 */
class Templates {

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
		add_filter( 'template_include', array( $this, 'template_include' ) );
		add_filter( 'get_the_archive_title', array( $this, 'clean_archive_title' ) );
	}

	/**
	 * Removes the "Archives:" prefix from Lektivo post type archive titles.
	 *
	 * WordPress prepends "Archives:" to custom post type archive titles by
	 * default, which looks odd for user-facing pages. This filter strips
	 * the prefix for our post types only.
	 *
	 * @since 0.1.0
	 * @param string $title Archive title with prefix.
	 * @return string
	 */
	public function clean_archive_title( string $title ): string {
		if ( is_post_type_archive( self::CPT_SLUGS ) ) {
			$post_type = (string) get_query_var( 'post_type' );
			$obj       = get_post_type_object( $post_type );
			if ( $obj ) {
				return $obj->labels->name;
			}
		}

		return $title;
	}

	/**
	 * Returns the template path to use for the current request.
	 *
	 * Intercepts singular and archive requests for Lektivo post types,
	 * looks for a plugin (or theme-override) template, and returns it in
	 * place of the default WordPress template.
	 *
	 * @since 0.1.0
	 * @param string $template WordPress-resolved template path.
	 * @return string
	 */
	public function template_include( string $template ): string {
		if ( is_singular() ) {
			$post_type = (string) get_post_type();
		} elseif ( is_post_type_archive() ) {
			$post_type = (string) get_query_var( 'post_type' );
		} else {
			return $template;
		}

		if ( ! in_array( $post_type, self::CPT_SLUGS, true ) ) {
			return $template;
		}

		// When a block theme already resolved a template (template-canvas.php),
		// keep it so theme block templates (including legacy CourseKit single
		// templates via the compat hierarchy filters) can render.
		if ( false !== strpos( $template, 'template-canvas.php' ) ) {
			return $template;
		}

		if ( is_singular() ) {
			$template_name = 'single-' . $post_type . '.php';
		} else {
			$template_name = 'archive-' . $post_type . '.php';
		}

		$located = Helpers::locate_template( $template_name );
		if ( '' !== $located ) {
			return $located;
		}

		return $template;
	}
}
