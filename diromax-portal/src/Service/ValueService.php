<?php
/**
 * Property value estimates: staff record them, the client sees the value grow.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Service;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Domain\CaseStatus;
use Diromax\Portal\Domain\Money;
use Diromax\Portal\Domain\PropertyValue;
use Diromax\Portal\Plugin;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Estimates of what the property is worth (spec 38). Staff of the case add,
 * change and delete them; the client sees the ones marked visible, as the
 * value then and now and a chart.
 *
 * @phpstan-import-type ValueRow from \Diromax\Portal\Data\ValueRepository
 * @phpstan-type ClientPoint array{date:string, iso:string, amount:string, source:string, note:string, x:float, y:float}
 * @phpstan-type ClientValue array{now:string, now_date:string, first:string, first_date:string, change:string, percent:int, grew:bool, points:array<int, ClientPoint>, ticks:array<int, array{label:string, y:float}>}
 */
final class ValueService {

	/**
	 * Constructor.
	 *
	 * @param Plugin $app Services.
	 */
	public function __construct( private readonly Plugin $app ) {}

	/**
	 * Record an estimate.
	 *
	 * @param CaseRecord            $client_case Case.
	 * @param array<string, string> $input       valued_on, amount, source, note, visible, notify.
	 * @param int                   $actor       Acting user.
	 * @return int|WP_Error New estimate.
	 */
	public function add( CaseRecord $client_case, array $input, int $actor ): int|WP_Error {
		$refused = $this->refused( $client_case, $actor );

		if ( null !== $refused ) {
			return $refused;
		}

		$checked = PropertyValue::estimate( $input, $this->app->clock->today() );

		if ( null === $checked['fields'] ) {
			return Errors::invalid( $checked['errors'] );
		}

		// The page lists every estimate; past the ceiling, newer ones would drop out of it.
		if ( $this->app->valuations->count_for_case( $client_case->id ) >= PropertyValue::MAX_ESTIMATES ) {
			return Errors::invalid( array( 'valued_on' => 'too_many' ) );
		}

		$id = $this->app->valuations->insert( $client_case->id, $checked['fields'], $actor, $this->app->clock->mysql() );

		if ( 0 === $id ) {
			return Errors::storage();
		}

		$this->app->audit->record( 'value.added', $client_case->id, 'valuation', $id, array( 'amount' => $checked['fields']['amount'] ), $this->app->clock->mysql() );
		$this->announce( $client_case, $id, $checked['fields']['visible'], $input );

		return $id;
	}

	/**
	 * Change an estimate.
	 *
	 * @param CaseRecord            $client_case Case.
	 * @param int                   $id          Estimate.
	 * @param array<string, string> $input       valued_on, amount, source, note, visible, notify.
	 * @param int                   $actor       Acting user.
	 * @return true|WP_Error
	 */
	public function update( CaseRecord $client_case, int $id, array $input, int $actor ): bool|WP_Error {
		$refused = $this->refused( $client_case, $actor );

		if ( null !== $refused ) {
			return $refused;
		}

		if ( null === $this->estimate( $client_case, $id ) ) {
			return Errors::not_found();
		}

		$checked = PropertyValue::estimate( $input, $this->app->clock->today() );

		if ( null === $checked['fields'] ) {
			return Errors::invalid( $checked['errors'] );
		}

		if ( ! $this->app->valuations->update( $id, $checked['fields'], $this->app->clock->mysql() ) ) {
			return Errors::storage();
		}

		$this->app->audit->record( 'value.updated', $client_case->id, 'valuation', $id, array( 'amount' => $checked['fields']['amount'] ), $this->app->clock->mysql() );
		$this->announce( $client_case, $id, $checked['fields']['visible'], $input );

		return true;
	}

	/**
	 * Delete an estimate.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param int        $id          Estimate.
	 * @param int        $actor       Acting user.
	 * @return true|WP_Error
	 */
	public function delete( CaseRecord $client_case, int $id, int $actor ): bool|WP_Error {
		$refused = $this->refused( $client_case, $actor );

		if ( null !== $refused ) {
			return $refused;
		}

		$estimate = $this->estimate( $client_case, $id );

		if ( null === $estimate ) {
			return Errors::not_found();
		}

		$this->app->valuations->delete( $id );
		$this->app->audit->record( 'value.deleted', $client_case->id, 'valuation', $id, array( 'amount' => $estimate['amount'] ), $this->app->clock->mysql() );

		return true;
	}

	/**
	 * Every estimate of the case, oldest first, for staff.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return array{rows:array<int, ValueRow>, growth:array{first:ValueRow, latest:ValueRow, change:int, percent:int}|null}
	 */
	public function for_staff( CaseRecord $client_case ): array {
		$rows = $this->app->valuations->for_case( $client_case->id, false );

		return array(
			'rows'   => $rows,
			'growth' => PropertyValue::growth( $rows ),
		);
	}

	/**
	 * The value as the client sees it: then and now, the rise, and the
	 * chart. Null when no estimate is shown to the client.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return ClientValue|null
	 */
	public function for_client( CaseRecord $client_case ): ?array {
		$rows   = $this->app->valuations->for_case( $client_case->id, true );
		$growth = PropertyValue::growth( $rows );

		if ( null === $growth ) {
			return null;
		}

		$chart = PropertyValue::chart( $rows );

		return array(
			'now'        => Money::format( $growth['latest']['amount'] ),
			'now_date'   => Labels::date( $growth['latest']['valued_on'] ),
			'first'      => Money::format( $growth['first']['amount'] ),
			'first_date' => Labels::date( $growth['first']['valued_on'] ),
			'change'     => Money::format( abs( $growth['change'] ) ),
			'percent'    => abs( $growth['percent'] ),
			'grew'       => $growth['change'] > 0,
			'points'     => array_map(
				static fn( array $point ): array => array(
					'date'   => Labels::date( $point['estimate']['valued_on'] ),
					'iso'    => $point['estimate']['valued_on'],
					'amount' => Money::format( $point['estimate']['amount'] ),
					'source' => $point['estimate']['source'],
					'note'   => $point['estimate']['note'],
					'x'      => $point['x'],
					'y'      => $point['y'],
				),
				$chart['points']
			),
			'ticks'      => array_map(
				static fn( array $tick ): array => array(
					'label' => PropertyValue::compact( $tick['amount'] ),
					'y'     => $tick['y'],
				),
				$chart['ticks']
			),
		);
	}

	/**
	 * Tell the client of an estimate shown to them, when staff asked to.
	 *
	 * @param CaseRecord            $client_case Case.
	 * @param int                   $id          Estimate.
	 * @param bool                  $shown       Shown to the client.
	 * @param array<string, string> $input       Form input, with notify.
	 */
	private function announce( CaseRecord $client_case, int $id, bool $shown, array $input ): void {
		if ( $shown && '1' === ( $input['notify'] ?? '' ) ) {
			$this->app->notifier->enqueue( $client_case->id, 'value_added', $id, false );
		}
	}

	/**
	 * Why the actor may not change this case's estimates now, if they may not.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param int        $actor       Acting user.
	 * @return WP_Error|null
	 */
	private function refused( CaseRecord $client_case, int $actor ): ?WP_Error {
		if ( ! $this->app->policy->can_manage_case( $actor, $client_case ) ) {
			return Errors::forbidden();
		}

		return CaseStatus::Closed === $client_case->status ? Errors::closed() : null;
	}

	/**
	 * An estimate of this case.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param int        $id          Estimate.
	 * @return ValueRow|null
	 */
	private function estimate( CaseRecord $client_case, int $id ): ?array {
		$estimate = $this->app->valuations->find( $id );

		return null !== $estimate && $estimate['case_id'] === $client_case->id ? $estimate : null;
	}
}
