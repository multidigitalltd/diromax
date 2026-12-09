<?php
/**
 * The week of the weekly email (spec 39): Friday to Friday, local time,
 * never sent on Saturday.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use Diromax\Portal\Domain\WeekWindow;
use PHPUnit\Framework\TestCase;

final class WeekWindowTest extends TestCase {

	/**
	 * A local moment in Jerusalem.
	 *
	 * @param string $when Y-m-d H:i.
	 * @return \DateTimeImmutable
	 */
	private static function local( string $when ): \DateTimeImmutable {
		return new \DateTimeImmutable( $when, new \DateTimeZone( 'Asia/Jerusalem' ) );
	}

	/**
	 * A window as two local times.
	 *
	 * @param array{0:\DateTimeImmutable, 1:\DateTimeImmutable} $window Window.
	 * @return array{0:string, 1:string}
	 */
	private static function show( array $window ): array {
		return array( $window[0]->format( 'Y-m-d H:i' ), $window[1]->format( 'Y-m-d H:i' ) );
	}

	public function test_on_friday_the_week_that_just_ended_is_the_last(): void {
		// 2026-12-11 is a Friday.
		$this->assertSame( array( '2026-12-04 00:00', '2026-12-11 00:00' ), self::show( WeekWindow::last( self::local( '2026-12-11 09:00' ) ) ) );
	}

	public function test_later_in_the_week_the_last_week_stays_the_same(): void {
		foreach ( array( '2026-12-12 10:00', '2026-12-13 09:00', '2026-12-17 23:59' ) as $when ) {
			$this->assertSame( array( '2026-12-04 00:00', '2026-12-11 00:00' ), self::show( WeekWindow::last( self::local( $when ) ) ), $when );
		}

		$this->assertSame( array( '2026-12-11 00:00', '2026-12-18 00:00' ), self::show( WeekWindow::last( self::local( '2026-12-18 00:00' ) ) ) );
	}

	public function test_the_week_so_far_starts_on_the_latest_friday(): void {
		$this->assertSame( array( '2026-12-11 00:00', '2026-12-16 14:30' ), self::show( WeekWindow::current( self::local( '2026-12-16 14:30' ) ) ) );
		$this->assertSame( array( '2026-12-11 00:00', '2026-12-11 08:00' ), self::show( WeekWindow::current( self::local( '2026-12-11 08:00' ) ) ) );
	}

	public function test_a_week_across_the_clock_change_still_ends_at_midnight(): void {
		// Israel leaves summer time on Sunday 2026-10-25.
		$this->assertSame( array( '2026-10-23 00:00', '2026-10-30 00:00' ), self::show( WeekWindow::last( self::local( '2026-10-30 09:00' ) ) ) );
	}

	public function test_no_weekly_email_on_saturday(): void {
		$this->assertTrue( WeekWindow::sends_on( self::local( '2026-12-11 09:00' ) ) );
		$this->assertFalse( WeekWindow::sends_on( self::local( '2026-12-12 09:00' ) ) );
		$this->assertTrue( WeekWindow::sends_on( self::local( '2026-12-13 09:00' ) ) );
	}

	public function test_days_after_the_week(): void {
		$end = self::local( '2026-12-11 00:00' );

		$this->assertSame( 0, WeekWindow::days_after( $end, self::local( '2026-12-11 09:00' ) ) );
		$this->assertSame( 2, WeekWindow::days_after( $end, self::local( '2026-12-13 09:00' ) ) );
		$this->assertSame( 0, WeekWindow::days_after( $end, self::local( '2026-12-10 09:00' ) ) );
	}
}
