<?php
/**
 * The questions kept from each connected site, and picking the latest across them.
 *
 * Each connection's copy is one option, pqc_items_{id} (not autoloaded):
 *
 *   { "site": { "name", "url", "label" }, "fetched": 1765274400, "items": [ ...see clean() ] }
 *
 * pqc_items lists the connections that have a copy, so leftovers can be found and removed.
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion;

final class Items {

	/** Connections that have a copy here. */
	public const INDEX = 'pqc_items';

	/** Most questions kept from one site. */
	public const MAX = 100;

	/** A connection's option. */
	public static function option( string $id ): string {
		return self::INDEX . '_' . sanitize_key( $id );
	}

	/**
	 * Keep a site's questions in place of the last copy.
	 *
	 * @param array<string, mixed> $document The feed.
	 * @return array{site: array<string, string>, fetched: int, items: list<array<string, mixed>>} What was kept.
	 */
	public static function keep( string $id, array $document ): array {
		$site  = is_array( $document['site'] ?? null ) ? $document['site'] : array();
		$items = array();
		foreach ( array_slice( (array) ( $document['items'] ?? array() ), 0, self::MAX ) as $raw ) {
			$item = is_array( $raw ) ? self::clean( $raw ) : null;
			if ( null !== $item ) {
				$items[] = $item;
			}
		}
		$copy = array(
			'site'    => array(
				'name'  => sanitize_text_field( (string) ( $site['name'] ?? '' ) ),
				'url'   => esc_url_raw( (string) ( $site['url'] ?? '' ) ),
				'label' => sanitize_text_field( (string) ( $site['label'] ?? '' ) ),
			),
			'fetched' => time(),
			'items'   => $items,
		);
		update_option( self::option( $id ), $copy, false );
		$index   = self::held();
		$index[] = $id;
		update_option( self::INDEX, array_values( array_unique( $index ) ), false );
		return $copy;
	}

	/** Remove a connection's copy. */
	public static function forget( string $id ): void {
		delete_option( self::option( $id ) );
		update_option( self::INDEX, array_values( array_diff( self::held(), array( $id ) ) ), false );
	}

	/**
	 * Connections with a copy here.
	 *
	 * @return list<string>
	 */
	public static function held(): array {
		return array_values( array_map( 'strval', (array) get_option( self::INDEX, array() ) ) );
	}

	/**
	 * Each connection's copy, in the order the connections are listed.
	 *
	 * @return list<array{id: string, site: array<string, string>, items: list<array<string, mixed>>}>
	 */
	public static function sets(): array {
		$sets = array();
		foreach ( Sync::connections()->all() as $row ) {
			$id   = (string) $row['id'];
			$copy = get_option( self::option( $id ) );
			if ( ! is_array( $copy ) ) {
				continue;
			}
			$sets[] = array(
				'id'    => $id,
				'site'  => (array) ( $copy['site'] ?? array() ),
				'items' => array_values( (array) ( $copy['items'] ?? array() ) ),
			);
		}
		return $sets;
	}

	/**
	 * The latest questions across sites: newest asked first; on the same day, in the order the
	 * sites are listed, then each site's own order. Each comes with its site.
	 *
	 * Plain PHP, so it can be tested without WordPress.
	 *
	 * @param list<array{id: string, site: array<string, string>, items: list<array<string, mixed>>}> $sets     Copies, see sets().
	 * @param int                                                                                        $count    How many.
	 * @param string                                                                                     $site     Only this site: its connection id or its address (example.com), or ''.
	 * @param string                                                                                     $category Only this category slug, or ''.
	 * @return list<array<string, mixed>>
	 */
	public static function latest( array $sets, int $count, string $site = '', string $category = '' ): array {
		$all = array();
		foreach ( array_values( $sets ) as $s => $set ) {
			if ( '' !== $site && ! self::isSite( $set, $site ) ) {
				continue;
			}
			foreach ( $set['items'] as $i => $item ) {
				if ( '' !== $category && ! in_array( $category, array_column( (array) ( $item['categories'] ?? array() ), 'slug' ), true ) ) {
					continue;
				}
				$all[] = array(
					'sort' => array( (string) ( $item['asked'] ?? '' ), $s, $i ),
					'item' => $item + array(
						'site' => $set['site'],
						'from' => $set['id'],
					),
				);
			}
		}
		usort(
			$all,
			static fn ( array $a, array $b ): int => array( $b['sort'][0], $a['sort'][1], $a['sort'][2] ) <=> array( $a['sort'][0], $b['sort'][1], $b['sort'][2] )
		);
		return array_column( array_slice( $all, 0, max( 0, $count ) ), 'item' );
	}

	/**
	 * Whether a copy is from a site: by connection id, or by address with or without www.
	 *
	 * @param array{id: string, site: array<string, string>} $set  A copy.
	 * @param string                                         $site Id or address.
	 */
	private static function isSite( array $set, string $site ): bool {
		if ( $site === $set['id'] ) {
			return true;
		}
		$host = static fn ( string $url ): string => preg_replace( '/^www\./', '', strtolower( (string) parse_url( ( str_contains( $url, '//' ) ? '' : 'https://' ) . $url, PHP_URL_HOST ) ) ) ?? ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Plain PHP, tested without WordPress.
		$want = $host( $site );
		return '' !== $want && $want === $host( (string) ( $set['site']['url'] ?? '' ) );
	}

	/**
	 * One question from a feed, cleaned; null if it lacks a title or address.
	 *
	 * @param array<string, mixed> $raw As sent.
	 * @return array<string, mixed>|null
	 */
	public static function clean( array $raw ): ?array {
		$title = sanitize_text_field( (string) ( $raw['title'] ?? '' ) );
		$url   = self::url( $raw['url'] ?? '' );
		if ( '' === $title || '' === $url ) {
			return null;
		}
		$asked = (string) ( $raw['asked'] ?? '' );
		$cats  = array();
		foreach ( (array) ( $raw['categories'] ?? array() ) as $cat ) {
			if ( is_array( $cat ) && '' !== sanitize_title( (string) ( $cat['slug'] ?? '' ) ) ) {
				$cats[] = array(
					'slug' => sanitize_title( (string) $cat['slug'] ),
					'name' => sanitize_text_field( (string) ( $cat['name'] ?? $cat['slug'] ) ),
					'url'  => self::url( $cat['url'] ?? '' ),
				);
			}
		}
		return array(
			'uid'        => sanitize_text_field( (string) ( $raw['uid'] ?? $url ) ),
			'title'      => $title,
			'url'        => $url,
			'short'      => sanitize_textarea_field( (string) ( $raw['short'] ?? '' ) ),
			'more'       => ! empty( $raw['more'] ),
			'content'    => wp_kses_post( (string) ( $raw['content'] ?? '' ) ),
			'image'      => self::image( $raw['image'] ?? null ),
			'categories' => $cats,
			'asked'      => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $asked ) ? $asked : '',
			'answers'    => max( 0, (int) ( $raw['answers'] ?? 0 ) ),
		);
	}

	/**
	 * An image from a feed, or null.
	 *
	 * @param mixed $raw As sent.
	 * @return array<string, mixed>|null
	 */
	private static function image( mixed $raw ): ?array {
		if ( ! is_array( $raw ) || '' === self::url( $raw['url'] ?? '' ) ) {
			return null;
		}
		$size  = static fn ( array $img ): array => array(
			'url'    => self::url( $img['url'] ?? '' ),
			'width'  => max( 0, (int) ( $img['width'] ?? 0 ) ),
			'height' => max( 0, (int) ( $img['height'] ?? 0 ) ),
		);
		$image = $size( $raw ) + array( 'alt' => sanitize_text_field( (string) ( $raw['alt'] ?? '' ) ) );
		$thumb = is_array( $raw['thumb'] ?? null ) && '' !== self::url( $raw['thumb']['url'] ?? '' ) ? $size( $raw['thumb'] ) : null;
		return $image + array( 'thumb' => $thumb ?? $size( $raw ) );
	}

	/**
	 * An http(s) address, or ''.
	 *
	 * @param mixed $raw As sent.
	 */
	private static function url( mixed $raw ): string {
		$url = esc_url_raw( is_string( $raw ) ? trim( $raw ) : '', array( 'http', 'https' ) );
		return (string) $url;
	}
}
