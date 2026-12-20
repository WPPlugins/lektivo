<?php
/**
 * Schedule Details meta box.
 *
 * @package Lektivo\Admin
 */

declare( strict_types=1 );

namespace Lektivo\Admin;

use Lektivo\Helpers;

/**
 * Registers and renders the "Schedule Details" meta box on lektivo_schedule posts.
 *
 * Links a schedule to Course, Instructor, and Location posts and stores the
 * recurring time slot details.
 *
 * @since 0.1.0
 */
class ScheduleMetaBox {

	private const NONCE_ACTION = 'lektivo_schedule_meta_box';
	private const NONCE_FIELD  = 'lektivo_schedule_meta_box_nonce';

	/**
	 * Days of the week keyed by integer (Monday = 0).
	 *
	 * @since 0.1.0
	 * @return array<int, string>
	 */
	private function days_of_week(): array {
		return Helpers::day_names();
	}

	/**
	 * Registers WordPress hooks.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add' ) );
		add_action( 'save_post_lektivo_schedule', array( $this, 'save' ) );
	}

	/**
	 * Registers the meta box.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function add(): void {
		add_meta_box(
			'lektivo_schedule_details',
			__( 'Schedule Details', 'lektivo' ),
			array( $this, 'render' ),
			'lektivo_schedule',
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
		$course_id     = (int) get_post_meta( $post->ID, '_lektivo_schedule_course_id', true );
		$instructor_id = (int) get_post_meta( $post->ID, '_lektivo_schedule_instructor_id', true );
		$location_id   = (int) get_post_meta( $post->ID, '_lektivo_schedule_location_id', true );
		$day_of_week   = (int) get_post_meta( $post->ID, '_lektivo_schedule_day_of_week', true );
		$start_time    = (string) get_post_meta( $post->ID, '_lektivo_schedule_start_time', true );
		$end_time      = (string) get_post_meta( $post->ID, '_lektivo_schedule_end_time', true );
		$room          = (string) get_post_meta( $post->ID, '_lektivo_schedule_room', true );
		$booking_url   = (string) get_post_meta( $post->ID, '_lektivo_schedule_booking_url', true );
		$duration      = (string) get_post_meta( $post->ID, '_lektivo_schedule_duration', true );
		$sessions      = (int) get_post_meta( $post->ID, '_lektivo_schedule_sessions_count', true );
		$raw_pricing   = (string) get_post_meta( $post->ID, '_lektivo_schedule_pricing', true );
		$tiers         = json_decode( '' !== $raw_pricing ? $raw_pricing : '[]', true );
		$tiers         = is_array( $tiers ) ? $tiers : array();

		$courses     = get_posts(
			array(
				'post_type'   => 'lektivo_course',
				'numberposts' => -1,
				'post_status' => 'publish',
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		); // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_numberposts
		$instructors = get_posts(
			array(
				'post_type'   => 'lektivo_instructor',
				'numberposts' => -1,
				'post_status' => 'publish',
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		); // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_numberposts
		$locations   = get_posts(
			array(
				'post_type'   => 'lektivo_location',
				'numberposts' => -1,
				'post_status' => 'publish',
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		); // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_numberposts

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
		?>
		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="lektivo_schedule_course">
						<?php esc_html_e( 'Course', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<select id="lektivo_schedule_course"
						name="_lektivo_schedule_course_id">
						<option value="0">
							<?php esc_html_e( '— Select —', 'lektivo' ); ?>
						</option>
						<?php foreach ( $courses as $c ) : ?>
						<option value="<?php echo esc_attr( (string) $c->ID ); ?>"
							<?php selected( $course_id, $c->ID ); ?>>
							<?php echo esc_html( $c->post_title ); ?>
						</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_schedule_instructor">
						<?php esc_html_e( 'Instructor', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<select id="lektivo_schedule_instructor"
						name="_lektivo_schedule_instructor_id">
						<option value="0">
							<?php esc_html_e( '— Select —', 'lektivo' ); ?>
						</option>
						<?php foreach ( $instructors as $instr ) : ?>
						<option value="<?php echo esc_attr( (string) $instr->ID ); ?>"
							<?php selected( $instructor_id, $instr->ID ); ?>>
							<?php echo esc_html( $instr->post_title ); ?>
						</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_schedule_location">
						<?php esc_html_e( 'Location', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<select id="lektivo_schedule_location"
						name="_lektivo_schedule_location_id">
						<option value="0">
							<?php esc_html_e( '— Select —', 'lektivo' ); ?>
						</option>
						<?php foreach ( $locations as $loc ) : ?>
						<option value="<?php echo esc_attr( (string) $loc->ID ); ?>"
							<?php selected( $location_id, $loc->ID ); ?>>
							<?php echo esc_html( $loc->post_title ); ?>
						</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_schedule_day">
						<?php esc_html_e( 'Day of Week', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<select id="lektivo_schedule_day"
						name="_lektivo_schedule_day_of_week">
						<?php foreach ( $this->days_of_week() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( (string) $value ); ?>"
							<?php selected( $day_of_week, $value ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_schedule_start_time">
						<?php esc_html_e( 'Start Time', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="time" id="lektivo_schedule_start_time"
						name="_lektivo_schedule_start_time"
						value="<?php echo esc_attr( $start_time ); ?>">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_schedule_end_time">
						<?php esc_html_e( 'End Time', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="time" id="lektivo_schedule_end_time"
						name="_lektivo_schedule_end_time"
						value="<?php echo esc_attr( $end_time ); ?>">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_schedule_room">
						<?php esc_html_e( 'Room', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="text" id="lektivo_schedule_room"
						name="_lektivo_schedule_room"
						value="<?php echo esc_attr( $room ); ?>"
						class="regular-text">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_schedule_booking_url">
						<?php esc_html_e( 'Booking URL', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="url" id="lektivo_schedule_booking_url"
						name="_lektivo_schedule_booking_url"
						value="<?php echo esc_attr( $booking_url ); ?>"
						class="regular-text">
					<p class="description">
						<?php
						esc_html_e(
							'Overrides the course booking URL for this schedule. Set a distinct URL per term when the same course runs in multiple semesters.',
							'lektivo'
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_schedule_duration">
						<?php esc_html_e( 'Duration', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="text" id="lektivo_schedule_duration"
						name="_lektivo_schedule_duration"
						value="<?php echo esc_attr( $duration ); ?>"
						class="regular-text"
						placeholder="55 min">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_schedule_sessions">
						<?php esc_html_e( 'Sessions Count', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="number" id="lektivo_schedule_sessions"
						name="_lektivo_schedule_sessions_count"
						value="<?php echo esc_attr( (string) $sessions ); ?>"
						min="0" class="small-text">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<?php esc_html_e( 'Pricing Tiers', 'lektivo' ); ?>
				</th>
				<td>
					<div id="lektivo-pricing-tiers"
						data-next-index="<?php echo (int) count( $tiers ); ?>"
						data-field-prefix="_lektivo_schedule_pricing">
					<?php foreach ( $tiers as $i => $tier ) : ?>
						<div class="lektivo-row">
							<input type="text"
								name="_lektivo_schedule_pricing[<?php echo (int) $i; ?>][label]"
								value="<?php echo esc_attr( (string) ( $tier['label'] ?? '' ) ); ?>"
								placeholder="<?php esc_attr_e( 'Label', 'lektivo' ); ?>"
								aria-label="<?php esc_attr_e( 'Label', 'lektivo' ); ?>"
								class="regular-text">
							<input type="text"
								name="_lektivo_schedule_pricing[<?php echo (int) $i; ?>][price]"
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
		$course_id = isset( $_POST['_lektivo_schedule_course_id'] )
			? absint( $_POST['_lektivo_schedule_course_id'] )
			: 0;

		$instructor_id = isset( $_POST['_lektivo_schedule_instructor_id'] )
			? absint( $_POST['_lektivo_schedule_instructor_id'] )
			: 0;

		$location_id = isset( $_POST['_lektivo_schedule_location_id'] )
			? absint( $_POST['_lektivo_schedule_location_id'] )
			: 0;

		$day_of_week = isset( $_POST['_lektivo_schedule_day_of_week'] )
			? absint( $_POST['_lektivo_schedule_day_of_week'] )
			: 0;

		$start_time = isset( $_POST['_lektivo_schedule_start_time'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['_lektivo_schedule_start_time'] ) )
			: '';

		$end_time = isset( $_POST['_lektivo_schedule_end_time'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['_lektivo_schedule_end_time'] ) )
			: '';

		$room = isset( $_POST['_lektivo_schedule_room'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['_lektivo_schedule_room'] ) )
			: '';

		$booking_url = isset( $_POST['_lektivo_schedule_booking_url'] )
			? esc_url_raw( wp_unslash( (string) $_POST['_lektivo_schedule_booking_url'] ) )
			: '';

		$duration = isset( $_POST['_lektivo_schedule_duration'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['_lektivo_schedule_duration'] ) )
			: '';

		$sessions = isset( $_POST['_lektivo_schedule_sessions_count'] )
			? absint( $_POST['_lektivo_schedule_sessions_count'] )
			: 0;

		$raw_tiers = isset( $_POST['_lektivo_schedule_pricing'] )
			&& is_array( $_POST['_lektivo_schedule_pricing'] )
			? (array) wp_unslash( $_POST['_lektivo_schedule_pricing'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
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

		// Clamp day_of_week to valid range 0–6.
		$day_of_week = min( 6, max( 0, $day_of_week ) );

		update_post_meta( $post_id, '_lektivo_schedule_course_id', $course_id );
		update_post_meta( $post_id, '_lektivo_schedule_instructor_id', $instructor_id );
		update_post_meta( $post_id, '_lektivo_schedule_location_id', $location_id );
		update_post_meta( $post_id, '_lektivo_schedule_day_of_week', $day_of_week );
		update_post_meta( $post_id, '_lektivo_schedule_start_time', $start_time );
		update_post_meta( $post_id, '_lektivo_schedule_end_time', $end_time );
		update_post_meta( $post_id, '_lektivo_schedule_room', $room );
		update_post_meta( $post_id, '_lektivo_schedule_booking_url', $booking_url );
		update_post_meta( $post_id, '_lektivo_schedule_duration', $duration );
		update_post_meta( $post_id, '_lektivo_schedule_sessions_count', $sessions );
		update_post_meta( $post_id, '_lektivo_schedule_pricing', wp_json_encode( $tiers ) );
	}
}
