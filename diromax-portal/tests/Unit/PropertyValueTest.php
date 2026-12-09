<?php
/**
 * The property value estimates: input, growth and the chart (spec 38).
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use Diromax\Portal\Domain\PropertyValue;
use PHPUnit\Framework\TestCase;

final class PropertyValueTest extends TestCase {

	/**
	 * Estimates of 2.4M, 2.75M and 3.15M shekels over a year.
	 *
	 * @return array<int, array{valued_on:string, amount:int}>
	 */
	private static function estimates(): array {
		return array(
			array(
				'valued_on' => '2026-01-10',
				'amount'    => 240000000,
			),
			array(
				'valued_on' => '2026-07-10',
				'amount'    => 275000000,
			),
			array(
				'valued_on' => '2027-01-10',
				'amount'    => 315000000,
			),
		);
	}

	public function test_an_estimate_is_checked_and_kept_in_agorot(): void {
		$checked = PropertyValue::estimate(
			array(
				'valued_on' => '2026-12-01',
				'amount'    => '3,150,000 ₪',
				'source'    => '  שמאי מקרקעין  ',
				'note'      => 'אחרי קבלת ההיתר',
				'visible'   => '1',
			),
			'2026-12-09'
		);

		$this->assertSame(
			array(
				'valued_on' => '2026-12-01',
				'amount'    => 315000000,
				'source'    => 'שמאי מקרקעין',
				'note'      => 'אחרי קבלת ההיתר',
				'visible'   => true,
			),
			$checked['fields']
		);
	}

	public function test_a_bad_estimate_says_what_is_wrong(): void {
		$this->assertSame(
			array(
				'valued_on' => 'required',
				'amount'    => 'required',
			),
			PropertyValue::estimate( array(), '2026-12-09' )['errors']
		);
		$this->assertSame(
			array(
				'valued_on' => 'future',
				'amount'    => 'invalid',
				'source'    => 'too_long',
			),
			PropertyValue::estimate(
				array(
					'valued_on' => '2026-12-10',
					'amount'    => '0',
					'source'    => str_repeat( 'א', PropertyValue::MAX_SOURCE + 1 ),
				),
				'2026-12-09'
			)['errors']
		);
		$this->assertSame( 'date', PropertyValue::estimate( array( 'valued_on' => '2026-02-30' ), '2026-12-09' )['errors']['valued_on'] );
		$this->assertSame( 'invalid', PropertyValue::estimate( array( 'amount' => '-5' ), '2026-12-09' )['errors']['amount'] );
	}

	public function test_growth_is_from_the_first_estimate_to_the_latest(): void {
		$growth = PropertyValue::growth( self::estimates() );

		$this->assertSame( 240000000, $growth['first']['amount'] ?? null );
		$this->assertSame( 315000000, $growth['latest']['amount'] ?? null );
		$this->assertSame( 75000000, $growth['change'] ?? null );
		$this->assertSame( 31, $growth['percent'] ?? null );
		$this->assertNull( PropertyValue::growth( array() ) );
	}

	public function test_one_estimate_has_no_change(): void {
		$growth = PropertyValue::growth( array( self::estimates()[0] ) );

		$this->assertSame( 0, $growth['change'] ?? null );
		$this->assertSame( 0, $growth['percent'] ?? null );
	}

	public function test_the_chart_places_estimates_by_date_on_round_ticks(): void {
		$chart = PropertyValue::chart( self::estimates() );

		$this->assertSame( array( 200000000, 250000000, 300000000, 350000000 ), array_column( $chart['ticks'], 'amount' ) );
		$this->assertSame( array( 0.0, 0.3333, 0.6667, 1.0 ), array_column( $chart['ticks'], 'y' ) );
		$this->assertSame( array( 0.0, 0.4959, 1.0 ), array_column( $chart['points'], 'x' ), 'By the calendar: July is about half way.' );
		$this->assertSame( array( 0.2667, 0.5, 0.7667 ), array_column( $chart['points'], 'y' ) );
	}

	public function test_a_single_estimate_sits_in_the_middle(): void {
		$chart = PropertyValue::chart( array( self::estimates()[1] ) );

		$this->assertSame( 0.5, $chart['points'][0]['x'] );
		$this->assertGreaterThan( 0.0, $chart['points'][0]['y'] );
		$this->assertLessThan( 1.0, $chart['points'][0]['y'] );
		$this->assertSame( array(), PropertyValue::chart( array() )['points'] );
	}

	public function test_amounts_on_the_axis_are_short(): void {
		$this->assertSame( '3 מ׳', PropertyValue::compact( 300000000 ) );
		$this->assertSame( '2.5 מ׳', PropertyValue::compact( 250000000 ) );
		$this->assertSame( '850 א׳', PropertyValue::compact( 85000000 ) );
		$this->assertSame( '900', PropertyValue::compact( 90000 ) );
	}
}
