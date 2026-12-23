<?php
/**
 * Settings → Pulse Question sites: the connected sites (address and key), their last sync, and
 * how to show their questions.
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion\Admin;

use PulseQuestionCompanion\Front\Shortcode;
use PulseQuestionCompanion\Posts;
use PulseQuestionCompanion\Sync;
use PulseQuestionCompanion\Vendor\Bignall\WPFoundation\Plugin;
use PulseQuestionCompanion\Vendor\Bignall\WPFoundation\Settings\Fields;
use PulseQuestionCompanion\Vendor\Bignall\WPFoundation\Settings\SettingsPage as Page;
use PulseQuestionCompanion\Vendor\Bignall\WPSiteSync\Admin\Screen;
use PulseQuestionCompanion\Vendor\Bignall\WPSiteSync\Keys;

final class SettingsPage {

	public const SLUG = 'pulse-question-companion';

	private static ?Screen $screen = null;

	public static function init( Plugin $plugin ): void {
		// On init, not while plugins load, so their labels can be translated.
		add_action( 'init', static fn () => self::screen()->init() );
		add_action( 'init', static fn () => $plugin->settingsPage( self::page() ) );
	}

	public static function url( string $tab = '' ): string {
		return admin_url( 'options-general.php?page=' . self::SLUG ) . ( '' !== $tab ? '#' . $tab : '' );
	}

	/** The connected-sites section, its forms and handlers. This site doesn't share, so it has no keys of its own. */
	public static function screen(): Screen {
		return self::$screen ??= new Screen(
			Sync::connections(),
			new Keys( Sync::channel() ),
			array( self::class, 'url' ),
			connectionsTab: 'pqc-sites',
			keysTab: 'pqc-sites',
			text: array(
				'connections_intro' => __( 'Each site\'s latest questions (or tips) are fetched once a day and kept here, so your pages never wait on the other sites.', 'pulse-question-companion' ),
				'connections_where' => __( 'On the other site, make a key for this one under Questions → Settings → Sharing. It needs Pulse Question 0.12.0 or later.', 'pulse-question-companion' ),
				'disconnect'        => __( 'Disconnect this site (its questions are removed from this site when you save)', 'pulse-question-companion' ),
			)
		);
	}

	public static function page(): Page {
		return ( new Page( Sync::connections()->store(), self::SLUG, __( 'Pulse Question sites', 'pulse-question-companion' ) ) )
			->parent( 'options-general.php', __( 'Pulse Question sites', 'pulse-question-companion' ) )
			->before( static fn () => self::screen()->before() )
			->tab( 'pqc-sites', __( 'Sites', 'pulse-question-companion' ), static fn ( Fields $f ) => self::screen()->connections( $f ) )
			->tab( 'pqc-show', __( 'Showing them', 'pulse-question-companion' ), array( self::class, 'showRows' ) )
			->after( static fn () => self::screen()->forms() );
	}

	/** How to put the questions on a page. */
	public static function showRows( Fields $f ): void {
		$f->heading( __( 'Show the questions', 'pulse-question-companion' ), __( 'The latest questions from all connected sites, newest first, as cards that link to each question on its own site.', 'pulse-question-companion' ) );
		$f->html(
			__( 'Block', 'pulse-question-companion' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Add the "Pulse Question feed" block. Its settings choose how many, which site and category, and whether to show images and the short text.', 'pulse-question-companion' ) . '</p>';
			}
		);
		$f->html(
			__( 'Shortcode', 'pulse-question-companion' ),
			static function (): void {
				echo '<p><code>[' . esc_html( Shortcode::TAG ) . ' count="6"]</code></p>';
				echo '<p class="description">' . esc_html__( 'Also: site="(a site\'s address, e.g. example.com)", category="(a category slug)", images="no", text="no", new_tab="yes".', 'pulse-question-companion' ) . '</p>';
			}
		);
		$f->html(
			__( 'Your own design', 'pulse-question-companion' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Each question is also a hidden post, so a page builder such as Etch can loop over them in your own layout. Loop over the post type below, newest first. Its title is the question, its date the day it was asked, its excerpt the short text and its link the question on its own site. Its topics are its categories.', 'pulse-question-companion' ) . '</p>';
				echo '<p><code>post_type: ' . esc_html( Posts::TYPE ) . '</code> &nbsp; <code>' . esc_html__( 'topics', 'pulse-question-companion' ) . ': ' . esc_html( Posts::TOPIC ) . '</code></p>';
				echo '<p class="description">' . esc_html__( 'Custom fields: pqc_image, pqc_thumb, pqc_image_alt, pqc_answers, pqc_more, pqc_site_name, pqc_site_url, pqc_site_label.', 'pulse-question-companion' ) . '</p>';
			}
		);
	}
}
