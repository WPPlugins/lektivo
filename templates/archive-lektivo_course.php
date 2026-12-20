<?php
/**
 * Template for the Course archive.
 *
 * Renders the same course cards (including booking buttons) as the Course List
 * block and shortcode, so a custom /kurser-style page and this archive stay in
 * sync for the same courses without extra configuration (#45).
 *
 * Theme override: place a file at theme/lektivo/archive-lektivo_course.php
 * to replace this template entirely. Block themes that embed Course List in an
 * FSE archive template should leave bookingPolicy at the plugin default (or omit
 * it) so they match this path.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

lektivo_get_header();

( static function (): void {
	$course_ids = array();
	if ( have_posts() ) {
		while ( have_posts() ) {
			the_post();
			$course_ids[] = (int) get_the_ID();
		}
		rewind_posts();
	}

	$card_options = \Lektivo\CourseCard::default_list_options();
	?>
<main id="primary" class="site-main">
<div class="lektivo-archive lektivo-archive-course">
	<header class="page-header">
		<h1 class="page-title"><?php post_type_archive_title(); ?></h1>
		<?php
		if ( ! empty( $course_ids ) ) {
			echo lektivo_render_course_archive_holidays( $course_ids ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Helpers.
		}
		?>
	</header>

	<?php if ( ! empty( $course_ids ) ) : ?>
		<?php
		// Same card markup and booking policy as Course List / shortcode (#45).
		echo lektivo_render_course_grid( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside CourseCard.
			$course_ids,
			$card_options
		);
		?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
	<p><?php esc_html_e( 'No courses found.', 'lektivo' ); ?></p>
	<?php endif; ?>
</div>
</main>
	<?php
} )();

lektivo_get_footer();
