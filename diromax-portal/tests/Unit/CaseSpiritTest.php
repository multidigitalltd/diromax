<?php
/**
 * The line of the day and the case title on the head of the case page (spec 35).
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use Diromax\Portal\Domain\Motivation;
use Diromax\Portal\Portal\CaseView;
use PHPUnit\Framework\TestCase;

final class CaseSpiritTest extends TestCase {

	private const LINES = array( 'ראשון', 'שני', 'שלישי' );

	public function test_the_same_line_shows_all_day_and_the_next_line_the_next_day(): void {
		$today    = Motivation::of_the_day( self::LINES, '2026-12-09', 'case-a' );
		$tomorrow = Motivation::of_the_day( self::LINES, '2026-12-10', 'case-a' );

		$this->assertContains( $today, self::LINES );
		$this->assertSame( $today, Motivation::of_the_day( self::LINES, '2026-12-09', 'case-a' ) );
		$this->assertSame( self::LINES[ ( array_search( $today, self::LINES, true ) + 1 ) % 3 ], $tomorrow );
	}

	public function test_every_line_comes_round_and_cases_start_at_different_lines(): void {
		$seen = array();

		foreach ( array( '2026-12-01', '2026-12-02', '2026-12-03' ) as $day ) {
			$seen[] = Motivation::of_the_day( self::LINES, $day, 'case-a' );
		}

		sort( $seen );
		$expected = self::LINES;
		sort( $expected );
		$this->assertSame( $expected, $seen );

		$starts = array();

		foreach ( array( 'case-a', 'case-b', 'case-c', 'case-d', 'case-e', 'case-f' ) as $seed ) {
			$starts[ Motivation::of_the_day( self::LINES, '2026-12-09', $seed ) ] = true;
		}

		$this->assertGreaterThan( 1, count( $starts ), 'Two clients do not always read the same line.' );
	}

	public function test_no_lines_give_nothing_and_a_bad_date_still_gives_a_line(): void {
		$this->assertSame( '', Motivation::of_the_day( array(), '2026-12-09', 'case-a' ) );
		$this->assertContains( Motivation::of_the_day( self::LINES, 'not a date', 'case-a' ), self::LINES, 'Negative: a bad date falls back to the first day.' );
		$this->assertSame( 'יחיד', Motivation::of_the_day( array( 5 => 'יחיד' ), '2026-12-09', 'case-a' ), 'Keys from a saved list do not matter.' );
	}

	public function test_the_notes_turn_in_their_order_from_the_line_of_the_day(): void {
		$order = Motivation::from_today( self::LINES, '2026-12-09', 'case-a' );
		$first = (int) array_search( $order[0], self::LINES, true );

		$this->assertSame( Motivation::of_the_day( self::LINES, '2026-12-09', 'case-a' ), $order[0] );
		$this->assertSame( array( self::LINES[ $first ], self::LINES[ ( $first + 1 ) % 3 ], self::LINES[ ( $first + 2 ) % 3 ] ), $order, 'Every note once, in the office\'s order.' );
		$this->assertSame( array(), Motivation::from_today( array(), '2026-12-09', 'case-a' ) );
	}

	public function test_the_title_splits_at_its_last_comma_for_the_orange_line(): void {
		$this->assertSame(
			array(
				'lead' => "רח' הזית 14,",
				'tail' => 'קריית אונו',
			),
			CaseView::title_parts( "רח' הזית 14, קריית אונו" )
		);
		$this->assertSame(
			array(
				'lead' => 'הרצל 3, דירה 4,',
				'tail' => 'תל אביב',
			),
			CaseView::title_parts( 'הרצל 3, דירה 4, תל אביב' ),
			'The city is after the last comma.'
		);
	}

	public function test_a_title_without_two_sides_stays_whole(): void {
		foreach ( array( 'וילה בהרצליה', 'רחוב הגפן 2,', ', חיפה', ',' ) as $title ) {
			$this->assertSame(
				array(
					'lead' => $title,
					'tail' => '',
				),
				CaseView::title_parts( $title ),
				$title
			);
		}
	}
}
