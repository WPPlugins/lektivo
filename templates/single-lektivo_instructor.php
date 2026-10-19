<?php
/**
 * Template for a single Instructor post.
 *
 * Theme override: place a file at theme/lektivo/single-lektivo_instructor.php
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
<div class="lektivo-single lektivo-single-instructor">
	<?php
	while ( have_posts() ) :
		the_post();
		$lektivo_post_id = get_the_ID();
		$lektivo_role    = (string) get_post_meta( $lektivo_post_id, '_lektivo_instructor_role', true );
		$email           = (string) get_post_meta( $lektivo_post_id, '_lektivo_instructor_email', true );
		$raw_specs       = (string) get_post_meta( $lektivo_post_id, '_lektivo_instructor_specialties', true );
		$specialties     = json_decode( '' !== $raw_specs ? $raw_specs : '[]', true );
		$specialties     = is_array( $specialties ) ? $specialties : array();
		?>
	<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
		<header class="entry-header">
			<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
			<?php if ( $lektivo_role ) : ?>
			<p class="lektivo-instructor-role"><?php echo esc_html( $lektivo_role ); ?></p>
			<?php endif; ?>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
		<div class="lektivo-featured-image">
			<?php the_post_thumbnail( 'large' ); ?>
		</div>
		<?php endif; ?>

		<div class="entry-content">
			<?php the_content(); ?>
		</div>

		<?php if ( $email ) : ?>
		<p class="lektivo-instructor-email">
			<a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a>
		</p>
		<?php endif; ?>

		<?php if ( ! empty( $specialties ) ) : ?>
		<section class="lektivo-specialties">
			<h2><?php esc_html_e( 'Specialties', 'lektivo' ); ?></h2>
			<p>
				<?php echo esc_html( implode( ', ', array_map( 'strval', $specialties ) ) ); ?>
			</p>
		</section>
		<?php endif; ?>
	</article>
	<?php endwhile; ?>
</div>
</main>
	<?php
} )();

lektivo_get_footer();
