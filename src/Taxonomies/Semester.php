<?php
/**
 * Semester taxonomy.
 *
 * @package Lektivo\Taxonomies
 */

declare( strict_types=1 );

namespace Lektivo\Taxonomies;

use Lektivo\CourseLifecycle;
use Lektivo\Helpers;

/**
 * Registers the lektivo_semester hierarchical taxonomy for schedules, along with
 * term meta for booking window and optional calendar bounds.
 *
 * Semester is hierarchical (category-style) because the list of semesters is
 * curated by the site owner, not applied freely like tags. The
 * `_lektivo_semester_booking_opens` date drives which semester is active for
 * public display/booking. Optional start/end dates set the term calendar range
 * for Course List lifecycle grouping and for heroes and week labels.
 *
 * @since 0.1.0
 */
class Semester {

	/**
	 * Transient key prefix for term date validation notices (per user).
	 *
	 * @var string
	 */
	private const TERM_DATES_NOTICE_TRANSIENT = 'lektivo_semester_term_dates_notice';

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
		add_action( 'admin_notices', array( $this, 'render_term_date_lifecycle_notice' ) );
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
	 * - _lektivo_semester_booking_opens: date or date-time from which this semester may be
	 *   the public bookable/active semester (latest open wins).
	 * - _lektivo_semester_start_date / _lektivo_semester_end_date: optional calendar
	 *   bounds for Course List lifecycle grouping, heroes, and week labels. Also
	 *   used as a legacy fallback for active-semester detection when no
	 *   booking-opens dates are set.
	 * - _lektivo_semester_holidays: optional plain-text holidays and breaks copy.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_term_meta(): void {
		register_term_meta(
			'lektivo_semester',
			'_lektivo_semester_booking_opens',
			array(
				'type'              => 'string',
				'description'       => __(
					'Date or date and time (site timezone) when this semester opens for public booking (YYYY-MM-DD or YYYY-MM-DD HH:MM).',
					'lektivo'
				),
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => array( self::class, 'sanitize_booking_opens' ),
				'auth_callback'     => static function () {
					return current_user_can( 'manage_categories' );
				},
			)
		);

		$date_fields = array(
			'_lektivo_semester_start_date' => __( 'Optional term start date for lifecycle grouping and display (YYYY-MM-DD).', 'lektivo' ),
			'_lektivo_semester_end_date'   => __( 'Optional term end date for lifecycle grouping and display (YYYY-MM-DD).', 'lektivo' ),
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

		register_term_meta(
			'lektivo_semester',
			'_lektivo_semester_holidays',
			array(
				'type'              => 'string',
				'description'       => __(
					'Optional plain-text holidays and breaks for this term (line breaks allowed).',
					'lektivo'
				),
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => array( self::class, 'sanitize_holidays' ),
				'auth_callback'     => static function () {
					return current_user_can( 'manage_categories' );
				},
			)
		);
	}

	/**
	 * Sanitizes optional holidays copy (plain text, line breaks preserved).
	 *
	 * @since 1.4.0
	 * @param mixed $value Raw meta value.
	 * @return string
	 */
	public static function sanitize_holidays( mixed $value ): string {
		return sanitize_textarea_field( (string) $value );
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
	 * Sanitizes open-for-booking meta (date or date-time in the site timezone).
	 *
	 * A valid date with an invalid time keeps the date and drops the time.
	 *
	 * @since 1.4.0
	 * @param mixed $value Raw meta value.
	 * @return string
	 */
	public static function sanitize_booking_opens( mixed $value ): string {
		$value = sanitize_text_field( (string) $value );
		if ( '' === $value ) {
			return '';
		}

		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			return self::sanitize_date( $value );
		}

		if ( preg_match( '/^(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2})$/', $value, $matches ) ) {
			$date = self::sanitize_date( $matches[1] );
			if ( '' === $date ) {
				return '';
			}

			$time = $matches[2];
			if ( ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time ) ) {
				return $date;
			}

			return $date . ' ' . $time;
		}

		return '';
	}

	/**
	 * Builds stored open-for-booking meta from admin date and optional time fields.
	 *
	 * @since 1.4.0
	 * @param string $date YYYY-MM-DD from the date input.
	 * @param string $time HH:MM from the optional time input.
	 * @return string
	 */
	public static function compose_booking_opens_from_form( string $date, string $time ): string {
		$date = self::sanitize_date( $date );
		if ( '' === $date ) {
			return '';
		}

		$time = sanitize_text_field( $time );
		if ( '' === $time ) {
			return $date;
		}

		if ( ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time ) ) {
			return $date;
		}

		return self::sanitize_booking_opens( $date . ' ' . $time );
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
			<label class="screen-reader-text" for="lektivo-semester-booking-opens-time">
				<?php esc_html_e( 'Open for booking time (optional)', 'lektivo' ); ?>
			</label>
			<input type="time" id="lektivo-semester-booking-opens-time"
				name="_lektivo_semester_booking_opens_time" value="" step="60">
			<p class="description">
				<?php
				esc_html_e(
					'From this date (inclusive), this semester may be selected as the public bookable semester. When several semesters are open, the latest open-for-booking date wins.',
					'lektivo'
				);
				?>
			</p>
			<p class="description">
				<?php
				esc_html_e(
					'Optional time of day uses your site timezone. Leave the time empty to open booking at the start of the chosen day.',
					'lektivo'
				);
				?>
			</p>
		</div>
		<div class="form-field">
			<label for="lektivo-semester-start-date">
				<?php esc_html_e( 'Term start date (optional)', 'lektivo' ); ?>
			</label>
			<input type="date" id="lektivo-semester-start-date"
				name="_lektivo_semester_start_date" value="">
			<p class="description">
				<?php
				esc_html_e(
					'Calendar start of this term. Together with the end date, this drives Course List upcoming, running, and past grouping, and it feeds archive heroes and week labels. When Open for booking is empty, booking opens on this date instead. Schedule rows only store weekday and time, so Lektivo cannot infer this range from schedules alone.',
					'lektivo'
				);
				?>
			</p>
		</div>
		<div class="form-field">
			<label for="lektivo-semester-end-date">
				<?php esc_html_e( 'Term end date (optional)', 'lektivo' ); ?>
			</label>
			<input type="date" id="lektivo-semester-end-date"
				name="_lektivo_semester_end_date" value="">
			<p class="description">
				<?php
				esc_html_e(
					'Calendar end of this term. After this date, linked courses appear in the past lifecycle section when grouping is enabled. Also used for archive heroes and week labels.',
					'lektivo'
				);
				?>
			</p>
		</div>
		<div class="form-field">
			<label for="lektivo-semester-holidays">
				<?php esc_html_e( 'Holidays / breaks', 'lektivo' ); ?>
			</label>
			<textarea id="lektivo-semester-holidays" name="_lektivo_semester_holidays" rows="4" cols="40" class="large-text"></textarea>
			<p class="description">
				<?php
				esc_html_e(
					'Optional notice shown at the top of the Courses page for this term. Example: Autumn break week 44, no classes.',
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
		$opens_parts   = Helpers::split_booking_opens_stored( $booking_opens );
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
					value="<?php echo esc_attr( $opens_parts['date'] ); ?>">
				<label class="screen-reader-text" for="lektivo-semester-booking-opens-time">
					<?php esc_html_e( 'Open for booking time (optional)', 'lektivo' ); ?>
				</label>
				<input type="time" id="lektivo-semester-booking-opens-time"
					name="_lektivo_semester_booking_opens_time"
					value="<?php echo esc_attr( $opens_parts['time'] ); ?>" step="60">
				<p class="description">
					<?php
					esc_html_e(
						'From this date (inclusive), this semester may be selected as the public bookable semester. When several semesters are open, the latest open-for-booking date wins.',
						'lektivo'
					);
					?>
				</p>
				<p class="description">
					<?php
					esc_html_e(
						'Optional time of day uses your site timezone. Leave the time empty to open booking at the start of the chosen day.',
						'lektivo'
					);
					?>
				</p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row">
				<label for="lektivo-semester-start-date">
					<?php esc_html_e( 'Term start date (optional)', 'lektivo' ); ?>
				</label>
			</th>
			<td>
				<input type="date" id="lektivo-semester-start-date"
					name="_lektivo_semester_start_date"
					value="<?php echo esc_attr( $start_date ); ?>">
				<p class="description">
					<?php
					esc_html_e(
						'Calendar start of this term. Together with the end date, this drives Course List upcoming, running, and past grouping, and it feeds archive heroes and week labels. When Open for booking is empty, booking opens on this date instead. Schedule rows only store weekday and time, so Lektivo cannot infer this range from schedules alone.',
						'lektivo'
					);
					?>
				</p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row">
				<label for="lektivo-semester-end-date">
					<?php esc_html_e( 'Term end date (optional)', 'lektivo' ); ?>
				</label>
			</th>
			<td>
				<input type="date" id="lektivo-semester-end-date"
					name="_lektivo_semester_end_date"
					value="<?php echo esc_attr( $end_date ); ?>">
				<p class="description">
					<?php
					esc_html_e(
						'Calendar end of this term. After this date, linked courses appear in the past lifecycle section when grouping is enabled. Also used for archive heroes and week labels.',
						'lektivo'
					);
					?>
				</p>
			</td>
		</tr>
		<?php
		$holidays = (string) get_term_meta( $term->term_id, '_lektivo_semester_holidays', true );
		?>
		<tr class="form-field">
			<th scope="row">
				<label for="lektivo-semester-holidays">
					<?php esc_html_e( 'Holidays / breaks', 'lektivo' ); ?>
				</label>
			</th>
			<td>
				<textarea id="lektivo-semester-holidays" name="_lektivo_semester_holidays" rows="4" class="large-text"><?php echo esc_textarea( $holidays ); ?></textarea>
				<p class="description">
					<?php
					esc_html_e(
						'Optional notice shown at the top of the Courses page for this term. Example: Autumn break week 44, no classes.',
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
		if ( isset( $_POST['_lektivo_semester_booking_opens'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$date = wp_unslash( (string) $_POST['_lektivo_semester_booking_opens'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$time = isset( $_POST['_lektivo_semester_booking_opens_time'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
				? wp_unslash( (string) $_POST['_lektivo_semester_booking_opens_time'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				: '';

			$value = self::compose_booking_opens_from_form( $date, $time );
			if ( '' === $value ) {
				delete_term_meta( $term_id, '_lektivo_semester_booking_opens' );
			} else {
				update_term_meta( $term_id, '_lektivo_semester_booking_opens', $value );
			}
		}

		$date_fields = array(
			'_lektivo_semester_start_date',
			'_lektivo_semester_end_date',
		);

		foreach ( $date_fields as $key ) {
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

		if ( isset( $_POST['_lektivo_semester_holidays'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$value = self::sanitize_holidays(
				wp_unslash( (string) $_POST['_lektivo_semester_holidays'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			);

			if ( '' === trim( $value ) ) {
				delete_term_meta( $term_id, '_lektivo_semester_holidays' );
			} else {
				update_term_meta( $term_id, '_lektivo_semester_holidays', $value );
			}
		}

		$this->maybe_store_term_dates_notice( $term_id );
	}

	/**
	 * Queues an admin notice when saved term dates are incomplete or reversed.
	 *
	 * @since 1.4.0
	 * @param int $term_id Term ID.
	 * @return void
	 */
	private function maybe_store_term_dates_notice( int $term_id ): void {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return;
		}

		$start = (string) get_term_meta( $term_id, '_lektivo_semester_start_date', true );
		$end   = (string) get_term_meta( $term_id, '_lektivo_semester_end_date', true );

		$code = null;
		if ( ( '' !== $start ) xor ( '' !== $end ) ) {
			$code = 'incomplete_range';
		} elseif ( '' !== $start && '' !== $end && $end < $start ) {
			$code = 'end_before_start';
		}

		$key = self::TERM_DATES_NOTICE_TRANSIENT . '_' . $user_id;
		if ( null === $code ) {
			delete_transient( $key );
			return;
		}

		set_transient(
			$key,
			array(
				'term_id' => $term_id,
				'code'    => $code,
			),
			MINUTE_IN_SECONDS
		);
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
		$columns['lektivo_term_start']    = __( 'Start date', 'lektivo' );
		$columns['lektivo_term_end']      = __( 'End date', 'lektivo' );
		$columns['lektivo_term_status']   = __( 'Status', 'lektivo' );
		return $columns;
	}

	/**
	 * Shows term-date validation warnings or a short lifecycle reminder on Semesters screens.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public function render_term_date_lifecycle_notice(): void {
		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen instanceof \WP_Screen || 'lektivo_semester' !== $screen->taxonomy ) {
			return;
		}

		$user_id = get_current_user_id();
		if ( $user_id > 0 ) {
			$key    = self::TERM_DATES_NOTICE_TRANSIENT . '_' . $user_id;
			$stored = get_transient( $key );
			if ( is_array( $stored ) && isset( $stored['term_id'], $stored['code'] ) ) {
				$notice_term_id = (int) $stored['term_id'];
				$code           = (string) $stored['code'];
				$on_term_screen = 'term' === $screen->base
					&& isset( $_GET['tag_ID'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					&& $notice_term_id === (int) $_GET['tag_ID']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

				if ( $on_term_screen ) {
					delete_transient( $key );
					$this->render_term_dates_validation_notice( $code );
					return;
				}
			}
		}

		if ( 'edit-tags' !== $screen->base ) {
			return;
		}

		echo '<div class="notice notice-info"><p>';
		esc_html_e(
			'Term start and end dates control Course List upcoming, running, and past grouping as well as archive date labels. Open for booking controls when a term becomes the public default.',
			'lektivo'
		);
		echo '</p></div>';
	}

	/**
	 * Prints a warning after saving incomplete or reversed term dates.
	 *
	 * @since 1.4.0
	 * @param string $code Notice code from save validation.
	 * @return void
	 */
	private function render_term_dates_validation_notice( string $code ): void {
		echo '<div class="notice notice-warning is-dismissible"><p>';
		if ( 'end_before_start' === $code ) {
			esc_html_e(
				'The term end date is before the start date. Your dates were saved, but Course List lifecycle grouping may not match what you expect until the range is corrected.',
				'lektivo'
			);
		} else {
			esc_html_e(
				'Only one of the term start or end dates is set. Your date was saved, but lifecycle grouping works best with both bounds; courses may stay in upcoming or unknown sections until the range is complete.',
				'lektivo'
			);
		}
		echo '</p></div>';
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
		if ( 'lektivo_booking_opens' === $column_name ) {
			$opens = (string) get_term_meta( $term_id, '_lektivo_semester_booking_opens', true );
			if ( '' === $opens ) {
				return esc_html__( '—', 'lektivo' );
			}

			$parts = Helpers::split_booking_opens_stored( $opens );
			if ( '' === $parts['date'] ) {
				return esc_html__( '—', 'lektivo' );
			}

			if ( '' !== $parts['time'] ) {
				return esc_html( $parts['date'] . ' ' . $parts['time'] );
			}

			return esc_html( $parts['date'] );
		}

		if ( 'lektivo_term_start' === $column_name ) {
			$start = (string) get_term_meta( $term_id, '_lektivo_semester_start_date', true );
			return '' !== $start ? esc_html( $start ) : esc_html__( '—', 'lektivo' );
		}

		if ( 'lektivo_term_end' === $column_name ) {
			$end = (string) get_term_meta( $term_id, '_lektivo_semester_end_date', true );
			return '' !== $end ? esc_html( $end ) : esc_html__( '—', 'lektivo' );
		}

		if ( 'lektivo_term_status' === $column_name ) {
			return esc_html( CourseLifecycle::get_semester_admin_status_label( $term_id ) );
		}

		return $content;
	}
}
