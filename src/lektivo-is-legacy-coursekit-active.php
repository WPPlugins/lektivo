<?php
/**
 * Global helper for legacy CourseKit coexistence detection.
 *
 * Kept outside a namespace so callers and tests can use
 * `lektivo_is_legacy_coursekit_active()` without an autoload hop.
 * Loaded from `lektivo.php` together with {@see \Lektivo\Lifecycle}.
 *
 * @package Lektivo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lektivo_is_legacy_coursekit_active' ) ) {
	/**
	 * Whether the legacy CourseKit plugin is actually loaded / active.
	 *
	 * Thin wrapper around {@see \Lektivo\Lifecycle::is_legacy_coursekit_active()}.
	 *
	 * @since 1.2.0
	 * @return bool
	 */
	function lektivo_is_legacy_coursekit_active(): bool {
		return \Lektivo\Lifecycle::is_legacy_coursekit_active();
	}
}
