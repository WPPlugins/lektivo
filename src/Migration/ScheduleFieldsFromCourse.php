<?php
/**
 * One-time migration: copy course duration, sessions, and pricing to schedules.
 *
 * @package Lektivo\Migration
 */

declare( strict_types=1 );

namespace Lektivo\Migration;

/**
 * Copies legacy course-level session, duration, and pricing meta onto linked
 * published schedules that do not already have their own values.
 *
 * Course meta is never deleted. Safe to re-run; idempotent per schedule field.
 *
 * @since 1.4.0
 */
final class ScheduleFieldsFromCourse {

	/**
	 * Migration version stored in lektivo_db_version when complete.
	 *
	 * Runs after LegacyCourseKit (v2).
	 *
	 * @since 1.4.0
	 */
	public const DB_VERSION = 3;

	/**
	 * Schedules processed per admin request.
	 *
	 * @since 1.4.0
	 */
	private const BATCH_SIZE = 50;

	/**
	 * Option key for the resumable migration offset.
	 *
	 * @since 1.4.0
	 */
	public const OPTION_OFFSET = 'lektivo_schedule_fields_offset';

	/**
	 * Runs the migration when the stored schema version is below {@see DB_VERSION}.
	 *
	 * Admin-only — call from {@see \Lektivo\Plugin::maybe_migrate()} or activation.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function maybe_run(): void {
		$current = (int) get_option( LegacyCourseKit::OPTION_DB_VERSION, 0 );

		// Legacy CourseKit migration must finish first.
		if ( $current < LegacyCourseKit::DB_VERSION ) {
			return;
		}

		if ( $current >= self::DB_VERSION ) {
			return;
		}

		$done = self::run_batch();

		if ( $done ) {
			update_option( LegacyCourseKit::OPTION_DB_VERSION, self::DB_VERSION, true );
			delete_option( self::OPTION_OFFSET );
		}
	}

	/**
	 * Processes the next batch of schedule posts.
	 *
	 * @since 1.4.0
	 * @return bool True when every published schedule has been scanned.
	 */
	private static function run_batch(): bool {
		$offset = (int) get_option( self::OPTION_OFFSET, 0 );

		$schedules = get_posts(
			array(
				'post_type'              => 'lektivo_schedule',
				'post_status'            => 'publish',
				'posts_per_page'         => self::BATCH_SIZE,
				'offset'                 => $offset,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'fields'                 => 'ids',
				'update_post_meta_cache' => true,
			)
		);

		if ( empty( $schedules ) ) {
			return true;
		}

		foreach ( $schedules as $schedule_id ) {
			self::copy_course_fields_to_schedule( (int) $schedule_id );
		}

		if ( count( $schedules ) < self::BATCH_SIZE ) {
			return true;
		}

		update_option( self::OPTION_OFFSET, $offset + self::BATCH_SIZE, false );

		return false;
	}

	/**
	 * Copies empty schedule fields from the linked course.
	 *
	 * @since 1.4.0
	 * @param int $schedule_id Schedule post ID.
	 * @return void
	 */
	public static function copy_course_fields_to_schedule( int $schedule_id ): void {
		$course_id = (int) get_post_meta( $schedule_id, '_lektivo_schedule_course_id', true );
		if ( $course_id <= 0 ) {
			return;
		}

		$duration = (string) get_post_meta( $schedule_id, '_lektivo_schedule_duration', true );
		if ( '' === $duration ) {
			$from_course = (string) get_post_meta( $course_id, '_lektivo_course_duration', true );
			if ( '' !== $from_course ) {
				update_post_meta( $schedule_id, '_lektivo_schedule_duration', $from_course );
			}
		}

		$sessions = (int) get_post_meta( $schedule_id, '_lektivo_schedule_sessions_count', true );
		if ( $sessions <= 0 ) {
			$from_course = (int) get_post_meta( $course_id, '_lektivo_course_sessions_count', true );
			if ( $from_course > 0 ) {
				update_post_meta( $schedule_id, '_lektivo_schedule_sessions_count', $from_course );
			}
		}

		$pricing = (string) get_post_meta( $schedule_id, '_lektivo_schedule_pricing', true );
		if ( '' === $pricing ) {
			$from_course = (string) get_post_meta( $course_id, '_lektivo_course_pricing', true );
			if ( '' !== $from_course ) {
				update_post_meta( $schedule_id, '_lektivo_schedule_pricing', $from_course );
			}
		}
	}
}
