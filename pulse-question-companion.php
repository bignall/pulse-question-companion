<?php
/**
 * Plugin Name:       Pulse Question Companion
 * Plugin URI:        https://github.com/bignall/pulse-question-companion
 * Description:       Shows the latest questions or tips from your Pulse Question sites on this site. It fetches them once a day and keeps a copy, so pages never wait on the other sites.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            RB Creative Solutions
 * Author URI:        https://rbcreativesolutions.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pulse-question-companion
 *
 * @package PulseQuestionCompanion
 */

defined( 'ABSPATH' ) || exit;

// Keep this file PHP 5.6-compatible so old hosts get a notice instead of a parse error.
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Pulse Question Companion requires PHP 8.1 or newer.', 'pulse-question-companion' ) . '</p></div>';
		}
	);
	return;
}

if ( ! file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Pulse Question Companion is missing its dependencies. Run "composer install" in the plugin folder, or install a release zip.', 'pulse-question-companion' ) . '</p></div>';
		}
	);
	return;
}

if ( file_exists( __DIR__ . '/vendor-prefixed/autoload.php' ) ) {
	require_once __DIR__ . '/vendor-prefixed/autoload.php';
}
require_once __DIR__ . '/vendor/autoload.php';

define( 'PULSE_QUESTION_COMPANION_FILE', __FILE__ );

PulseQuestionCompanion\Bootstrap::plugin( __FILE__ )->boot();
