<?php
/**
 * Shared course card and grid renderer.
 *
 * Produces the markup used by the lektivo/course-list block so that the same
 * cards can be rendered anywhere (blocks, theme patterns, future themes) with a
 * single source of truth for the HTML structure and CSS class names.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

namespace Lektivo;

use Lektivo\Taxonomies\Difficulty;

/**
 * Renders course cards and the surrounding grid.
 *
 * @since 0.2.0
 */
class CourseCard {

	/**
	 * Display options shared by the Course List block, shortcode, and archive.
	 *
	 * Callers that omit `bookingPolicy` still fall back to
	 * {@see CourseLifecycle::DEFAULT_BOOKING_POLICY} inside `render_card()`.
	 *
	 * @since 1.3.0
	 * @return array{
	 *     showDifficulty: bool,
	 *     showExcerpt: bool,
	 *     showPricing: bool,
	 *     bookingPolicy: string,
	 *     semesterId: int
	 * }
	 */
	public static function default_list_options(): array {
		return array(
			'showDifficulty' => true,
			'showExcerpt'    => true,
			'showPricing'    => true,
			'bookingPolicy'  => CourseLifecycle::DEFAULT_BOOKING_POLICY,
			'semesterId'     => 0,
			'headingLevel'   => 2,
		);
	}

	/**
	 * Renders a grid (<ul>) of course cards.
	 *
	 * The markup and class names match the lektivo/course-list block exactly
	 * so themes only need to style the shared classes once.
	 *
	 * @since 0.2.0
	 * @param array<int, int|\WP_Post>       $courses Course IDs or post objects, in display order.
	 * @param int                            $columns Number of columns (1-3).
	 * @param array<string, bool|string|int> $options Display flags: showDifficulty, showExcerpt, showPricing, bookingPolicy, semesterId, headingLevel.
	 * @return string Rendered HTML, or empty string when there are no courses.
	 */
	public static function render_grid( array $courses, int $columns = 1, array $options = array() ): string {
		if ( empty( $courses ) ) {
			return '';
		}

		$columns = max( 1, min( 3, $columns ) );

		$cards = '';
		foreach ( $courses as $course ) {
			$post_id = $course instanceof \WP_Post ? $course->ID : (int) $course;
			if ( $post_id <= 0 ) {
				continue;
			}
			$cards .= self::render_card( $post_id, $options );
		}

		if ( '' === $cards ) {
			return '';
		}

		return '<ul class="' . esc_attr( \lektivo_classes( 'lektivo-course-grid columns-' . (string) $columns ) ) . '">'
			. $cards
			. '</ul>';
	}

	/**
	 * Renders a single course card (<li>).
	 *
	 * @since 0.2.0
	 * @param int                            $post_id Course post ID.
	 * @param array<string, bool|string|int> $options Display flags: showDifficulty, showExcerpt, showPricing, semesterId, headingLevel (2–6, default 2).
	 * @return string Rendered HTML, or empty string when the post is not a published course.
	 */
	public static function render_card( int $post_id, array $options = array() ): string {
		$course_post = get_post( $post_id );
		if ( ! $course_post instanceof \WP_Post || 'lektivo_course' !== $course_post->post_type ) {
			return '';
		}

		$show_difficulty = (bool) ( $options['showDifficulty'] ?? true );
		$show_excerpt    = (bool) ( $options['showExcerpt'] ?? true );
		$show_pricing    = (bool) ( $options['showPricing'] ?? true );
		$booking_policy  = (string) ( $options['bookingPolicy'] ?? CourseLifecycle::DEFAULT_BOOKING_POLICY );
		$semester_id     = (int) ( $options['semesterId'] ?? 0 );
		$heading_level   = self::sanitize_heading_level( $options['headingLevel'] ?? 2 );

		$permalink = (string) get_permalink( $post_id );
		$terms     = self::get_course_terms( $post_id );

		// Course meta.
		$highlights  = Helpers::get_highlights( $post_id );
		$schedule_id = CourseLifecycle::get_booking_schedule_id( $post_id, $semester_id );
		$pricing     = Helpers::get_pricing_tiers( $post_id, $schedule_id );

		ob_start();

		// Card wrapper with inline CSS custom properties for the difficulty colour.
		echo '<li class="lektivo-course-card" style="'
			. '--lektivo-diff-color:' . esc_attr( $terms['difficulty_color'] ) . ';'
			. '--lektivo-diff-bg:' . esc_attr( $terms['difficulty_bg'] ) . ';">';

		echo '<div class="lektivo-course-card__body">';

		// Header row: difficulty badge (left) + category (right).
		echo '<div class="lektivo-course-card__header">';
		if ( $show_difficulty && '' !== $terms['difficulty_name'] ) {
			echo '<span class="lektivo-course-card__difficulty-badge">'
				. esc_html( $terms['difficulty_name'] )
				. '</span>';
		}
		if ( '' !== $terms['category_name'] ) {
			echo '<span class="lektivo-course-card__category">'
				. esc_html( $terms['category_name'] )
				. '</span>';
		}
		echo '</div>';

		// Title (h2 by default so archives go h1 → h2; nested lists can pass headingLevel 3).
		$title_tag = 'h' . $heading_level;
		echo '<' . esc_html( $title_tag ) . ' class="lektivo-course-card__title">';
		echo '<a href="' . esc_url( $permalink ) . '">'
			. esc_html( $course_post->post_title ) . '</a>';
		echo '</' . esc_html( $title_tag ) . '>';

		$info_items = self::build_info_items( $post_id, true, $show_pricing, $semester_id );

		if ( ! empty( $info_items ) ) {
			echo '<ul class="lektivo-course-card__info">';
			echo implode( '', $info_items ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</ul>';
		}

		// Description with "show more" toggle.
		if ( $show_excerpt ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core content filter.
			$content = apply_filters( 'the_content', $course_post->post_content );
			if ( ! empty( $content ) ) {
				self::enqueue_toggle_assets();

				$unique_id  = 'lektivo-desc-' . $post_id;
				$show_label = __( 'Show more', 'lektivo' );
				$hide_label = __( 'Show less', 'lektivo' );

				echo '<div class="lektivo-course-card__description" id="' . esc_attr( $unique_id ) . '">';
				echo '<div class="lektivo-course-card__excerpt">'
					. wp_kses_post( $content )
					. '</div>';
				echo '</div>';
				echo '<button type="button" class="lektivo-course-card__toggle" '
					. 'aria-expanded="false" aria-controls="' . esc_attr( $unique_id ) . '" '
					. 'data-lektivo-show-label="' . esc_attr( $show_label ) . '" '
					. 'data-lektivo-hide-label="' . esc_attr( $hide_label ) . '">'
					. esc_html( $show_label )
					. '</button>';
			}
		}

		// Highlights — always visible, coloured bullet list.
		if ( ! empty( $highlights ) ) {
			echo '<ul class="lektivo-course-card__highlights">';
			foreach ( $highlights as $highlight ) {
				echo '<li>' . esc_html( $highlight ) . '</li>';
			}
			echo '</ul>';
		}

		// Pricing tiers (full list if > 1).
		if ( $show_pricing && count( $pricing ) > 1 ) {
			echo '<ul class="lektivo-course-card__pricing">';
			foreach ( $pricing as $tier ) {
				echo '<li class="lektivo-course-card__pricing-tier">';
				echo '<span class="lektivo-pricing-label">'
					. esc_html( $tier['label'] ) . '</span>';
				echo '<span class="lektivo-pricing-price">'
					. esc_html( $tier['price'] ) . '</span>';
				echo '</li>';
			}
			echo '</ul>';
		}

		// Title link above is the sole permalink; omit a second “Read more” (#61).
		// Book / status sit in the footer (different destination or static text).
		$booking_enabled = CourseLifecycle::is_booking_link_enabled( $post_id, $booking_policy, $semester_id );
		$status_label    = $booking_enabled
			? ''
			: CourseLifecycle::get_booking_status_label( $post_id, $booking_policy, $semester_id );
		$booking_url     = '';
		if ( $booking_enabled ) {
			$schedule_id = CourseLifecycle::get_booking_schedule_id( $post_id, $semester_id );
			if ( $schedule_id > 0 ) {
				$booking_url = Helpers::get_booking_url( $schedule_id );
			} else {
				$booking_url = (string) get_post_meta( $post_id, '_lektivo_course_booking_url', true );
			}
		}

		if ( $booking_enabled || '' !== $status_label ) {
			echo '<div class="lektivo-course-card__footer">';
			if ( $booking_enabled ) {
				echo '<a class="lektivo-course-card__book-link" href="'
					. esc_url( $booking_url ) . '" target="_blank" rel="noopener">'
					. esc_html__( 'Book now', 'lektivo' )
					. Helpers::new_tab_link_suffix() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
					. '</a>';
			} else {
				// Static server-rendered status — no aria-live (#64).
				echo '<span class="lektivo-course-card__book-status">'
					. esc_html( $status_label )
					. '</span>';
			}
			echo '</div>';
		}

		echo '</div>'; // .lektivo-course-card__body
		echo '</li>';

		return Compat\LegacyCourseKit::dualize_css_classes( (string) ob_get_clean() );
	}

	/**
	 * Renders the course sidebar panel for single course templates.
	 *
	 * Uses the same info, pricing, and highlight markup as course cards so
	 * themes can style the sidebar with the shared lektivo-course-card classes.
	 *
	 * @since 0.2.0
	 * @param int $post_id Course post ID.
	 * @return string Rendered HTML, or empty string when the post is not a course.
	 */
	public static function render_sidebar( int $post_id ): string {
		$course_post = get_post( $post_id );
		if ( ! $course_post instanceof \WP_Post || 'lektivo_course' !== $course_post->post_type ) {
			return '';
		}

		$terms       = self::get_course_terms( $post_id );
		$highlights  = Helpers::get_highlights( $post_id );
		$schedule_id = CourseLifecycle::get_booking_schedule_id( $post_id, 0 );
		$pricing     = Helpers::get_pricing_tiers( $post_id, $schedule_id );
		$info_items  = array_merge(
			self::build_sidebar_term_items( $terms ),
			self::build_info_items( $post_id, false, false, 0, $schedule_id )
		);

		ob_start();

		echo '<div class="lektivo-course-sidebar" style="'
			. '--lektivo-diff-color:' . esc_attr( $terms['difficulty_color'] ) . ';'
			. '--lektivo-diff-bg:' . esc_attr( $terms['difficulty_bg'] ) . ';">';

		if ( ! empty( $info_items ) ) {
			echo '<ul class="lektivo-course-card__info">';
			echo implode( '', $info_items ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</ul>';
		}

		if ( ! empty( $pricing ) ) {
			echo '<ul class="lektivo-course-card__pricing lektivo-course-sidebar__pricing">';
			foreach ( $pricing as $tier ) {
				echo '<li class="lektivo-course-card__pricing-tier">';
				echo '<span class="lektivo-pricing-label">'
					. esc_html( $tier['label'] ) . '</span>';
				echo '<span class="lektivo-pricing-price">'
					. esc_html( $tier['price'] ) . '</span>';
				echo '</li>';
			}
			echo '</ul>';
		}

		if ( ! empty( $highlights ) ) {
			echo '<ul class="lektivo-course-card__highlights lektivo-course-sidebar__highlights">';
			foreach ( $highlights as $highlight ) {
				echo '<li>' . esc_html( $highlight ) . '</li>';
			}
			echo '</ul>';
		}

		$booking_policy  = CourseLifecycle::DEFAULT_BOOKING_POLICY;
		$booking_enabled = CourseLifecycle::is_booking_link_enabled( $post_id, $booking_policy );
		$status_label    = $booking_enabled
			? ''
			: CourseLifecycle::get_booking_status_label( $post_id, $booking_policy );
		$booking_url     = '';
		if ( $booking_enabled ) {
			$schedule_id = CourseLifecycle::get_booking_schedule_id( $post_id );
			if ( $schedule_id > 0 ) {
				$booking_url = Helpers::get_booking_url( $schedule_id );
			} else {
				$booking_url = (string) get_post_meta( $post_id, '_lektivo_course_booking_url', true );
			}
		}

		if ( $booking_enabled ) {
			echo '<div class="lektivo-course-sidebar__book">';
			echo '<a class="lektivo-course-sidebar__book-link wp-block-button__link wp-element-button" href="'
				. esc_url( $booking_url ) . '" target="_blank" rel="noopener">'
				. esc_html__( 'Book now', 'lektivo' )
				. Helpers::new_tab_link_suffix() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
				. '</a>';
			echo '</div>';
		} elseif ( '' !== $status_label ) {
			echo '<div class="lektivo-course-sidebar__book">';
			echo '<span class="lektivo-course-sidebar__book-status wp-block-button__link wp-element-button">'
				. esc_html( $status_label )
				. '</span>';
			echo '</div>';
		}

		echo '</div>';

		return Compat\LegacyCourseKit::dualize_css_classes( (string) ob_get_clean() );
	}

	/**
	 * Enqueues the Show more toggle script and hit-target styles once per request.
	 *
	 * Inline onclick is avoided so aria-expanded stays in sync with is-open
	 * (WCAG 4.1.2). Min 24×24 hit target overrides theme padding:0 (2.5.8) (#59).
	 *
	 * @since 1.3.3
	 * @return void
	 */
	private static function enqueue_toggle_assets(): void {
		static $enqueued = false;

		if ( $enqueued ) {
			return;
		}

		$enqueued    = true;
		$plugin_file = dirname( __DIR__, 1 ) . '/lektivo.php';
		$relative    = 'src/js/course-card-toggle.js';
		$path        = dirname( $plugin_file ) . '/' . $relative;
		$version     = is_readable( $path ) ? (string) filemtime( $path ) : '1.3.3';

		wp_enqueue_script(
			'lektivo-course-card-toggle',
			plugins_url( $relative, $plugin_file ),
			array(),
			$version,
			true
		);

		$style_handle = 'lektivo-course-card-toggle';
		wp_register_style( $style_handle, false, array(), $version );
		wp_enqueue_style( $style_handle );
		wp_add_inline_style(
			$style_handle,
			'.lektivo-course-card__toggle{'
			. 'box-sizing:border-box;'
			. 'display:inline-flex;'
			. 'align-items:center;'
			. 'justify-content:center;'
			. 'min-width:24px;'
			. 'min-height:24px;'
			. 'padding:0.25rem 0.5rem;'
			. 'margin:0;'
			. 'border:0;'
			. 'background:transparent;'
			. 'font:inherit;'
			. 'line-height:1.25;'
			. 'color:inherit;'
			. 'text-decoration:underline;'
			. 'cursor:pointer;'
			. '}'
			. '.lektivo-course-card__toggle:focus{'
			. 'outline:2px solid currentcolor;'
			. 'outline-offset:2px;'
			. '}'
			. '.lektivo-course-card__toggle:focus-visible{'
			. 'outline:2px solid currentcolor;'
			. 'outline-offset:2px;'
			. '}'
		);
	}

	/**
	 * Returns course taxonomy labels used by cards and the single-course sidebar.
	 *
	 * @since 0.2.0
	 * @param int $post_id Course post ID.
	 * @return array{difficulty_name: string, difficulty_color: string, difficulty_bg: string, category_name: string, style_name: string}
	 */
	private static function get_course_terms( int $post_id ): array {
		$diff_color = '#D4A843';
		$diff_name  = CourseDifficulty::get_display_name( $post_id );
		$from_term  = CourseDifficulty::get_from_term( $post_id );
		if ( null !== $from_term ) {
			$diff_color = Difficulty::get_color( (int) $from_term->term_id );
		}

		$cat_name  = '';
		$cat_terms = get_the_terms( $post_id, 'lektivo_course_category' );
		if ( is_array( $cat_terms ) && ! empty( $cat_terms ) ) {
			$cat_name = $cat_terms[0]->name;
		}

		$style_name  = '';
		$style_terms = get_the_terms( $post_id, 'lektivo_style' );
		if ( is_array( $style_terms ) && ! empty( $style_terms ) ) {
			$style_name = $style_terms[0]->name;
		}

		return array(
			'difficulty_name'  => $diff_name,
			'difficulty_color' => $diff_color,
			'difficulty_bg'    => Difficulty::lighten_color( $diff_color, 0.85 ),
			'category_name'    => $cat_name,
			'style_name'       => $style_name,
		);
	}

	/**
	 * Builds taxonomy info rows for the single-course sidebar only.
	 *
	 * @since 0.2.0
	 * @param array{difficulty_name: string, difficulty_color: string, difficulty_bg: string, category_name: string, style_name: string} $terms Course term labels.
	 * @return array<int, string>
	 */
	private static function build_sidebar_term_items( array $terms ): array {
		$items = array();

		if ( '' !== $terms['category_name'] ) {
			$items[] = '<li class="lektivo-course-card__info-item">'
				. '<span class="lektivo-course-card__info-icon">' . self::svg_icon_category() . '</span> '
				. esc_html( $terms['category_name'] )
				. '</li>';
		}

		if ( '' !== $terms['style_name'] ) {
			$items[] = '<li class="lektivo-course-card__info-item">'
				. '<span class="lektivo-course-card__info-icon">' . self::svg_icon_style() . '</span> '
				. esc_html( $terms['style_name'] )
				. '</li>';
		}

		if ( '' !== $terms['difficulty_name'] ) {
			$items[] = '<li class="lektivo-course-card__info-item">'
				. '<span class="lektivo-course-card__info-icon">' . self::svg_icon_difficulty() . '</span> '
				. esc_html( $terms['difficulty_name'] )
				. '</li>';
		}

		return $items;
	}

	/**
	 * Builds HTML list items for the course info block (day, time, location, price).
	 *
	 * @since 0.2.0
	 * @param int  $post_id                Course post ID.
	 * @param bool $include_price          Whether to append the first pricing tier.
	 * @param bool $show_pricing           Whether pricing is enabled for this render context.
	 * @param int  $semester_id            Preferred semester term ID for schedule day/time (0 = any).
	 * @param int  $schedule_id_override   Explicit schedule for sessions/pricing (0 = from semester data).
	 * @return array<int, string>
	 */
	private static function build_info_items( int $post_id, bool $include_price = true, bool $show_pricing = true, int $semester_id = 0, int $schedule_id_override = 0 ): array {
		$schedule_data  = self::get_schedule_data( $post_id, $semester_id );
		$schedule_id    = $schedule_id_override > 0 ? $schedule_id_override : (int) ( $schedule_data['schedule_id'] ?? 0 );
		$sessions_count = Helpers::get_sessions_count( $post_id, $schedule_id );
		$pricing        = Helpers::get_pricing_tiers( $post_id, $schedule_id );
		$info_items     = array();

		$day_label = $schedule_data['day'] ?? '';
		if ( '' !== $day_label && $sessions_count > 0 ) {
			$sessions_text = sprintf(
				/* translators: %d: number of sessions */
				_n( '%d session', '%d sessions', $sessions_count, 'lektivo' ),
				$sessions_count
			);
			$info_items[] = '<li class="lektivo-course-card__info-item">'
				. '<span class="lektivo-course-card__info-icon">' . self::svg_icon_calendar() . '</span> '
				. esc_html( $day_label . ' (' . $sessions_text . ')' )
				. '</li>';
		} elseif ( '' !== $day_label ) {
			$info_items[] = '<li class="lektivo-course-card__info-item">'
				. '<span class="lektivo-course-card__info-icon">' . self::svg_icon_calendar() . '</span> '
				. esc_html( $day_label )
				. '</li>';
		} elseif ( $sessions_count > 0 ) {
			$sessions_text = sprintf(
				/* translators: %d: number of sessions */
				_n( '%d session', '%d sessions', $sessions_count, 'lektivo' ),
				$sessions_count
			);
			$info_items[] = '<li class="lektivo-course-card__info-item">'
				. '<span class="lektivo-course-card__info-icon">' . self::svg_icon_calendar() . '</span> '
				. esc_html( $sessions_text )
				. '</li>';
		}

		$time_range = $schedule_data['time'] ?? '';
		if ( '' !== $time_range ) {
			$info_items[] = '<li class="lektivo-course-card__info-item">'
				. '<span class="lektivo-course-card__info-icon">' . self::svg_icon_clock() . '</span> '
				. esc_html( $time_range )
				. '</li>';
		}

		$location_str = $schedule_data['location'] ?? '';
		if ( '' !== $location_str ) {
			$info_items[] = '<li class="lektivo-course-card__info-item">'
				. '<span class="lektivo-course-card__info-icon">' . self::svg_icon_location() . '</span> '
				. esc_html( $location_str )
				. '</li>';
		}

		if ( $include_price && $show_pricing && ! empty( $pricing ) ) {
			$price_str   = $pricing[0]['price'] ?? '';
			$price_label = $pricing[0]['label'] ?? '';
			if ( '' !== $price_str ) {
				$price_display = '' !== $price_label
					? $price_label . ': ' . $price_str
					: $price_str;
				$info_items[]  = '<li class="lektivo-course-card__info-item lektivo-course-card__info-price">'
					. '<span class="lektivo-course-card__info-icon">' . self::svg_icon_price() . '</span> '
					. esc_html( $price_display )
					. '</li>';
			}
		}

		return $info_items;
	}

	/**
	 * Gets schedule data (day, time, location) for a course from linked lektivo_schedule posts.
	 *
	 * When `$semester_id` is set, prefers a schedule assigned to that semester so
	 * course cards match the term being displayed. Falls back to any published
	 * schedule when none match the preferred term.
	 *
	 * @since 0.2.0
	 * @param int $course_id   The course post ID.
	 * @param int $semester_id Preferred lektivo_semester term ID (0 = any).
	 * @return array{day: string, time: string, location: string, schedule_id: int}
	 */
	private static function get_schedule_data( int $course_id, int $semester_id = 0 ): array {
		static $cache = array();

		$cache_key = $course_id . ':' . $semester_id;

		if ( isset( $cache[ $cache_key ] ) ) {
			return $cache[ $cache_key ];
		}

		$result = array(
			'day'         => '',
			'time'        => '',
			'location'    => '',
			'schedule_id' => 0,
		);

		$schedule_id = CourseLifecycle::get_booking_schedule_id( $course_id, $semester_id );
		if ( $schedule_id <= 0 ) {
			$cache[ $cache_key ] = $result;
			return $result;
		}

		$result['schedule_id'] = $schedule_id;

		// Day of week → plural day name (e.g. "Thursdays" / "Torsdagar").
		$day_of_week   = (int) get_post_meta( $schedule_id, '_lektivo_schedule_day_of_week', true );
		$result['day'] = Helpers::get_day_name_plural( $day_of_week );

		// Time range.
		$start = (string) get_post_meta( $schedule_id, '_lektivo_schedule_start_time', true );
		$end   = (string) get_post_meta( $schedule_id, '_lektivo_schedule_end_time', true );
		if ( '' !== $start && '' !== $end ) {
			$result['time'] = $start . ' – ' . $end;
		} elseif ( '' !== $start ) {
			$result['time'] = $start;
		}

		// Location from linked lektivo_location post (type + status gated).
		$location_id = (int) get_post_meta( $schedule_id, '_lektivo_schedule_location_id', true );
		if ( $location_id > 0 ) {
			$location = LinkedPost::get( $location_id, 'lektivo_location' );
			if ( $location instanceof \WP_Post ) {
				$location_line = Helpers::get_location_address_line( $location_id );
				if ( '' === $location_line ) {
					$location_line = get_the_title( $location );
				}
				if ( '' !== $location_line ) {
					$result['location'] = $location_line;
				}
			}
		}

		$cache[ $cache_key ] = $result;
		return $result;
	}

	/**
	 * Inline SVG icon — calendar. Uses currentColor for stroke.
	 *
	 * @since 0.2.0
	 * @return string
	 */
	private static function svg_icon_calendar(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';
	}

	/**
	 * Inline SVG icon — clock. Uses currentColor for stroke.
	 *
	 * @since 0.2.0
	 * @return string
	 */
	private static function svg_icon_clock(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';
	}

	/**
	 * Inline SVG icon — map pin. Uses currentColor for stroke.
	 *
	 * @since 0.2.0
	 * @return string
	 */
	private static function svg_icon_location(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>';
	}

	/**
	 * Inline SVG icon — price tag. Uses currentColor for stroke.
	 *
	 * @since 0.2.0
	 * @return string
	 */
	private static function svg_icon_price(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>';
	}

	/**
	 * Inline SVG icon — dancer (category). Sidebar only. Uses currentColor for stroke.
	 *
	 * @since 0.2.0
	 * @return string
	 */
	private static function svg_icon_category(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="5" r="2"/><path d="M12 7v6"/><path d="M8 11 5 8"/><path d="m16 9 4-4"/><path d="M12 13l-2 9"/><path d="m12 13 5 7"/></svg>';
	}

	/**
	 * Inline SVG icon — style. Sidebar only. Uses currentColor for stroke.
	 *
	 * @since 0.2.0
	 * @return string
	 */
	private static function svg_icon_style(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>';
	}

	/**
	 * Inline SVG icon — difficulty. Sidebar only. Uses currentColor for stroke.
	 *
	 * @since 0.2.0
	 * @return string
	 */
	private static function svg_icon_difficulty(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 14V9"/><path d="M4.93 19A9 9 0 0 1 12 5"/><path d="M19.07 19A9 9 0 0 0 12 5"/></svg>';
	}

	/**
	 * Clamps a card title heading level to the allowed range (2–6).
	 *
	 * Defaults to 2 so archive outlines go from page h1 to card h2 (#64).
	 *
	 * @since 1.3.3
	 * @param mixed $level Requested heading level.
	 * @return int
	 */
	private static function sanitize_heading_level( mixed $level ): int {
		$normalized = (int) $level;
		if ( $normalized < 2 || $normalized > 6 ) {
			return 2;
		}

		return $normalized;
	}
}
