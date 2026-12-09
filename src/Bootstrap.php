<?php
/**
 * Plugin definition: lifecycle handled by WP Foundation.
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion;

use PulseQuestionCompanion\Vendor\Bignall\WPFoundation\Plugin;

final class Bootstrap {

	public const PREFIX = 'pqc';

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
			->onReady( static fn ( Plugin $plugin ) => App::boot( $plugin ) );
	}
}
