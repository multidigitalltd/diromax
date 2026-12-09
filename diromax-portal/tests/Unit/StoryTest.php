<?php
/**
 * "Our journey" rules: the celebration, days together, before and after,
 * and the order of the moments (spec 37).
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use Diromax\Portal\Domain\Story;
use PHPUnit\Framework\TestCase;

final class StoryTest extends TestCase {

	/**
	 * Stage states with the given done dates; other stages pending.
	 *
	 * @param array<int, string> $done Done date by stage number.
	 * @return array<int, array{status:string, started:string|null, done:string|null, due:string|null}>
	 */
	private static function stages( array $done ): array {
		$stages = array();

		for ( $n = 1; $n <= 7; $n++ ) {
			$stages[ $n ] = array(
				'status'  => isset( $done[ $n ] ) ? 'done' : 'pending',
				'started' => null,
				'done'    => $done[ $n ] ?? null,
				'due'     => null,
			);
		}

		return $stages;
	}

	public function test_the_stage_done_last_is_celebrated(): void {
		$cheer = Story::cheer(
			self::stages(
				array(
					1 => '2026-11-01',
					2 => '2026-12-05',
					3 => '2026-12-01',
				)
			),
			'2026-12-09',
			''
		);

		$this->assertSame(
			array(
				'stage' => 2,
				'key'   => '2@2026-12-05',
			),
			$cheer
		);
	}

	public function test_of_two_stages_done_the_same_day_the_later_stage_is_celebrated(): void {
		$cheer = Story::cheer(
			self::stages(
				array(
					3 => '2026-12-08',
					4 => '2026-12-08',
				)
			),
			'2026-12-09',
			''
		);

		$this->assertSame( 4, $cheer['stage'] ?? null );
	}

	public function test_a_celebration_seen_once_is_not_shown_again(): void {
		$stages = self::stages( array( 4 => '2026-12-08' ) );

		$this->assertNull( Story::cheer( $stages, '2026-12-09', '4@2026-12-08' ) );
		$this->assertSame( 4, Story::cheer( $stages, '2026-12-09', '3@2026-11-01' )['stage'] ?? null );
	}

	public function test_a_stage_done_long_ago_or_in_the_future_is_not_celebrated(): void {
		$this->assertSame( 1, Story::cheer( self::stages( array( 1 => '2026-11-25' ) ), '2026-12-09', '' )['stage'] ?? null );
		$this->assertNull( Story::cheer( self::stages( array( 1 => '2026-11-24' ) ), '2026-12-09', '' ) );
		$this->assertNull( Story::cheer( self::stages( array( 1 => '2026-12-10' ) ), '2026-12-09', '' ) );
		$this->assertNull( Story::cheer( self::stages( array( 1 => 'not a date' ) ), '2026-12-09', '' ) );
	}

	public function test_only_done_stages_are_celebrated(): void {
		$stages              = self::stages( array() );
		$stages[2]['status'] = 'skipped';
		$stages[2]['done']   = '2026-12-08';
		$stages[3]['status'] = 'active';
		$stages[3]['done']   = '2026-12-08';

		$this->assertNull( Story::cheer( $stages, '2026-12-09', '' ) );
	}

	public function test_days_together_count_the_first_day(): void {
		$this->assertSame( 1, Story::days( '2026-12-09', '2026-12-09' ) );
		$this->assertSame( 160, Story::days( '2026-07-03', '2026-12-09' ) );
		$this->assertSame( 1, Story::days( '2026-12-20', '2026-12-09' ) );
		$this->assertSame( 1, Story::days( '', '2026-12-09' ) );
	}

	public function test_before_and_after_are_the_earliest_and_the_latest_photo(): void {
		$photos = array(
			array(
				'id'  => 2,
				'iso' => '2026-09-01',
			),
			array(
				'id'  => 1,
				'iso' => '2026-07-15',
			),
			array(
				'id'  => 3,
				'iso' => '2026-12-05',
			),
			array(
				'id'  => 4,
				'iso' => '2026-12-05',
			),
		);

		$pair = Story::compare( $photos );

		$this->assertSame( 1, $pair['before']['id'] ?? null );
		$this->assertSame( 4, $pair['after']['id'] ?? null );
	}

	public function test_no_before_and_after_without_two_days_of_photos(): void {
		$this->assertNull( Story::compare( array() ) );
		$this->assertNull(
			Story::compare(
				array(
					array(
						'id'  => 1,
						'iso' => '2026-12-05',
					),
					array(
						'id'  => 2,
						'iso' => '2026-12-05',
					),
				)
			)
		);
	}

	public function test_moments_go_oldest_first_and_keep_their_order_on_the_same_day(): void {
		$moments = array(
			array(
				'date' => '2026-12-04',
				'name' => 'stage 4 done',
			),
			array(
				'date' => '2026-07-03',
				'name' => 'start',
			),
			array(
				'date' => '2026-12-04',
				'name' => 'stage 5 started',
			),
		);

		$this->assertSame( array( 'start', 'stage 4 done', 'stage 5 started' ), array_column( Story::in_order( $moments ), 'name' ) );
	}
}
