<?php
/**
 * The line of the day on the client's case page.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Domain;

use DateTimeImmutable;
use DateTimeZone;

defined( 'ABSPATH' ) || exit;

/**
 * Orders the office's lines for a day (spec 35.2, 36): the same first line
 * all day, the next line first the next day, and cases start at different
 * lines so two clients do not always read the same one.
 */
final class Motivation {

	/**
	 * Seconds in a day; the domain loads without WordPress.
	 */
	private const DAY = 86400;

	/**
	 * The line for a day.
	 *
	 * @param array<int, string> $lines Lines to pick from.
	 * @param string             $today Date, Y-m-d.
	 * @param string             $seed  What sets the first line (the case's public ID).
	 * @return string The line, or '' when there are none.
	 */
	public static function of_the_day( array $lines, string $today, string $seed ): string {
		return self::from_today( $lines, $today, $seed )[0] ?? '';
	}

	/**
	 * All the lines, in their order, starting from the line for a day: the
	 * notes on the case page take turns in this order (spec 36).
	 *
	 * @param array<int, string> $lines Lines.
	 * @param string             $today Date, Y-m-d.
	 * @param string             $seed  What sets the first line (the case's public ID).
	 * @return array<int, string>
	 */
	public static function from_today( array $lines, string $today, string $seed ): array {
		$lines = array_values( $lines );

		if ( array() === $lines ) {
			return array();
		}

		$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $today, new DateTimeZone( 'UTC' ) );
		$day   = false === $date ? 0 : intdiv( $date->getTimestamp(), self::DAY );
		$first = ( $day + crc32( $seed ) ) % count( $lines );

		return array_merge( array_slice( $lines, $first ), array_slice( $lines, 0, $first ) );
	}
}
