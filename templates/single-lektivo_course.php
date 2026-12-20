<?php
/**
 * Template for a single Course post.
 *
 * Theme override: place a file at theme/lektivo/single-lektivo_course.php
 * to replace this template entirely.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

use Lektivo\CourseDifficulty;
use Lektivo\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

lektivo_get_header();

( static function (): void {
	/**
	 * Outputs pricing tiers as dt/dd rows inside a lektivo-details definition list.
	 *
	 * @param array<int, array{label?: string, price?: string}> $tiers Pricing tiers.
	 * @return void
	 */
	$render_pricing_dl_rows = static function ( array $tiers ): void {
		foreach ( $tiers as $tier ) {
			$label = isset( $tier['label'] ) ? (string) $tier['label'] : '';
			$price = isset( $tier['price'] ) ? (string) $tier['price'] : '';
			if ( '' === $label && '' === $price ) {
				continue;
			}
			if ( '' !== $label ) {
				echo '<dt>' . esc_html( $label ) . '</dt>';
			} else {
				echo '<dt>' . esc_html__( 'Price', 'lektivo' ) . '</dt>';
			}
			echo '<dd>' . esc_html( $price ) . '</dd>';
		}
	};
	?>
<main id="primary" class="site-main">
<div class="lektivo-single lektivo-single-course">
	<?php
	while ( have_posts() ) :
		the_post();
		$lektivo_post_id = get_the_ID();
		$max_p           = (int) get_post_meta( $lektivo_post_id, '_lektivo_course_max_participants', true );
		$booking_url     = (string) get_post_meta( $lektivo_post_id, '_lektivo_course_booking_url', true );

		$schedules = get_posts(
			array(
				'post_type'      => 'lektivo_schedule',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Single course page; few schedules per course.
				'meta_query'     => array(
					array(
						'key'   => '_lektivo_schedule_course_id',
						'value' => $lektivo_post_id,
					),
				),
			)
		); // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_numberposts

		$show_per_schedule = ! empty( $schedules )
			&& Helpers::course_schedules_differ_in_session_pricing( $lektivo_post_id, $schedules );

		$duration_course = (string) get_post_meta( $lektivo_post_id, '_lektivo_course_duration', true );
		$sessions_course = (int) get_post_meta( $lektivo_post_id, '_lektivo_course_sessions_count', true );
		$tiers_course    = lektivo_get_pricing_tiers( $lektivo_post_id );

		$unified_duration = $duration_course;
		$unified_sessions = $sessions_course;
		$unified_tiers    = $tiers_course;
		if ( ! empty( $schedules ) ) {
			$first_schedule = $schedules[0];
			if ( $first_schedule instanceof WP_Post ) {
				$first_id         = (int) $first_schedule->ID;
				$unified_duration = Helpers::get_duration( $lektivo_post_id, $first_id );
				$unified_sessions = Helpers::get_sessions_count( $lektivo_post_id, $first_id );
				$unified_tiers    = lektivo_get_pricing_tiers( $lektivo_post_id, $first_id );
			}
		}
		?>
	<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
		<header class="entry-header">
			<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
		<div class="lektivo-featured-image">
			<?php the_post_thumbnail( 'large' ); ?>
		</div>
		<?php endif; ?>

		<div class="entry-content">
			<?php the_content(); ?>
		</div>

		<?php if ( $max_p > 0 ) : ?>
		<section class="lektivo-details lektivo-details--course">
			<h2><?php esc_html_e( 'Course Details', 'lektivo' ); ?></h2>
			<dl>
				<dt><?php esc_html_e( 'Max Participants', 'lektivo' ); ?></dt>
				<dd><?php echo esc_html( (string) $max_p ); ?></dd>
			</dl>
		</section>
		<?php endif; ?>

		<?php if ( $show_per_schedule && ! empty( $schedules ) ) : ?>
			<?php foreach ( $schedules as $schedule_post ) : ?>
				<?php
				if ( ! $schedule_post instanceof WP_Post ) {
					continue;
				}
				$schedule_id = (int) $schedule_post->ID;
				$duration    = Helpers::get_duration( $lektivo_post_id, $schedule_id );
				$sessions    = Helpers::get_sessions_count( $lektivo_post_id, $schedule_id );
				$tiers       = lektivo_get_pricing_tiers( $lektivo_post_id, $schedule_id );
				$day         = Helpers::get_day_name_plural(
					(int) get_post_meta( $schedule_id, '_lektivo_schedule_day_of_week', true )
				);
				$start       = (string) get_post_meta( $schedule_id, '_lektivo_schedule_start_time', true );
				$end         = (string) get_post_meta( $schedule_id, '_lektivo_schedule_end_time', true );
				$time_line   = '';
				if ( '' !== $start && '' !== $end ) {
					$time_line = $start . ' – ' . $end;
				} elseif ( '' !== $start ) {
					$time_line = $start;
				}
				$slot_booking = Helpers::get_booking_url( $schedule_id );
				if ( '' === $duration && $sessions <= 0 && empty( $tiers ) && '' === $day && '' === $time_line ) {
					continue;
				}
				?>
		<section class="lektivo-details lektivo-details--schedule" id="lektivo-schedule-<?php echo esc_attr( (string) $schedule_id ); ?>">
			<h2><?php echo esc_html( get_the_title( $schedule_post ) ); ?></h2>
			<dl>
				<?php if ( '' !== $day ) : ?>
				<dt><?php esc_html_e( 'Day', 'lektivo' ); ?></dt>
				<dd><?php echo esc_html( $day ); ?></dd>
				<?php endif; ?>
				<?php if ( '' !== $time_line ) : ?>
				<dt><?php esc_html_e( 'Time', 'lektivo' ); ?></dt>
				<dd><?php echo esc_html( $time_line ); ?></dd>
				<?php endif; ?>
				<?php if ( '' !== $duration ) : ?>
				<dt><?php esc_html_e( 'Duration', 'lektivo' ); ?></dt>
				<dd><?php echo esc_html( $duration ); ?></dd>
				<?php endif; ?>
				<?php if ( $sessions > 0 ) : ?>
				<dt><?php esc_html_e( 'Sessions', 'lektivo' ); ?></dt>
				<dd><?php echo esc_html( (string) $sessions ); ?></dd>
				<?php endif; ?>
				<?php
				if ( ! empty( $tiers ) ) {
					$render_pricing_dl_rows( $tiers );
				}
				?>
			</dl>
				<?php if ( '' !== $slot_booking ) : ?>
			<div class="lektivo-booking">
				<a href="<?php echo esc_url( $slot_booking ); ?>"
					class="lektivo-btn lektivo-btn-book"
					rel="noopener noreferrer">
					<?php esc_html_e( 'Book Now', 'lektivo' ); ?>
				</a>
			</div>
				<?php endif; ?>
		</section>
			<?php endforeach; ?>
		<?php elseif ( $unified_duration || $unified_sessions > 0 || ! empty( $unified_tiers ) ) : ?>
		<section class="lektivo-details">
			<h2><?php esc_html_e( 'Course Details', 'lektivo' ); ?></h2>
			<dl>
				<?php if ( $unified_duration ) : ?>
				<dt><?php esc_html_e( 'Duration', 'lektivo' ); ?></dt>
				<dd><?php echo esc_html( $unified_duration ); ?></dd>
				<?php endif; ?>
				<?php if ( $unified_sessions > 0 ) : ?>
				<dt><?php esc_html_e( 'Sessions', 'lektivo' ); ?></dt>
				<dd><?php echo esc_html( (string) $unified_sessions ); ?></dd>
				<?php endif; ?>
				<?php
				if ( ! empty( $unified_tiers ) ) {
					$render_pricing_dl_rows( $unified_tiers );
				}
				?>
			</dl>
		</section>
		<?php endif; ?>

			<?php if ( $booking_url && ! $show_per_schedule ) : ?>
		<div class="lektivo-booking">
			<a href="<?php echo esc_url( $booking_url ); ?>"
				class="lektivo-btn lektivo-btn-book"
				rel="noopener noreferrer">
				<?php esc_html_e( 'Book Now', 'lektivo' ); ?>
			</a>
		</div>
		<?php endif; ?>

		<footer class="lektivo-taxonomies">
				<?php
				$categories       = get_the_term_list( $lektivo_post_id, 'lektivo_course_category', '<p class="lektivo-terms">', ', ', '</p>' );
				$difficulty_terms = CourseDifficulty::get_footer_term_list_markup( $lektivo_post_id );
				$styles           = get_the_term_list( $lektivo_post_id, 'lektivo_style', '<p class="lektivo-terms">', ', ', '</p>' );

				if ( $categories && ! is_wp_error( $categories ) ) {
					echo wp_kses_post( $categories );
				}
				if ( '' !== $difficulty_terms ) {
					echo wp_kses_post( $difficulty_terms );
				}
				if ( $styles && ! is_wp_error( $styles ) ) {
					echo wp_kses_post( $styles );
				}
				?>
		</footer>
	</article>
	<?php endwhile; ?>
</div>
</main>
	<?php
} )();

lektivo_get_footer();