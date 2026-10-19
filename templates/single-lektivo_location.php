<?php
/**
 * Template for a single Location post.
 *
 * Theme override: place a file at theme/lektivo/single-lektivo_location.php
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
<div class="lektivo-single lektivo-single-location">
	<?php
	while ( have_posts() ) :
		the_post();
		$lektivo_post_id = get_the_ID();
		$address         = (string) get_post_meta( $lektivo_post_id, '_lektivo_location_address', true );
		$city            = (string) get_post_meta( $lektivo_post_id, '_lektivo_location_city', true );
		$raw_rooms       = (string) get_post_meta( $lektivo_post_id, '_lektivo_location_rooms', true );
		$rooms           = json_decode( '' !== $raw_rooms ? $raw_rooms : '[]', true );
		$rooms           = is_array( $rooms ) ? $rooms : array();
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

		<?php if ( $address || $city ) : ?>
		<section class="lektivo-location-address">
			<h2><?php esc_html_e( 'Address', 'lektivo' ); ?></h2>
			<p><?php echo esc_html( \Lektivo\Helpers::get_location_address_line( $lektivo_post_id ) ); ?></p>
		</section>
		<?php endif; ?>

		<?php if ( ! empty( $rooms ) ) : ?>
		<section class="lektivo-rooms">
			<h2><?php esc_html_e( 'Rooms', 'lektivo' ); ?></h2>
			<ul>
				<?php foreach ( $rooms as $room ) : ?>
				<li><?php echo esc_html( (string) $room ); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php endif; ?>

		<?php
		?>
	</article>
	<?php endwhile; ?>
</div>
</main>
	<?php
} )();

lektivo_get_footer();
