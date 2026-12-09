<?php
/**
 * The property's value as it grows: estimates over time.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Domain;

use DateTimeImmutable;

defined( 'ABSPATH' ) || exit;

/**
 * Rules for the property value estimates (spec 38): what an estimate holds,
 * how much the value grew, and where each estimate sits on the chart.
 *
 * Pure: no WordPress, no database. Dates are Y-m-d; amounts are agorot.
 *
 * @phpstan-type ValueFields array{valued_on:string, amount:int, source:string, note:string, visible:bool}
 * @phpstan-type Estimate array{valued_on:string, amount:int}
 */
final class PropertyValue {

	/** Longest texts, in characters. */
	public const MAX_SOURCE = 120;
	public const MAX_NOTE   = 300;

	/** Estimates a case holds: the page lists them all, so there is a ceiling. */
	public const MAX_ESTIMATES = 100;

	/** Ticks on the value axis, about. */
	private const TICKS = 4;

	/**
	 * Check an estimate: a date not after today, an amount above zero, who
	 * estimated it, a note, and whether the client sees it.
	 *
	 * @param array<string, string> $input valued_on, amount, source, note, visible.
	 * @param string                $today Today.
	 * @return array{fields:ValueFields|null, errors:array<string, string>}
	 */
	public static function estimate( array $input, string $today ): array {
		$errors = array();
		$date   = trim( $input['valued_on'] ?? '' );
		$amount = Money::parse( $input['amount'] ?? '' );
		$source = Text::line( $input['source'] ?? '' );
		$note   = Text::line( $input['note'] ?? '' );

		if ( '' === $date ) {
			$errors['valued_on'] = 'required';
		} elseif ( null === self::day( $date ) ) {
			$errors['valued_on'] = 'date';
		} elseif ( $date > $today ) {
			$errors['valued_on'] = 'future';
		}

		if ( '' === trim( $input['amount'] ?? '' ) ) {
			$errors['amount'] = 'required';
		} elseif ( null === $amount || $amount <= 0 ) {
			$errors['amount'] = 'invalid';
		}

		if ( Text::length( $source ) > self::MAX_SOURCE ) {
			$errors['source'] = 'too_long';
		}

		if ( Text::length( $note ) > self::MAX_NOTE ) {
			$errors['note'] = 'too_long';
		}

		if ( array() !== $errors || null === $amount ) {
			return array(
				'fields' => null,
				'errors' => $errors,
			);
		}

		return array(
			'fields' => array(
				'valued_on' => $date,
				'amount'    => $amount,
				'source'    => $source,
				'note'      => $note,
				'visible'   => '1' === ( $input['visible'] ?? '' ),
			),
			'errors' => array(),
		);
	}

	/**
	 * How much the value grew from the first estimate to the latest. Of
	 * estimates on the same day, the last given counts.
	 *
	 * @template T of Estimate
	 * @param array<int, T> $estimates Estimates, oldest first.
	 * @return array{first:T, latest:T, change:int, percent:int}|null Null without estimates.
	 */
	public static function growth( array $estimates ): ?array {
		if ( array() === $estimates ) {
			return null;
		}

		$first  = $estimates[ array_key_first( $estimates ) ];
		$latest = $estimates[ array_key_last( $estimates ) ];
		$change = $latest['amount'] - $first['amount'];

		return array(
			'first'   => $first,
			'latest'  => $latest,
			'change'  => $change,
			'percent' => $first['amount'] > 0 ? (int) round( $change * 100 / $first['amount'] ) : 0,
		);
	}

	/**
	 * Where each estimate sits on the chart, and the value axis. Positions
	 * are fractions from 0 to 1: across, the first day is 0 and the latest
	 * 1; up, the lowest tick is 0 and the highest 1. The axis is round
	 * numbers around the values, so a rise shows as a rise without starting
	 * from zero.
	 *
	 * @template T of Estimate
	 * @param array<int, T> $estimates Estimates, oldest first.
	 * @return array{points:array<int, array{estimate:T, x:float, y:float}>, ticks:array<int, array{amount:int, y:float}>}
	 */
	public static function chart( array $estimates ): array {
		$estimates = array_values( $estimates );

		if ( array() === $estimates ) {
			return array(
				'points' => array(),
				'ticks'  => array(),
			);
		}

		$amounts = array_column( $estimates, 'amount' );
		$axis    = self::axis( min( $amounts ), max( $amounts ) );
		$span    = $axis['high'] - $axis['low'];
		$start   = self::day( $estimates[0]['valued_on'] );
		$end     = self::day( $estimates[ count( $estimates ) - 1 ]['valued_on'] );
		$days    = null !== $start && null !== $end ? (int) $start->diff( $end )->format( '%a' ) : 0;
		$points  = array();

		foreach ( $estimates as $index => $estimate ) {
			$day = self::day( $estimate['valued_on'] );

			if ( $days > 0 && null !== $start && null !== $day ) {
				$x = (int) $start->diff( $day )->format( '%a' ) / $days;
			} else {
				$x = count( $estimates ) > 1 ? $index / ( count( $estimates ) - 1 ) : 0.5;
			}

			$points[] = array(
				'estimate' => $estimate,
				'x'        => round( $x, 4 ),
				'y'        => round( ( $estimate['amount'] - $axis['low'] ) / $span, 4 ),
			);
		}

		$ticks = array();

		for ( $amount = $axis['low']; $amount <= $axis['high']; $amount += $axis['step'] ) {
			$ticks[] = array(
				'amount' => $amount,
				'y'      => round( ( $amount - $axis['low'] ) / $span, 4 ),
			);
		}

		return array(
			'points' => $points,
			'ticks'  => $ticks,
		);
	}

	/**
	 * A short amount for an axis: "2.4 מ׳" for millions, "850 א׳" for
	 * thousands, whole shekels below that.
	 *
	 * @param int $agorot Amount.
	 * @return string
	 */
	public static function compact( int $agorot ): string {
		$shekels = intdiv( $agorot, 100 );

		if ( $shekels >= 1000000 ) {
			return self::trimmed( $shekels / 1000000 ) . ' מ׳';
		}

		if ( $shekels >= 1000 ) {
			return self::trimmed( $shekels / 1000 ) . ' א׳';
		}

		return number_format( $shekels );
	}

	/**
	 * Round numbers around the values: a step of 1, 2, 2.5 or 5 times a
	 * power of ten, about TICKS of them, with some room above and below.
	 *
	 * @param int $low  Lowest amount.
	 * @param int $high Highest amount.
	 * @return array{low:int, high:int, step:int}
	 */
	private static function axis( int $low, int $high ): array {
		$room = max( (int) round( ( $high - $low ) * 0.15 ), (int) round( $high * 0.05 ), 100 );
		$from = max( 0, $low - $room );
		$to   = $high + $room;
		$raw  = ( $to - $from ) / self::TICKS;
		$tens = 10 ** (int) floor( log10( $raw ) );
		$step = $tens;

		foreach ( array( 1, 2, 2.5, 5, 10 ) as $factor ) {
			if ( $raw <= $factor * $tens ) {
				$step = $factor * $tens;
				break;
			}
		}

		$step = max( 1, (int) round( $step ) );

		return array(
			'low'  => intdiv( $from, $step ) * $step,
			'high' => (int) ceil( $to / $step ) * $step,
			'step' => $step,
		);
	}

	/**
	 * A number with at most two decimals, without trailing zeros.
	 *
	 * @param float $number Number.
	 * @return string
	 */
	private static function trimmed( float $number ): string {
		return rtrim( rtrim( number_format( $number, 2, '.', ',' ), '0' ), '.' );
	}

	/**
	 * A Y-m-d date, or null.
	 *
	 * @param string $date Text.
	 * @return DateTimeImmutable|null
	 */
	private static function day( string $date ): ?DateTimeImmutable {
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );

		return false !== $parsed && $parsed->format( 'Y-m-d' ) === $date ? $parsed : null;
	}
}
