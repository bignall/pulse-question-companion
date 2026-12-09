<?php
/**
 * Unit tests for Posts::plan (plain PHP, no WordPress needed).
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion\Tests;

use PHPUnit\Framework\TestCase;
use PulseQuestionCompanion\Posts;

final class PostsTest extends TestCase {

	private const SITE = array(
		'name' => 'Pulse Question',
		'url' => 'https://pq.example/',
		'label' => '',
	);

	private function item( string $uid, string $title = 'Q' ): array {
		return array(
			'uid' => $uid,
			'title' => $title,
			'url' => 'https://pq.example/q/' . $uid,
		);
	}

	public function test_new_questions_are_added(): void {
		$plan = Posts::plan( array(), array( $this->item( 'a' ), $this->item( 'b' ) ), self::SITE );
		$this->assertSame( array( 'a', 'b' ), array_keys( $plan['save'] ) );
		$this->assertSame( array(), $plan['remove'] );
	}

	public function test_unchanged_questions_are_left_alone(): void {
		$a    = $this->item( 'a' );
		$have = array(
			'a' => array(
				'id' => 5,
				'hash' => Posts::hash( $a, self::SITE ),
			),
		);
		$this->assertSame(
			array(
				'save' => array(),
				'remove' => array(),
			),
			Posts::plan( $have, array( $a ), self::SITE )
		);
	}

	public function test_changed_questions_are_saved_again(): void {
		$have = array(
			'a' => array(
				'id' => 5,
				'hash' => Posts::hash( $this->item( 'a', 'Old' ), self::SITE ),
			),
		);
		$this->assertSame( array( 'a' ), array_keys( Posts::plan( $have, array( $this->item( 'a', 'New' ) ), self::SITE )['save'] ) );
	}

	public function test_a_changed_site_name_saves_every_question(): void {
		$a    = $this->item( 'a' );
		$have = array(
			'a' => array(
				'id' => 5,
				'hash' => Posts::hash( $a, self::SITE ),
			),
		);
		$site = array( 'name' => 'Renamed' ) + self::SITE;
		$this->assertSame( array( 'a' ), array_keys( Posts::plan( $have, array( $a ), $site )['save'] ) );
	}

	public function test_questions_gone_from_the_feed_are_removed(): void {
		$a    = $this->item( 'a' );
		$have = array(
			'a' => array(
				'id' => 5,
				'hash' => Posts::hash( $a, self::SITE ),
			),
			'b' => array(
				'id' => 6,
				'hash' => 'x',
			),
		);
		$this->assertSame( array( 6 ), Posts::plan( $have, array( $a ), self::SITE )['remove'] );
	}

	public function test_repeats_and_items_without_a_uid_are_skipped(): void {
		$plan = Posts::plan( array(), array( $this->item( 'a', 'First' ), $this->item( 'a', 'Again' ), array( 'title' => 'No uid' ) ), self::SITE );
		$this->assertSame( array( 'a' ), array_keys( $plan['save'] ) );
		$this->assertSame( 'First', $plan['save']['a']['title'] );
	}
}
