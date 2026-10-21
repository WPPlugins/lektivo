<?php
/**
 * Instructor Grid block registration and server-side rendering.
 *
 * @package Lektivo\Blocks
 */

declare( strict_types=1 );

namespace Lektivo\Blocks;

/**
 * Registers and renders the lektivo/instructor-grid dynamic block.
 *
 * Block metadata lives in build/blocks/instructor-grid/block.json (compiled
 * from src/blocks/instructor-grid/block.json by @wordpress/scripts). If the
 * compiled build is not present (e.g. in CI before npm run build),
 * registration is skipped gracefully so PHP tests still run.
 *
 * @since 0.1.0
 */
class InstructorGrid {

	/**
	 * Plugin root directory (two levels up from this file).
	 *
	 * @since 0.1.0
	 * @var string
	 */
	private string $plugin_dir;

	/**
	 * Sets the plugin root directory path.
	 *
	 * @since 0.1.0
	 */
	public function __construct() {
		$this->plugin_dir = dirname( __DIR__, 2 );
	}

	/**
	 * Registers WordPress hooks for the block.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Registers the lektivo/instructor-grid block type.
	 *
	 * Reads block metadata from the compiled block.json and attaches the PHP
	 * render callback. Also loads JS translations for the editor UI.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_block(): void {
		$block_dir = $this->plugin_dir . '/build/blocks/instructor-grid';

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
			'lektivo-instructor-grid-editor-script',
			'lektivo',
			$this->plugin_dir . '/languages'
		);
	}

	/**
	 * Renders the instructor grid on the frontend.
	 *
	 * Queries lektivo_instructor posts using the block attributes and returns the
	 * HTML for the instructor card grid. Called by WordPress for each block
	 * instance on the page and also for ServerSideRender requests from the
	 * block editor.
	 *
	 * @since 0.1.0
	 * @param array<string, mixed> $attributes Block attributes from block.json.
	 * @return string Rendered HTML.
	 */
	public function render( array $attributes ): string {
		$columns          = max( 1, min( 4, absint( $attributes['columns'] ?? 3 ) ) );
		$show_image       = (bool) ( $attributes['showImage'] ?? true );
		$show_role        = (bool) ( $attributes['showRole'] ?? true );
		$show_specialties = (bool) ( $attributes['showSpecialties'] ?? true );
		$show_email       = (bool) ( $attributes['showEmail'] ?? false );
		$posts_per_page   = absint( $attributes['postsPerPage'] ?? 12 );
		$order_by_raw     = $attributes['orderBy'] ?? 'title';
		$order_by         = in_array( $order_by_raw, array( 'title', 'date' ), true )
			? (string) $order_by_raw
			: 'title';

		$query_args = array(
			'post_type'      => 'lektivo_instructor',
			'posts_per_page' => $posts_per_page > 0 ? $posts_per_page : 12,
			'post_status'    => 'publish',
			'orderby'        => 'title' === $order_by ? 'title' : 'date',
			'order'          => 'title' === $order_by ? 'ASC' : 'DESC',
			'no_found_rows'  => true,
		);

		$query       = new \WP_Query( $query_args );
		$instructors = $query->posts;

		if ( empty( $instructors ) ) {
			return '<div class="' . esc_attr( \lektivo_classes( 'wp-block-lektivo-instructor-grid' ) ) . '">'
				. '<p class="' . esc_attr( \lektivo_classes( 'lektivo-instructor-grid__empty' ) ) . '">'
				. esc_html__( 'No instructors found.', 'lektivo' )
				. '</p>'
				. '</div>';
		}

		ob_start();
		echo '<div class="' . esc_attr( \lektivo_classes( 'wp-block-lektivo-instructor-grid' ) ) . '">';
		echo '<ul class="' . esc_attr( \lektivo_classes( 'lektivo-instructor-grid columns-' . (string) $columns ) ) . '">';

		foreach ( $instructors as $instructor_post ) {
			if ( ! ( $instructor_post instanceof \WP_Post ) ) {
				continue;
			}

			$post_id   = $instructor_post->ID;
			$permalink = get_permalink( $post_id );

			$role        = (string) get_post_meta( $post_id, '_lektivo_instructor_role', true );
			$email       = (string) get_post_meta( $post_id, '_lektivo_instructor_email', true );
			$raw_specs   = (string) get_post_meta( $post_id, '_lektivo_instructor_specialties', true );
			$specialties = json_decode( '' !== $raw_specs ? $raw_specs : '[]', true );
			$specialties = is_array( $specialties ) ? $specialties : array();

			echo '<li class="lektivo-instructor-card">';

			if ( $show_image && has_post_thumbnail( $post_id ) ) {
				// Decorative thumbnail: the name link below is the sole permalink (#61).
				echo '<div class="lektivo-instructor-card__image">';
				echo get_the_post_thumbnail( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					$post_id,
					'thumbnail',
					array( 'alt' => '' )
				);
				echo '</div>';
			}

			echo '<div class="lektivo-instructor-card__body">';

			echo '<h2 class="lektivo-instructor-card__name">';
			echo '<a href="' . esc_url( (string) $permalink ) . '">'
				. esc_html( $instructor_post->post_title )
				. '</a>';
			echo '</h2>';

			if ( $show_role && '' !== $role ) {
				echo '<p class="lektivo-instructor-card__role">'
					. esc_html( $role )
					. '</p>';
			}

			if ( $show_specialties && ! empty( $specialties ) ) {
				echo '<ul class="lektivo-instructor-card__specialties">';
				foreach ( $specialties as $specialty ) {
					echo '<li class="lektivo-term">'
						. esc_html( (string) $specialty )
						. '</li>';
				}
				echo '</ul>';
			}

			if ( $show_email && '' !== $email ) {
				echo '<a class="lektivo-instructor-card__email" href="'
					. esc_url( 'mailto:' . $email )
					. '">'
					. esc_html( $email )
					. '</a>';
			}

			echo '</div>'; // .lektivo-instructor-card__body
			echo '</li>';
		}

		echo '</ul>';
		echo '</div>';

		return \Lektivo\Compat\LegacyCourseKit::dualize_css_classes( (string) ob_get_clean() );
	}
}
