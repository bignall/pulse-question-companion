<?php
/**
 * The kept questions as hidden posts, so page builders (Etch, Bricks, the block editor's Query
 * Loop) can loop over them in a site's own design.
 *
 * Post type pqc_question: no pages of its own, not in search, sitemaps or the admin menu. Each
 * daily sync adds new questions, updates changed ones and removes ones no longer in the feed.
 *
 *   title         the question
 *   date          the day it was asked (loops sort newest first)
 *   excerpt       the short text
 *   content       the full text (HTML)
 *   permalink     the question on its own site
 *   pqc_topic     its categories ("topics"); each topic's link is its page on the site
 *   meta          pqc_url, pqc_more ("1" when the full text is longer), pqc_answers, pqc_asked,
 *                 pqc_image, pqc_image_width, pqc_image_height, pqc_image_alt, pqc_thumb,
 *                 pqc_site_name, pqc_site_url, pqc_site_label, pqc_from (connection), pqc_uid
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion;

final class Posts {

	public const TYPE  = 'pqc_question';
	public const TOPIC = 'pqc_topic';

	/** Meta: the connection a post came from, its uid, and a hash of what it was made from. */
	private const FROM = 'pqc_from';
	private const UID  = 'pqc_uid';
	private const HASH = '_pqc_hash';

	/** Term meta: a topic's page on its site. */
	public const TOPIC_URL = 'pqc_url';

	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_filter( 'post_type_link', array( self::class, 'link' ), 10, 2 );
		add_filter( 'term_link', array( self::class, 'topicLink' ), 10, 3 );
		add_filter( 'wp_sitemaps_taxonomies', array( self::class, 'noSitemap' ) );
		add_filter( 'get_' . self::TOPIC, array( self::class, 'plainName' ) );
	}

	/**
	 * A topic's name as plain text. WordPress saves "Work & Money" as "Work &amp; Money", and page
	 * builders that escape names (Etch) would show "Work &amp;amp; Money".
	 *
	 * @param mixed $term The topic.
	 * @return mixed
	 */
	public static function plainName( $term ) {
		if ( $term instanceof \WP_Term ) {
			$term->name = html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		return $term;
	}

	public static function register(): void {
		register_post_type(
			self::TYPE,
			array(
				'label'               => __( 'Shared questions', 'pulse-question-companion' ),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_rest'        => false,
				'show_in_nav_menus'   => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title', 'editor', 'excerpt', 'custom-fields' ),
				'taxonomies'          => array( self::TOPIC ),
			)
		);
		// Public so page builders list it with the posts' fields; it still has no pages of its own.
		register_taxonomy(
			self::TOPIC,
			self::TYPE,
			array(
				'label'              => __( 'Topics', 'pulse-question-companion' ),
				'public'             => true,
				'publicly_queryable' => false,
				'show_ui'            => false,
				'show_in_rest'       => false,
				'show_in_nav_menus'  => false,
				'show_tagcloud'      => false,
				'show_admin_column'  => false,
				'rewrite'            => false,
				'query_var'          => false,
				'hierarchical'       => false,
			)
		);
	}

	/**
	 * A question's link is the question on its own site.
	 *
	 * @param string   $link The link.
	 * @param \WP_Post $post The post.
	 */
	public static function link( string $link, \WP_Post $post ): string {
		if ( self::TYPE !== $post->post_type ) {
			return $link;
		}
		$url = (string) get_post_meta( $post->ID, 'pqc_url', true );
		return '' !== $url ? $url : $link;
	}

	/**
	 * A topic's link is its page on the site it came from.
	 *
	 * @param string   $link     The link.
	 * @param \WP_Term $term     The term.
	 * @param string   $taxonomy Its taxonomy.
	 */
	public static function topicLink( string $link, \WP_Term $term, string $taxonomy ): string {
		if ( self::TOPIC !== $taxonomy ) {
			return $link;
		}
		$url = (string) get_term_meta( $term->term_id, self::TOPIC_URL, true );
		return '' !== $url ? $url : $link;
	}

	/**
	 * Topics have no pages here, so they stay out of the sitemap.
	 *
	 * @param array<string, \WP_Taxonomy> $taxonomies Taxonomies.
	 * @return array<string, \WP_Taxonomy>
	 */
	public static function noSitemap( array $taxonomies ): array {
		unset( $taxonomies[ self::TOPIC ] );
		return $taxonomies;
	}

	/**
	 * Make a connection's posts match its latest feed.
	 *
	 * @param string                                $from  The connection.
	 * @param array<string, string>                 $site  The site: name, url, label.
	 * @param list<array<string, mixed>>            $items Cleaned questions (Items::clean()).
	 */
	public static function sync( string $from, array $site, array $items ): void {
		$have = self::existing( $from );
		$plan = self::plan( $have, $items, $site );
		foreach ( $plan['save'] as $uid => $item ) {
			self::save( $from, $site, $item, $have[ $uid ]['id'] ?? 0 );
		}
		foreach ( $plan['remove'] as $id ) {
			wp_delete_post( $id, true );
		}
	}

	/** Make the posts from the questions already kept (upgrading from 0.1). */
	public static function fromKept(): void {
		foreach ( Items::held() as $id ) {
			$copy = get_option( Items::option( $id ) );
			if ( is_array( $copy ) ) {
				self::sync( $id, (array) ( $copy['site'] ?? array() ), array_values( (array) ( $copy['items'] ?? array() ) ) );
			}
		}
	}

	/** Remove a connection's posts. */
	public static function forget( string $from ): void {
		foreach ( self::existing( $from ) as $post ) {
			wp_delete_post( $post['id'], true );
		}
	}

	/** Remove every kept question and topic (uninstalling). */
	public static function removeAll(): void {
		self::register();
		$ids = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
		$terms = get_terms(
			array(
				'taxonomy'   => self::TOPIC,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			wp_delete_term( (int) $term, self::TOPIC );
		}
	}

	/**
	 * Which questions to add or update, and which posts to remove. Plain PHP, so it can be tested
	 * without WordPress.
	 *
	 * @param array<string, array{id: int, hash: string}> $have  The connection's posts, by uid.
	 * @param list<array<string, mixed>>                   $items The feed's questions.
	 * @param array<string, string>                        $site  The site.
	 * @return array{save: array<string, array<string, mixed>>, remove: list<int>}
	 */
	public static function plan( array $have, array $items, array $site ): array {
		$save = array();
		$seen = array();
		foreach ( $items as $item ) {
			$uid = (string) ( $item['uid'] ?? '' );
			if ( '' === $uid || isset( $seen[ $uid ] ) ) {
				continue;
			}
			$seen[ $uid ] = true;
			if ( ( $have[ $uid ]['hash'] ?? '' ) !== self::hash( $item, $site ) ) {
				$save[ $uid ] = $item;
			}
		}
		$remove = array();
		foreach ( $have as $uid => $post ) {
			if ( ! isset( $seen[ (string) $uid ] ) ) {
				$remove[] = (int) $post['id'];
			}
		}
		return array(
			'save'   => $save,
			'remove' => $remove,
		);
	}

	/**
	 * What a post is made from, so unchanged questions aren't saved again.
	 *
	 * @param array<string, mixed>  $item The question.
	 * @param array<string, string> $site The site.
	 */
	public static function hash( array $item, array $site ): string {
		return md5( (string) json_encode( array( 2, $item, $site ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Plain PHP, tested without WordPress.
	}

	/**
	 * A connection's posts, by uid.
	 *
	 * @return array<string, array{id: int, hash: string}>
	 */
	private static function existing( string $from ): array {
		$ids = get_posts(
			array(
				'post_type'        => self::TYPE,
				'post_status'      => 'any',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'meta_key'         => self::FROM, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => $from, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'suppress_filters' => true,
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$uid = (string) get_post_meta( (int) $id, self::UID, true );
			if ( '' === $uid || isset( $out[ $uid ] ) ) {
				wp_delete_post( (int) $id, true ); // A stray or a duplicate.
				continue;
			}
			$out[ $uid ] = array(
				'id'   => (int) $id,
				'hash' => (string) get_post_meta( (int) $id, self::HASH, true ),
			);
		}
		return $out;
	}

	/**
	 * Add or update one question's post.
	 *
	 * @param string                $from The connection.
	 * @param array<string, string> $site The site.
	 * @param array<string, mixed>  $item The question.
	 * @param int                   $id   Its post, or 0 for a new one.
	 */
	private static function save( string $from, array $site, array $item, int $id ): void {
		$asked = (string) ( $item['asked'] ?? '' );
		$local = '' !== $asked ? $asked . ' 00:00:00' : current_time( 'mysql' );
		$image = is_array( $item['image'] ?? null ) ? $item['image'] : array();
		$thumb = is_array( $image['thumb'] ?? null ) ? $image['thumb'] : $image;
		$post  = array(
			'ID'            => $id,
			'post_type'     => self::TYPE,
			'post_status'   => 'publish',
			'post_title'    => (string) $item['title'],
			'post_name'     => sanitize_title( $from . '-' . $item['uid'] ),
			'post_excerpt'  => (string) ( $item['short'] ?? '' ),
			'post_content'  => (string) ( $item['content'] ?? '' ),
			'post_date'     => $local,
			'post_date_gmt' => get_gmt_from_date( $local ),
			'meta_input'    => array(
				self::FROM         => $from,
				self::UID          => (string) $item['uid'],
				self::HASH         => self::hash( $item, $site ),
				'pqc_url'          => (string) $item['url'],
				'pqc_more'         => ! empty( $item['more'] ) ? '1' : '',
				'pqc_answers'      => (int) ( $item['answers'] ?? 0 ),
				'pqc_asked'        => $asked,
				'pqc_image'        => (string) ( $image['url'] ?? '' ),
				'pqc_image_width'  => (int) ( $image['width'] ?? 0 ),
				'pqc_image_height' => (int) ( $image['height'] ?? 0 ),
				'pqc_image_alt'    => (string) ( $image['alt'] ?? '' ),
				'pqc_thumb'        => (string) ( $thumb['url'] ?? '' ),
				'pqc_site_name'    => (string) ( $site['name'] ?? '' ),
				'pqc_site_url'     => (string) ( $site['url'] ?? '' ),
				'pqc_site_label'   => (string) ( $site['label'] ?? '' ),
			),
		);
		// The feed's text is already cleaned (Items::clean()); don't let kses run on it a second time
		// under a cron run with no user.
		kses_remove_filters();
		$saved = $id ? wp_update_post( wp_slash( $post ), true ) : wp_insert_post( wp_slash( $post ), true );
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			kses_init_filters();
		}
		if ( is_wp_error( $saved ) || ! $saved ) {
			return;
		}
		wp_set_object_terms( (int) $saved, self::topics( (array) ( $item['categories'] ?? array() ) ), self::TOPIC );
	}

	/**
	 * A question's topics, made or updated as needed.
	 *
	 * @param array<int, mixed> $categories The feed's categories: slug, name, url.
	 * @return list<int>
	 */
	private static function topics( array $categories ): array {
		$ids = array();
		foreach ( $categories as $cat ) {
			$slug = is_array( $cat ) ? sanitize_title( (string) ( $cat['slug'] ?? '' ) ) : '';
			if ( '' === $slug ) {
				continue;
			}
			$name = (string) ( $cat['name'] ?? $slug );
			$term = get_term_by( 'slug', $slug, self::TOPIC );
			if ( $term instanceof \WP_Term ) {
				if ( $term->name !== $name && '' !== $name ) {
					wp_update_term( $term->term_id, self::TOPIC, array( 'name' => $name ) );
				}
				$id = (int) $term->term_id;
			} else {
				$made = wp_insert_term( '' !== $name ? $name : $slug, self::TOPIC, array( 'slug' => $slug ) );
				if ( is_wp_error( $made ) ) {
					continue;
				}
				$id = (int) $made['term_id'];
			}
			$url = (string) ( $cat['url'] ?? '' );
			if ( '' !== $url ) {
				update_term_meta( $id, self::TOPIC_URL, $url );
			}
			$ids[] = $id;
		}
		return $ids;
	}
}
