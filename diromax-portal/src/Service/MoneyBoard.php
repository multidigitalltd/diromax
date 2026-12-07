<?php
/**
 * The money of a case on one screen.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Service;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Data\LedgerRow;
use Diromax\Portal\Domain\CaseSummary;
use Diromax\Portal\Domain\EntryStatus;
use Diromax\Portal\Domain\EntryType;
use Diromax\Portal\Domain\PayTo;
use Diromax\Portal\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * The "כספים" tab (spec 30): what is still to be paid, and what was paid.
 * Nothing is stored here; it reads the ledger and the payment plan, so no
 * entry, request, plan payment or receipt changes or goes missing.
 *
 * Next payments: open payment requests, signed commitments not yet paid,
 * and plan payments not yet requested. A plan payment that became a request
 * shows once, as the request.
 *
 * Payments made: paid expenses, the client's payments and refunds. A settled
 * request is not listed again: the entry that settled it is. Settled
 * requests and voided entries are kept for the filters.
 *
 * @phpstan-type Next array{kind:string, key:string, when:string, overdue:bool, title:string, sub:string, chip:string, tone:string, amount:int, row:LedgerRow|null, plan:array<string, mixed>|null}
 */
final class MoneyBoard {

	/** Sort key of a plan payment with no date: after every dated one. */
	private const LATER = '9999-12-31';

	/**
	 * Constructor.
	 *
	 * @param Plugin $app Object graph.
	 */
	public function __construct( private readonly Plugin $app ) {}

	/**
	 * The board for staff: every entry, hidden ones too.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return array{tiles:array{budget:int, paid:int, next:int, left:int}, next:array<int, array<string, mixed>>, done:array<int, array{row:LedgerRow, group:string}>}
	 * @phpstan-return array{tiles:array{budget:int, paid:int, next:int, left:int}, next:list<Next>, done:list<array{row:LedgerRow, group:string}>}
	 */
	public function for_staff( CaseRecord $client_case ): array {
		$rows    = $this->app->ledger->for_case( $client_case->id, false );
		$summary = $this->app->case_service->summary( $client_case, false );
		$next    = array_merge( $this->next_from_ledger( $rows ), $this->next_from_plan( ( new PlanService( $this->app ) )->for_staff( $client_case )['rows'] ) );

		usort( $next, static fn( array $a, array $b ): int => array( $a['key'], $a['title'] ) <=> array( $b['key'], $b['title'] ) );

		return array(
			'tiles' => self::tiles( $summary, $next ),
			'next'  => $next,
			'done'  => self::done( $rows ),
		);
	}

	/**
	 * The four numbers at the top.
	 *
	 * @param CaseSummary                   $summary Case summary.
	 * @param array<int, array{amount:int}> $next    Next payments.
	 * @return array{budget:int, paid:int, next:int, left:int}
	 */
	public static function tiles( CaseSummary $summary, array $next ): array {
		return array(
			'budget' => $summary->budget,
			'paid'   => $summary->cost_to_date,
			'next'   => array_sum( array_column( $next, 'amount' ) ),
			'left'   => $summary->budget - $summary->cost_to_date - $summary->committed,
		);
	}

	/**
	 * Open requests and unpaid commitments.
	 *
	 * @param LedgerRow[] $rows Ledger.
	 * @return array<int, array<string, mixed>>
	 * @phpstan-return list<Next>
	 */
	private function next_from_ledger( array $rows ): array {
		$today = $this->app->clock->today();
		$list  = array();

		foreach ( $rows as $row ) {
			$entry = $row->entry;

			if ( $entry->voided ) {
				continue;
			}

			if ( EntryType::Request === $entry->type && EntryStatus::Open === $entry->status ) {
				$due    = (string) ( $entry->due_date ?? $entry->entry_date );
				$list[] = array(
					'kind'    => 'request',
					'key'     => $due,
					'when'    => Labels::date( $due ),
					'overdue' => $due < $today,
					'title'   => $entry->description,
					'sub'     => trim( ( PayTo::Supplier === $entry->pay_to ? __( 'הלקוח משלם לספק', 'diromax-portal' ) : __( 'הלקוח משלם לדירומקס', 'diromax-portal' ) ) . ( '' !== $entry->payee ? ' · ' . $entry->payee : '' ) ),
					'chip'    => __( 'דרישה נשלחה', 'diromax-portal' ),
					'tone'    => 'orange',
					'amount'  => $entry->total,
					'row'     => $row,
					'plan'    => null,
				);
			} elseif ( EntryType::Expense === $entry->type && EntryStatus::Committed === $entry->status ) {
				$due    = (string) ( $entry->due_date ?? $entry->entry_date );
				$list[] = array(
					'kind'    => 'commitment',
					'key'     => $due,
					'when'    => Labels::date( $due ),
					'overdue' => false,
					'title'   => $entry->description,
					'sub'     => $entry->payee,
					'chip'    => __( 'לשלם לספק', 'diromax-portal' ),
					'tone'    => 'teal',
					'amount'  => $entry->total,
					'row'     => $row,
					'plan'    => null,
				);
			}
		}

		return $list;
	}

	/**
	 * Plan payments not yet requested: planned, or a draft waiting for approval.
	 *
	 * @param array<int, array<string, mixed>> $plan Plan rows for staff.
	 * @return array<int, array<string, mixed>>
	 * @phpstan-return list<Next>
	 */
	private function next_from_plan( array $plan ): array {
		$list = array();

		foreach ( $plan as $payment ) {
			if ( ! in_array( $payment['state'], array( 'planned', 'draft' ), true ) ) {
				continue;
			}

			$dated  = 'date' === $payment['trigger_on'] && '' !== (string) $payment['trigger_date'];
			$list[] = array(
				'kind'    => 'plan',
				'key'     => $dated ? (string) $payment['trigger_date'] : self::LATER . sprintf( '-%02d', (int) $payment['stage'] ),
				'when'    => (string) $payment['when'],
				'overdue' => false,
				'title'   => (string) $payment['label'],
				'sub'     => 'supplier' === $payment['pay_to'] ? (string) $payment['payee'] : __( 'לדירומקס', 'diromax-portal' ),
				'chip'    => 'draft' === $payment['state'] ? __( 'טיוטה לאישור', 'diromax-portal' ) : __( 'מתוכנן', 'diromax-portal' ),
				'tone'    => 'draft' === $payment['state'] ? 'orange' : 'blue',
				'amount'  => (int) $payment['amount'],
				'row'     => null,
				'plan'    => $payment,
			);
		}

		return $list;
	}

	/**
	 * Payments made, newest first, each with the filter it belongs to:
	 * supplier (paid expenses), client (payments and refunds), closed
	 * (settled requests) or voided.
	 *
	 * @param LedgerRow[] $rows Ledger, newest first.
	 * @return array<int, array{row:LedgerRow, group:string}>
	 * @phpstan-return list<array{row:LedgerRow, group:string}>
	 */
	public static function done( array $rows ): array {
		$list = array();

		foreach ( $rows as $row ) {
			$entry = $row->entry;
			$group = match ( true ) {
				$entry->voided                                                                 => 'voided',
				EntryType::Request === $entry->type && EntryStatus::Paid === $entry->status    => 'closed',
				EntryType::Expense === $entry->type && EntryStatus::Paid === $entry->status    => 'supplier',
				EntryType::Payment === $entry->type, EntryType::Refund === $entry->type        => 'client',
				default                                                                        => '',
			};

			if ( '' !== $group ) {
				$list[] = array(
					'row'   => $row,
					'group' => $group,
				);
			}
		}

		return $list;
	}
}
