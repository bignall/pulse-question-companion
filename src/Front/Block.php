<?php
/**
 * The "Pulse Question feed" block: the same cards as the shortcode, rendered on the server.
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion\Front;

use PulseQuestionCompanion\App;
use PulseQuestionCompanion\Items;
use PulseQuestionCompanion\Sync;

final class Block {

	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'choices' ) );
	}

	public static function register(): void {
		register_block_type(
			App::path( 'blocks/feed' ),
			array(
				'render_callback' => static fn ( array $attributes ): string => '<div ' . get_block_wrapper_attributes() . '>' . Render::cards( $attributes ) . '</div>',
			)
		);
	}

	/** The sites and categories the block's settings offer. In the editor only. */
	public static function choices(): void {
		$sites = array();
		$cats  = array();
		foreach ( Items::sets() as $set ) {
			$sites[] = array(
				'value' => $set['id'],
				'label' => (string) ( $set['site']['name'] ?? Sync::connections()->name( (array) Sync::connections()->get( $set['id'] ) ) ),
			);
			foreach ( $set['items'] as $item ) {
				foreach ( (array) ( $item['categories'] ?? array() ) as $cat ) {
					$cats[ (string) $cat['slug'] ] = (string) $cat['name'];
				}
			}
		}
		asort( $cats );
		wp_add_inline_script(
			'pulse-question-companion-feed-editor-script',
			'window.pqcFeedChoices = ' . wp_json_encode(
				array(
					'sites'      => $sites,
					'categories' => array_map(
						static fn ( string $slug, string $name ): array => array(
							'value' => $slug,
							'label' => $name,
						),
						array_keys( $cats ),
						$cats
					),
				)
			) . ';',
			'before'
		);
	}
}
