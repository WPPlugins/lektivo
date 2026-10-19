<?php
/**
 * Template for a single Schedule post.
 *
 * Theme override: place a file at theme/lektivo/single-lektivo_schedule.php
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
<div class="lektivo-single lektivo-single-schedule">
	<?php
	while ( have_posts() ) :
		the_post();
		$lektivo_post_id = get_the_ID();
		$course_id       = (int) get_post_meta( $lektivo_post_id, '_lektivo_schedule_course_id', true );
		$instructor_id   = (int) get_post_meta( $lektivo_post_id, '_lektivo_schedule_instructor_id', true );
		$location_id     = (int) get_post_meta( $lektivo_post_id, '_lektivo_schedule_location_id', true );
		$day_of_week     = (int) get_post_meta( $lektivo_post_id, '_lektivo_schedule_day_of_week', true );
		$start_time      = (string) get_post_meta( $lektivo_post_id, '_lektivo_schedule_start_time', true );
		$end_time        = (string) get_post_meta( $lektivo_post_id, '_lektivo_schedule_end_time', true );
		$room            = (string) get_post_meta( $lektivo_post_id, '_lektivo_schedule_room', true );
		$booking_url     = lektivo_get_booking_url( $lektivo_post_id );

		$course_post     = lektivo_get_linked_post( $course_id, 'lektivo_course' );
		$instructor_post = lektivo_get_linked_post( $instructor_id, 'lektivo_instructor' );
		$location_post   = lektivo_get_linked_post( $location_id, 'lektivo_location' );

		$semesters = get_the_terms( $lektivo_post_id, 'lektivo_semester' );
		?>
	<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
		<header class="entry-header">
			<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
		</header>

		<dl class="lektivo-schedule-details">
			<?php if ( $course_post instanceof \WP_Post ) : ?>
			<dt><?php esc_html_e( 'Course', 'lektivo' ); ?></dt>
			<dd>
				<a href="<?php echo esc_url( (string) get_permalink( $course_post ) ); ?>">
					<?php echo esc_html( $course_post->post_title ); ?>
				</a>
			</dd>
			<?php endif; ?>

			<?php if ( $instructor_post instanceof \WP_Post ) : ?>
			<dt><?php esc_html_e( 'Instructor', 'lektivo' ); ?></dt>
			<dd>
				<a href="<?php echo esc_url( (string) get_permalink( $instructor_post ) ); ?>">
					<?php echo esc_html( $instructor_post->post_title ); ?>
				</a>
			</dd>
			<?php endif; ?>

			<?php if ( $location_post instanceof \WP_Post ) : ?>
			<dt><?php esc_html_e( 'Location', 'lektivo' ); ?></dt>
			<dd>
				<a href="<?php echo esc_url( (string) get_permalink( $location_post ) ); ?>">
					<?php echo esc_html( $location_post->post_title ); ?>
				</a>
			</dd>
			<?php endif; ?>

			<dt><?php esc_html_e( 'Day of Week', 'lektivo' ); ?></dt>
			<dd><?php echo esc_html( lektivo_get_day_name( $day_of_week ) ); ?></dd>

			<?php if ( $start_time ) : ?>
			<dt><?php esc_html_e( 'Start Time', 'lektivo' ); ?></dt>
			<dd><?php echo esc_html( $start_time ); ?></dd>
			<?php endif; ?>

			<?php if ( $end_time ) : ?>
			<dt><?php esc_html_e( 'End Time', 'lektivo' ); ?></dt>
			<dd><?php echo esc_html( $end_time ); ?></dd>
			<?php endif; ?>

			<?php if ( $room ) : ?>
			<dt><?php esc_html_e( 'Room', 'lektivo' ); ?></dt>
			<dd><?php echo esc_html( $room ); ?></dd>
			<?php endif; ?>

			<?php if ( is_array( $semesters ) && ! empty( $semesters ) ) : ?>
			<dt><?php esc_html_e( 'Semester', 'lektivo' ); ?></dt>
			<dd><?php echo esc_html( $semesters[0]->name ); ?></dd>
			<?php endif; ?>
		</dl>

		<?php if ( $booking_url ) : ?>
		<div class="lektivo-booking">
			<a href="<?php echo esc_url( $booking_url ); ?>"
				class="lektivo-btn lektivo-btn-book"
				rel="noopener noreferrer">
				<?php esc_html_e( 'Book Now', 'lektivo' ); ?>
			</a>
		</div>
		<?php endif; ?>
	</article>
	<?php endwhile; ?>
</div>
</main>
	<?php
} )();

lektivo_get_footer();
