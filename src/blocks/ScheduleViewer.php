<?php
/**
 * Schedule Viewer block registration and server-side rendering.
 *
 * @package Lektivo\Blocks
 */

declare(strict_types=1);

namespace Lektivo\Blocks;

use Lektivo\Helpers;
use Lektivo\Schedule\ScheduleEntry;
use Lektivo\Schedule\ScheduleQuery;

/**
 * Registers and renders the lektivo/schedule-viewer dynamic block.
 *
 * Renders a per-class card list ordered by day and start time.
 *
 * @since 0.3.0
 */
class ScheduleViewer {

	/**
	 * Plugin root directory.
	 *
	 * @since 0.3.0
	 * @var string
	 */
	private string $plugin_dir;

	/**
	 * Sets the plugin root directory path.
	 *
	 * @since 0.3.0
	 */
	public function __construct() {
		$this->plugin_dir = dirname( __DIR__, 2 );
	}

	/**
	 * Registers WordPress hooks for the block.
	 *
	 * @since 0.3.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Registers the lektivo/schedule-viewer block type.
	 *
	 * @since 0.3.0
	 * @return void
	 */
	public function register_block(): void {
		$block_dir = $this->plugin_dir . '/build/blocks/schedule-viewer';

		if ( ! file_exists( $block_dir . '/block.json' ) ) {
			return;
		}

		register_block_type(
			$block_dir,
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);

		wp_set_script_translations(
			'lektivo-schedule-viewer-editor-script',
			'lektivo',
			$this->plugin_dir . '/languages'
		);
	}

	/**
	 * Renders the schedule viewer.
	 *
	 * @since 0.3.0
	 * @param array<string, mixed> $attributes Block attributes from block.json.
	 * @return string Rendered HTML.
	 */
	public function render( array $attributes ): string {

		return $this->render_free( $attributes );
	}

	/**
	 * Renders the day/time-ordered class-card list.
	 *
	 * @since 0.3.0
	 * @param array<string, mixed> $attributes Block attributes from block.json.
	 * @return string
	 */
	private function render_free( array $attributes ): string {
		$semester_id = $this->resolve_semester_id( $attributes );
		$entries     = $this->sort_entries(
			( new ScheduleQuery() )->get_entries(
				$semester_id > 0 ? $semester_id : null
			)
		);

		ob_start();
		?>
		<div class="<?php echo esc_attr( lektivo_classes( 'wp-block-lektivo-schedule-viewer lektivo-schedule-viewer' ) ); ?>">
			<?php echo $this->render_class_cards( $entries ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_class_cards(). ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Resolves the semester term ID from block attributes or the current term.
	 *
	 * @since 0.3.0
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return int Resolved semester term ID, or 0 when none applies.
	 */
	private function resolve_semester_id( array $attributes ): int {
		$semester_id = absint( $attributes['semesterId'] ?? 0 );
		if ( $semester_id > 0 ) {
			return $semester_id;
		}

		$current = Helpers::get_current_semester();

		return ( null !== $current && isset( $current['term_id'] ) )
			? (int) $current['term_id']
			: 0;
	}

	/**
	 * Renders the shared per-class card list.
	 *
	 * @since 0.3.0
	 * @param array<int, ScheduleEntry> $entries Day/time-sorted schedule entries.
	 * @return string
	 */
	private function render_class_cards( array $entries ): string {
		if ( array() === $entries ) {
			return '';
		}

		$day_names = Helpers::day_names();

		ob_start();
		?>
		<ul class="lektivo-schedule-viewer__cards">
			<?php foreach ( $entries as $entry ) : ?>
				<?php
				if ( ! $entry instanceof ScheduleEntry ) {
					continue;
				}
				$day_label = $day_names[ $entry->day_of_week ] ?? '';
				?>
				<li
					class="lektivo-schedule-viewer__card"
					style="<?php echo esc_attr( '--lektivo-diff-color: ' . $entry->difficulty_color . ';' ); ?>"
				>
					<?php if ( '' !== $entry->course_url ) : ?>
						<a class="lektivo-schedule-viewer__card-title" href="<?php echo esc_url( $entry->course_url ); ?>">
							<?php echo esc_html( $entry->course_title ); ?>
						</a>
					<?php else : ?>
						<span class="lektivo-schedule-viewer__card-title">
							<?php echo esc_html( $entry->course_title ); ?>
						</span>
					<?php endif; ?>
					<p class="lektivo-schedule-viewer__card-meta">
						<?php if ( '' !== $day_label ) : ?>
							<span class="lektivo-schedule-viewer__card-day">
								<?php echo esc_html( $day_label ); ?>
							</span>
						<?php endif; ?>
						<span class="lektivo-schedule-viewer__card-time">
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: start time, 2: end time */
									__( '%1$s – %2$s', 'lektivo' ),
									$entry->start_time,
									$entry->end_time
								)
							);
							?>
						</span>
						<?php if ( '' !== $entry->instructor_name ) : ?>
							<span class="lektivo-schedule-viewer__card-instructor">
								<?php echo esc_html( $entry->instructor_name ); ?>
							</span>
						<?php endif; ?>
						<?php if ( '' !== $entry->room ) : ?>
							<span class="lektivo-schedule-viewer__card-room">
								<?php echo esc_html( $entry->room ); ?>
							</span>
						<?php endif; ?>
					</p>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Sorts schedule entries by weekday then start time.
	 *
	 * @since 0.3.0
	 * @param array<int, ScheduleEntry> $entries Schedule entries.
	 * @return array<int, ScheduleEntry>
	 */
	private function sort_entries( array $entries ): array {
		usort(
			$entries,
			static function ( ScheduleEntry $a, ScheduleEntry $b ): int {
				if ( $a->day_of_week === $b->day_of_week ) {
					if ( $a->start_minutes === $b->start_minutes ) {
						return $a->end_minutes <=> $b->end_minutes;
					}

					return $a->start_minutes <=> $b->start_minutes;
				}

				return $a->day_of_week <=> $b->day_of_week;
			}
		);

		return $entries;
	}
}
