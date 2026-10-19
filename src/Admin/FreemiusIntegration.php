<?php
/**
 * Freemius SDK wiring for wp-admin licensing UX.
 *
 * @package Lektivo\Admin
 */

declare(strict_types=1);

namespace Lektivo\Admin;

/**
 * Registers Freemius filters that steer post-activation messaging.
 *
 * Post-activation redirects use the SDK default (`first-path` → Courses list).
 * The Account page is intentionally not linked (#50).
 *
 * @since 1.1.0
 */
class FreemiusIntegration {

	/**
	 * Hooks Freemius customization once the SDK is available.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public static function register(): void {
		if ( did_action( 'lektivo_fs_loaded' ) ) {
			self::configure();
			return;
		}

		add_action( 'lektivo_fs_loaded', array( self::class, 'configure' ) );
	}

	/**
	 * Applies Lektivo-specific Freemius filters.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public static function configure(): void {
		if ( ! function_exists( 'lektivo_fs' ) ) {
			return;
		}

		$fs = lektivo_fs();

		$fs->add_filter(
			'pending_activation_message',
			array( self::class, 'filter_pending_activation_message' ),
			10,
			2
		);
	}

	/**
	 * Localizes the pending email-confirmation copy for Lektivo admins.
	 *
	 * @since 1.1.0
	 * @param string $message Default SDK message.
	 * @param string $email   Email address awaiting confirmation.
	 * @return string
	 */
	public static function filter_pending_activation_message( string $message, string $email ): string {
		unset( $message );

		return sprintf(
			/* translators: 1: plugin name, 2: email address */
			__(
				'%1$s is waiting for you to confirm the activation email sent to %2$s. Check that inbox (and the spam folder) and click the confirmation link.',
				'lektivo'
			),
			'<strong>' . esc_html__( 'Lektivo Professional', 'lektivo' ) . '</strong>',
			'<strong>' . esc_html( $email ) . '</strong>'
		);
	}
}
