<?php
/**
 * Stage progress rules.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * The stages of a case and how they change.
 *
 * Each stage has its own status, so several stages can be in progress at
 * once (planning goes on while the neighbours sign). The case keeps one
 * "lead" stage for lists and email, derived from the statuses by lead().
 *
 * States are keyed by stage id: array{status:string, started:string|null, done:string|null, due:string|null},
 * where the dates are Y-m-d. The array is in the case's own order, which
 * the office can change (spec 42), so "before" and "after" always follow
 * the array, never the ids.
 */
final class StageProgress {

	/** Highest stage id a case can hold: ids are never reused, and the column is a tinyint. */
	public const MAX_ID = 250;

	/**
	 * Read "1:done,2:active,…" into statuses. Null when any part is not a
	 * stage id with a known status, or a stage appears twice. Whether the
	 * case has that stage is for the caller to check.
	 *
	 * @param string $raw Pairs separated by commas.
	 * @return array<int, StageStatus>|null
	 */
	public static function parse( string $raw ): ?array {
		$statuses = array();

		foreach ( explode( ',', $raw ) as $pair ) {
			if ( '' === trim( $pair ) ) {
				continue;
			}

			$parts  = explode( ':', $pair );
			$number = 2 === count( $parts ) && ctype_digit( $parts[0] ) ? (int) $parts[0] : 0;
			$status = 2 === count( $parts ) ? StageStatus::tryFrom( $parts[1] ) : null;

			if ( $number < 1 || $number > self::MAX_ID || null === $status || isset( $statuses[ $number ] ) ) {
				return null;
			}

			$statuses[ $number ] = $status;
		}

		return $statuses;
	}

	/**
	 * Give stages the statuses chosen for them, dating what started or
	 * finished today. Stages not listed keep their state.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages   Current states.
	 * @param array<int, StageStatus>                                                                  $statuses New statuses by stage.
	 * @param string                                                                                   $today    Y-m-d.
	 * @return array<int, array{status:string, started:string|null, done:string|null, due:string|null}>
	 */
	public static function set( array $stages, array $statuses, string $today ): array {
		foreach ( $statuses as $number => $status ) {
			if ( isset( $stages[ $number ] ) ) {
				$stages[ $number ] = self::with_status( $stages[ $number ], $status, $today );
			}
		}

		return $stages;
	}

	/**
	 * Move on to a stage: the stages before it in the case's order are done
	 * (those marked not relevant stay so), it is in progress, the stages
	 * after it have not started yet.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages Current states.
	 * @param int                                                                                      $stage  Stage id.
	 * @param string                                                                                   $today  Y-m-d.
	 * @return array<int, array{status:string, started:string|null, done:string|null, due:string|null}>
	 */
	public static function advance( array $stages, int $stage, string $today ): array {
		if ( ! isset( $stages[ $stage ] ) ) {
			return $stages;
		}

		$statuses = array();
		$before   = true;

		foreach ( array_keys( $stages ) as $number ) {
			if ( $number === $stage ) {
				$statuses[ $number ] = StageStatus::Active;
				$before              = false;
			} elseif ( StageStatus::Skipped->value !== $stages[ $number ]['status'] ) {
				$statuses[ $number ] = $before ? StageStatus::Done : StageStatus::Pending;
			}
		}

		return self::set( $stages, $statuses, $today );
	}

	/**
	 * Start a stage alongside the others: only that stage changes.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages Current states.
	 * @param int                                                                                      $stage  Stage id.
	 * @param string                                                                                   $today  Y-m-d.
	 * @return array<int, array{status:string, started:string|null, done:string|null, due:string|null}>
	 */
	public static function start( array $stages, int $stage, string $today ): array {
		return self::set( $stages, array( $stage => StageStatus::Active ), $today );
	}

	/**
	 * Stages in progress, in the case's order.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages States.
	 * @return int[]
	 */
	public static function active( array $stages ): array {
		return self::with( $stages, StageStatus::Active );
	}

	/**
	 * The case's lead stage: the furthest stage in progress; with none in
	 * progress, the first that has not started; with none left, the last
	 * one done; and the first stage for a case that has done nothing yet.
	 * "Furthest" and "first" follow the case's order.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages States.
	 * @return int
	 */
	public static function lead( array $stages ): int {
		$active  = self::active( $stages );
		$pending = self::with( $stages, StageStatus::Pending );
		$done    = self::with( $stages, StageStatus::Done );

		if ( array() !== $active ) {
			return $active[ count( $active ) - 1 ];
		}

		if ( array() !== $pending ) {
			return $pending[0];
		}

		if ( array() !== $done ) {
			return $done[ count( $done ) - 1 ];
		}

		return (int) ( array_key_first( $stages ) ?? 1 );
	}

	/**
	 * Is every stage either done or not relevant?
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages States.
	 * @return bool
	 */
	public static function finished( array $stages ): bool {
		return array() !== self::with( $stages, StageStatus::Done )
			&& array() === self::active( $stages )
			&& array() === self::with( $stages, StageStatus::Pending );
	}

	/**
	 * How far the case has come: stages done out of the stages that count.
	 * A stage marked not relevant counts in neither.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages States.
	 * @return array{done:int, total:int}
	 */
	public static function tally( array $stages ): array {
		return array(
			'done'  => count( self::with( $stages, StageStatus::Done ) ),
			'total' => count( $stages ) - count( self::with( $stages, StageStatus::Skipped ) ),
		);
	}

	/**
	 * Whole days a stage has been in progress, or null when it is not.
	 *
	 * @param array{status:string, started:string|null, done:string|null, due:string|null} $state One stage.
	 * @param string                                                                       $today Y-m-d.
	 * @return int|null
	 */
	public static function days_in( array $state, string $today ): ?int {
		if ( StageStatus::Active->value !== $state['status'] || null === $state['started'] ) {
			return null;
		}

		$from = strtotime( $state['started'] . ' 00:00:00 UTC' );
		$to   = strtotime( $today . ' 00:00:00 UTC' );

		return false === $from || false === $to ? null : max( 0, intdiv( $to - $from, 86400 ) );
	}

	/**
	 * Read "1:2027-01-31,2:,…" into due dates; an empty date clears it.
	 * Null when any part is not a stage number with a real date or nothing,
	 * or a stage appears twice.
	 *
	 * @param string $raw Pairs separated by commas.
	 * @return array<int, string|null>|null
	 */
	public static function parse_dues( string $raw ): ?array {
		$dues = array();

		foreach ( explode( ',', $raw ) as $pair ) {
			if ( '' === trim( $pair ) ) {
				continue;
			}

			$parts  = explode( ':', $pair );
			$number = 2 === count( $parts ) && ctype_digit( $parts[0] ) ? (int) $parts[0] : 0;
			$date   = 2 === count( $parts ) ? $parts[1] : 'x';

			if ( $number < 1 || $number > self::MAX_ID || array_key_exists( $number, $dues ) || ( '' !== $date && ! EntryValidator::is_date( $date ) ) ) {
				return null;
			}

			$dues[ $number ] = '' === $date ? null : $date;
		}

		return $dues;
	}

	/**
	 * Give stages their due dates. Stages not listed keep theirs.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages States.
	 * @param array<int, string|null>                                                                  $dues   Due date by stage, null for none.
	 * @return array<int, array{status:string, started:string|null, done:string|null, due:string|null}>
	 */
	public static function with_dues( array $stages, array $dues ): array {
		foreach ( $dues as $number => $due ) {
			if ( isset( $stages[ $number ] ) ) {
				$stages[ $number ]['due'] = $due;
			}
		}

		return $stages;
	}

	/**
	 * Is a stage past its due date and not finished? A stage done or not
	 * relevant is never late, and a stage without a due date never is.
	 *
	 * @param array{status:string, started:string|null, done:string|null, due:string|null} $state One stage.
	 * @param string                                                                       $today Y-m-d.
	 * @return bool
	 */
	public static function is_late( array $state, string $today ): bool {
		return null !== $state['due']
			&& $state['due'] < $today
			&& in_array( $state['status'], array( StageStatus::Pending->value, StageStatus::Active->value ), true );
	}

	/**
	 * Stages past their due date, in the case's order.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages States.
	 * @param string                                                                                   $today  Y-m-d.
	 * @return int[]
	 */
	public static function late( array $stages, string $today ): array {
		return array_keys( array_filter( $stages, static fn( array $state ): bool => self::is_late( $state, $today ) ) );
	}

	/**
	 * Stage ids with a status, in the case's order.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages States.
	 * @param StageStatus                                                                              $status Status.
	 * @return int[]
	 */
	private static function with( array $stages, StageStatus $status ): array {
		$numbers = array();

		foreach ( $stages as $number => $state ) {
			if ( $status->value === $state['status'] ) {
				$numbers[] = $number;
			}
		}

		return $numbers;
	}

	/**
	 * One stage with a new status. A stage that starts or finishes is
	 * dated today; dates already set are kept, so saving the same
	 * statuses again changes nothing. A stage back to "not started" loses
	 * its dates.
	 *
	 * @param array{status:string, started:string|null, done:string|null, due:string|null} $state  Current state.
	 * @param StageStatus                                                                  $status New status.
	 * @param string                                                                       $today  Y-m-d.
	 * @return array{status:string, started:string|null, done:string|null, due:string|null}
	 */
	private static function with_status( array $state, StageStatus $status, string $today ): array {
		$state['status'] = $status->value;

		switch ( $status ) {
			case StageStatus::Pending:
				$state['started'] = null;
				$state['done']    = null;
				break;
			case StageStatus::Active:
				$state['started'] ??= $today;
				$state['done']      = null;
				break;
			case StageStatus::Done:
				$state['started'] ??= $today;
				$state['done']    ??= $today;
				break;
			case StageStatus::Skipped:
				$state['done'] = null;
				break;
		}

		return $state;
	}
}
