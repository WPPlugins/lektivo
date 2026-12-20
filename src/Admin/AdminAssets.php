<?php
/**
 * Shared admin meta-box assets (CSS / JS).
 *
 * Enqueued only on Lektivo post-type edit screens.
 *
 * @package Lektivo
 */

declare(strict_types=1);

namespace Lektivo\Admin;

/**
 * Registers and enqueues scoped admin assets for meta boxes.
 *
 * @since 1.2.0
 */
class AdminAssets {

	/**
	 * Plugin version used for cache-busting.
	 *
	 * @since 1.2.0
	 * @var string
	 */
	private string $version;

	/**
	 * Absolute path to the plugin root.
	 *
	 * @since 1.2.0
	 * @var string
	 */
	private string $plugin_dir;

	/**
	 * Absolute path to the main plugin file (for plugins_url).
	 *
	 * @since 1.2.0
	 * @var string
	 */
	private string $plugin_file;

	/**
	 * Post types that use the shared meta-box UI.
	 *
	 * @since 1.2.0
	 * @var array<int, string>
	 */
	private const EDIT_SCREENS = array(
		'lektivo_course',
		'lektivo_instructor',
		'lektivo_location',
		'lektivo_schedule',
	);

	/**
	 * Constructor.
	 *
	 * @since 1.2.0
	 */
	public function __construct() {
		$this->plugin_dir  = dirname( __DIR__, 2 );
		$this->plugin_file = $this->plugin_dir . '/lektivo.php';
		$this->version     = $this->detect_version();
	}

	/**
	 * Registers the admin_enqueue_scripts hook.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueues meta-box CSS/JS only on Lektivo edit screens.
	 *
	 * @since 1.2.0
	 * @param string $hook_suffix Current admin screen hook.
	 * @return void
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->post_type, self::EDIT_SCREENS, true ) ) {
			return;
		}

		$css_handle = 'lektivo-admin-meta';
		$js_handle  = 'lektivo-admin-meta';

		wp_register_style(
			$css_handle,
			plugins_url( 'assets/css/lektivo-admin-meta.css', $this->plugin_file ),
			array(),
			$this->version
		);
		wp_enqueue_style( $css_handle );

		wp_register_script(
			$js_handle,
			plugins_url( 'assets/js/lektivo-admin-meta.js', $this->plugin_file ),
			array(),
			$this->version,
			true
		);

		wp_localize_script(
			$js_handle,
			'lektivoAdminMeta',
			array(
				'removeLabel'    => __( 'Remove', 'lektivo' ),
				'labelLabel'     => __( 'Label', 'lektivo' ),
				'priceLabel'     => __( 'Price', 'lektivo' ),
				'specialtyLabel' => __( 'Specialty', 'lektivo' ),
				'roomLabel'      => __( 'Room', 'lektivo' ),
			)
		);

		wp_enqueue_script( $js_handle );
	}

	/**
	 * Reads the plugin version from the bootstrap header.
	 *
	 * @since 1.2.0
	 * @return string
	 */
	private function detect_version(): string {
		if ( ! function_exists( 'get_file_data' ) ) {
			return '1.2.0';
		}

		$data = get_file_data(
			$this->plugin_file,
			array( 'Version' => 'Version' )
		);

		return isset( $data['Version'] ) && '' !== $data['Version']
			? (string) $data['Version']
			: '1.2.0';
	}
}
