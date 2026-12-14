<?php
/**
 * Plugin Name:       TLDers Domain Name Generator
 * Plugin URI:        https://tlders.com/
 * Description:       AI-powered domain name suggestions (WordPress AI Client) with a built-in local generator and live RDAP availability checks. Shortcode: [tlders_name_generator]
 * Version:           0.2.3
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  tlders-core
 * Author:            TLDers
 * License:           GPL-2.0-or-later
 * Text Domain:       tlders-domain-name-generator
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'tlders_core_loaded',
	static function (): void {
		if ( version_compare( TLDERS_CORE_VERSION, '0.4.0', '<' ) ) {
			add_action( 'admin_notices', static fn() => print '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Domain Name Generator needs TLDers Core 0.4.0 or newer. Please update TLDers Core.', 'tlders-domain-name-generator' ) . '</p></div>' );
			return;
		}
		require_once __DIR__ . '/src/Generator.php';
		require_once __DIR__ . '/src/AiClient.php';
		require_once __DIR__ . '/src/Availability.php';
		require_once __DIR__ . '/src/Module.php';
		( new TLDers\NameGen\Module( __FILE__ ) )->boot();
	}
);

add_action(
	'admin_notices',
	static function (): void {
		if ( ! did_action( 'tlders_core_loaded' ) && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Domain Name Generator requires the TLDers Core plugin.', 'tlders-domain-name-generator' ) . '</p></div>';
		}
	}
);
