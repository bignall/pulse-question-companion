<?php
/**
 * Uninstalling removes every site's kept questions (the options WP Foundation knows about go too).
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion;

use PulseQuestionCompanion\Vendor\Bignall\WPFoundation\Plugin;
use PulseQuestionCompanion\Vendor\Bignall\WPFoundation\Tasks\Task;

final class LifecycleTask implements Task {

	public function register( Plugin $plugin ): void {}

	public function activate( Plugin $plugin ): void {}

	public function deactivate( Plugin $plugin ): void {
		delete_transient( Sync::channel()->lock() );
	}

	public function upgrade( Plugin $plugin, string $from, string $to ): void {}

	public function uninstall( Plugin $plugin ): void {
		global $wpdb;
		// By name, in case the index went first.
		$names = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( Items::INDEX . '_' ) . '%' )
		);
		foreach ( array_merge( (array) $names, array_map( array( Items::class, 'option' ), Items::held() ) ) as $name ) {
			delete_option( (string) $name );
		}
	}
}
