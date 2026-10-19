<?php
/**
 * Template for the Location archive.
 *
 * Theme override: place a file at theme/lektivo/archive-lektivo_location.php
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
<div class="lektivo-archive lektivo-archive-location">
	<header class="page-header">
		<h1 class="page-title"><?php post_type_archive_title(); ?></h1>
	</header>

	<?php if ( have_posts() ) : ?>
	<ul class="lektivo-archive-list">
		<?php
		while ( have_posts() ) :
			the_post();
			$lektivo_post_id = get_the_ID();
			$city            = (string) get_post_meta( $lektivo_post_id, '_lektivo_location_city', true );
			?>
		<li class="lektivo-archive-item">
			<div class="lektivo-archive-body">
				<h2 class="lektivo-archive-title">
					<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
				</h2>

				<?php if ( $city ) : ?>
				<p class="lektivo-location-city"><?php echo esc_html( $city ); ?></p>
				<?php endif; ?>
			</div>
		</li>
			<?php
		endwhile;
		?>
	</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
	<p><?php esc_html_e( 'No locations found.', 'lektivo' ); ?></p>
	<?php endif; ?>
</div>
</main>
	<?php
} )();

lektivo_get_footer();
