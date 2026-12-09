<?php
/**
 * The channel to Pulse Question sites: their feed (/wp-json/pulse-question/v1/feed), fetched
 * once a day with the key each site made for this one.
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion;

use PulseQuestionCompanion\Vendor\Bignall\WPSiteSync\Channel;
use PulseQuestionCompanion\Vendor\Bignall\WPSiteSync\Client;
use PulseQuestionCompanion\Vendor\Bignall\WPSiteSync\Connections;
use PulseQuestionCompanion\Vendor\Bignall\WPSiteSync\Http;

final class Sync {

	/** The feed's format name and the newest version this plugin reads. */
	public const FORMAT  = 'pulse-question/questions';
	public const VERSION = 1;

	private static ?Channel $channel = null;

	private static ?Client $client = null;

	private static ?Connections $connections = null;

	/**
	 * Options pqc_share and pqc_share_status, cron hook pqc_sync_connections. The key goes in Pulse
	 * Question's header.
	 */
	public static function channel(): Channel {
		return self::$channel ??= new Channel( 'pqc', 'pulse-question/v1', '/feed', 'daily', DAY_IN_SECONDS, header: 'X-PULSE-QUESTION-Key' );
	}

	public static function client(): Client {
		return self::$client ??= new Client(
			self::channel(),
			new Http( self::channel() ),
			array( self::class, 'parse' ),
			array(
				'key'     => __( 'The other site didn\'t accept the key. Make a new one under Questions → Settings → Sharing on that site.', 'pulse-question-companion' ),
				'missing' => __( 'The other site doesn\'t share its questions. It needs Pulse Question 0.12.0 or later.', 'pulse-question-companion' ),
			)
		);
	}

	public static function connections(): Connections {
		return self::$connections ??= new Connections( self::channel(), new Receiver(), self::client() );
	}

	/**
	 * Read a feed: Pulse Question's questions, in a version this plugin knows.
	 *
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function parse( string $json ) {
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) || self::FORMAT !== ( $data['format'] ?? '' ) || ! is_array( $data['items'] ?? null ) ) {
			return new \WP_Error( 'pqc_format', __( 'That site sent something that isn\'t Pulse Question\'s questions.', 'pulse-question-companion' ) );
		}
		if ( (int) ( $data['version'] ?? 0 ) > self::VERSION ) {
			return new \WP_Error( 'pqc_version', __( 'That site\'s Pulse Question is newer than this plugin understands. Update Pulse Question Companion.', 'pulse-question-companion' ) );
		}
		return $data;
	}
}
