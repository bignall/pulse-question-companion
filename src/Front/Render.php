<?php
/**
 * The questions as cards: image, label and site, question, short text, and a link to read it on
 * its own site.
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion\Front;

use PulseQuestionCompanion\App;
use PulseQuestionCompanion\Items;

final class Render {

	public const STYLE = 'pqc-front';

	/** Most cards in one list. */
	public const MAX = 50;

	public static function init(): void {
		add_action( 'init', array( self::class, 'registerStyle' ) );
	}

	public static function registerStyle(): void {
		wp_register_style( self::STYLE, App::url( 'assets/front.css' ), array(), (string) filemtime( App::path( 'assets/front.css' ) ) );
	}

	/**
	 * What a list shows, cleaned from block attributes or shortcode attributes.
	 *
	 * @param array<string, mixed> $args count, site, category, images, text, columns.
	 * @return array{count: int, site: string, category: string, images: bool, text: bool, newTab: bool}
	 */
	public static function args( array $args ): array {
		$flag = static fn ( mixed $v, bool $fallback ): bool => null === $v || '' === $v ? $fallback : ! in_array( strtolower( (string) $v ), array( '0', 'false', 'no', 'off' ), true ) && false !== $v;
		return array(
			'count'    => max( 1, min( self::MAX, (int) ( $args['count'] ?? 6 ) ?: 6 ) ),
			'site'     => strtolower( trim( sanitize_text_field( (string) ( $args['site'] ?? '' ) ) ) ),
			'category' => sanitize_title( (string) ( $args['category'] ?? '' ) ),
			'images'   => $flag( $args['images'] ?? null, true ),
			'text'     => $flag( $args['text'] ?? null, true ),
			'newTab'   => $flag( $args['newTab'] ?? ( $args['new_tab'] ?? null ), false ),
		);
	}

	/**
	 * The cards.
	 *
	 * @param array<string, mixed> $args See args().
	 */
	public static function cards( array $args = array() ): string {
		$args  = self::args( $args );
		$items = Items::latest( Items::sets(), $args['count'], $args['site'], $args['category'] );
		wp_enqueue_style( self::STYLE );
		if ( ! $items ) {
			return current_user_can( 'manage_options' )
				? '<p class="pqc-empty">' . esc_html__( 'No questions here yet. Connect a Pulse Question site under Settings → Pulse Question sites.', 'pulse-question-companion' ) . '</p>'
				: '';
		}
		$target = $args['newTab'] ? ' target="_blank" rel="noopener"' : '';
		$html   = '<ul class="pqc-cards">';
		foreach ( $items as $item ) {
			$image  = $args['images'] && is_array( $item['image'] ?? null ) ? $item['image'] : null;
			$html  .= '<li class="pqc-card' . ( $image ? ' pqc-card--image' : '' ) . '">';
			if ( $image ) {
				$thumb = is_array( $image['thumb'] ?? null ) ? $image['thumb'] : $image;
				$html .= '<figure class="pqc-card__image"><img src="' . esc_url( (string) $thumb['url'] ) . '"'
					. ( ! empty( $thumb['width'] ) ? ' width="' . (int) $thumb['width'] . '" height="' . (int) $thumb['height'] . '"' : '' )
					. ' alt="' . esc_attr( (string) ( $image['alt'] ?? '' ) ) . '" loading="lazy" decoding="async"></figure>';
			}
			$site  = (array) ( $item['site'] ?? array() );
			$meta  = array_filter( array( (string) ( $site['label'] ?? '' ), (string) ( $site['name'] ?? '' ) ) );
			if ( $meta ) {
				$html .= '<p class="pqc-card__meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
			}
			$html .= '<h3 class="pqc-card__title"><a href="' . esc_url( (string) $item['url'] ) . '"' . $target . '>' . esc_html( (string) $item['title'] ) . '</a></h3>';
			if ( $args['text'] && '' !== (string) ( $item['short'] ?? '' ) ) {
				$html .= '<p class="pqc-card__text">' . esc_html( (string) $item['short'] ) . '</p>';
			}
			$html .= '<p class="pqc-card__more"><span>' . esc_html( ! empty( $item['more'] ) ? __( 'Read more', 'pulse-question-companion' ) : __( 'Answer it', 'pulse-question-companion' ) ) . ' &rarr;</span></p>';
			$html .= '</li>';
		}
		return $html . '</ul>';
	}
}
