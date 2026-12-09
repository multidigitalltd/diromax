<?php
/**
 * The week of the weekly email.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Weeks run from Friday at midnight to the next Friday at midnight, in the
 * site's time zone, and the email about a week goes out on the Friday it
 * ends (spec 39). Not on Saturday: a Friday the site missed is caught up
 * on Sunday.
 *
 * Pure: no WordPress, no database. Times are local, in the zone they come in.
 */
final class WeekWindow {

	/** The day weeks end and the email goes out, ISO-8601 (5 = Friday). */
	public const SEND_DAY = 5;

	/** The day no weekly email goes out, ISO-8601 (6 = Saturday). */
	public const REST_DAY = 6;

	/**
	 * The last full week before a moment: from the Friday before the latest
	 * Friday to that Friday, both at midnight.
	 *
	 * @param \DateTimeImmutable $local Now, local.
	 * @return array{0:\DateTimeImmutable, 1:\DateTimeImmutable} From (inclusive) and to (exclusive).
	 */
	public static function last( \DateTimeImmutable $local ): array {
		$end = self::latest_friday( $local );

		return array( $end->modify( '-7 days' ), $end );
	}

	/**
	 * The week so far: from the latest Friday at midnight to now.
	 *
	 * @param \DateTimeImmutable $local Now, local.
	 * @return array{0:\DateTimeImmutable, 1:\DateTimeImmutable} From (inclusive) and to (exclusive).
	 */
	public static function current( \DateTimeImmutable $local ): array {
		return array( self::latest_friday( $local ), $local );
	}

	/**
	 * Is the weekly email sent on this day?
	 *
	 * @param \DateTimeImmutable $local Now, local.
	 * @return bool
	 */
	public static function sends_on( \DateTimeImmutable $local ): bool {
		return self::REST_DAY !== (int) $local->format( 'N' );
	}

	/**
	 * Whole days from the end of a week to a moment.
	 *
	 * @param \DateTimeImmutable $end   End of the week.
	 * @param \DateTimeImmutable $local Now, local.
	 * @return int
	 */
	public static function days_after( \DateTimeImmutable $end, \DateTimeImmutable $local ): int {
		return max( 0, (int) $end->diff( $local )->format( '%r%a' ) );
	}

	/**
	 * Midnight of the latest Friday, today included.
	 *
	 * @param \DateTimeImmutable $local Now, local.
	 * @return \DateTimeImmutable
	 */
	private static function latest_friday( \DateTimeImmutable $local ): \DateTimeImmutable {
		$day  = $local->setTime( 0, 0 );
		$back = ( (int) $day->format( 'N' ) - self::SEND_DAY + 7 ) % 7;

		return $day->modify( '-' . $back . ' days' );
	}
}
