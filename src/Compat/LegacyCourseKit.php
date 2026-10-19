<?php
/**
 * Deprecated CourseKit compatibility layer for themes still on old keys.
 *
 * Block aliases, template hierarchy fallbacks, and CSS class dual-emission
 * help during a coordinated cutover. ritmostudio.se still needs a Dance theme
 * update (jugasit/coursekit/coursekit-theme-dance) that switches to
 * `lektivo_*` names — deploy that theme MR together with Lektivo. This layer
 * does not map post types or meta back to CourseKit.
 *
 * @package Lektivo\Compat
 */

declare(strict_types=1);

namespace Lektivo\Compat;

use Lektivo\Blocks\CourseList;
use Lektivo\Blocks\InstructorGrid;
use Lektivo\Blocks\ScheduleViewer;

/**
 * Helps themes migrate off CourseKit keys during a coordinated cutover.
 *
 * Registers deprecated `coursekit/*` block aliases (inserter: false),
 * template hierarchy fallbacks for `archive-ck_*` / `single-ck_*`, and
 * thin `coursekit_*` function wrappers (defined in functions-compat.php).
 * Does not keep ritmostudio.se working alone — Dance must switch to
 * `lektivo_*` in a separate theme MR shipped with Lektivo.
 *
 * @since 1.2.0
 * @deprecated 1.2.0 Kept only until companion themes migrate to lektivo_* keys.
 */
final class LegacyCourseKit {

	/**
	 * Registers compatibility hooks.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'register_block_aliases' ), 20 );
		add_filter( 'archive_template_hierarchy', array( self::class, 'archive_template_hierarchy' ) );
		add_filter( 'single_template_hierarchy', array( self::class, 'single_template_hierarchy' ) );
		add_filter( 'taxonomy_template_hierarchy', array( self::class, 'taxonomy_template_hierarchy' ) );
		add_filter( 'render_block', array( self::class, 'filter_render_block_classes' ), 10, 2 );
	}

	/**
	 * Dual-emits coursekit-* classes in rendered block HTML for Dance themes.
	 *
	 * @since 1.2.0
	 * @param string               $block_content Block HTML.
	 * @param array<string, mixed> $block         Parsed block.
	 * @return string
	 */
	public static function filter_render_block_classes( string $block_content, array $block ): string {
		$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		if (
			'' === $block_content
			|| ( 0 !== strpos( $name, 'lektivo/' ) && 0 !== strpos( $name, 'coursekit/' ) )
		) {
			return $block_content;
		}

		return self::dualize_css_classes( $block_content );
	}

	/**
	 * Dual-emits coursekit-* class tokens beside lektivo-* ones.
	 *
	 * Kept here (migration/compat only) so public helpers and templates do not
	 * mention CourseKit names. Older Dance themes that still style
	 * `coursekit-*` keep matching until they switch to `lektivo-*`.
	 *
	 * @since 1.3.0
	 * @param string $classes Space-separated class list.
	 * @return string
	 */
	public static function dualize_class_list( string $classes ): string {
		$parts = preg_split( '/\s+/', trim( $classes ) );
		if ( ! is_array( $parts ) ) {
			return '';
		}

		$parts = array_values( array_filter( $parts ) );
		if ( ! self::should_emit_legacy_css_classes() ) {
			return implode( ' ', $parts );
		}

		$out = $parts;
		foreach ( $parts as $class ) {
			if ( str_starts_with( $class, 'wp-block-lektivo-' ) ) {
				$out[] = 'wp-block-coursekit-' . substr( $class, strlen( 'wp-block-lektivo-' ) );
			} elseif ( str_starts_with( $class, 'lektivo-' ) ) {
				$out[] = 'coursekit-' . substr( $class, strlen( 'lektivo-' ) );
			}
		}

		return implode( ' ', array_values( array_unique( $out ) ) );
	}

	/**
	 * Rewrites class attributes so lektivo-* is paired with coursekit-*.
	 *
	 * @since 1.2.0
	 * @param string $html HTML fragment.
	 * @return string
	 */
	public static function dualize_css_classes( string $html ): string {
		if ( '' === $html || ! self::should_emit_legacy_css_classes() ) {
			return $html;
		}

		$result = preg_replace_callback(
			'/\bclass=(["\'])([^"\']*)\1/',
			static function ( array $matches ): string {
				$dual = self::dualize_class_list( $matches[2] );
				return 'class=' . $matches[1] . esc_attr( $dual ) . $matches[1];
			},
			$html
		);

		return is_string( $result ) ? $result : $html;
	}

	/**
	 * Whether the active theme still styles CourseKit CSS class names.
	 *
	 * True when the stylesheet (or parent) slug starts with `coursekit-`, or
	 * the theme declared `add_theme_support( 'coursekit' )`.
	 *
	 * @since 1.2.0
	 * @return bool
	 */
	public static function should_emit_legacy_css_classes(): bool {
		if ( current_theme_supports( 'coursekit' ) ) {
			return true;
		}

		$stylesheet = (string) get_option( 'stylesheet' );
		$parent     = (string) get_option( 'template' );

		foreach ( array( $stylesheet, $parent ) as $slug ) {
			if ( '' !== $slug && 0 === strpos( $slug, 'coursekit-' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Registers deprecated coursekit/* block aliases that render like lektivo/*.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function register_block_aliases(): void {
		$plugin_dir = dirname( __DIR__, 2 );

		$aliases = array(
			'coursekit/course-list'     => array(
				'php'     => $plugin_dir . '/src/blocks/CourseList.php',
				'dir'     => $plugin_dir . '/build/blocks/course-list',
				'factory' => static fn(): CourseList => new CourseList(),
			),
			'coursekit/schedule-viewer' => array(
				'php'     => $plugin_dir . '/src/blocks/ScheduleViewer.php',
				'dir'     => $plugin_dir . '/build/blocks/schedule-viewer',
				'factory' => static fn(): ScheduleViewer => new ScheduleViewer(),
			),
			'coursekit/instructor-grid' => array(
				'php'     => $plugin_dir . '/src/blocks/InstructorGrid.php',
				'dir'     => $plugin_dir . '/build/blocks/instructor-grid',
				'factory' => static fn(): InstructorGrid => new InstructorGrid(),
			),
		);

		foreach ( $aliases as $name => $config ) {
			$dir = $config['dir'];
			if ( ! is_readable( $config['php'] ) || ! file_exists( $dir . '/block.json' ) ) {
				continue;
			}

			if ( \WP_Block_Type_Registry::get_instance()->is_registered( $name ) ) {
				continue;
			}

			$block_instance = ( $config['factory'] )();
			$callback       = array( $block_instance, 'render' );

			$lektivo_name = str_replace( 'coursekit/', 'lektivo/', $name );
			$lektivo_type = \WP_Block_Type_Registry::get_instance()->get_registered( $lektivo_name );

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$json = json_decode( (string) file_get_contents( $dir . '/block.json' ), true );
			if ( ! is_array( $json ) ) {
				continue;
			}

			$supports             = is_array( $json['supports'] ?? null ) ? $json['supports'] : array();
			$supports['inserter'] = false;

			$args = array(
				'api_version'     => $json['apiVersion'] ?? 3,
				'title'           => $json['title'] ?? $name,
				'category'        => $json['category'] ?? 'widgets',
				'attributes'      => $json['attributes'] ?? array(),
				'render_callback' => $callback,
				'supports'        => $supports,
			);

			// Reuse the same style / editorStyle / viewScript handles as the
			// canonical lektivo/* block so alias markup still loads CSS/JS.
			if ( $lektivo_type instanceof \WP_Block_Type ) {
				if ( ! empty( $lektivo_type->editor_script_handles ) ) {
					$args['editor_script_handles'] = $lektivo_type->editor_script_handles;
				}
				if ( ! empty( $lektivo_type->script_handles ) ) {
					$args['script_handles'] = $lektivo_type->script_handles;
				}
				if ( ! empty( $lektivo_type->view_script_handles ) ) {
					$args['view_script_handles'] = $lektivo_type->view_script_handles;
				}
				if ( ! empty( $lektivo_type->style_handles ) ) {
					$args['style_handles'] = $lektivo_type->style_handles;
				}
				if ( ! empty( $lektivo_type->editor_style_handles ) ) {
					$args['editor_style_handles'] = $lektivo_type->editor_style_handles;
				}
				if ( ! empty( $lektivo_type->view_style_handles ) ) {
					$args['view_style_handles'] = $lektivo_type->view_style_handles;
				}
			}

			register_block_type( $name, $args );
		}
	}

	/**
	 * Prefers lektivo_* archive templates, then falls back to ck_* slugs.
	 *
	 * @since 1.2.0
	 * @param array<int, string> $templates Template hierarchy.
	 * @return array<int, string>
	 */
	public static function archive_template_hierarchy( array $templates ): array {
		return self::inject_legacy_templates( $templates, 'archive' );
	}

	/**
	 * Prefers lektivo_* single templates, then falls back to ck_* slugs.
	 *
	 * @since 1.2.0
	 * @param array<int, string> $templates Template hierarchy.
	 * @return array<int, string>
	 */
	public static function single_template_hierarchy( array $templates ): array {
		return self::inject_legacy_templates( $templates, 'single' );
	}

	/**
	 * Prefers lektivo_* taxonomy templates, then falls back to ck_* slugs.
	 *
	 * @since 1.2.0
	 * @param array<int, string> $templates Template hierarchy.
	 * @return array<int, string>
	 */
	public static function taxonomy_template_hierarchy( array $templates ): array {
		return self::inject_legacy_templates( $templates, 'taxonomy' );
	}

	/**
	 * Inserts legacy ck_* template candidates after matching lektivo_* ones.
	 *
	 * @since 1.2.0
	 * @param array<int, string> $templates Hierarchy.
	 * @param string             $prefix    archive|single|taxonomy.
	 * @return array<int, string>
	 */
	private static function inject_legacy_templates( array $templates, string $prefix ): array {
		$map = array(
			'lektivo_course'          => 'ck_course',
			'lektivo_instructor'      => 'ck_instructor',
			'lektivo_location'        => 'ck_location',
			'lektivo_schedule'        => 'ck_schedule',
			'lektivo_testimonial'     => 'ck_testimonial',
			'lektivo_course_category' => 'ck_course_category',
			'lektivo_difficulty'      => 'ck_difficulty',
			'lektivo_style'           => 'ck_style',
			'lektivo_semester'        => 'ck_semester',
		);

		$result = array();
		foreach ( $templates as $template ) {
			$result[] = $template;
			foreach ( $map as $new => $old ) {
				$needle = $prefix . '-' . $new;
				if ( 0 === strpos( $template, $needle ) ) {
					$result[] = str_replace( $new, $old, $template );
				}
			}
		}

		return array_values( array_unique( $result ) );
	}
}
