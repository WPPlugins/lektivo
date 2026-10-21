<?php
/**
 * Template for the Instructor archive.
 *
 * Theme override: place a file at theme/lektivo/archive-lektivo_instructor.php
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
<div class="lektivo-archive lektivo-archive-instructor">
	<header class="page-header">
		<h1 class="page-title"><?php post_type_archive_title(); ?></h1>
	</header>

	<?php if ( have_posts() ) : ?>
	<ul class="lektivo-archive-list">
		<?php
		while ( have_posts() ) :
			the_post();
			$lektivo_post_id = get_the_ID();
			$lektivo_role    = (string) get_post_meta( $lektivo_post_id, '_lektivo_instructor_role', true );
			?>
		<li class="lektivo-archive-item">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php // Decorative thumbnail: the title link below is the sole permalink control (#61). ?>
				<div class="lektivo-archive-thumb">
					<?php the_post_thumbnail( 'thumbnail', array( 'alt' => '' ) ); ?>
				</div>
			<?php endif; ?>

			<div class="lektivo-archive-body">
				<h2 class="lektivo-archive-title">
					<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
				</h2>

				<?php if ( $lektivo_role ) : ?>
				<p class="lektivo-instructor-role"><?php echo esc_html( $lektivo_role ); ?></p>
				<?php endif; ?>
			</div>
		</li>
			<?php
		endwhile;
		?>
	</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
	<p><?php esc_html_e( 'No instructors found.', 'lektivo' ); ?></p>
	<?php endif; ?>
</div>
</main>
	<?php
} )();

lektivo_get_footer();
