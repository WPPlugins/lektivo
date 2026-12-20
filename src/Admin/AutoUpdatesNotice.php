<?php
/**
 * Opt-in admin notice to enable automatic updates for Lektivo and Lektivo Dance.
 *
 * @package Lektivo\Admin
 */

declare( strict_types=1 );

namespace Lektivo\Admin;

/**
 * Asks administrators once to turn on WordPress auto-updates for Lektivo (and the
 * companion theme when installed). Never hooks auto-update filters.
 *
 * @since 1.5.0
 */
class AutoUpdatesNotice {

	/**
	 * User meta key when the administrator dismisses the notice.
	 *
	 * @since 1.5.0
	 */
	public const USER_META_DISMISSED = 'lektivo_auto_updates_notice_dismissed';

	/**
	 * Admin-post.php action to enable auto-updates.
	 *
	 * @since 1.5.0
	 */
	public const ACTION_ENABLE = 'lektivo_enable_auto_updates';

	/**
	 * Admin-post.php action for "No thanks".
	 *
	 * @since 1.5.0
	 */
	public const ACTION_DISMISS = 'lektivo_dismiss_auto_updates_notice';

	/**
	 * Nonce action for enabling auto-updates.
	 *
	 * @since 1.5.0
	 */
	public const NONCE_ENABLE = 'lektivo_enable_auto_updates';

	/**
	 * Nonce action for dismissing the notice.
	 *
	 * @since 1.5.0
	 */
	public const NONCE_DISMISS = 'lektivo_dismiss_auto_updates_notice';

	/**
	 * AJAX action for persisting dismissal when the core dismiss control is used.
	 *
	 * @since 1.5.0
	 */
	public const AJAX_DISMISS = 'lektivo_dismiss_auto_updates_notice';

	/**
	 * Lektivo Dance theme stylesheet (directory name).
	 *
	 * @since 1.5.0
	 */
	public const DANCE_THEME_SLUG = 'lektivo-dance';

	/**
	 * Registers admin hooks.
	 *
	 * @since 1.5.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
		add_action( 'network_admin_notices', array( $this, 'render_notice' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_dismiss_script' ) );
		add_action( 'admin_post_' . self::ACTION_ENABLE, array( $this, 'handle_enable' ) );
		add_action( 'admin_post_' . self::ACTION_DISMISS, array( $this, 'handle_dismiss' ) );
		add_action( 'wp_ajax_' . self::AJAX_DISMISS, array( $this, 'handle_ajax_dismiss' ) );
	}

	/**
	 * Renders the opt-in notice when {@see self::should_show_notice()} is true.
	 *
	 * @since 1.5.0
	 * @return void
	 */
	public function render_notice(): void {
		if ( ! $this->should_show_notice() ) {
			return;
		}

		$enable_url  = wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::ACTION_ENABLE ),
			self::NONCE_ENABLE
		);
		$dismiss_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::ACTION_DISMISS ),
			self::NONCE_DISMISS
		);

		$message = $this->build_notice_message();

		echo '<div class="notice notice-info is-dismissible lektivo-auto-updates-notice">';
		echo '<p>' . wp_kses_post( $message ) . '</p>';
		printf(
			'<p><a href="%1$s" class="button button-primary">%2$s</a> <a href="%3$s">%4$s</a></p>',
			esc_url( $enable_url ),
			esc_html__( 'Turn on automatic updates', 'lektivo' ),
			esc_url( $dismiss_url ),
			esc_html__( 'No thanks', 'lektivo' )
		);
		echo '</div>';
	}

	/**
	 * Builds the notice body text.
	 *
	 * @since 1.5.0
	 * @return string
	 */
	public function build_notice_message(): string {
		$parts = array(
			__(
				'WordPress can install new Lektivo versions automatically when they are released. You can turn this off again at any time on the Plugins screen.',
				'lektivo'
			),
		);

		if ( $this->is_dance_theme_installed() && $this->dance_theme_needs_auto_update() ) {
			$parts[] = __(
				'The same applies to the Lektivo Dance theme on the Themes screen.',
				'lektivo'
			);
		}

		return implode( ' ', $parts );
	}

	/**
	 * Whether the notice should render on the current request.
	 *
	 * @since 1.5.0
	 * @return bool
	 */
	public function should_show_notice(): bool {
		if ( $this->user_dismissed_notice() ) {
			return false;
		}

		if ( ! $this->passes_multisite_gate() ) {
			return false;
		}

		if ( ! $this->is_allowed_admin_screen() ) {
			return false;
		}

		return $this->plugin_prompt_active() || $this->theme_prompt_active();
	}

	/**
	 * Whether the current user dismissed the notice.
	 *
	 * @since 1.5.0
	 * @return bool
	 */
	public function user_dismissed_notice(): bool {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return false;
		}

		return (bool) get_user_meta( $user_id, self::USER_META_DISMISSED, true );
	}

	/**
	 * Multisite: network admin and super admin only.
	 *
	 * @since 1.5.0
	 * @return bool
	 */
	public function passes_multisite_gate(): bool {
		return self::evaluate_multisite_admin_gate(
			is_multisite(),
			is_network_admin(),
			is_super_admin()
		);
	}

	/**
	 * Whether the notice may render for the current multisite context.
	 *
	 * On multisite, only network admin super admins see the notice; single-site installs
	 * are unrestricted by this gate.
	 *
	 * @since 1.5.0
	 *
	 * @param bool $is_multisite       Whether the install is multisite.
	 * @param bool $is_network_admin Whether the request is in network admin.
	 * @param bool $is_super_admin   Whether the user is a super admin.
	 * @return bool
	 */
	public static function evaluate_multisite_admin_gate(
		bool $is_multisite,
		bool $is_network_admin,
		bool $is_super_admin
	): bool {
		if ( ! $is_multisite ) {
			return true;
		}

		return $is_network_admin && $is_super_admin;
	}

	/**
	 * Dashboard, Plugins, or Lektivo course list/edit screens.
	 *
	 * @since 1.5.0
	 * @return bool
	 */
	public function is_allowed_admin_screen(): bool {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}

		$screen = get_current_screen();
		if ( ! $screen instanceof \WP_Screen ) {
			return false;
		}

		$core_screens = array( 'dashboard', 'plugins' );

		foreach ( $core_screens as $core_screen ) {
			if ( $screen->id === $core_screen || $screen->id === $core_screen . '-network' ) {
				return true;
			}
		}

		return 'lektivo_course' === $screen->post_type;
	}

	/**
	 * Plugin auto-update prompt: missing entry, capability, and UI enabled.
	 *
	 * @since 1.5.0
	 * @return bool
	 */
	public function plugin_prompt_active(): bool {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return false;
		}

		if ( function_exists( 'wp_is_auto_update_enabled_for_type' )
			&& ! wp_is_auto_update_enabled_for_type( 'plugin' )
		) {
			return false;
		}

		return $this->lektivo_plugin_needs_auto_update();
	}

	/**
	 * Theme auto-update prompt for Lektivo Dance when installed.
	 *
	 * @since 1.5.0
	 * @return bool
	 */
	public function theme_prompt_active(): bool {
		if ( ! $this->is_dance_theme_installed() ) {
			return false;
		}

		if ( ! current_user_can( 'update_themes' ) ) {
			return false;
		}

		if ( function_exists( 'wp_is_auto_update_enabled_for_type' )
			&& ! wp_is_auto_update_enabled_for_type( 'theme' )
		) {
			return false;
		}

		return $this->dance_theme_needs_auto_update();
	}

	/**
	 * Whether Lektivo is not yet in the auto_update_plugins site option.
	 *
	 * @since 1.5.0
	 * @return bool
	 */
	public function lektivo_plugin_needs_auto_update(): bool {
		$basename = $this->get_lektivo_plugin_basename();
		if ( '' === $basename ) {
			return false;
		}

		$auto_updates = (array) get_site_option( 'auto_update_plugins', array() );

		return ! in_array( $basename, $auto_updates, true );
	}

	/**
	 * Whether lektivo-dance is not in auto_update_themes.
	 *
	 * @since 1.5.0
	 * @return bool
	 */
	public function dance_theme_needs_auto_update(): bool {
		$auto_updates = (array) get_site_option( 'auto_update_themes', array() );

		return ! in_array( self::DANCE_THEME_SLUG, $auto_updates, true );
	}

	/**
	 * Whether the Lektivo Dance theme directory is present.
	 *
	 * @since 1.5.0
	 * @return bool
	 */
	public function is_dance_theme_installed(): bool {
		$theme = wp_get_theme( self::DANCE_THEME_SLUG );

		return $theme->exists();
	}

	/**
	 * Plugin basename for this install (lektivo or legacy coursekit folder).
	 *
	 * @since 1.5.0
	 * @return string
	 */
	public function get_lektivo_plugin_basename(): string {
		if ( ! defined( 'LEKTIVO_PLUGIN_FILE' ) ) {
			return '';
		}

		return plugin_basename( LEKTIVO_PLUGIN_FILE );
	}

	/**
	 * Enables auto-updates for Lektivo and Lektivo Dance when allowed.
	 *
	 * @since 1.5.0
	 * @return void
	 */
	public function handle_enable(): void {
		if ( ! $this->passes_multisite_gate() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lektivo' ), 403 );
		}

		check_admin_referer( self::NONCE_ENABLE );

		if ( current_user_can( 'update_plugins' )
			&& ( ! function_exists( 'wp_is_auto_update_enabled_for_type' )
				|| wp_is_auto_update_enabled_for_type( 'plugin' ) )
			&& $this->lektivo_plugin_needs_auto_update()
		) {
			$this->add_plugin_to_auto_updates( $this->get_lektivo_plugin_basename() );
		}

		if ( current_user_can( 'update_themes' )
			&& $this->is_dance_theme_installed()
			&& ( ! function_exists( 'wp_is_auto_update_enabled_for_type' )
				|| wp_is_auto_update_enabled_for_type( 'theme' ) )
			&& $this->dance_theme_needs_auto_update()
		) {
			$this->add_theme_to_auto_updates( self::DANCE_THEME_SLUG );
		}

		$redirect = wp_get_referer();
		if ( ! is_string( $redirect ) || '' === $redirect ) {
			$redirect = admin_url();
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Stores per-user dismissal meta.
	 *
	 * @since 1.5.0
	 * @return void
	 */
	public function handle_dismiss(): void {
		if ( ! $this->passes_multisite_gate() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lektivo' ), 403 );
		}

		check_admin_referer( self::NONCE_DISMISS );

		$this->persist_notice_dismissal_for_current_user();

		$redirect = wp_get_referer();
		if ( ! is_string( $redirect ) || '' === $redirect ) {
			$redirect = admin_url();
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Enqueues the dismiss persistence script when the notice is visible.
	 *
	 * @since 1.5.0
	 * @return void
	 */
	public function enqueue_dismiss_script(): void {
		if ( ! $this->should_show_notice() ) {
			return;
		}

		if ( ! defined( 'LEKTIVO_PLUGIN_FILE' ) ) {
			return;
		}

		$handle = 'lektivo-auto-updates-notice';
		$path   = dirname( LEKTIVO_PLUGIN_FILE ) . '/assets/js/lektivo-auto-updates-notice.js';
		$ver    = file_exists( $path ) ? (string) filemtime( $path ) : '1.5.0';

		wp_enqueue_script(
			$handle,
			plugins_url( 'assets/js/lektivo-auto-updates-notice.js', LEKTIVO_PLUGIN_FILE ),
			array( 'jquery' ),
			$ver,
			true
		);

		wp_localize_script(
			$handle,
			'lektivoAutoUpdatesNotice',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => self::AJAX_DISMISS,
				'nonce'   => wp_create_nonce( self::NONCE_DISMISS ),
			)
		);
	}

	/**
	 * Persists dismissal when the core dismiss control is clicked (AJAX).
	 *
	 * @since 1.5.0
	 * @return void
	 */
	public function handle_ajax_dismiss(): void {
		if ( ! $this->passes_multisite_gate() ) {
			wp_send_json_error( null, 403 );
		}

		if ( ! $this->user_may_dismiss_notice() ) {
			wp_send_json_error( null, 403 );
		}

		check_ajax_referer( self::NONCE_DISMISS, 'nonce' );

		$this->persist_notice_dismissal_for_current_user();

		wp_send_json_success();
	}

	/**
	 * Whether the current user may dismiss the auto-updates notice.
	 *
	 * @since 1.5.0
	 * @return bool
	 */
	public function user_may_dismiss_notice(): bool {
		return $this->plugin_prompt_active() || $this->theme_prompt_active();
	}

	/**
	 * Writes per-user dismissed meta for the logged-in administrator.
	 *
	 * @since 1.5.0
	 * @return void
	 */
	public function persist_notice_dismissal_for_current_user(): void {
		$user_id = get_current_user_id();
		if ( $user_id > 0 ) {
			update_user_meta( $user_id, self::USER_META_DISMISSED, '1' );
		}
	}

	/**
	 * Appends a plugin basename to auto_update_plugins, preserving existing entries.
	 *
	 * @since 1.5.0
	 * @param string $plugin_basename Plugin basename.
	 * @return void
	 */
	public function add_plugin_to_auto_updates( string $plugin_basename ): void {
		if ( '' === $plugin_basename ) {
			return;
		}

		$auto_updates = (array) get_site_option( 'auto_update_plugins', array() );
		if ( in_array( $plugin_basename, $auto_updates, true ) ) {
			return;
		}

		$auto_updates[] = $plugin_basename;
		update_site_option( 'auto_update_plugins', $auto_updates );
	}

	/**
	 * Appends a theme slug to auto_update_themes, preserving existing entries.
	 *
	 * @since 1.5.0
	 * @param string $theme_slug Theme stylesheet / directory name.
	 * @return void
	 */
	public function add_theme_to_auto_updates( string $theme_slug ): void {
		if ( '' === $theme_slug ) {
			return;
		}

		$auto_updates = (array) get_site_option( 'auto_update_themes', array() );
		if ( in_array( $theme_slug, $auto_updates, true ) ) {
			return;
		}

		$auto_updates[] = $theme_slug;
		update_site_option( 'auto_update_themes', $auto_updates );
	}
}
