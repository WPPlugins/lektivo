<?php
/**
 * Difficulty Level taxonomy.
 *
 * @package Lektivo\Taxonomies
 */

declare( strict_types=1 );

namespace Lektivo\Taxonomies;

/**
 * Registers the lektivo_difficulty non-hierarchical taxonomy for courses,
 * along with term meta for color and sort order.
 *
 * @since 0.1.0
 */
class Difficulty {

	/**
	 * Registers WordPress hooks for the Difficulty Level taxonomy.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_taxonomy' ) );
		add_action( 'init', array( $this, 'register_term_meta' ) );

		// Admin UI for term meta fields.
		add_action( 'lektivo_difficulty_add_form_fields', array( $this, 'add_form_fields' ) );
		add_action( 'lektivo_difficulty_edit_form_fields', array( $this, 'edit_form_fields' ), 10, 2 );
		add_action( 'created_lektivo_difficulty', array( $this, 'save_term_meta' ) );
		add_action( 'edited_lektivo_difficulty', array( $this, 'save_term_meta' ) );

		// Show color swatch in admin list table.
		add_filter( 'manage_edit-lektivo_difficulty_columns', array( $this, 'add_columns' ) );
		add_filter( 'manage_lektivo_difficulty_custom_column', array( $this, 'render_column' ), 10, 3 );
	}

	/**
	 * Registers the lektivo_difficulty taxonomy.
	 *
	 * Non-hierarchical (tag-style), shown in REST for block editor support.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register_taxonomy(): void {
		$labels = array(
			'name'          => __( 'Difficulty Levels', 'lektivo' ),
			'singular_name' => __( 'Difficulty Level', 'lektivo' ),
			'search_items'  => __( 'Search Difficulty Levels', 'lektivo' ),
			'all_items'     => __( 'All Difficulty Levels', 'lektivo' ),
			'edit_item'     => __( 'Edit Difficulty Level', 'lektivo' ),
			'update_item'   => __( 'Update Difficulty Level', 'lektivo' ),
			'add_new_item'  => __( 'Add New Difficulty Level', 'lektivo' ),
			'new_item_name' => __( 'New Difficulty Level Name', 'lektivo' ),
			'not_found'     => __( 'No difficulty levels found.', 'lektivo' ),
			'menu_name'     => __( 'Difficulty', 'lektivo' ),
		);

		register_taxonomy(
			'lektivo_difficulty',
			'lektivo_course',
			array(
				'labels'            => $labels,
				'hierarchical'      => false,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'difficulty' ),
			)
		);
	}

	/**
	 * Registers term meta fields for lektivo_difficulty terms.
	 *
	 * - _lektivo_difficulty_color: hex colour used for card accents.
	 * - _lektivo_difficulty_sort_order: integer for semantic ordering (easy → hard).
	 *
	 * @since 0.2.0
	 * @return void
	 */
	public function register_term_meta(): void {
		register_term_meta(
			'lektivo_difficulty',
			'_lektivo_difficulty_color',
			array(
				'type'              => 'string',
				'description'       => __( 'Hex colour for this difficulty level.', 'lektivo' ),
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_hex_color',
				'auth_callback'     => function () {
					return current_user_can( 'manage_categories' );
				},
			)
		);

		register_term_meta(
			'lektivo_difficulty',
			'_lektivo_difficulty_sort_order',
			array(
				'type'              => 'integer',
				'description'       => __( 'Sort order (lower = easier).', 'lektivo' ),
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => function () {
					return current_user_can( 'manage_categories' );
				},
			)
		);
	}

	/**
	 * Outputs colour and sort-order fields on the "Add New" term form.
	 *
	 * @since 0.2.0
	 * @param string $taxonomy The taxonomy slug.
	 * @return void
	 */
	public function add_form_fields( string $taxonomy ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		?>
		<div class="form-field">
			<label for="lektivo-difficulty-color">
				<?php esc_html_e( 'Color', 'lektivo' ); ?>
			</label>
			<input type="color" id="lektivo-difficulty-color"
				name="_lektivo_difficulty_color" value="#D4A843">
			<p class="description">
				<?php esc_html_e( 'Accent colour shown on course cards for this difficulty level.', 'lektivo' ); ?>
			</p>
		</div>
		<div class="form-field">
			<label for="lektivo-difficulty-sort-order">
				<?php esc_html_e( 'Sort Order', 'lektivo' ); ?>
			</label>
			<input type="number" id="lektivo-difficulty-sort-order"
				name="_lektivo_difficulty_sort_order" value="0" min="0" step="1">
			<p class="description">
				<?php esc_html_e( 'Lower numbers sort first (e.g. 10 = beginner, 20 = intermediate).', 'lektivo' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Outputs colour and sort-order fields on the "Edit Term" form.
	 *
	 * @since 0.2.0
	 * @param \WP_Term $term     The term being edited.
	 * @param string   $taxonomy The taxonomy slug.
	 * @return void
	 */
	public function edit_form_fields( \WP_Term $term, string $taxonomy ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		$color      = (string) get_term_meta( $term->term_id, '_lektivo_difficulty_color', true );
		$sort_order = (int) get_term_meta( $term->term_id, '_lektivo_difficulty_sort_order', true );

		if ( '' === $color ) {
			$color = '#D4A843';
		}
		?>
		<tr class="form-field">
			<th scope="row">
				<label for="lektivo-difficulty-color">
					<?php esc_html_e( 'Color', 'lektivo' ); ?>
				</label>
			</th>
			<td>
				<input type="color" id="lektivo-difficulty-color"
					name="_lektivo_difficulty_color"
					value="<?php echo esc_attr( $color ); ?>">
				<p class="description">
					<?php esc_html_e( 'Accent colour shown on course cards for this difficulty level.', 'lektivo' ); ?>
				</p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row">
				<label for="lektivo-difficulty-sort-order">
					<?php esc_html_e( 'Sort Order', 'lektivo' ); ?>
				</label>
			</th>
			<td>
				<input type="number" id="lektivo-difficulty-sort-order"
					name="_lektivo_difficulty_sort_order"
					value="<?php echo esc_attr( (string) $sort_order ); ?>"
					min="0" step="1">
				<p class="description">
					<?php esc_html_e( 'Lower numbers sort first (e.g. 10 = beginner, 20 = intermediate).', 'lektivo' ); ?>
				</p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Saves colour and sort-order meta when a term is created or edited.
	 *
	 * @since 0.2.0
	 * @param int $term_id The term ID.
	 * @return void
	 */
	public function save_term_meta( int $term_id ): void {
		if ( isset( $_POST['_lektivo_difficulty_color'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			update_term_meta(
				$term_id,
				'_lektivo_difficulty_color',
				sanitize_hex_color( wp_unslash( (string) $_POST['_lektivo_difficulty_color'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			);
		}

		if ( isset( $_POST['_lektivo_difficulty_sort_order'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			update_term_meta(
				$term_id,
				'_lektivo_difficulty_sort_order',
				absint( $_POST['_lektivo_difficulty_sort_order'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			);
		}
	}

	/**
	 * Adds Color and Sort Order columns to the term list table.
	 *
	 * @since 0.2.0
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function add_columns( array $columns ): array {
		$columns['lektivo_color']      = __( 'Color', 'lektivo' );
		$columns['lektivo_sort_order'] = __( 'Sort Order', 'lektivo' );
		return $columns;
	}

	/**
	 * Renders custom column content for each term row.
	 *
	 * @since 0.2.0
	 * @param string $content     Existing column content.
	 * @param string $column_name The column slug.
	 * @param int    $term_id     The term ID.
	 * @return string
	 */
	public function render_column( string $content, string $column_name, int $term_id ): string {
		if ( 'lektivo_color' === $column_name ) {
			$color = (string) get_term_meta( $term_id, '_lektivo_difficulty_color', true );
			if ( '' !== $color ) {
				return '<span style="display:inline-block;width:24px;height:24px;border-radius:4px;background:'
					. esc_attr( $color ) . ';border:1px solid #ccc;"></span>';
			}
			return '—';
		}

		if ( 'lektivo_sort_order' === $column_name ) {
			return (string) (int) get_term_meta( $term_id, '_lektivo_difficulty_sort_order', true );
		}

		return $content;
	}

	/**
	 * Returns the difficulty colour for a given term, with fallback.
	 *
	 * @since 0.2.0
	 * @param int $term_id The difficulty term ID.
	 * @return string Hex colour string.
	 */
	public static function get_color( int $term_id ): string {
		$color = (string) get_term_meta( $term_id, '_lektivo_difficulty_color', true );
		return '' !== $color ? $color : '#D4A843';
	}

	/**
	 * Returns the configured sort order for a difficulty term.
	 *
	 * @since 1.4.0
	 * @param int $term_id Difficulty term ID.
	 * @return int
	 */
	public static function get_sort_order( int $term_id ): int {
		return (int) get_term_meta( $term_id, '_lektivo_difficulty_sort_order', true );
	}

	/**
	 * Returns a lighter variant of a hex colour for badge backgrounds.
	 *
	 * @since 0.2.0
	 * @param string $hex    Hex colour string (e.g. '#D4A843').
	 * @param float  $amount Lightness factor 0-1 (default 0.85 = very light).
	 * @return string Hex colour string.
	 */
	public static function lighten_color( string $hex, float $amount = 0.85 ): string {
		$hex = ltrim( $hex, '#' );
		if ( strlen( $hex ) === 3 ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );

		$r = (int) round( $r + ( 255 - $r ) * $amount );
		$g = (int) round( $g + ( 255 - $g ) * $amount );
		$b = (int) round( $b + ( 255 - $b ) * $amount );

		return sprintf( '#%02x%02x%02x', $r, $g, $b );
	}
}
