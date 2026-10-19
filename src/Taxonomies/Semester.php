<?php
/**
 * Semester taxonomy.
 *
 * @package Lektivo\Taxonomies
 */

declare( strict_types=1 );

namespace Lektivo\Taxonomies;

/**
 * Registers the lektivo_semester hierarchical taxonomy for schedules, along with
 * term meta for booking window and optional display dates.
 *
 * Semester is hierarchical (category-style) because the list of semesters is
 * curated by the site owner, not applied freely like tags. The
 * `_lektivo_semester_booking_opens` date drives which semester is active for
 * public display/booking. Optional start/end dates are for display only
 * (heroes, week ranges) when calendar bounds are known.
 *
 * @since 0.1.0
 */
class Semester {

	/**
	 * Registers WordPress hooks for the Semester taxonomy.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_taxonomy' ) );
		add_action( 'init', array( $this, 'register_term_meta' ) );

		add_action( 'lektivo_semester_add_form_fields', array( $this, 'add_form_fields' ) );
		add_action( 'lektivo_semester_edit_form_fields', array( $this, 'edit_form_fields' ), 10, 2 );
		add_action( 'created_lektivo_semester', array( $this, 'save_term_meta' ) );
		add_action( 'edited_lektivo_semester', array( $this, 'save_term_meta' ) );

		add_filter( 'manage_edit-lektivo_semester_columns', array( $this, 'add_columns' ) );
		add_filter( 'manage_lektivo_semester_custom_column', array( $this, 'render_column' ), 10, 3 );
	}

	/**
	 * Registers the lektivo_semester taxonomy on lektivo_schedule posts.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_taxonomy(): void {
		$labels = array(
			'name'              => __( 'Semesters', 'lektivo' ),
			'singular_name'     => __( 'Semester', 'lektivo' ),
			'search_items'      => __( 'Search Semesters', 'lektivo' ),
			'all_items'         => __( 'All Semesters', 'lektivo' ),
			'parent_item'       => __( 'Parent Semester', 'lektivo' ),
			'parent_item_colon' => __( 'Parent Semester:', 'lektivo' ),
			'edit_item'         => __( 'Edit Semester', 'lektivo' ),
			'update_item'       => __( 'Update Semester', 'lektivo' ),
			'add_new_item'      => __( 'Add New Semester', 'lektivo' ),
			'new_item_name'     => __( 'New Semester Name', 'lektivo' ),
			'menu_name'         => __( 'Semesters', 'lektivo' ),
		);

		register_taxonomy(
			'lektivo_semester',
			'lektivo_schedule',
			array(
				'labels'            => $labels,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'semester' ),
			)
		);
	}

	/**
	 * Registers term meta fields for lektivo_semester terms.
	 *
	 * - _lektivo_semester_booking_opens: date from which this semester may be the
	 *   public bookable/active semester (latest open wins).
	 * - _lektivo_semester_start_date / _lektivo_semester_end_date: optional display
	 *   range for heroes and week labels. Also used as a legacy fallback for
	 *   active-semester detection when no booking-opens dates are set.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_term_meta(): void {
		$date_fields = array(
			'_lektivo_semester_booking_opens' => __( 'Date this semester opens for public booking (YYYY-MM-DD).', 'lektivo' ),
			'_lektivo_semester_start_date'    => __( 'Optional semester start date for display (YYYY-MM-DD).', 'lektivo' ),
			'_lektivo_semester_end_date'      => __( 'Optional semester end date for display (YYYY-MM-DD).', 'lektivo' ),
		);

		foreach ( $date_fields as $key => $description ) {
			register_term_meta(
				'lektivo_semester',
				$key,
				array(
					'type'              => 'string',
					'description'       => $description,
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => array( self::class, 'sanitize_date' ),
					'auth_callback'     => static function () {
						return current_user_can( 'manage_categories' );
					},
				)
			);
		}
	}

	/**
	 * Sanitizes a YYYY-MM-DD date string, or returns an empty string.
	 *
	 * @since 0.4.0
	 * @param mixed $value Raw meta value.
	 * @return string
	 */
	public static function sanitize_date( mixed $value ): string {
		$value = sanitize_text_field( (string) $value );
		if ( '' === $value ) {
			return '';
		}

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			return '';
		}

		$parts = array_map( 'intval', explode( '-', $value ) );
		if ( 3 !== count( $parts ) || ! checkdate( $parts[1], $parts[2], $parts[0] ) ) {
			return '';
		}

		return $value;
	}

	/**
	 * Outputs booking and optional date fields on the "Add New" term form.
	 *
	 * @since 0.4.0
	 * @param string $taxonomy The taxonomy slug.
	 * @return void
	 */
	public function add_form_fields( string $taxonomy ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		?>
		<div class="form-field">
			<label for="lektivo-semester-booking-opens">
				<?php esc_html_e( 'Open for booking', 'lektivo' ); ?>
			</label>
			<input type="date" id="lektivo-semester-booking-opens"
				name="_lektivo_semester_booking_opens" value="">
			<p class="description">
				<?php
				esc_html_e(
					'From this date (inclusive), this semester may be selected as the public bookable semester. When several semesters are open, the latest open-for-booking date wins.',
					'lektivo'
				);
				?>
			</p>
		</div>
		<div class="form-field">
			<label for="lektivo-semester-start-date">
				<?php esc_html_e( 'Display start date (optional)', 'lektivo' ); ?>
			</label>
			<input type="date" id="lektivo-semester-start-date"
				name="_lektivo_semester_start_date" value="">
			<p class="description">
				<?php
				esc_html_e(
					'Optional calendar start for archive heroes and week labels. Not required when "Open for booking" is set. Schedule posts only store weekday/time, so a display range cannot be derived automatically yet.',
					'lektivo'
				);
				?>
			</p>
		</div>
		<div class="form-field">
			<label for="lektivo-semester-end-date">
				<?php esc_html_e( 'Display end date (optional)', 'lektivo' ); ?>
			</label>
			<input type="date" id="lektivo-semester-end-date"
				name="_lektivo_semester_end_date" value="">
			<p class="description">
				<?php
				esc_html_e(
					'Optional calendar end for archive heroes and week labels. Leave blank to omit the date/week subtitle.',
					'lektivo'
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Outputs booking and optional date fields on the "Edit Term" form.
	 *
	 * @since 0.4.0
	 * @param \WP_Term $term     The term being edited.
	 * @param string   $taxonomy The taxonomy slug.
	 * @return void
	 */
	public function edit_form_fields( \WP_Term $term, string $taxonomy ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		$booking_opens = (string) get_term_meta( $term->term_id, '_lektivo_semester_booking_opens', true );
		$start_date    = (string) get_term_meta( $term->term_id, '_lektivo_semester_start_date', true );
		$end_date      = (string) get_term_meta( $term->term_id, '_lektivo_semester_end_date', true );
		?>
		<tr class="form-field">
			<th scope="row">
				<label for="lektivo-semester-booking-opens">
					<?php esc_html_e( 'Open for booking', 'lektivo' ); ?>
				</label>
			</th>
			<td>
				<input type="date" id="lektivo-semester-booking-opens"
					name="_lektivo_semester_booking_opens"
					value="<?php echo esc_attr( $booking_opens ); ?>">
				<p class="description">
					<?php
					esc_html_e(
						'From this date (inclusive), this semester may be selected as the public bookable semester. When several semesters are open, the latest open-for-booking date wins.',
						'lektivo'
					);
					?>
				</p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row">
				<label for="lektivo-semester-start-date">
					<?php esc_html_e( 'Display start date (optional)', 'lektivo' ); ?>
				</label>
			</th>
			<td>
				<input type="date" id="lektivo-semester-start-date"
					name="_lektivo_semester_start_date"
					value="<?php echo esc_attr( $start_date ); ?>">
				<p class="description">
					<?php
					esc_html_e(
						'Optional calendar start for archive heroes and week labels. Not required when "Open for booking" is set. Schedule posts only store weekday/time, so a display range cannot be derived automatically yet.',
						'lektivo'
					);
					?>
				</p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row">
				<label for="lektivo-semester-end-date">
					<?php esc_html_e( 'Display end date (optional)', 'lektivo' ); ?>
				</label>
			</th>
			<td>
				<input type="date" id="lektivo-semester-end-date"
					name="_lektivo_semester_end_date"
					value="<?php echo esc_attr( $end_date ); ?>">
				<p class="description">
					<?php
					esc_html_e(
						'Optional calendar end for archive heroes and week labels. Leave blank to omit the date/week subtitle.',
						'lektivo'
					);
					?>
				</p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Saves booking and display date meta when a term is created or edited.
	 *
	 * @since 0.4.0
	 * @param int $term_id The term ID.
	 * @return void
	 */
	public function save_term_meta( int $term_id ): void {
		$fields = array(
			'_lektivo_semester_booking_opens',
			'_lektivo_semester_start_date',
			'_lektivo_semester_end_date',
		);

		foreach ( $fields as $key ) {
			if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				continue;
			}

			$value = self::sanitize_date(
				wp_unslash( (string) $_POST[ $key ] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			);

			if ( '' === $value ) {
				delete_term_meta( $term_id, $key );
				continue;
			}

			update_term_meta( $term_id, $key, $value );
		}
	}

	/**
	 * Adds Open for booking column to the term list table.
	 *
	 * @since 0.4.0
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function add_columns( array $columns ): array {
		$columns['lektivo_booking_opens'] = __( 'Open for booking', 'lektivo' );
		return $columns;
	}

	/**
	 * Renders custom column content for each term row.
	 *
	 * @since 0.4.0
	 * @param string $content     Existing column content.
	 * @param string $column_name The column slug.
	 * @param int    $term_id     The term ID.
	 * @return string
	 */
	public function render_column( string $content, string $column_name, int $term_id ): string {
		if ( 'lektivo_booking_opens' !== $column_name ) {
			return $content;
		}

		$opens = (string) get_term_meta( $term_id, '_lektivo_semester_booking_opens', true );
		return '' !== $opens ? esc_html( $opens ) : esc_html__( '—', 'lektivo' );
	}
}
