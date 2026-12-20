<?php
/**
 * Course Details meta box.
 *
 * @package Lektivo\Admin
 */

declare( strict_types=1 );

namespace Lektivo\Admin;

use Lektivo\CourseDifficulty;
use Lektivo\Taxonomies\Difficulty;

/**
 * Registers and renders the "Course Details" meta box on lektivo_course posts.
 *
 * @since 0.1.0
 */
class CourseMetaBox {

	private const NONCE_ACTION = 'lektivo_course_meta_box';
	private const NONCE_FIELD  = 'lektivo_course_meta_box_nonce';

	/**
	 * Registers WordPress hooks.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add' ) );
		add_action( 'add_meta_boxes', array( $this, 'remove_default_difficulty_metabox' ), 20 );
		add_action( 'save_post_lektivo_course', array( $this, 'save' ) );
	}

	/**
	 * Hides the core difficulty taxonomy box; levels are set in Course Details.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public function remove_default_difficulty_metabox(): void {
		remove_meta_box( 'tagsdiv-lektivo_difficulty', 'lektivo_course', 'side' );
	}

	/**
	 * Registers the meta box.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function add(): void {
		add_meta_box(
			'lektivo_course_details',
			__( 'Course Details', 'lektivo' ),
			array( $this, 'render' ),
			'lektivo_course',
			'normal',
			'high'
		);
	}

	/**
	 * Renders the meta box form.
	 *
	 * @since 0.1.0
	 * @param \WP_Post $post The post being edited.
	 * @return void
	 */
	public function render( \WP_Post $post ): void {
		$booking_url  = (string) get_post_meta( $post->ID, '_lektivo_course_booking_url', true );
		$max_p        = (int) get_post_meta( $post->ID, '_lektivo_course_max_participants', true );
		$highlights   = (string) get_post_meta( $post->ID, '_lektivo_course_highlights', true );
		$from_id      = CourseDifficulty::get_from_term_id( (int) $post->ID );
		$to_id        = CourseDifficulty::get_to_term_id( (int) $post->ID );
		$difficulties = $this->get_difficulty_term_options();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
		?>
		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="lektivo_booking_url">
						<?php esc_html_e( 'Booking URL', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="url" id="lektivo_booking_url"
						name="_lektivo_course_booking_url"
						value="<?php echo esc_attr( $booking_url ); ?>"
						class="regular-text">
					<p class="description">
						<?php
						esc_html_e(
							'Default booking link when a schedule does not override it. Session count, duration, and pricing are edited on each schedule.',
							'lektivo'
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_difficulty_from">
						<?php esc_html_e( 'Difficulty (from)', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<select id="lektivo_difficulty_from" name="lektivo_difficulty_from">
						<option value="0"><?php esc_html_e( '— None —', 'lektivo' ); ?></option>
						<?php foreach ( $difficulties as $term ) : ?>
							<option value="<?php echo (int) $term['id']; ?>" <?php selected( $from_id, (int) $term['id'] ); ?>>
								<?php echo esc_html( $term['name'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_difficulty_to">
						<?php esc_html_e( 'Difficulty (to)', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<select id="lektivo_difficulty_to" name="lektivo_difficulty_to">
						<option value="0"><?php esc_html_e( '— Same as from —', 'lektivo' ); ?></option>
						<?php foreach ( $difficulties as $term ) : ?>
							<option value="<?php echo (int) $term['id']; ?>" <?php selected( $to_id, (int) $term['id'] ); ?>>
								<?php echo esc_html( $term['name'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description">
						<?php esc_html_e( 'Optional upper level for a range (e.g. Beginner to Intermediate). Leave as “Same as from” for a single level.', 'lektivo' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_max_p">
						<?php esc_html_e( 'Max Participants', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="number" id="lektivo_max_p"
						name="_lektivo_course_max_participants"
						value="<?php echo esc_attr( (string) $max_p ); ?>"
						min="0" class="small-text">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_highlights">
						<?php esc_html_e( 'Highlights', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<textarea id="lektivo_highlights"
						name="_lektivo_course_highlights"
						rows="5" class="large-text"
						placeholder="<?php esc_attr_e( 'One highlight per line', 'lektivo' ); ?>"
					><?php echo esc_textarea( $highlights ); ?></textarea>
					<p class="description">
						<?php esc_html_e( 'Bullet points shown on the course card. One item per line.', 'lektivo' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Saves meta field values when the post is saved.
	 *
	 * @since 0.1.0
	 * @param int $post_id The post ID being saved.
	 * @return void
	 */
	public function save( int $post_id ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}

		if ( ! wp_verify_nonce(
			sanitize_key( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ),
			self::NONCE_ACTION
		) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$booking_url = isset( $_POST['_lektivo_course_booking_url'] )
			? esc_url_raw( wp_unslash( (string) $_POST['_lektivo_course_booking_url'] ) )
			: '';

		$max_p = isset( $_POST['_lektivo_course_max_participants'] )
			? absint( $_POST['_lektivo_course_max_participants'] )
			: 0;

		$highlights = isset( $_POST['_lektivo_course_highlights'] )
			? sanitize_textarea_field( wp_unslash( (string) $_POST['_lektivo_course_highlights'] ) )
			: '';

		$from_term_id = isset( $_POST['lektivo_difficulty_from'] )
			? absint( wp_unslash( (string) $_POST['lektivo_difficulty_from'] ) )
			: 0;

		$to_term_id = isset( $_POST['lektivo_difficulty_to'] )
			? absint( wp_unslash( (string) $_POST['lektivo_difficulty_to'] ) )
			: 0;
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		update_post_meta( $post_id, '_lektivo_course_booking_url', $booking_url );
		update_post_meta( $post_id, '_lektivo_course_max_participants', $max_p );
		update_post_meta( $post_id, '_lektivo_course_highlights', $highlights );

		CourseDifficulty::save_difficulty_range( $post_id, $from_term_id, $to_term_id );
	}

	/**
	 * Difficulty terms for admin dropdowns, ordered easy → hard.
	 *
	 * @since 1.4.0
	 * @return list<array{id: int, name: string}>
	 */
	private function get_difficulty_term_options(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => 'lektivo_difficulty',
				'hide_empty' => false,
			)
		);

		if ( ! is_array( $terms ) ) {
			return array();
		}

		usort(
			$terms,
			static function ( \WP_Term $a, \WP_Term $b ): int {
				$order_a = Difficulty::get_sort_order( (int) $a->term_id );
				$order_b = Difficulty::get_sort_order( (int) $b->term_id );
				if ( $order_a !== $order_b ) {
					return $order_a - $order_b;
				}

				return strcmp( $a->name, $b->name );
			}
		);

		$options = array();
		foreach ( $terms as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}

			$options[] = array(
				'id'   => (int) $term->term_id,
				'name' => (string) $term->name,
			);
		}

		return $options;
	}
}