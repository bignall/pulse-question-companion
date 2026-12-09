<?php
/**
 * Unit tests for Items::latest (plain PHP, no WordPress needed).
 *
 * @package PulseQuestionCompanion
 */

declare(strict_types=1);

namespace PulseQuestionCompanion\Tests;

use PHPUnit\Framework\TestCase;
use PulseQuestionCompanion\Items;

final class ItemsTest extends TestCase {

	/** Two sites: a's questions and b's, each newest first. */
	private function sets(): array {
		$item = static fn ( string $title, string $asked, array $cats = array() ): array => array(
			'title'      => $title,
			'asked'      => $asked,
			'categories' => array_map(
				static fn ( string $c ): array => array(
					'slug' => $c,
					'name' => ucfirst( $c ),
				),
				$cats
			),
		);
		return array(
			array(
				'id'    => 'a',
				'site'  => array(
					'name' => 'Site A',
					'url' => 'https://www.a.example/',
				),
				'items' => array( $item( 'A3', '2026-12-09', array( 'food' ) ), $item( 'A2', '2026-12-08' ), $item( 'A1', '2026-12-06', array( 'food' ) ) ),
			),
			array(
				'id'    => 'b',
				'site'  => array(
					'name' => 'Site B',
					'url' => 'https://b.example/',
				),
				'items' => array( $item( 'B2', '2026-12-09' ), $item( 'B1', '2026-12-07', array( 'food' ) ) ),
			),
		);
	}

	private function titles( array $items ): array {
		return array_column( $items, 'title' );
	}

	public function testNewestFirstAcrossSitesWithSitesInOrderOnTheSameDay(): void {
		$this->assertSame( array( 'A3', 'B2', 'A2', 'B1', 'A1' ), $this->titles( Items::latest( $this->sets(), 10 ) ) );
	}

	public function testCountLimitsTheList(): void {
		$this->assertSame( array( 'A3', 'B2' ), $this->titles( Items::latest( $this->sets(), 2 ) ) );
		$this->assertSame( array(), Items::latest( $this->sets(), 0 ) );
	}

	public function testEachItemSaysWhereItCameFrom(): void {
		$first = Items::latest( $this->sets(), 1 )[0];
		$this->assertSame( 'a', $first['from'] );
		$this->assertSame( 'Site A', $first['site']['name'] );
	}

	public function testOneSiteByIdOrAddress(): void {
		$this->assertSame( array( 'B2', 'B1' ), $this->titles( Items::latest( $this->sets(), 10, 'b' ) ) );
		$this->assertSame( array( 'B2', 'B1' ), $this->titles( Items::latest( $this->sets(), 10, 'b.example' ) ) );
		$this->assertSame( array( 'A3', 'A2', 'A1' ), $this->titles( Items::latest( $this->sets(), 10, 'https://a.example' ) ), 'With or without www.' );
		$this->assertSame( array(), Items::latest( $this->sets(), 10, 'c.example' ) );
	}

	public function testOneCategory(): void {
		$this->assertSame( array( 'A3', 'B1', 'A1' ), $this->titles( Items::latest( $this->sets(), 10, '', 'food' ) ) );
		$this->assertSame( array( 'B1' ), $this->titles( Items::latest( $this->sets(), 10, 'b', 'food' ) ) );
	}
}
