<?php
/**
 * Keeps what a Pulse Question site sends (see Items).
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion;

use PulseQuestionCompanion\Vendor\Bignall\WPSiteSync\Receiver as Base;

final class Receiver extends Base {

	/**
	 * Keep a site's latest questions.
	 *
	 * @param array<string, mixed> $connection The connection.
	 * @param array<string, mixed> $document   Its feed.
	 * @return array<string, mixed>
	 */
	public function receive( array $connection, array $document ): array {
		$copy = Items::keep( (string) $connection['id'], $document );
		Posts::sync( (string) $connection['id'], $copy['site'], $copy['items'] );
		$kept = count( $copy['items'] );
		$out  = array( 'items' => $kept );
		if ( 0 === $kept ) {
			$out['message'] = __( 'That site hasn\'t asked any questions yet.', 'pulse-question-companion' );
		}
		return $out;
	}

	public function forget( string $id ): void {
		Items::forget( $id );
		Posts::forget( $id );
	}

	/**
	 * Connections with a copy here.
	 *
	 * @return list<string>
	 */
	public function held(): array {
		return Items::held();
	}

	/**
	 * E.g. "30 questions here".
	 *
	 * @param array<string, mixed> $status Status.
	 */
	public function describe( array $status ): string {
		if ( ! isset( $status['items'] ) ) {
			return '';
		}
		$n = (int) $status['items'];
		/* translators: %d: number of questions. */
		return sprintf( _n( '%d question here', '%d questions here', $n, 'pulse-question-companion' ), $n );
	}
}
