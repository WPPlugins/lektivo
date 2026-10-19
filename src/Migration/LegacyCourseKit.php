<?php
/**
 * Idempotent migration from CourseKit 1.1.x keys to Lektivo.
 *
 * @package Lektivo\Migration
 */

declare(strict_types=1);

namespace Lektivo\Migration;

/**
 * Renames legacy CourseKit post types, taxonomies, meta, options, and blocks.
 *
 * Safe to re-run. Stores progress in `lektivo_migration_progress` and the
 * completed schema version in `lektivo_db_version`. Fresh installs with no
 * legacy data are a no-op.
 *
 * @since 1.2.0
 */
final class LegacyCourseKit {

	/**
	 * Current schema version after a successful migration.
	 *
	 * @since 1.2.0
	 */
	public const DB_VERSION = 2;

	/**
	 * Option that stores the completed schema version.
	 *
	 * @since 1.2.0
	 */
	public const OPTION_DB_VERSION = 'lektivo_db_version';

	/**
	 * Option that stores resumable migration progress.
	 *
	 * @since 1.2.0
	 */
	public const OPTION_PROGRESS = 'lektivo_migration_progress';

	/**
	 * Batch size for content rewrites.
	 *
	 * @since 1.2.0
	 */
	private const BATCH_SIZE = 50;

	/**
	 * Post type map: legacy → new.
	 *
	 * @since 1.2.0
	 * @var array<string, string>
	 */
	public const POST_TYPES = array(
		'ck_course'      => 'lektivo_course',
		'ck_instructor'  => 'lektivo_instructor',
		'ck_location'    => 'lektivo_location',
		'ck_schedule'    => 'lektivo_schedule',
		'ck_testimonial' => 'lektivo_testimonial',
	);

	/**
	 * Taxonomy map: legacy → new.
	 *
	 * @since 1.2.0
	 * @var array<string, string>
	 */
	public const TAXONOMIES = array(
		'ck_course_category' => 'lektivo_course_category',
		'ck_difficulty'      => 'lektivo_difficulty',
		'ck_style'           => 'lektivo_style',
		'ck_semester'        => 'lektivo_semester',
	);

	/**
	 * Post meta key map: legacy → new.
	 *
	 * @since 1.2.0
	 * @var array<string, string>
	 */
	public const POST_META = array(
		'_ck_course_booking_url'      => '_lektivo_course_booking_url',
		'_ck_course_pricing'          => '_lektivo_course_pricing',
		'_ck_course_duration'         => '_lektivo_course_duration',
		'_ck_course_sessions_count'   => '_lektivo_course_sessions_count',
		'_ck_course_max_participants' => '_lektivo_course_max_participants',
		'_ck_course_highlights'       => '_lektivo_course_highlights',
		'_ck_instructor_role'         => '_lektivo_instructor_role',
		'_ck_instructor_email'        => '_lektivo_instructor_email',
		'_ck_instructor_specialties'  => '_lektivo_instructor_specialties',
		'_ck_location_address'        => '_lektivo_location_address',
		'_ck_location_city'           => '_lektivo_location_city',
		'_ck_location_coordinates'    => '_lektivo_location_coordinates',
		'_ck_location_rooms'          => '_lektivo_location_rooms',
		'_ck_schedule_course_id'      => '_lektivo_schedule_course_id',
		'_ck_schedule_instructor_id'  => '_lektivo_schedule_instructor_id',
		'_ck_schedule_location_id'    => '_lektivo_schedule_location_id',
		'_ck_schedule_day_of_week'    => '_lektivo_schedule_day_of_week',
		'_ck_schedule_start_time'     => '_lektivo_schedule_start_time',
		'_ck_schedule_end_time'       => '_lektivo_schedule_end_time',
		'_ck_schedule_room'           => '_lektivo_schedule_room',
		'_ck_schedule_booking_url'    => '_lektivo_schedule_booking_url',
		'_ck_testimonial_rating'      => '_lektivo_testimonial_rating',
	);

	/**
	 * Term meta key map: legacy → new.
	 *
	 * @since 1.2.0
	 * @var array<string, string>
	 */
	public const TERM_META = array(
		'_ck_difficulty_color'       => '_lektivo_difficulty_color',
		'_ck_difficulty_sort_order'  => '_lektivo_difficulty_sort_order',
		'_ck_semester_booking_opens' => '_lektivo_semester_booking_opens',
		'_ck_semester_start_date'    => '_lektivo_semester_start_date',
		'_ck_semester_end_date'      => '_lektivo_semester_end_date',
	);

	/**
	 * Option / transient name map: legacy → new.
	 *
	 * CourseKit 1.1.1 stored no plugin-owned options of its own. Theme options
	 * such as `coursekit_dance_*` must never be renamed. Keep this map empty
	 * (or limited to explicit plugin-owned keys) so migrate_options() is a no-op.
	 *
	 * @since 1.2.0
	 * @var array<string, string>
	 */
	public const OPTIONS = array();

	/**
	 * Migration status: waiting to start.
	 *
	 * @since 1.2.0
	 */
	public const STATUS_PENDING = 'pending';

	/**
	 * Migration status: in progress.
	 *
	 * @since 1.2.0
	 */
	public const STATUS_RUNNING = 'running';

	/**
	 * Migration status: finished.
	 *
	 * @since 1.2.0
	 */
	public const STATUS_DONE = 'done';

	/**
	 * Block namespace rewrite: legacy → new.
	 *
	 * @since 1.2.0
	 */
	public const BLOCK_NAMESPACE_FROM = 'coursekit';

	/**
	 * Block namespace rewrite target.
	 *
	 * @since 1.2.0
	 */
	public const BLOCK_NAMESPACE_TO = 'lektivo';

	/**
	 * Content post types that may contain block markup.
	 *
	 * @since 1.2.0
	 * @var array<int, string>
	 */
	private const CONTENT_TYPES = array(
		'post',
		'page',
		'wp_template',
		'wp_template_part',
		'wp_block',
		'wp_navigation',
	);

	/**
	 * Whether this site still has legacy CourseKit data that needs migrating.
	 *
	 * Once `lektivo_db_version` is current and no progress cursor remains,
	 * returns false without scanning the database. Heavier detection runs
	 * only on activation / upgrade (version not yet stamped).
	 *
	 * @since 1.2.0
	 * @return bool
	 */
	public static function needs_migration(): bool {
		$progress = get_option( self::OPTION_PROGRESS, null );
		if ( is_array( $progress ) && ! empty( $progress['step'] ) && 'done' !== $progress['step'] ) {
			return true;
		}

		$current = (int) get_option( self::OPTION_DB_VERSION, 0 );
		if ( $current >= self::DB_VERSION ) {
			return false;
		}

		return self::has_legacy_data();
	}

	/**
	 * Detects whether any legacy CourseKit keys remain in the database.
	 *
	 * @since 1.2.0
	 * @return bool
	 */
	public static function has_legacy_data(): bool {
		global $wpdb;

		$post_types   = array_keys( self::POST_TYPES );
		$placeholders = implode( ',', array_fill( 0, count( $post_types ), '%s' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Dynamic IN() placeholders for fixed legacy key lists.
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(1) FROM {$wpdb->posts} WHERE post_type IN ({$placeholders}) LIMIT 1",
				...$post_types
			)
		);
		// phpcs:enable
		if ( $count > 0 ) {
			return true;
		}

		$taxonomies   = array_keys( self::TAXONOMIES );
		$placeholders = implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(1) FROM {$wpdb->term_taxonomy} WHERE taxonomy IN ({$placeholders}) LIMIT 1",
				...$taxonomies
			)
		);
		// phpcs:enable
		if ( $count > 0 ) {
			return true;
		}

		$meta_keys    = array_keys( self::POST_META );
		$placeholders = implode( ',', array_fill( 0, count( $meta_keys ), '%s' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(1) FROM {$wpdb->postmeta} WHERE meta_key IN ({$placeholders}) LIMIT 1",
				...$meta_keys
			)
		);
		// phpcs:enable
		if ( $count > 0 ) {
			return true;
		}

		$content_types = self::CONTENT_TYPES;
		$placeholders  = implode( ',', array_fill( 0, count( $content_types ), '%s' ) );
		$like          = '%<!-- wp:' . self::BLOCK_NAMESPACE_FROM . '/%';
		$params        = array_merge( $content_types, array( $like ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(1) FROM {$wpdb->posts} WHERE post_type IN ({$placeholders}) AND post_content LIKE %s LIMIT 1",
				...$params
			)
		);
		// phpcs:enable

		return $count > 0;
	}

	/**
	 * Marks migration as pending so the next admin request resumes it.
	 *
	 * Used on activation. Does not run heavy work (safe on any request).
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function mark_pending(): void {
		$current = (int) get_option( self::OPTION_DB_VERSION, 0 );
		if ( $current >= self::DB_VERSION ) {
			return;
		}

		$progress = get_option( self::OPTION_PROGRESS, array() );
		if ( ! is_array( $progress ) ) {
			$progress = array();
		}

		if ( empty( $progress['step'] ) || self::STATUS_DONE === ( $progress['status'] ?? '' ) ) {
			$progress = array(
				'status' => self::STATUS_PENDING,
				'step'   => 'post_types',
			);
		} else {
			$progress['status'] = self::STATUS_PENDING;
		}

		update_option( self::OPTION_PROGRESS, $progress, false );
	}

	/**
	 * Runs the migration until complete or a batch budget is exhausted.
	 *
	 * Only safe from admin (or activation) contexts — never call from the
	 * public front end while the request is still bootstrapping.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function maybe_run(): void {
		$progress = get_option( self::OPTION_PROGRESS, null );
		$current  = (int) get_option( self::OPTION_DB_VERSION, 0 );

		// Explicit in-progress / pending cursor always wins over "fresh install".
		if ( is_array( $progress ) ) {
			$status = (string) ( $progress['status'] ?? '' );
			$step   = (string) ( $progress['step'] ?? '' );
			if (
				in_array( $status, array( self::STATUS_PENDING, self::STATUS_RUNNING ), true )
				|| ( '' !== $step && self::STATUS_DONE !== $step && 'done' !== $step )
			) {
				self::run();
				return;
			}
		}

		if ( $current >= self::DB_VERSION ) {
			return;
		}

		if ( ! self::has_legacy_data() ) {
			// Fresh install: stamp version and ensure rewrite flush once.
			update_option( self::OPTION_DB_VERSION, self::DB_VERSION, true );
			delete_option( self::OPTION_PROGRESS );
			update_option( 'lektivo_flush_rewrite_rules', 1, false );
			return;
		}

		self::run();
	}

	/**
	 * Executes migration steps from the stored progress cursor.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function run(): void {
		$progress = get_option( self::OPTION_PROGRESS, array() );
		if ( ! is_array( $progress ) ) {
			$progress = array();
		}

		$progress['status'] = self::STATUS_RUNNING;
		$step               = isset( $progress['step'] ) ? (string) $progress['step'] : 'post_types';
		if ( in_array( $step, array( '', self::STATUS_PENDING, self::STATUS_DONE, 'done' ), true ) ) {
			$step = 'post_types';
		}
		$progress['step'] = $step;
		update_option( self::OPTION_PROGRESS, $progress, false );

		$steps = array(
			'post_types'   => array( self::class, 'migrate_post_types' ),
			'taxonomies'   => array( self::class, 'migrate_taxonomies' ),
			'post_meta'    => array( self::class, 'migrate_post_meta' ),
			'term_meta'    => array( self::class, 'migrate_term_meta' ),
			'nav_menus'    => array( self::class, 'migrate_nav_menu_items' ),
			'options'      => array( self::class, 'migrate_options' ),
			'block_markup' => array( self::class, 'migrate_block_markup' ),
			'finalize'     => array( self::class, 'finalize' ),
		);

		foreach ( $steps as $name => $callback ) {
			if ( 'done' === $step ) {
				break;
			}

			$order = array_keys( $steps );
			$idx   = array_search( $step, $order, true );
			$cur   = array_search( $name, $order, true );
			if ( false === $idx || false === $cur || $cur < $idx ) {
				continue;
			}

			$step     = $name;
			$complete = (bool) $callback( $progress );
			if ( ! $complete ) {
				// Callback still has work (e.g. multi-batch block rewrite).
				$progress['status'] = self::STATUS_RUNNING;
				$progress['step']   = $name;
				update_option( self::OPTION_PROGRESS, $progress, false );
				break;
			}

			if ( 'finalize' === $name ) {
				// finalize() owns progress cleanup + rewrite flush flag.
				break;
			}

			$progress['status'] = self::STATUS_RUNNING;
			$progress['step']   = self::next_step( $name );
			update_option( self::OPTION_PROGRESS, $progress, false );

			if ( 'done' === $progress['step'] ) {
				break;
			}
		}
	}

	/**
	 * Effective batch size for content rewrites (filterable for tests).
	 *
	 * @since 1.2.0
	 * @return int
	 */
	private static function batch_size(): int {
		/**
		 * Filters the legacy migration content-rewrite batch size.
		 *
		 * @since 1.2.0
		 * @param int $size Default batch size.
		 */
		$size = (int) apply_filters( 'lektivo_migration_batch_size', self::BATCH_SIZE );
		return max( 1, $size );
	}

	/**
	 * Returns the next step name after the given step.
	 *
	 * @since 1.2.0
	 * @param string $current Current step.
	 * @return string
	 */
	private static function next_step( string $current ): string {
		$order = array(
			'post_types',
			'taxonomies',
			'post_meta',
			'term_meta',
			'nav_menus',
			'options',
			'block_markup',
			'finalize',
			'done',
		);
		$idx   = array_search( $current, $order, true );
		if ( false === $idx || ! isset( $order[ $idx + 1 ] ) ) {
			return 'done';
		}

		return $order[ $idx + 1 ];
	}

	/**
	 * Renames legacy post types in wp_posts.
	 *
	 * @since 1.2.0
	 * @param array<string, mixed> $progress Progress bag (unused).
	 * @return bool True when the step is finished.
	 */
	private static function migrate_post_types( array &$progress ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		global $wpdb;

		foreach ( self::POST_TYPES as $from => $to ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$wpdb->posts,
				array( 'post_type' => $to ),
				array( 'post_type' => $from ),
				array( '%s' ),
				array( '%s' )
			);
		}

		return true;
	}

	/**
	 * Renames legacy taxonomies in wp_term_taxonomy.
	 *
	 * @since 1.2.0
	 * @param array<string, mixed> $progress Progress bag (unused).
	 * @return bool True when the step is finished.
	 */
	private static function migrate_taxonomies( array &$progress ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		global $wpdb;

		foreach ( self::TAXONOMIES as $from => $to ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$wpdb->term_taxonomy,
				array( 'taxonomy' => $to ),
				array( 'taxonomy' => $from ),
				array( '%s' ),
				array( '%s' )
			);
		}

		return true;
	}

	/**
	 * Renames legacy post meta keys.
	 *
	 * @since 1.2.0
	 * @param array<string, mixed> $progress Progress bag (unused).
	 * @return bool True when the step is finished.
	 */
	private static function migrate_post_meta( array &$progress ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		global $wpdb;

		foreach ( self::POST_META as $from => $to ) {
			// Prefer updating in place; if the new key already exists, drop the old.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->postmeta} pm_old
					LEFT JOIN {$wpdb->postmeta} pm_new
						ON pm_new.post_id = pm_old.post_id AND pm_new.meta_key = %s
					SET pm_old.meta_key = %s
					WHERE pm_old.meta_key = %s AND pm_new.meta_id IS NULL",
					$to,
					$to,
					$from
				)
			);

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-time migration cleanup by legacy meta_key.
			$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => $from ), array( '%s' ) );
		}

		return true;
	}

	/**
	 * Renames legacy term meta keys.
	 *
	 * @since 1.2.0
	 * @param array<string, mixed> $progress Progress bag (unused).
	 * @return bool True when the step is finished.
	 */
	private static function migrate_term_meta( array &$progress ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		global $wpdb;

		foreach ( self::TERM_META as $from => $to ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->termmeta} tm_old
					LEFT JOIN {$wpdb->termmeta} tm_new
						ON tm_new.term_id = tm_old.term_id AND tm_new.meta_key = %s
					SET tm_old.meta_key = %s
					WHERE tm_old.meta_key = %s AND tm_new.meta_id IS NULL",
					$to,
					$to,
					$from
				)
			);

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-time migration cleanup by legacy meta_key.
			$wpdb->delete( $wpdb->termmeta, array( 'meta_key' => $from ), array( '%s' ) );
		}

		return true;
	}

	/**
	 * Updates nav menu item object meta that pointed at legacy types.
	 *
	 * @since 1.2.0
	 * @param array<string, mixed> $progress Progress bag (unused).
	 * @return bool True when the step is finished.
	 */
	private static function migrate_nav_menu_items( array &$progress ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		global $wpdb;

		$map = array_merge( self::POST_TYPES, self::TAXONOMIES );
		foreach ( $map as $from => $to ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->postmeta}
					SET meta_value = %s
					WHERE meta_key = '_menu_item_object' AND meta_value = %s",
					$to,
					$from
				)
			);
		}

		return true;
	}

	/**
	 * Renames known plugin-owned legacy options only.
	 *
	 * Never rewrites theme options such as `coursekit_dance_*`. CourseKit
	 * 1.1.1 shipped no plugin-owned options, so {@see self::OPTIONS} is empty.
	 *
	 * @since 1.2.0
	 * @param array<string, mixed> $progress Progress bag (unused).
	 * @return bool True when the step is finished.
	 */
	private static function migrate_options( array &$progress ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		foreach ( self::OPTIONS as $from => $to ) {
			if ( self::OPTION_DB_VERSION === $to ) {
				delete_option( $from );
				continue;
			}

			$value = get_option( $from, null );
			if ( null === $value ) {
				continue;
			}
			if ( false === get_option( $to, false ) && null === get_option( $to, null ) ) {
				add_option( $to, $value, '', false );
			}
			delete_option( $from );
		}

		return true;
	}

	/**
	 * Rewrites coursekit/* block comments to lektivo/* in content posts.
	 *
	 * @since 1.2.0
	 * @param array<string, mixed> $progress Progress bag with optional offset.
	 * @return bool True when all content batches are finished; false to resume later.
	 */
	private static function migrate_block_markup( array &$progress ): bool {
		$batch  = self::batch_size();
		$offset = isset( $progress['block_offset'] ) ? (int) $progress['block_offset'] : 0;

		$query = new \WP_Query(
			array(
				'post_type'              => self::CONTENT_TYPES,
				'post_status'            => 'any',
				'posts_per_page'         => $batch,
				'offset'                 => $offset,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$from = self::BLOCK_NAMESPACE_FROM;
		$to   = self::BLOCK_NAMESPACE_TO;

		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$content = (string) $post->post_content;
			if ( '' === $content || false === strpos( $content, 'wp:' . $from . '/' ) ) {
				continue;
			}

			$updated = str_replace(
				array(
					'<!-- wp:' . $from . '/',
					'<!-- /wp:' . $from . '/',
					'"namespace":"' . $from . '/',
				),
				array(
					'<!-- wp:' . $to . '/',
					'<!-- /wp:' . $to . '/',
					'"namespace":"' . $to . '/',
				),
				$content
			);

			if ( $updated !== $content ) {
				global $wpdb;
				// Direct update — wp_update_post()/kses would corrupt JSON \uXXXX escapes
				// (e.g. "Kurser \u0026 priser" → "Kurser u0026 priser").
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$wpdb->posts,
					array( 'post_content' => $updated ),
					array( 'ID' => $post->ID ),
					array( '%s' ),
					array( '%d' )
				);
				clean_post_cache( $post->ID );
			}
		}

		$progress['block_offset'] = $offset + $batch;
		if ( $query->found_posts > $progress['block_offset'] ) {
			// Stay on this step for another batch.
			$progress['step'] = 'block_markup';
			update_option( self::OPTION_PROGRESS, $progress, false );
			// Re-enter for remaining batches within the same request when small.
			if ( $query->found_posts - $offset <= $batch * 20 ) {
				$complete = self::migrate_block_markup( $progress );
				wp_reset_postdata();
				return $complete;
			}
			wp_reset_postdata();
			return false;
		}

		unset( $progress['block_offset'] );
		wp_reset_postdata();
		return true;
	}

	/**
	 * Finalizes migration: stamp version, clear progress, flush caches/rewrites.
	 *
	 * @since 1.2.0
	 * @param array<string, mixed> $progress Progress bag (unused).
	 * @return bool True when the step is finished.
	 */
	private static function finalize( array &$progress ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		update_option( self::OPTION_DB_VERSION, self::DB_VERSION, true );
		update_option(
			self::OPTION_PROGRESS,
			array(
				'status' => self::STATUS_DONE,
				'step'   => 'done',
			),
			false
		);
		delete_option( self::OPTION_PROGRESS );

		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
		}

		update_option( 'lektivo_flush_rewrite_rules', 1, false );

		return true;
	}
}
