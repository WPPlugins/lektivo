<?php
/**
 * Instructor Details meta box.
 *
 * @package Lektivo\Admin
 */

declare( strict_types=1 );

namespace Lektivo\Admin;

/**
 * Registers and renders the "Instructor Details" meta box on lektivo_instructor.
 *
 * @since 0.1.0
 */
class InstructorMetaBox {

	private const NONCE_ACTION = 'lektivo_instructor_meta_box';
	private const NONCE_FIELD  = 'lektivo_instructor_meta_box_nonce';

	/**
	 * Registers WordPress hooks.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add' ) );
		add_action( 'save_post_lektivo_instructor', array( $this, 'save' ) );
	}

	/**
	 * Registers the meta box.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function add(): void {
		add_meta_box(
			'lektivo_instructor_details',
			__( 'Instructor Details', 'lektivo' ),
			array( $this, 'render' ),
			'lektivo_instructor',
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
		$role        = (string) get_post_meta( $post->ID, '_lektivo_instructor_role', true );
		$email       = (string) get_post_meta( $post->ID, '_lektivo_instructor_email', true );
		$raw_specs   = (string) get_post_meta( $post->ID, '_lektivo_instructor_specialties', true );
		$specialties = json_decode( '' !== $raw_specs ? $raw_specs : '[]', true );
		$specialties = is_array( $specialties ) ? $specialties : array();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
		?>
		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="lektivo_instructor_role">
						<?php esc_html_e( 'Role', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="text" id="lektivo_instructor_role"
						name="_lektivo_instructor_role"
						value="<?php echo esc_attr( $role ); ?>"
						class="regular-text"
						placeholder="Lead Instructor">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="lektivo_instructor_email">
						<?php esc_html_e( 'Email', 'lektivo' ); ?>
					</label>
				</th>
				<td>
					<input type="email" id="lektivo_instructor_email"
						name="_lektivo_instructor_email"
						value="<?php echo esc_attr( $email ); ?>"
						class="regular-text">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<?php esc_html_e( 'Specialties', 'lektivo' ); ?>
				</th>
				<td>
					<div id="lektivo-specialties">
					<?php foreach ( $specialties as $specialty ) : ?>
						<div class="lektivo-row">
							<input type="text"
								name="_lektivo_instructor_specialties[]"
								value="<?php echo esc_attr( (string) $specialty ); ?>"
								aria-label="<?php esc_attr_e( 'Specialty', 'lektivo' ); ?>"
								class="regular-text">
							<button type="button" class="button lektivo-remove-row">
								<?php esc_html_e( 'Remove', 'lektivo' ); ?>
							</button>
						</div>
					<?php endforeach; ?>
					</div>
					<button type="button" class="button"
						onclick="lektivoAddSpecialtyRow()">
						<?php esc_html_e( 'Add Specialty', 'lektivo' ); ?>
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
		$role = isset( $_POST['_lektivo_instructor_role'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['_lektivo_instructor_role'] ) )
			: '';

		$email = isset( $_POST['_lektivo_instructor_email'] )
			? sanitize_email( wp_unslash( (string) $_POST['_lektivo_instructor_email'] ) )
			: '';

		$raw_specs = isset( $_POST['_lektivo_instructor_specialties'] )
			&& is_array( $_POST['_lektivo_instructor_specialties'] )
			? (array) wp_unslash( $_POST['_lektivo_instructor_specialties'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			: array();
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$specialties = array();
		foreach ( $raw_specs as $raw_spec ) {
			$spec = sanitize_text_field( wp_unslash( (string) $raw_spec ) );
			if ( '' !== $spec ) {
				$specialties[] = $spec;
			}
		}

		update_post_meta( $post_id, '_lektivo_instructor_role', $role );
		update_post_meta( $post_id, '_lektivo_instructor_email', $email );
		update_post_meta(
			$post_id,
			'_lektivo_instructor_specialties',
			wp_json_encode( $specialties )
		);
	}
}
