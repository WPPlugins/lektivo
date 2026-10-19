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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

lektivo_get_header();

( static function (): void {
	?>
<main id="primary" class="site-main">
<div class="lektivo-single lektivo-single-course">
	<?php
	while ( have_posts() ) :
		the_post();
		$lektivo_post_id = get_the_ID();
		$duration        = (string) get_post_meta( $lektivo_post_id, '_lektivo_course_duration', true );
		$sessions        = (int) get_post_meta( $lektivo_post_id, '_lektivo_course_sessions_count', true );
		$max_p           = (int) get_post_meta( $lektivo_post_id, '_lektivo_course_max_participants', true );
		$booking_url     = (string) get_post_meta( $lektivo_post_id, '_lektivo_course_booking_url', true );
		$tiers           = lektivo_get_pricing_tiers( $lektivo_post_id );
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

		<?php if ( $duration || $sessions || $max_p ) : ?>
		<section class="lektivo-details">
			<h2><?php esc_html_e( 'Course Details', 'lektivo' ); ?></h2>
			<dl>
				<?php if ( $duration ) : ?>
				<dt><?php esc_html_e( 'Duration', 'lektivo' ); ?></dt>
				<dd><?php echo esc_html( $duration ); ?></dd>
				<?php endif; ?>
				<?php if ( $sessions > 0 ) : ?>
				<dt><?php esc_html_e( 'Sessions', 'lektivo' ); ?></dt>
				<dd><?php echo esc_html( (string) $sessions ); ?></dd>
				<?php endif; ?>
				<?php if ( $max_p > 0 ) : ?>
				<dt><?php esc_html_e( 'Max Participants', 'lektivo' ); ?></dt>
				<dd><?php echo esc_html( (string) $max_p ); ?></dd>
				<?php endif; ?>
			</dl>
		</section>
		<?php endif; ?>

		<?php if ( ! empty( $tiers ) ) : ?>
		<section class="lektivo-pricing">
			<h2><?php esc_html_e( 'Pricing', 'lektivo' ); ?></h2>
			<ul class="lektivo-pricing-list">
				<?php foreach ( $tiers as $tier ) : ?>
					<?php
					$label = isset( $tier['label'] ) ? (string) $tier['label'] : '';
					$price = isset( $tier['price'] ) ? (string) $tier['price'] : '';
					?>
				<li class="lektivo-pricing-tier">
					<span class="lektivo-tier-label"><?php echo esc_html( $label ); ?></span>
					<span class="lektivo-tier-price"><?php echo esc_html( $price ); ?></span>
				</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php endif; ?>

			<?php if ( $booking_url ) : ?>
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
				$categories = get_the_term_list( $lektivo_post_id, 'lektivo_course_category', '<p class="lektivo-terms">', ', ', '</p>' );
				$difficulty = get_the_term_list( $lektivo_post_id, 'lektivo_difficulty', '<p class="lektivo-terms">', ', ', '</p>' );
				$styles     = get_the_term_list( $lektivo_post_id, 'lektivo_style', '<p class="lektivo-terms">', ', ', '</p>' );

				if ( $categories && ! is_wp_error( $categories ) ) {
					echo wp_kses_post( $categories );
				}
				if ( $difficulty && ! is_wp_error( $difficulty ) ) {
					echo wp_kses_post( $difficulty );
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
