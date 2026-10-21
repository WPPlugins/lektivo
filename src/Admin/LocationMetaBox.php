<?php
/**
 * Location Details meta box.
 *
 * @package Lektivo\Admin
 */

declare( strict_types=1 );

namespace Lektivo\Admin;

use Lektivo\Helpers;

/**
 * Registers and renders the "Location Details" meta box on lektivo_location posts.
 *
 * @since 0.1.0
 */
class LocationMetaBox {

	private const NONCE_ACTION = 'lektivo_location_meta_box';
	private const NONCE_FIELD  = 'lektivo_location_meta_box_nonce';

	/**
	 * Registers WordPress hooks.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add' ) );
		add_action( 'save_post_lektivo_location', array( $this, 'save' ) );
	}

	/**
	 * Registers the meta box.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function add(): void {
		add_meta_box(
			'lektivo_location_details',
			__( 'Location Details', 'lektivo' ),
			array( $this, 'render' ),
			'lektivo_location',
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
		$address     = (string) get_post_meta( $post->ID, '_lektivo_location_address', true );
		$city        = (string) get_post_meta( $post->ID, '_lektivo_location_city', true );
		$coordinates = (string) get_post_meta( $post->ID, '_lektivo_location_coordinates', true );
		$raw_rooms   = (string) get_post_meta( $post->ID, '_lektivo_location_rooms', true );
		$rooms       = json_decode( '' !== $raw_rooms ? $raw_rooms : '[]', true );
		$rooms       = is_array( $rooms ) ? $rooms : array();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		if ( '' === Helpers::get_location_address_line( (int) $post->ID ) ) {
			echo '<div class="notice notice-warning inline"><p>';
			echo esc_html__(
				'No address or city is set. Course cards will show this location\'s title instead.',
				'lektivo'
			);
			echo '</p></div>';
		}
		?>
		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="lektivo_location_address">
						<?php esc_html_e( 'Address', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="text" id="lektivo_location_address"
						name="_lektivo_location_address"
						value="<?php echo esc_attr( $address ); ?>"
						class="regular-text">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_location_city">
						<?php esc_html_e( 'City', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="text" id="lektivo_location_city"
						name="_lektivo_location_city"
						value="<?php echo esc_attr( $city ); ?>"
						class="regular-text">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_location_coordinates">
						<?php esc_html_e( 'Map coordinates', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="text" id="lektivo_location_coordinates"
						name="_lektivo_location_coordinates"
						value="<?php echo esc_attr( $coordinates ); ?>"
						placeholder="59.3293, 18.0686"
						class="regular-text">
					<p class="description">
						<?php esc_html_e( 'Paste the coordinates from Google Maps. Right-click any spot on the map and click the coordinates to copy them.', 'lektivo' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<?php esc_html_e( 'Rooms', 'lektivo' ); ?>
				</th>
				<td>
					<div id="lektivo-rooms">
					<?php foreach ( $rooms as $room ) : ?>
						<div class="lektivo-row">
							<input type="text"
								name="_lektivo_location_rooms[]"
								value="<?php echo esc_attr( (string) $room ); ?>"
								aria-label="<?php esc_attr_e( 'Room', 'lektivo' ); ?>"
								class="regular-text">
							<button type="button" class="button lektivo-remove-row">
								<?php esc_html_e( 'Remove', 'lektivo' ); ?>
							</button>
						</div>
					<?php endforeach; ?>
					</div>
					<button type="button" class="button"
						onclick="lektivoAddRoomRow()">
						<?php esc_html_e( 'Add Room', 'lektivo' ); ?>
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
		$address = isset( $_POST['_lektivo_location_address'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['_lektivo_location_address'] ) )
			: '';

		$city = isset( $_POST['_lektivo_location_city'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['_lektivo_location_city'] ) )
			: '';

		$coordinates = isset( $_POST['_lektivo_location_coordinates'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['_lektivo_location_coordinates'] ) )
			: '';

		$raw_rooms = isset( $_POST['_lektivo_location_rooms'] )
			&& is_array( $_POST['_lektivo_location_rooms'] )
			? (array) wp_unslash( $_POST['_lektivo_location_rooms'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			: array();
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$rooms = array();
		foreach ( $raw_rooms as $raw_room ) {
			$room = sanitize_text_field( wp_unslash( (string) $raw_room ) );
			if ( '' !== $room ) {
				$rooms[] = $room;
			}
		}

		update_post_meta( $post_id, '_lektivo_location_address', $address );
		update_post_meta( $post_id, '_lektivo_location_city', $city );
		update_post_meta( $post_id, '_lektivo_location_coordinates', $coordinates );
		update_post_meta( $post_id, '_lektivo_location_rooms', wp_json_encode( $rooms ) );
	}
}
