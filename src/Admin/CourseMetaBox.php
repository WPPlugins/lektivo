<?php
/**
 * Course Details meta box.
 *
 * @package Lektivo\Admin
 */

declare( strict_types=1 );

namespace Lektivo\Admin;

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
		add_action( 'save_post_lektivo_course', array( $this, 'save' ) );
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
		$booking_url = (string) get_post_meta( $post->ID, '_lektivo_course_booking_url', true );
		$duration    = (string) get_post_meta( $post->ID, '_lektivo_course_duration', true );
		$sessions    = (int) get_post_meta( $post->ID, '_lektivo_course_sessions_count', true );
		$max_p       = (int) get_post_meta( $post->ID, '_lektivo_course_max_participants', true );
		$raw_pricing = (string) get_post_meta( $post->ID, '_lektivo_course_pricing', true );
		$tiers       = json_decode( '' !== $raw_pricing ? $raw_pricing : '[]', true );
		$tiers       = is_array( $tiers ) ? $tiers : array();
		$highlights  = (string) get_post_meta( $post->ID, '_lektivo_course_highlights', true );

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
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_duration">
						<?php esc_html_e( 'Duration', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="text" id="lektivo_duration"
						name="_lektivo_course_duration"
						value="<?php echo esc_attr( $duration ); ?>"
						class="regular-text"
						placeholder="55 min">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_sessions">
						<?php esc_html_e( 'Sessions Count', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="number" id="lektivo_sessions"
						name="_lektivo_course_sessions_count"
						value="<?php echo esc_attr( (string) $sessions ); ?>"
						min="0" class="small-text">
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
					<?php esc_html_e( 'Pricing Tiers', 'lektivo' ); ?>
				</th>
				<td>
					<div id="lektivo-pricing-tiers"
						data-next-index="<?php echo (int) count( $tiers ); ?>">
					<?php foreach ( $tiers as $i => $tier ) : ?>
						<div class="lektivo-row">
							<input type="text"
								name="_lektivo_course_pricing[<?php echo (int) $i; ?>][label]"
								value="<?php echo esc_attr( (string) ( $tier['label'] ?? '' ) ); ?>"
								placeholder="<?php esc_attr_e( 'Label', 'lektivo' ); ?>"
								aria-label="<?php esc_attr_e( 'Label', 'lektivo' ); ?>"
								class="regular-text">
							<input type="text"
								name="_lektivo_course_pricing[<?php echo (int) $i; ?>][price]"
								value="<?php echo esc_attr( (string) ( $tier['price'] ?? '' ) ); ?>"
								placeholder="<?php esc_attr_e( 'Price', 'lektivo' ); ?>"
								aria-label="<?php esc_attr_e( 'Price', 'lektivo' ); ?>"
								class="regular-text">
							<button type="button" class="button lektivo-remove-row">
								<?php esc_html_e( 'Remove', 'lektivo' ); ?>
							</button>
						</div>
					<?php endforeach; ?>
					</div>
					<button type="button" class="button"
						onclick="lektivoAddTierRow()">
						<?php esc_html_e( 'Add Tier', 'lektivo' ); ?>
					</button>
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

		$duration = isset( $_POST['_lektivo_course_duration'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['_lektivo_course_duration'] ) )
			: '';

		$sessions = isset( $_POST['_lektivo_course_sessions_count'] )
			? absint( $_POST['_lektivo_course_sessions_count'] )
			: 0;

		$max_p = isset( $_POST['_lektivo_course_max_participants'] )
			? absint( $_POST['_lektivo_course_max_participants'] )
			: 0;

		$raw_tiers = isset( $_POST['_lektivo_course_pricing'] )
			&& is_array( $_POST['_lektivo_course_pricing'] )
			? (array) wp_unslash( $_POST['_lektivo_course_pricing'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			: array();
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$tiers = array();
		foreach ( $raw_tiers as $raw_tier ) {
			if ( ! is_array( $raw_tier ) ) {
				continue;
			}
			$label = isset( $raw_tier['label'] )
				? sanitize_text_field( wp_unslash( (string) $raw_tier['label'] ) )
				: '';
			$price = isset( $raw_tier['price'] )
				? sanitize_text_field( wp_unslash( (string) $raw_tier['price'] ) )
				: '';
			if ( '' !== $label || '' !== $price ) {
				$tiers[] = array(
					'label' => $label,
					'price' => $price,
				);
			}
		}

		$highlights = isset( $_POST['_lektivo_course_highlights'] )
			? sanitize_textarea_field( wp_unslash( (string) $_POST['_lektivo_course_highlights'] ) )
			: '';

		update_post_meta( $post_id, '_lektivo_course_booking_url', $booking_url );
		update_post_meta( $post_id, '_lektivo_course_duration', $duration );
		update_post_meta( $post_id, '_lektivo_course_sessions_count', $sessions );
		update_post_meta( $post_id, '_lektivo_course_max_participants', $max_p );
		update_post_meta( $post_id, '_lektivo_course_pricing', wp_json_encode( $tiers ) );
		update_post_meta( $post_id, '_lektivo_course_highlights', $highlights );
	}
}
