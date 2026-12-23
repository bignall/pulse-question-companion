<?php
/**
 * Wires the plugin together once WP Foundation says it's ready.
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion;

use PulseQuestionCompanion\Vendor\Bignall\WPFoundation\Plugin;

final class App {

	public static function boot( Plugin $plugin ): void {
		Posts::init();
		// On init, so its translated messages aren't loaded too early.
		add_action( 'init', static fn () => Sync::connections()->init(), 0 );
		Front\Render::init();
		Front\Shortcode::init();
		Front\Block::init();
		if ( is_admin() ) {
			Admin\SettingsPage::init( $plugin );
		}
	}

	public static function url( string $path = '' ): string {
		return plugins_url( $path, PULSE_QUESTION_COMPANION_FILE );
	}

	public static function path( string $path = '' ): string {
		return plugin_dir_path( PULSE_QUESTION_COMPANION_FILE ) . $path;
	}
}
