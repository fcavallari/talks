<?php
/**
 * Plugin Name: 307pwnd - freeze core at 7.0
 * Description: Keeps this LOCAL demo site on the vulnerable WordPress 7.0 build by turning off every core update path (including the forced WP2Shell security auto-update). Never use this on a real site.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Refuse to run anywhere except the local ddev hostname, so this file can't
// silently freeze updates if it is ever copied to a real site by mistake.
$pwnd_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
$pwnd_cli  = defined( 'WP_CLI' ) && WP_CLI;
$pwnd_ddev = getenv( 'IS_DDEV_PROJECT' ) === 'true';
if ( ! $pwnd_ddev || ( ! $pwnd_cli && '' !== $pwnd_host && ! preg_match( '/(^|\.)307pwnd\.ddev\.site(:\d+)?$/', $pwnd_host ) ) ) {
	return;
}

// 1. No background/automatic updates of any kind (core, plugins, themes, translations).
add_filter( 'automatic_updater_disabled', '__return_true', PHP_INT_MAX );
add_filter( 'auto_update_core', '__return_false', PHP_INT_MAX );
add_filter( 'allow_major_auto_core_updates', '__return_false', PHP_INT_MAX );
add_filter( 'allow_minor_auto_core_updates', '__return_false', PHP_INT_MAX );
add_filter( 'allow_dev_auto_core_updates', '__return_false', PHP_INT_MAX );
add_filter( 'auto_update_plugin', '__return_false', PHP_INT_MAX );
add_filter( 'auto_update_theme', '__return_false', PHP_INT_MAX );
add_filter( 'auto_update_translation', '__return_false', PHP_INT_MAX );

// 2. Don't even ask api.wordpress.org about core updates, so the dashboard
//    shows no "update now" nag on stage.
add_filter(
	'pre_site_transient_update_core',
	static function () {
		return (object) array(
			'last_checked'    => time(),
			'version_checked' => get_bloginfo( 'version' ),
			'updates'         => array(),
			'translations'    => array(),
		);
	},
	PHP_INT_MAX
);
remove_action( 'wp_version_check', 'wp_version_check' );
remove_action( 'admin_init', '_maybe_update_core' );
add_action(
	'init',
	static function () {
		wp_clear_scheduled_hook( 'wp_version_check' );
		wp_clear_scheduled_hook( 'wp_maybe_auto_update' );
	}
);

// 3. Site Health would loudly complain that updates are off. Hide just that test.
add_filter(
	'site_status_tests',
	static function ( $tests ) {
		unset( $tests['async']['background_updates'], $tests['direct']['wordpress_version'] );
		return $tests;
	}
);
