<?php
/**
 * Plugin Name:       Lektivo
 * Plugin URI:        https://jugasit.com/lektivo
 * Description:       Manage courses, instructors, locations, and schedules with Gutenberg blocks. Booking stays with your external provider.
 * Version:           1.3.3
 * Requires at least: 7.0
 * Requires PHP:      8.3
 * Author:            Jugas IT
 * Author URI:        https://jugasit.com
 * Text Domain:       lektivo
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Lektivo
 *
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Folder continuity helpers are safe to load even when another folder copy
 * already declared Lektivo\Lifecycle (require_once on Lifecycle.php would
 * fatal on class redeclaration). Prefixed functions only.
 */
require_once __DIR__ . '/src/lektivo-folder-continuity.php';

/*
 * Another copy already bootstrapped PHP symbols (typical when coursekit/
 * loads first alphabetically, then lektivo/ is activated or also active).
 * Retire the legacy folder when this is the canonical path, then stop —
 * a second full boot would redeclare classes and functions.
 */
if ( class_exists( '\\Lektivo\\Lifecycle', false ) || defined( 'LEKTIVO_PLUGIN_FILE' ) ) {
	lektivo_handle_already_bootstrapped_copy( __FILE__ );
	return;
}

/*
 * Load lifecycle helpers before Composer autoload. Freemius registers start.php
 * as a Composer files autoload entry; coexistence with CourseKit must bail
 * without pulling that in. require_once (not the Composer classmap) keeps the
 * main file lean for Freemius tag uploads.
 */
require_once __DIR__ . '/src/Lifecycle.php';
require_once __DIR__ . '/src/lektivo-is-legacy-coursekit-active.php';

/*
 * Folder-name continuity (#55): bail before defines when this is the
 * legacy-folder copy and the canonical path is already active.
 */
if ( \Lektivo\Lifecycle::should_bail_as_legacy_folder_duplicate( __FILE__ ) ) {
	return;
}

define( 'LEKTIVO_PLUGIN_FILE', __FILE__ );
define( 'LEKTIVO_PLUGIN_DIR', __DIR__ );

\Lektivo\Lifecycle::register_activation( LEKTIVO_PLUGIN_FILE );

// Prefer lektivo/ when a leftover coursekit/ copy of Lektivo is still active.
\Lektivo\Lifecycle::maybe_retire_legacy_folder_installs();

// Bail cleanly if a stale CourseKit install is still active after the rename.
if ( \Lektivo\Lifecycle::maybe_defer_for_legacy_coursekit() ) {
	return;
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/functions.php';
require_once __DIR__ . '/src/functions-compat.php';

// Freemius's Composer file autoload runs start.php immediately. In PHPUnit the
// Composer autoloader is required before ABSPATH exists, so start.php returns
// early. require_once would then skip a second load — use require when the
// SDK helpers are still missing.
if ( ! function_exists( 'fs_dynamic_init' ) ) {
	require __DIR__ . '/vendor/freemius/wordpress-sdk/start.php';
}

if ( ! function_exists( 'lektivo_fs' ) ) {
	/**
	 * Create a helper function for easy SDK access.
	 *
	 * @return \Freemius
	 */
	function lektivo_fs() {
		global $lektivo_fs;

		if ( ! isset( $lektivo_fs ) ) {
			// Attach Freemius to the Courses CPT menu so post-activation
			// redirects land on an admin page that exists for administrators
			// (edit.php?post_type=lektivo_course), not a missing page=lektivo.
			// Hide the Account submenu: it exposes the plugin owner's details
			// and keys to every site administrator (#50).
			$lektivo_fs_config = array(
				'id'                  => '36110',
				'slug'                => 'lektivo',
				'type'                => 'plugin',
				'public_key'          => 'pk_e8408297d198a87aecb6fbb42e202',
				'is_premium'          => false,
				'premium_suffix'      => 'Professional',
				'has_premium_version' => true,
				'has_addons'          => false,
				'has_paid_plans'      => true,
				'is_org_compliant'    => true,
				'menu'                => array(
					'slug'        => 'edit.php?post_type=lektivo_course',
					'first-path'  => 'edit.php?post_type=lektivo_course',
					'account'     => false,
					'pricing'     => true,
					'contact'     => false,
					'support'     => false,
					'addons'      => false,
					'affiliation' => false,
				),
			);

			$lektivo_fs_gatekeeper = getenv( 'LEKTIVO_FS_WP_ORG_GATEKEEPER' );
			if ( is_string( $lektivo_fs_gatekeeper ) && '' !== $lektivo_fs_gatekeeper ) {
				$lektivo_fs_config['wp_org_gatekeeper'] = $lektivo_fs_gatekeeper;
			}

			$lektivo_fs = fs_dynamic_init( $lektivo_fs_config );
		}

		return $lektivo_fs;
	}

	lektivo_fs();
	// Freemius rejects packages that ship a root uninstall.php; cleanup runs
	// after Freemius reports the uninstall event to its servers.
	lektivo_fs()->add_action( 'after_uninstall', array( \Lektivo\Uninstall::class, 'run' ) );
	\Lektivo\Admin\FreemiusIntegration::register();
	do_action( 'lektivo_fs_loaded' );
}

\Lektivo\Lifecycle::register_runtime_hooks( LEKTIVO_PLUGIN_FILE );

Lektivo\Plugin::instance()->register();
