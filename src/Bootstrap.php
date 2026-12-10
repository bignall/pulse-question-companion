<?php
/**
 * Plugin definition: lifecycle handled by WP Foundation.
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion;

use PulseQuestionCompanion\Vendor\Bignall\WPFoundation\Plugin;
use PulseQuestionCompanion\Vendor\Bignall\WPFoundation\Support\Handlers\RemoteRegistrationHandler;
use PulseQuestionCompanion\Vendor\Bignall\WPFoundation\Support\Support;

final class Bootstrap {

	public const PREFIX = 'pqc';

	public const SUPPORT_URL  = 'https://rbcreativesolutions.net/support/';
	public const PRIVACY_URL  = 'https://rbcreativesolutions.net/privacy-policy/';
	public const REGISTER_URL = 'https://rbcreativesolutions.net/wp-json/rb-registrations/v1/register';

	/** The support box on the settings page, with free registration shared with RB Creative Solutions' other plugins. */
	public static function support(): Support {
		return Support::make( self::SUPPORT_URL )
			->author( 'RB Creative Solutions' )
			->group( 'rb-creative-solutions' )
			->registration(
				new RemoteRegistrationHandler( self::REGISTER_URL ),
				perks: array(
					__( 'Priority email support', 'pulse-question-companion' ),
					__( 'Early access to new versions', 'pulse-question-companion' ),
					__( 'Ideas for sharing questions and tips across your sites', 'pulse-question-companion' ),
				),
				privacyUrl: self::PRIVACY_URL,
				confirmByEmail: true
			)
			// Not on WordPress.org yet, so no review link in the footer.
			->reviewUrl( '' );
	}

	public static function plugin( string $file ): Plugin {
		$channel = Sync::channel();
		return Plugin::create( $file, self::PREFIX )
			->requires( php: '8.1', wp: '6.4' )
			->options(
				array(
					$channel->connectionsOption() => array( 'connections' => array() ),
					$channel->statusOption()      => array(),
					Items::INDEX                  => array(),
				)
			)
			->task( new LifecycleTask() )
			->cron( $channel->syncHook(), $channel->schedule )
			// What's kept is a copy of other sites' questions: nothing to keep once the plugin's gone.
			->deleteDataOnUninstall( true )
			->onReady( static fn ( Plugin $plugin ) => App::boot( $plugin ) )
			// On init, so its translated text isn't loaded too early.
			->onReady(
				static function ( Plugin $plugin ): void {
					add_action( 'init', static fn () => $plugin->support( self::support() ) );
				}
			);
	}
}
