<?php
/**
 * Main plugin class.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

namespace Lektivo;

/**
 * Plugin singleton.
 *
 * Bootstraps the Lektivo plugin and provides a single entry point
 * for hooking into WordPress.
 *
 * @since 0.1.0
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @since 0.1.0
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Private constructor to enforce singleton pattern.
	 *
	 * @since 0.1.0
	 */
	private function __construct() {}

	/**
	 * Returns the singleton instance, creating it if necessary.
	 *
	 * @since 0.1.0
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Registers plugin hooks with WordPress.
	 *
	 * Instantiates each post type and taxonomy component and hooks them into
	 * the WordPress lifecycle. Components self-register via add_action calls.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'change_locale', array( $this, 'load_textdomain' ) );
		add_filter( 'load_textdomain_mofile', array( $this, 'filter_textdomain_mofile' ), 10, 2 );
		add_filter( 'load_script_translation_file', array( $this, 'filter_script_translation_file' ), 10, 3 );
		add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ), 99 );
		// Migration must not run on plugins_loaded / front-end requests (wp_update_post
		// during bootstrap fatals pages with legacy blocks). Admin-only + activation.
		add_action( 'admin_init', array( $this, 'maybe_migrate' ) );

		( new PostTypes\Course() )->register();
		( new PostTypes\Instructor() )->register();
		( new PostTypes\Location() )->register();
		( new PostTypes\Schedule() )->register();
		( new Taxonomies\CourseCategory() )->register();
		( new Taxonomies\Difficulty() )->register();
		( new Taxonomies\Semester() )->register();
		( new Taxonomies\Style() )->register();

		( new Blocks\CourseList() )->register();
		( new Blocks\InstructorGrid() )->register();
		( new Blocks\ScheduleViewer() )->register();

		( new Shortcodes() )->register();

		Compat\LegacyCourseKit::register();

		if ( is_admin() ) {
			( new Admin\AdminAssets() )->register();
			( new Admin\AutoUpdatesNotice() )->register();
			( new Admin\CourseMetaBox() )->register();
			( new Admin\InstructorMetaBox() )->register();
			( new Admin\LocationMetaBox() )->register();
			( new Admin\ScheduleMetaBox() )->register();
		} else {
			( new Templates() )->register();
			( new Assets() )->register();
		}
	}

	/**
	 * Registers CPTs and taxonomies immediately (used on activation).
	 *
	 * Calls the underlying register_post_type / register_taxonomy methods
	 * directly so rewrite rules can see them before flush.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function register_content_types_now(): void {
		$course = new PostTypes\Course();
		$course->register_post_type();
		$course->register_meta();

		$instructor = new PostTypes\Instructor();
		$instructor->register_post_type();
		$instructor->register_meta();

		$location = new PostTypes\Location();
		$location->register_post_type();
		$location->register_meta();

		$schedule = new PostTypes\Schedule();
		$schedule->register_post_type();
		$schedule->register_meta();

		( new Taxonomies\CourseCategory() )->register_taxonomy();

		$difficulty = new Taxonomies\Difficulty();
		$difficulty->register_taxonomy();
		$difficulty->register_term_meta();

		$semester = new Taxonomies\Semester();
		$semester->register_taxonomy();
		$semester->register_term_meta();

		( new Taxonomies\Style() )->register_taxonomy();
	}

	/**
	 * Runs the legacy CourseKit → Lektivo migration when needed.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function maybe_migrate(): void {
		Migration\LegacyCourseKit::maybe_run();
		Migration\ScheduleFieldsFromCourse::maybe_run();
	}

	/**
	 * Flushes rewrite rules once after activation / migration when flagged.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function maybe_flush_rewrite_rules(): void {
		if ( ! get_option( 'lektivo_flush_rewrite_rules' ) ) {
			return;
		}

		flush_rewrite_rules( false );
		delete_option( 'lektivo_flush_rewrite_rules' );
	}

	/**
	 * Loads the lektivo text domain for the site language.
	 *
	 * Always uses the site language (Settings → General), never the logged-in
	 * user's profile language — including admin, the block editor, REST, and
	 * the front end (#46). Prefers a drop-in under
	 * `wp-content/languages/plugins/`, then the plugin `languages/` directory
	 * (shipped with Swedish `.mo` so sites work without a wordpress.org
	 * language pack — #56). Equivalent to `load_plugin_textdomain()` but
	 * pinned to the site locale.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function load_textdomain(): void {
		$locale = $this->get_site_locale();
		$mofile = $this->resolve_site_locale_mofile( $locale );

		if ( null === $mofile ) {
			return;
		}

		$languages_dir = dirname( $mofile );
		global $wp_textdomain_registry;
		if ( isset( $wp_textdomain_registry ) && is_object( $wp_textdomain_registry )
			&& method_exists( $wp_textdomain_registry, 'set_custom_path' )
			&& is_dir( $languages_dir )
		) {
			$wp_textdomain_registry->set_custom_path( 'lektivo', $languages_dir );
		}

		if ( is_textdomain_loaded( 'lektivo' ) ) {
			unload_textdomain( 'lektivo', true );
		}

		load_textdomain( 'lektivo', $mofile, $locale );
	}

	/**
	 * Forces the lektivo .mo path onto the site locale in every context.
	 *
	 * Prefer `wp-content/languages/plugins/` (translate.wordpress.org or a
	 * manual drop-in), then the plugin-bundled `languages/` directory (#56).
	 * Rewrite the locale suffix of the path WordPress already chose so admin
	 * profile language never overrides Settings → General (#46).
	 *
	 * @since 1.1.2
	 * @param string $mofile Path to the MO file WordPress intends to load.
	 * @param string $domain Text domain.
	 * @return string
	 */
	public function filter_textdomain_mofile( string $mofile, string $domain ): string {
		if ( 'lektivo' !== $domain ) {
			return $mofile;
		}

		$site_locale = $this->get_site_locale();

		// 1) Swap -{locale}.mo in the path WordPress chose (language pack).
		$rewritten = preg_replace(
			'#(/lektivo-)[a-zA-Z0-9_]+(\.mo)$#',
			'${1}' . $site_locale . '${2}',
			$mofile
		);
		if ( is_string( $rewritten ) && is_readable( $rewritten ) ) {
			return $rewritten;
		}

		// 2) Plugin-bundled languages/ (shipped Swedish stopgap + lab/PHPUnit).
		$repo_mofile = dirname( __DIR__, 1 )
			. '/languages/lektivo-' . $site_locale . '.mo';
		if ( is_readable( $repo_mofile ) ) {
			return $repo_mofile;
		}

		// 3) Leave WordPress's choice unchanged.
		return $mofile;
	}

	/**
	 * Finds a readable lektivo-{locale}.mo for the site language.
	 *
	 * @since 1.3.0
	 * @param string $locale Site locale code (e.g. sv_SE).
	 * @return string|null Absolute path, or null when no file is available.
	 */
	private function resolve_site_locale_mofile( string $locale ): ?string {
		$candidates = array();

		if ( defined( 'WP_LANG_DIR' ) ) {
			$candidates[] = WP_LANG_DIR . '/plugins/lektivo-' . $locale . '.mo';
		}

		$candidates[] = dirname( __DIR__, 1 ) . '/languages/lektivo-' . $locale . '.mo';

		foreach ( $candidates as $candidate ) {
			if ( is_readable( $candidate ) ) {
				return $candidate;
			}
		}

		return null;
	}

	/**
	 * Forces block-editor Jed JSON onto the site locale for the lektivo domain.
	 *
	 * Gutenberg REST requests often pass `_locale=user`, so WordPress looks up
	 * `lektivo-{user_locale}-*.json`. Rewrite those paths to the site language
	 * so editor UI matches Settings → General (#46).
	 *
	 * Matches both file-path MD5 JSON names (`-{hash}.json`) and handle-named
	 * JSON files (`-{script-handle}.json`) that WordPress may resolve (#52).
	 *
	 * @since 1.3.0
	 * @param string|false $file   Path WordPress intends to load, or false.
	 * @param string       $handle Script handle.
	 * @param string       $domain Text domain.
	 * @return string|false
	 */
	public function filter_script_translation_file( $file, string $handle, string $domain ) {
		unset( $handle );

		if ( 'lektivo' !== $domain || ! is_string( $file ) || '' === $file ) {
			return $file;
		}

		$site_locale = $this->get_site_locale();
		$candidate   = preg_replace(
			'#(/lektivo-)[a-zA-Z0-9_]+(-[^/]+\.json)$#',
			'${1}' . $site_locale . '${2}',
			$file
		);

		if ( is_string( $candidate ) && $candidate !== $file && is_readable( $candidate ) ) {
			return $candidate;
		}

		return $file;
	}

	/**
	 * Site language for all Lektivo strings (admin, editor, REST, front end).
	 *
	 * Peels an active `switch_to_locale()` stack so a temporary user-locale
	 * switch cannot override Settings → General for this text domain.
	 *
	 * @since 1.1.2
	 * @return string
	 */
	private function get_site_locale(): string {
		if ( ! function_exists( 'is_locale_switched' ) || ! is_locale_switched() ) {
			return get_locale();
		}

		$switcher = $GLOBALS['wp_locale_switcher'] ?? null;
		if ( ! $switcher instanceof \WP_Locale_Switcher ) {
			return get_locale();
		}

		remove_filter( 'locale', array( $switcher, 'filter_locale' ) );
		remove_filter( 'determine_locale', array( $switcher, 'filter_locale' ) );
		unset( $GLOBALS['locale'] );

		$locale = get_locale();

		add_filter( 'locale', array( $switcher, 'filter_locale' ) );
		add_filter( 'determine_locale', array( $switcher, 'filter_locale' ) );

		return $locale;
	}

}
