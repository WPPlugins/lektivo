<?php
/**
 * Plugin lifecycle hooks moved out of the main bootstrap file.
 *
 * Keeps `lektivo.php` lean for Freemius packaging while preserving activation,
 * deactivation, legacy CourseKit coexistence, folder-name continuity after the
 * CourseKit → Lektivo rename, and migration-resume behaviour.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

namespace Lektivo;

/**
 * Registers activation/deactivation and CourseKit coexistence handlers.
 *
 * Loaded via `require_once` from the main plugin file so coexistence detection
 * can run before Composer autoload (and Freemius `start.php`) is pulled in.
 * Folder-name continuity primitives live in `lektivo-folder-continuity.php`
 * so a second disk copy can still retire `coursekit/` after this class was
 * already declared by the first-loaded folder.
 *
 * @since 1.2.2
 */
final class Lifecycle {

	/**
	 * Option set when Lektivo activates while CourseKit is still active.
	 *
	 * @since 1.2.2
	 */
	public const OPTION_PENDING_AFTER_COURSEKIT = 'lektivo_pending_after_coursekit';

	/**
	 * Option that requests a one-shot rewrite flush on the next full boot.
	 *
	 * @since 1.2.2
	 */
	public const OPTION_FLUSH_REWRITE_RULES = 'lektivo_flush_rewrite_rules';

	/**
	 * Option listing legacy-folder basenames retired in favour of `lektivo/`.
	 *
	 * Stored so the next admin request can show a one-shot notice. Cleared
	 * after the notice renders.
	 *
	 * @since 1.3.2
	 */
	public const OPTION_RETIRED_LEGACY_FOLDERS = 'lektivo_retired_legacy_folders';

	/**
	 * Canonical plugin basename after the product rename.
	 *
	 * Release ZIPs nest under `lektivo/`. Sites that still run from
	 * `coursekit/` (Freemius in-place updates) keep working until a manual
	 * zip upload installs this path beside the old folder.
	 *
	 * @since 1.3.2
	 */
	public const CANONICAL_BASENAME = 'lektivo/lektivo.php';

	/**
	 * Absolute path to the main plugin file (`lektivo.php`).
	 *
	 * @since 1.2.2
	 * @var string
	 */
	private static string $plugin_file = '';

	/**
	 * Absolute path to the plugin root directory.
	 *
	 * @since 1.2.2
	 * @var string
	 */
	private static string $plugin_dir = '';

	/**
	 * Stores the main plugin file path used for lifecycle hooks.
	 *
	 * @since 1.2.2
	 * @param string $plugin_file Absolute path to `lektivo.php`.
	 * @return void
	 */
	public static function set_plugin_file( string $plugin_file ): void {
		self::$plugin_file = $plugin_file;
		self::$plugin_dir  = dirname( $plugin_file );
	}

	/**
	 * Whether the legacy CourseKit plugin is actually loaded / active.
	 *
	 * Must not use function_exists( 'coursekit_fs' ): Lektivo's own compat layer
	 * defines that alias after bootstrap, which would false-positive and skip
	 * migration / rewrite flush on every activation.
	 *
	 * @since 1.2.2
	 * @return bool
	 */
	public static function is_legacy_coursekit_active(): bool {
		$active = false;

		if ( class_exists( '\\CourseKit\\Plugin', false ) ) {
			$active = true;
		} else {
			self::ensure_plugin_functions_loaded();

			$active = function_exists( 'is_plugin_active' )
				&& is_plugin_active( 'coursekit/coursekit.php' )
				&& ! self::plugin_file_is_lektivo( WP_PLUGIN_DIR . '/coursekit/coursekit.php' );
		}

		/**
		 * Filters whether the legacy CourseKit plugin is treated as active.
		 *
		 * @since 1.2.2
		 * @param bool $active Detection result before the filter.
		 */
		return (bool) apply_filters( 'lektivo_is_legacy_coursekit_active', $active );
	}

	/**
	 * Registers the activation hook (always, including coexistence boots).
	 *
	 * @since 1.2.2
	 * @param string $plugin_file Absolute path to `lektivo.php`.
	 * @return void
	 */
	public static function register_activation( string $plugin_file ): void {
		self::set_plugin_file( $plugin_file );
		register_activation_hook( $plugin_file, array( self::class, 'activate' ) );
	}

	/**
	 * Registers deactivation and migration-resume hooks for a full boot.
	 *
	 * @since 1.2.2
	 * @param string $plugin_file Absolute path to `lektivo.php`.
	 * @return void
	 */
	public static function register_runtime_hooks( string $plugin_file ): void {
		self::set_plugin_file( $plugin_file );
		register_deactivation_hook( $plugin_file, array( self::class, 'deactivate' ) );
		add_action( 'admin_init', array( self::class, 'maybe_resume_after_coursekit' ), 1 );
		add_action( 'admin_notices', array( self::class, 'render_legacy_folder_retirement_notice' ) );
	}

	/**
	 * When CourseKit is still active, show an admin notice and defer boot.
	 *
	 * @since 1.2.2
	 * @return bool True when the main file should return early.
	 */
	public static function maybe_defer_for_legacy_coursekit(): bool {
		if ( ! self::is_legacy_coursekit_active() ) {
			return false;
		}

		add_action( 'admin_notices', array( self::class, 'render_coexistence_notice' ) );
		// Ensure rewrites refresh once CourseKit is gone and Lektivo boots fully.
		update_option( self::OPTION_FLUSH_REWRITE_RULES, 1, false );

		return true;
	}

	/**
	 * Whether this copy should exit early so a canonical `lektivo/` boot can proceed.
	 *
	 * @since 1.3.2
	 * @param string $plugin_file Absolute path to the copy being loaded.
	 * @return bool True when the main file should return immediately.
	 */
	public static function should_bail_as_legacy_folder_duplicate( string $plugin_file ): bool {
		return lektivo_should_bail_as_legacy_folder_duplicate( $plugin_file );
	}

	/**
	 * Deactivates Lektivo copies still active under the legacy `coursekit/` folder.
	 *
	 * @since 1.3.2
	 * @return list<string> Basenames that were deactivated.
	 */
	public static function maybe_retire_legacy_folder_installs(): array {
		$file = '' !== self::$plugin_file ? self::$plugin_file : ( defined( 'LEKTIVO_PLUGIN_FILE' ) ? LEKTIVO_PLUGIN_FILE : '' );
		if ( '' === $file ) {
			return array();
		}
		return lektivo_maybe_retire_legacy_folder_installs( $file );
	}

	/**
	 * Candidate plugin basenames that may be Lektivo living under `coursekit/`.
	 *
	 * @since 1.3.2
	 * @return list<string>
	 */
	public static function find_legacy_folder_lektivo_basenames(): array {
		return lektivo_find_legacy_folder_basenames();
	}

	/**
	 * Whether a plugin main file looks like Lektivo (not a distinct CourseKit product).
	 *
	 * @since 1.3.2
	 * @param string $plugin_file Absolute path to a plugin main file.
	 * @return bool
	 */
	public static function plugin_file_is_lektivo( string $plugin_file ): bool {
		return lektivo_plugin_file_is_lektivo( $plugin_file );
	}

	/**
	 * Canonical plugin basename (`lektivo/lektivo.php`), filterable for tests.
	 *
	 * @since 1.3.2
	 * @return string
	 */
	public static function canonical_basename(): string {
		return lektivo_canonical_plugin_basename();
	}

	/**
	 * Admin notice explaining why Lektivo will not boot beside CourseKit.
	 *
	 * @since 1.2.2
	 * @return void
	 */
	public static function render_coexistence_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html__(
			'Lektivo cannot run while CourseKit is still active. Deactivate and delete the old CourseKit plugin, then activate Lektivo again. Your content will be migrated automatically.',
			'lektivo'
		);
		echo '</p></div>';
	}

	/**
	 * One-shot admin notice after retiring a `coursekit/` copy of Lektivo.
	 *
	 * @since 1.3.2
	 * @return void
	 */
	public static function render_legacy_folder_retirement_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$retired = get_option( self::OPTION_RETIRED_LEGACY_FOLDERS, array() );
		if ( ! is_array( $retired ) || array() === $retired ) {
			return;
		}

		delete_option( self::OPTION_RETIRED_LEGACY_FOLDERS );

		echo '<div class="notice notice-warning is-dismissible"><p>';
		echo esc_html__(
			'Lektivo found an older copy installed under the coursekit/ folder and deactivated it so only the lektivo/ install stays active. Your courses, schedules, and settings are unchanged. You can delete the unused coursekit/ folder under wp-content/plugins/.',
			'lektivo'
		);
		echo '</p></div>';
	}

	/**
	 * Activation callback: migrate + flush, or defer while CourseKit is active.
	 *
	 * Always registered so coexistence with CourseKit does not silently skip
	 * rewrite/migration flags.
	 *
	 * @since 1.2.2
	 * @return void
	 */
	public static function activate(): void {
		// Prefer the canonical folder when a manual zip left both copies around.
		self::maybe_retire_legacy_folder_installs();

		if ( self::is_legacy_coursekit_active() ) {
			update_option( self::OPTION_PENDING_AFTER_COURSEKIT, 1, false );
			update_option( self::OPTION_FLUSH_REWRITE_RULES, 1, false );
			return;
		}

		self::load_plugin_dependencies();

		$plugin = Plugin::instance();
		$plugin->register_content_types_now();
		Migration\LegacyCourseKit::mark_pending();
		Migration\LegacyCourseKit::maybe_run();
		Migration\ScheduleFieldsFromCourse::maybe_run();
		// CPTs are registered in this callback, so flush immediately. Front-end
		// course URLs must work without waiting for an admin page load.
		flush_rewrite_rules( false );
		delete_option( self::OPTION_FLUSH_REWRITE_RULES );
	}

	/**
	 * Deactivation callback: refresh rewrite rules.
	 *
	 * @since 1.2.2
	 * @return void
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Resumes migration after CourseKit was deactivated while Lektivo stayed active.
	 *
	 * @since 1.2.2
	 * @return void
	 */
	public static function maybe_resume_after_coursekit(): void {
		if ( ! get_option( self::OPTION_PENDING_AFTER_COURSEKIT ) ) {
			return;
		}

		delete_option( self::OPTION_PENDING_AFTER_COURSEKIT );
		$plugin = Plugin::instance();
		$plugin->register_content_types_now();
		Migration\LegacyCourseKit::mark_pending();
		Migration\LegacyCourseKit::maybe_run();
		Migration\ScheduleFieldsFromCourse::maybe_run();
		flush_rewrite_rules( false );
		delete_option( self::OPTION_FLUSH_REWRITE_RULES );
	}

	/**
	 * Loads wp-admin plugin helpers when front-end bootstrap needs them.
	 *
	 * @since 1.3.2
	 * @return void
	 */
	private static function ensure_plugin_functions_loaded(): void {
		lektivo_ensure_plugin_functions_loaded();
	}

	/**
	 * Loads Composer autoload and template helpers when activation needs them.
	 *
	 * @since 1.2.2
	 * @return void
	 */
	private static function load_plugin_dependencies(): void {
		$dir = '' !== self::$plugin_dir ? self::$plugin_dir : dirname( __DIR__ );

		// When activating lektivo/ beside an already-loaded coursekit/ copy,
		// Composer and template helpers are already in memory — do not reload
		// (different filesystem paths defeat require_once and redeclare).
		if ( ! class_exists( '\\Lektivo\\Plugin', false ) ) {
			require_once $dir . '/vendor/autoload.php';
		}
		if ( ! function_exists( 'lektivo_get_template' ) ) {
			require_once $dir . '/src/functions.php';
		}
	}
}
