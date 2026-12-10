<?php
/**
 * The case's story for the client: what to celebrate, how long together,
 * the photos to compare and the order of the moments.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Domain;

use DateTimeImmutable;

defined( 'ABSPATH' ) || exit;

/**
 * Rules behind "our journey" (spec 37): pure functions over dates and
 * stage states, so they load without WordPress.
 */
final class Story {

	/** A finished stage is celebrated for this many days after it is done. */
	public const CHEER_DAYS = 14;

	/**
	 * The finished stage to celebrate: the one done last, within the last
	 * CHEER_DAYS days, unless the viewer has seen it celebrated already. Of
	 * two stages done the same day, the later stage.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages States by stage id, in the case's order.
	 * @param string                                                                                   $today  Y-m-d.
	 * @param string                                                                                   $seen   Key of the celebration the viewer saw last, or ''.
	 * @return array{stage:int, key:string}|null
	 */
	public static function cheer( array $stages, string $today, string $seen ): ?array {
		$best = null;

		foreach ( $stages as $number => $state ) {
			$done = $state['done'] ?? null;

			if ( StageStatus::Done->value !== $state['status'] || null === $done ) {
				continue;
			}

			$age = self::between( $done, $today );

			if ( null === $age || $age < 0 || $age > self::CHEER_DAYS ) {
				continue;
			}

			// Two stages done the same day: the later one in the case's order, which comes last here.
			if ( null === $best || $done >= $best['done'] ) {
				$best = array(
					'stage' => (int) $number,
					'done'  => $done,
				);
			}
		}

		if ( null === $best ) {
			return null;
		}

		$key = $best['stage'] . '@' . $best['done'];

		return $key === $seen ? null : array(
			'stage' => $best['stage'],
			'key'   => $key,
		);
	}

	/**
	 * Days together, counting the first day: 1 on the day the case starts.
	 *
	 * @param string $from  Y-m-d the case started.
	 * @param string $today Y-m-d.
	 * @return int At least 1.
	 */
	public static function days( string $from, string $today ): int {
		return max( 1, (int) self::between( $from, $today ) + 1 );
	}

	/**
	 * The first and the latest photo, for "before and after": the earliest
	 * taken and the latest taken, when they were taken on different days.
	 * Of photos taken the same day, the first given stands for "before" and
	 * the last given for "after".
	 *
	 * @template T of array{iso:string}
	 * @param array<int, T> $photos Photos in any order.
	 * @return array{before:T, after:T}|null
	 */
	public static function compare( array $photos ): ?array {
		$before = null;
		$after  = null;

		foreach ( $photos as $photo ) {
			if ( null === $before || $photo['iso'] < $before['iso'] ) {
				$before = $photo;
			}

			if ( null === $after || $photo['iso'] >= $after['iso'] ) {
				$after = $photo;
			}
		}

		if ( null === $before || null === $after || $before['iso'] === $after['iso'] ) {
			return null;
		}

		return array(
			'before' => $before,
			'after'  => $after,
		);
	}

	/**
	 * Moments oldest first. Moments of the same day keep the order they
	 * were given in, so a stage that finished comes before the next one
	 * that started.
	 *
	 * @template T of array{date:string}
	 * @param array<int, T> $moments Moments, each with a Y-m-d date.
	 * @return array<int, T>
	 */
	public static function in_order( array $moments ): array {
		$keyed = array();

		foreach ( array_values( $moments ) as $index => $moment ) {
			$keyed[] = array( $moment['date'], $index, $moment );
		}

		usort( $keyed, static fn( array $a, array $b ): int => array( $a[0], $a[1] ) <=> array( $b[0], $b[1] ) );

		return array_map( static fn( array $item ): array => $item[2], $keyed );
	}

	/**
	 * Whole days from one date to another.
	 *
	 * @param string $from Y-m-d.
	 * @param string $to   Y-m-d.
	 * @return int|null Negative when $to is earlier; null for a bad date.
	 */
	private static function between( string $from, string $to ): ?int {
		$start = DateTimeImmutable::createFromFormat( '!Y-m-d', substr( $from, 0, 10 ) );
		$end   = DateTimeImmutable::createFromFormat( '!Y-m-d', substr( $to, 0, 10 ) );

		if ( false === $start || false === $end ) {
			return null;
		}

		return (int) $start->diff( $end )->format( '%r%a' );
	}
}
