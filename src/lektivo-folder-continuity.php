<?php
/**
 * Folder-name continuity helpers for coursekit/ → lektivo/ upgrades.
 *
 * Kept as prefixed globals (not a namespaced class) so a second plugin copy
 * can load this file after an older Lektivo bootstrap already declared
 * {@see \Lektivo\Lifecycle}. `require_once` on Lifecycle.php would fatal on
 * class redeclaration; these functions stay callable from the new copy.
 *
 * @package Lektivo
 * @since 1.3.2
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lektivo_canonical_plugin_basename' ) ) {
	/**
	 * Canonical plugin basename after the product rename.
	 *
	 * @since 1.3.2
	 * @return string
	 */
	function lektivo_canonical_plugin_basename(): string {
		$basename = 'lektivo/lektivo.php';
		if ( class_exists( '\\Lektivo\\Lifecycle', false ) ) {
			$basename = \Lektivo\Lifecycle::CANONICAL_BASENAME;
		}

		/**
		 * Filters the canonical Lektivo plugin basename.
		 *
		 * @since 1.3.2
		 * @param string $basename Default `lektivo/lektivo.php`.
		 */
		return (string) apply_filters( 'lektivo_canonical_plugin_basename', $basename );
	}
}

if ( ! function_exists( 'lektivo_ensure_plugin_functions_loaded' ) ) {
	/**
	 * Loads wp-admin plugin helpers when front-end bootstrap needs them.
	 *
	 * @since 1.3.2
	 * @return void
	 */
	function lektivo_ensure_plugin_functions_loaded(): void {
		if ( function_exists( 'is_plugin_active' ) && function_exists( 'get_plugin_data' ) ) {
			return;
		}

		$plugin_php = ABSPATH . 'wp-admin/includes/plugin.php';
		if ( is_readable( $plugin_php ) ) {
			require_once $plugin_php;
		}
	}
}

if ( ! function_exists( 'lektivo_plugin_file_is_lektivo' ) ) {
	/**
	 * Whether a plugin main file looks like Lektivo (not a distinct CourseKit product).
	 *
	 * @since 1.3.2
	 * @param string $plugin_file Absolute path to a plugin main file.
	 * @return bool
	 */
	function lektivo_plugin_file_is_lektivo( string $plugin_file ): bool {
		if ( ! is_readable( $plugin_file ) ) {
			return false;
		}

		if ( 'lektivo.php' === basename( $plugin_file ) ) {
			return true;
		}

		lektivo_ensure_plugin_functions_loaded();
		if ( ! function_exists( 'get_plugin_data' ) ) {
			return false;
		}

		$data        = get_plugin_data( $plugin_file, false, false );
		$text_domain = isset( $data['TextDomain'] ) ? (string) $data['TextDomain'] : '';
		$name        = isset( $data['Name'] ) ? (string) $data['Name'] : '';

		if ( 'lektivo' === $text_domain ) {
			return true;
		}

		return false !== stripos( $name, 'Lektivo' );
	}
}

if ( ! function_exists( 'lektivo_find_legacy_folder_basenames' ) ) {
	/**
	 * Candidate basenames that may be Lektivo living under coursekit/.
	 *
	 * @since 1.3.2
	 * @return list<string>
	 */
	function lektivo_find_legacy_folder_basenames(): array {
		lektivo_ensure_plugin_functions_loaded();

		$candidates = array(
			'coursekit/lektivo.php',
			'coursekit/coursekit.php',
		);

		/**
		 * Filters filesystem basenames checked for a Lektivo install under coursekit/.
		 *
		 * @since 1.3.2
		 * @param list<string> $candidates Relative paths under WP_PLUGIN_DIR.
		 */
		$candidates = apply_filters( 'lektivo_legacy_folder_basenames', $candidates );

		$found = array();
		foreach ( $candidates as $basename ) {
			if ( ! is_string( $basename ) || '' === $basename ) {
				continue;
			}
			$path = WP_PLUGIN_DIR . '/' . $basename;
			if ( is_readable( $path ) && lektivo_plugin_file_is_lektivo( $path ) ) {
				$found[] = $basename;
			}
		}

		return array_values( array_unique( $found ) );
	}
}

if ( ! function_exists( 'lektivo_retire_plugin_basenames' ) ) {
	/**
	 * Deactivates the given basenames and records them for the admin notice.
	 *
	 * @since 1.3.2
	 * @param array $basenames Plugin basenames relative to WP_PLUGIN_DIR.
	 * @return list<string> Basenames that were deactivated.
	 */
	function lektivo_retire_plugin_basenames( array $basenames ): array {
		lektivo_ensure_plugin_functions_loaded();

		$option = 'lektivo_retired_legacy_folders';
		if ( class_exists( '\\Lektivo\\Lifecycle', false ) ) {
			$option = \Lektivo\Lifecycle::OPTION_RETIRED_LEGACY_FOLDERS;
		}

		$retired = array();
		foreach ( $basenames as $basename ) {
			if ( ! is_string( $basename ) || '' === $basename ) {
				continue;
			}
			if ( ! function_exists( 'is_plugin_active' ) || ! is_plugin_active( $basename ) ) {
				continue;
			}
			if ( function_exists( 'deactivate_plugins' ) ) {
				deactivate_plugins( $basename, true );
			}
			$retired[] = $basename;
		}

		if ( array() === $retired ) {
			return array();
		}

		$previous = get_option( $option, array() );
		if ( ! is_array( $previous ) ) {
			$previous = array();
		}
		update_option(
			$option,
			array_values( array_unique( array_merge( $previous, $retired ) ) ),
			false
		);

		return $retired;
	}
}

if ( ! function_exists( 'lektivo_maybe_retire_legacy_folder_installs' ) ) {
	/**
	 * Deactivates Lektivo copies still active under the legacy coursekit/ folder.
	 *
	 * @since 1.3.2
	 * @param string $plugin_file Absolute path of the copy that should win.
	 * @return list<string> Basenames that were deactivated.
	 */
	function lektivo_maybe_retire_legacy_folder_installs( string $plugin_file ): array {
		lektivo_ensure_plugin_functions_loaded();

		if ( ! function_exists( 'plugin_basename' ) ) {
			return array();
		}

		$basename = plugin_basename( $plugin_file );
		$legacy   = lektivo_find_legacy_folder_basenames();
		if ( in_array( $basename, $legacy, true ) ) {
			return array();
		}

		$to_retire = array();
		foreach ( $legacy as $legacy_basename ) {
			if ( function_exists( 'is_plugin_active' ) && is_plugin_active( $legacy_basename ) ) {
				$to_retire[] = $legacy_basename;
			}
		}

		return lektivo_retire_plugin_basenames( $to_retire );
	}
}

if ( ! function_exists( 'lektivo_should_bail_as_legacy_folder_duplicate' ) ) {
	/**
	 * Whether a non-canonical copy should exit so lektivo/ can proceed.
	 *
	 * @since 1.3.2
	 * @param string $plugin_file Absolute path to the copy being loaded.
	 * @return bool
	 */
	function lektivo_should_bail_as_legacy_folder_duplicate( string $plugin_file ): bool {
		lektivo_ensure_plugin_functions_loaded();

		if ( ! function_exists( 'plugin_basename' ) ) {
			return false;
		}

		$basename = plugin_basename( $plugin_file );
		if ( lektivo_canonical_plugin_basename() === $basename ) {
			return false;
		}

		if ( ! lektivo_plugin_file_is_lektivo( $plugin_file ) ) {
			return false;
		}

		$canonical      = lektivo_canonical_plugin_basename();
		$canonical_path = WP_PLUGIN_DIR . '/' . $canonical;
		if ( ! is_readable( $canonical_path ) ) {
			return false;
		}

		if ( ! function_exists( 'is_plugin_active' ) || ! is_plugin_active( $canonical ) ) {
			return false;
		}

		lektivo_retire_plugin_basenames( array( $basename ) );

		return true;
	}
}

if ( ! function_exists( 'lektivo_handle_already_bootstrapped_copy' ) ) {
	/**
	 * Handles a second folder copy when PHP symbols were already declared.
	 *
	 * Prefer the canonical lektivo/ path: retire coursekit/, register activation
	 * for this file, and skip a second full bootstrap (which would fatal).
	 *
	 * @since 1.3.2
	 * @param string $plugin_file Absolute path to the copy being loaded now.
	 * @return void
	 */
	function lektivo_handle_already_bootstrapped_copy( string $plugin_file ): void {
		lektivo_ensure_plugin_functions_loaded();

		if ( ! function_exists( 'plugin_basename' ) ) {
			return;
		}

		$basename     = plugin_basename( $plugin_file );
		$canonical    = lektivo_canonical_plugin_basename();
		$is_canonical = ( $canonical === $basename );

		if ( $is_canonical ) {
			lektivo_maybe_retire_legacy_folder_installs( $plugin_file );
			if ( function_exists( 'register_activation_hook' ) ) {
				register_activation_hook( $plugin_file, 'lektivo_activate_canonical_after_folder_switch' );
			}
			return;
		}

		if ( lektivo_plugin_file_is_lektivo( $plugin_file ) ) {
			$canonical_path = WP_PLUGIN_DIR . '/' . $canonical;
			if ( is_readable( $canonical_path )
				&& function_exists( 'is_plugin_active' )
				&& is_plugin_active( $canonical )
			) {
				lektivo_retire_plugin_basenames( array( $basename ) );
			}
		}
	}
}

if ( ! function_exists( 'lektivo_activate_canonical_after_folder_switch' ) ) {
	/**
	 * Activation callback when lektivo/ is activated beside a loaded coursekit/ copy.
	 *
	 * Retires the legacy folder and, when the already-loaded Lifecycle class
	 * exposes activate(), continues the normal migrate/flush path.
	 *
	 * @since 1.3.2
	 * @return void
	 */
	function lektivo_activate_canonical_after_folder_switch(): void {
		$plugin_file = defined( 'LEKTIVO_PLUGIN_FILE' ) ? LEKTIVO_PLUGIN_FILE : '';
		// Prefer the activating file from the backtrace when constants still
		// point at the first-loaded (legacy) copy.
		if ( function_exists( 'plugin_basename' ) ) {
			$canonical = lektivo_canonical_plugin_basename();
			$path      = WP_PLUGIN_DIR . '/' . $canonical;
			if ( is_readable( $path ) ) {
				$plugin_file = $path;
			}
		}

		if ( '' !== $plugin_file ) {
			lektivo_maybe_retire_legacy_folder_installs( $plugin_file );
		}

		if ( class_exists( '\\Lektivo\\Lifecycle', false )
			&& is_callable( array( '\\Lektivo\\Lifecycle', 'activate' ) )
		) {
			if ( '' !== $plugin_file
				&& is_callable( array( '\\Lektivo\\Lifecycle', 'set_plugin_file' ) )
			) {
				\Lektivo\Lifecycle::set_plugin_file( $plugin_file );
			}
			\Lektivo\Lifecycle::activate();
		}
	}
}
