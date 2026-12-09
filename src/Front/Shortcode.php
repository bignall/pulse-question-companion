<?php
/**
 * [pulse_question_feed count="6" site="" category="" images="yes" text="yes" new_tab="no"]
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion\Front;

final class Shortcode {

	public const TAG = 'pulse_question_feed';

	public static function init(): void {
		add_shortcode( self::TAG, array( self::class, 'render' ) );
	}

	/**
	 * The cards.
	 *
	 * @param array<string, string>|string $atts Attributes.
	 */
	public static function render( array|string $atts = array() ): string {
		return Render::cards( is_array( $atts ) ? $atts : array() );
	}
}
