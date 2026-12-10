<?php
/**
 * Tests for StageProgress.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Domain\StageProgress;
use Diromax\Portal\Domain\StageStatus;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Diromax\Portal\Domain\StageProgress
 */
final class StageProgressTest extends TestCase {

	private const TODAY = '2026-11-20';

	/**
	 * Seven stages with the given statuses, no dates.
	 *
	 * @param string ...$statuses One per stage, in order.
	 * @return array<int, array{status:string, started:string|null, done:string|null, due:string|null}>
	 */
	private static function stages( string ...$statuses ): array {
		$stages = array();

		foreach ( $statuses as $index => $status ) {
			$stages[ $index + 1 ] = array(
				'status'  => $status,
				'started' => null,
				'done'    => null,
				'due'     => null,
			);
		}

		return $stages;
	}

	/**
	 * Statuses only, keyed 1–7.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages States.
	 * @return string[]
	 */
	private static function statuses( array $stages ): array {
		return array_values( array_column( $stages, 'status' ) );
	}

	public function test_several_stages_can_be_in_progress_at_once(): void {
		$stages = StageProgress::set(
			self::stages( 'done', 'done', 'active', 'pending', 'pending', 'pending', 'pending' ),
			array( 4 => StageStatus::Active ),
			self::TODAY
		);

		$this->assertSame( array( 'done', 'done', 'active', 'active', 'pending', 'pending', 'pending' ), self::statuses( $stages ) );
		$this->assertSame( array( 3, 4 ), StageProgress::active( $stages ) );
		$this->assertSame( 4, StageProgress::lead( $stages ), 'The furthest stage in progress leads.' );
		$this->assertSame( self::TODAY, $stages[4]['started'] );
	}

	public function test_dates_are_set_once_and_cleared_when_a_stage_goes_back(): void {
		$stages = self::stages( 'active', 'pending', 'pending', 'pending', 'pending', 'pending', 'pending' );

		$stages[1]['started'] = '2026-10-01';

		$done = StageProgress::set( $stages, array( 1 => StageStatus::Done ), self::TODAY );
		$this->assertSame( '2026-10-01', $done[1]['started'], 'The start date is kept.' );
		$this->assertSame( self::TODAY, $done[1]['done'] );

		$again = StageProgress::set( $done, array( 1 => StageStatus::Done ), '2026-12-31' );
		$this->assertSame( $done, $again, 'Saving the same status again changes nothing.' );

		$back = StageProgress::set( $done, array( 1 => StageStatus::Pending ), self::TODAY );
		$this->assertNull( $back[1]['started'] );
		$this->assertNull( $back[1]['done'] );

		$reopened = StageProgress::set( $done, array( 1 => StageStatus::Active ), self::TODAY );
		$this->assertNull( $reopened[1]['done'], 'A stage back in progress is no longer done.' );
		$this->assertSame( '2026-10-01', $reopened[1]['started'] );
	}

	public function test_advance_finishes_the_earlier_stages_and_keeps_skipped_ones(): void {
		$stages = StageProgress::advance(
			self::stages( 'active', 'skipped', 'active', 'active', 'pending', 'done', 'pending' ),
			5,
			self::TODAY
		);

		$this->assertSame( array( 'done', 'skipped', 'done', 'done', 'active', 'pending', 'pending' ), self::statuses( $stages ) );
		$this->assertNull( $stages[6]['done'], 'A later stage is no longer done.' );
	}

	public function test_advance_into_a_skipped_stage_makes_it_relevant_again(): void {
		$stages = StageProgress::advance( self::stages( 'done', 'skipped', 'pending', 'pending', 'pending', 'pending', 'pending' ), 2, self::TODAY );

		$this->assertSame( 'active', $stages[2]['status'] );
	}

	public function test_start_changes_only_that_stage(): void {
		$before = self::stages( 'done', 'active', 'pending', 'pending', 'pending', 'pending', 'pending' );
		$after  = StageProgress::start( $before, 4, self::TODAY );

		$this->assertSame( array( 'done', 'active', 'pending', 'active', 'pending', 'pending', 'pending' ), self::statuses( $after ) );
	}

	public function test_lead_without_a_stage_in_progress(): void {
		$this->assertSame( 1, StageProgress::lead( self::stages( 'pending', 'pending', 'pending', 'pending', 'pending', 'pending', 'pending' ) ), 'A new case.' );
		$this->assertSame( 4, StageProgress::lead( self::stages( 'done', 'done', 'done', 'pending', 'pending', 'pending', 'pending' ) ), 'The next stage.' );
		$this->assertSame( 6, StageProgress::lead( self::stages( 'done', 'done', 'done', 'done', 'done', 'done', 'skipped' ) ), 'The last one done.' );
		$this->assertSame( 1, StageProgress::lead( self::stages( 'skipped', 'skipped', 'skipped', 'skipped', 'skipped', 'skipped', 'skipped' ) ) );
	}

	public function test_the_case_order_decides_not_the_stage_id(): void {
		$stages = array(
			3 => self::stages( 'pending' )[1],
			9 => self::stages( 'pending' )[1],
			1 => self::stages( 'pending' )[1],
		);

		$this->assertSame( 3, StageProgress::lead( $stages ), 'A new case starts at the first stage in its order (spec 42).' );

		$moved = StageProgress::advance( $stages, 9, self::TODAY );

		$this->assertSame( array( 3, 9, 1 ), array_keys( $moved ), 'The order is kept.' );
		$this->assertSame( array( 'done', 'active', 'pending' ), self::statuses( $moved ), 'Stages before it in the order are done; stages after it wait.' );
		$this->assertSame( 9, StageProgress::lead( $moved ) );
		$this->assertSame( $stages, StageProgress::advance( $stages, 4, self::TODAY ), 'A stage the case does not have changes nothing.' );
	}

	public function test_tally_counts_done_stages_out_of_those_that_count(): void {
		$tally = static fn( array $stages ): array => array_values( StageProgress::tally( $stages ) );

		$this->assertSame( array( 0, 7 ), $tally( CaseRecord::default_stages() ), 'A new case: nothing done, all seven count.' );
		$this->assertSame( array( 0, 0 ), $tally( array() ) );
		$this->assertSame( array( 2, 7 ), $tally( self::stages( 'done', 'done', 'active', 'pending', 'pending', 'pending', 'pending' ) ) );
		$this->assertSame( array( 5, 6 ), $tally( self::stages( 'done', 'done', 'done', 'done', 'skipped', 'done', 'active' ) ), 'A stage that is not relevant counts in neither.' );
		$this->assertSame( array( 0, 0 ), $tally( self::stages( 'skipped', 'skipped', 'skipped', 'skipped', 'skipped', 'skipped', 'skipped' ) ) );
		$this->assertSame( array( 'done', 'total' ), array_keys( StageProgress::tally( array() ) ) );
	}

	public function test_finished(): void {
		$this->assertTrue( StageProgress::finished( self::stages( 'done', 'done', 'skipped', 'done', 'done', 'done', 'done' ) ) );
		$this->assertFalse( StageProgress::finished( self::stages( 'done', 'done', 'done', 'done', 'done', 'done', 'active' ) ) );
		$this->assertFalse( StageProgress::finished( self::stages( 'skipped', 'skipped', 'skipped', 'skipped', 'skipped', 'skipped', 'skipped' ) ) );
	}

	public function test_parse_accepts_only_known_stages_and_statuses(): void {
		$this->assertSame(
			array(
				1 => StageStatus::Done,
				3 => StageStatus::Active,
				4 => StageStatus::Active,
			),
			StageProgress::parse( '1:done,3:active,4:active' )
		);
		$this->assertSame( array(), StageProgress::parse( '' ) );

		$this->assertSame( array( 8 => StageStatus::Active ), StageProgress::parse( '8:active' ), 'A stage added to the case (spec 42).' );

		foreach ( array( '251:active', '0:done', 'x:done', '2:started', '2', '2:done:1', '2:done,2:active', '-1:done' ) as $bad ) {
			$this->assertNull( StageProgress::parse( $bad ), $bad );
		}
	}

	public function test_days_in_a_stage(): void {
		$state = array(
			'status'  => 'active',
			'started' => '2026-11-01',
			'done'    => null,
			'due'     => null,
		);

		$this->assertSame( 19, StageProgress::days_in( $state, self::TODAY ) );
		$this->assertNull( StageProgress::days_in( array( 'status' => 'done' ) + $state, self::TODAY ) );
		$this->assertNull( StageProgress::days_in( array( 'started' => null ) + $state, self::TODAY ) );
	}

	public function test_due_dates_are_read_and_set(): void {
		$this->assertSame(
			array(
				1 => '2027-01-31',
				2 => null,
			),
			StageProgress::parse_dues( '1:2027-01-31,2:' )
		);

		foreach ( array( '1:2027-02-30', '251:2027-01-01', '1:31/01/2027', '1:2027-01-01,1:', 'x:2027-01-01', '1' ) as $bad ) {
			$this->assertNull( StageProgress::parse_dues( $bad ), $bad );
		}

		$stages = StageProgress::with_dues( self::stages( 'active', 'pending', 'pending', 'pending', 'pending', 'pending', 'pending' ), array( 1 => '2026-11-01' ) );
		$this->assertSame( '2026-11-01', $stages[1]['due'] );
		$this->assertNull( $stages[2]['due'] );
		$this->assertNull( StageProgress::with_dues( $stages, array( 1 => null ) )[1]['due'], 'An empty date clears it.' );
	}

	public function test_a_stage_is_late_only_while_unfinished_and_past_its_due_date(): void {
		$stages = self::stages( 'active', 'pending', 'done', 'skipped', 'active', 'active', 'pending' );

		foreach ( array( 1, 2, 3, 4, 5 ) as $number ) {
			$stages[ $number ]['due'] = '2026-11-19';
		}

		$stages[6]['due'] = self::TODAY;

		$this->assertSame( array( 1, 2, 5 ), StageProgress::late( $stages, self::TODAY ), 'Done, not relevant, due today and without a date are not late.' );
	}
}
