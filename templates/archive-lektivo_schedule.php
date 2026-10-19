<?php
/**
 * Template for the Schedule archive.
 *
 * Theme override: place a file at theme/lektivo/archive-lektivo_schedule.php
 * to replace this template entirely.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

lektivo_get_header();

( static function (): void {
	?>
<main id="primary" class="site-main">
<div class="lektivo-archive lektivo-archive-schedule">
	<header class="page-header">
		<h1 class="page-title"><?php post_type_archive_title(); ?></h1>
	</header>

	<?php if ( have_posts() ) : ?>
	<ul class="lektivo-archive-list">
		<?php
		while ( have_posts() ) :
			the_post();
			$lektivo_post_id = get_the_ID();
			$course_id       = (int) get_post_meta( $lektivo_post_id, '_lektivo_schedule_course_id', true );
			$instructor_id   = (int) get_post_meta( $lektivo_post_id, '_lektivo_schedule_instructor_id', true );
			$day_of_week     = (int) get_post_meta( $lektivo_post_id, '_lektivo_schedule_day_of_week', true );
			$start_time      = (string) get_post_meta( $lektivo_post_id, '_lektivo_schedule_start_time', true );
			$end_time        = (string) get_post_meta( $lektivo_post_id, '_lektivo_schedule_end_time', true );

			$course_post     = lektivo_get_linked_post( $course_id, 'lektivo_course' );
			$instructor_post = lektivo_get_linked_post( $instructor_id, 'lektivo_instructor' );
			?>
		<li class="lektivo-archive-item">
			<div class="lektivo-archive-body">
				<h2 class="lektivo-archive-title">
					<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
				</h2>

				<?php if ( $course_post instanceof \WP_Post ) : ?>
				<p class="lektivo-schedule-course">
					<?php echo esc_html( $course_post->post_title ); ?>
				</p>
				<?php endif; ?>

				<p class="lektivo-schedule-time">
					<?php echo esc_html( lektivo_get_day_name( $day_of_week ) ); ?>
					<?php if ( $start_time ) : ?>
						<?php echo esc_html( $start_time ); ?>
					<?php endif; ?>
					<?php if ( $end_time ) : ?>
					–
						<?php echo esc_html( $end_time ); ?>
					<?php endif; ?>
				</p>

				<?php if ( $instructor_post instanceof \WP_Post ) : ?>
				<p class="lektivo-schedule-instructor">
					<?php echo esc_html( $instructor_post->post_title ); ?>
				</p>
				<?php endif; ?>
			</div>
		</li>
			<?php
		endwhile;
		?>
	</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
	<p><?php esc_html_e( 'No schedules found.', 'lektivo' ); ?></p>
	<?php endif; ?>
</div>
</main>
	<?php
} )();

lektivo_get_footer();
