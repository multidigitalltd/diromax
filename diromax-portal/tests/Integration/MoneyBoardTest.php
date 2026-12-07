<?php
/**
 * The money tab (spec 30): next payments, payments made, paying a
 * commitment, the client's view of both, and the greeting.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Integration;

use Diromax\Portal\Admin\Pages;
use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Domain\EntryStatus;
use Diromax\Portal\Portal\CaseView;
use Diromax\Portal\Service\Labels;
use Diromax\Portal\Service\MoneyBoard;
use Diromax\Portal\Service\PlanService;
use Diromax\Portal\Support\Clock;
use WP_Error;

final class MoneyBoardTest extends PortalTestCase {

	public function tear_down(): void {
		update_option( 'timezone_string', '' );
		parent::tear_down();
	}

	public function test_next_payments_merge_requests_commitments_and_the_plan_without_duplicates(): void {
		$manager = $this->manager();
		$case    = $this->case_for( $manager, $this->client() );

		$this->id_of( $this->app->ledger_service->add( $case, self::request( 'מקדמה', '2026-12-01', '40000' ), $manager ) );
		$this->id_of(
			$this->app->ledger_service->add(
				$case,
				array_merge(
					self::request( 'דרישה באיחור', '2026-11-10', '1000' ),
					array(
						'entry_date' => '2026-11-01',
						'pay_to'     => 'supplier',
						'payee'      => 'קבלן ראשי',
					)
				),
				$manager
			)
		);
		$this->id_of(
			$this->app->ledger_service->add(
				$case,
				self::expense(
					array(
						'status'      => 'committed',
						'description' => 'מודד',
						'amount'      => '5000',
					)
				),
				$manager
			)
		);

		$plan = new PlanService( $this->app );
		$this->id_of(
			$plan->add(
				$case,
				self::payment(
					'לפי תאריך',
					array(
						'trigger_on'   => 'date',
						'trigger_date' => '2026-12-15',
					)
				),
				$manager
			)
		);
		$sent = $this->id_of( $plan->add( $case, self::payment( 'נשלח כדרישה', array( 'trigger_on' => 'manual' ) ), $manager ) );
		$this->assertTrue( $plan->draft_now( $case, $sent, $manager ) );
		$this->id_of(
			$plan->approve(
				$case,
				$sent,
				array(
					'amount'      => '3000',
					'due_date'    => '2026-11-30',
					'description' => 'נשלח כדרישה',
					'notify'      => '',
				),
				$manager
			)
		);

		$board = ( new MoneyBoard( $this->app ) )->for_staff( $this->fresh( $case ) );

		$this->assertSame(
			array(
				array( 'request', 'דרישה באיחור', true ),
				array( 'commitment', 'מודד', false ),
				array( 'request', 'נשלח כדרישה', false ),
				array( 'request', 'מקדמה', false ),
				array( 'plan', 'לפי תאריך', false ),
			),
			array_map( static fn( array $item ): array => array( $item['kind'], $item['title'], $item['overdue'] ), $board['next'] ),
			'By date; a plan payment that became a request shows once, as the request.'
		);
		$this->assertSame( 100000 + 500000 + 300000 + 4000000 + 200000, $board['tiles']['next'] );
		$this->assertSame( array(), $board['done'], 'Nothing was paid yet.' );
	}

	public function test_payments_made_group_by_filter_and_leave_open_items_out(): void {
		$manager = $this->manager();
		$case    = $this->case_for( $manager, $this->client() );

		$this->id_of( $this->app->ledger_service->add( $case, self::expense( array( 'description' => 'אגרה' ) ), $manager ) );
		$voided = $this->id_of( $this->app->ledger_service->add( $case, self::expense( array( 'description' => 'נרשם בטעות' ) ), $manager ) );
		$this->assertTrue( $this->app->ledger_service->void( $case, $voided, 'כפילות', false, $manager ) );
		$request = $this->id_of( $this->app->ledger_service->add( $case, self::request( 'מקדמה', '2026-12-01', '40000' ), $manager ) );
		$this->id_of(
			$this->app->ledger_service->settle(
				$case,
				$request,
				array(
					'entry_date' => '2026-11-18',
					'method'     => 'transfer',
				),
				$manager
			)
		);
		$this->id_of( $this->app->ledger_service->add( $case, self::expense( array( 'status' => 'committed' ) ), $manager ) );

		$board  = ( new MoneyBoard( $this->app ) )->for_staff( $case );
		$groups = array_count_values( array_column( $board['done'], 'group' ) );
		ksort( $groups );

		$this->assertSame(
			array(
				'client'   => 1,
				'closed'   => 1,
				'supplier' => 1,
				'voided'   => 1,
			),
			$groups,
			'The settled request is kept for its filter; the commitment is not paid yet.'
		);
		$this->assertSame( array( 'commitment' ), array_column( $board['next'], 'kind' ) );
		$this->assertSame( 1230000, $board['tiles']['paid'] );
	}

	public function test_paying_a_commitment_records_the_day_and_moves_it_to_payments_made(): void {
		$manager = $this->manager();
		$client  = $this->client();
		$case    = $this->case_for( $manager, $client );
		$id      = $this->id_of(
			$this->app->ledger_service->add(
				$case,
				self::expense(
					array(
						'status' => 'committed',
						'notify' => '',
					)
				),
				$manager
			)
		);
		$this->assertSame( array(), $this->app->events->pending_for_case( $case->id ) );

		$this->assertSame( 'dx_forbidden', $this->error( $this->app->ledger_service->pay_commitment( $case, $id, '2026-11-18', false, $client ) )->get_error_code(), 'A client cannot.' );
		$this->assertSame( 'dx_forbidden', $this->error( $this->app->ledger_service->pay_commitment( $case, $id, '2026-11-18', false, $this->manager() ) )->get_error_code(), 'Nor a manager of another case.' );
		$this->assertSame( array( 'entry_date' => 'invalid' ), $this->error( $this->app->ledger_service->pay_commitment( $case, $id, '2026-11-20', false, $manager ) )->get_error_data()['fields'], 'Not in the future.' );
		$this->assertSame( array( 'entry_date' => 'invalid' ), $this->error( $this->app->ledger_service->pay_commitment( $case, $id, '2026-02-30', false, $manager ) )->get_error_data()['fields'] );
		$this->assertSame( EntryStatus::Committed, $this->app->ledger->find( $id )?->entry->status, 'Refused attempts change nothing.' );

		$this->assertTrue( $this->app->ledger_service->pay_commitment( $case, $id, '2026-11-18', true, $manager ) );

		$entry = $this->app->ledger->find( $id )?->entry;
		$this->assertSame( array( EntryStatus::Paid, '2026-11-18' ), array( $entry?->status, $entry?->entry_date ) );
		$summary = $this->app->case_service->summary( $case, false );
		$this->assertSame( array( 1230000, 0 ), array( $summary->cost_to_date, $summary->committed ) );
		$this->assertCount( 1, $this->app->events->pending_for_case( $case->id ), 'The client hears of it.' );

		$board = ( new MoneyBoard( $this->app ) )->for_staff( $case );
		$this->assertSame( array(), $board['next'] );
		$this->assertSame( array( 'supplier' ), array_column( $board['done'], 'group' ) );

		$this->assertSame( array( 'entry' => 'not_committed' ), $this->error( $this->app->ledger_service->pay_commitment( $case, $id, '2026-11-18', false, $manager ) )->get_error_data()['fields'], 'Paid once.' );
		$payment = $this->id_of(
			$this->app->ledger_service->add(
				$case,
				array_merge(
					self::request( 'מקדמה', '2026-12-01', '100' ),
					array(
						'type'   => 'payment',
						'method' => 'transfer',
					)
				),
				$manager
			)
		);
		$this->assertSame( array( 'entry' => 'not_committed' ), $this->error( $this->app->ledger_service->pay_commitment( $case, $payment, '2026-11-18', false, $manager ) )->get_error_data()['fields'], 'Only a commitment.' );
		$this->assertSame( 'dx_not_found', $this->error( $this->app->ledger_service->pay_commitment( $this->case_for( $manager ), $id, '2026-11-18', false, $manager ) )->get_error_code(), 'Not through another case.' );
	}

	public function test_the_client_sees_next_payments_and_payments_made_once(): void {
		$manager = $this->manager();
		$client  = $this->client();
		$case    = $this->case_for( $manager, $client );

		$request = $this->id_of( $this->app->ledger_service->add( $case, self::request( 'מקדמה', '2026-11-10', '40000' ), $manager ) );
		$this->id_of( $this->app->ledger_service->add( $case, self::request( 'תשלום שני', '2026-12-01', '20000' ), $manager ) );
		$this->id_of(
			$this->app->ledger_service->add(
				$case,
				self::expense(
					array(
						'status'      => 'committed',
						'description' => 'מודד',
					)
				),
				$manager
			)
		);
		$this->id_of(
			$this->app->ledger_service->add(
				$case,
				self::expense(
					array(
						'visible'     => '',
						'description' => 'פנימי',
					)
				),
				$manager
			)
		);
		$this->id_of(
			( new PlanService( $this->app ) )->add(
				$case,
				self::payment(
					'עם ההיתר',
					array(
						'trigger_on'   => 'date',
						'trigger_date' => '2027-01-10',
					)
				),
				$manager
			)
		);

		$view = ( new CaseView( $this->app ) )->build( $this->fresh( $case ), $client, 'finance' );
		$this->assertSame(
			array(
				array( 'מקדמה', 'לתשלום', 'req', true ),
				array( 'מודד', 'התחייבות', 'com', false ),
				array( 'תשלום שני', 'לתשלום', 'req', false ),
				array( 'עם ההיתר', 'מתוכנן', 'plan', false ),
			),
			array_map( static fn( array $item ): array => array( $item['title'], $item['chip'], $item['tone'], $item['overdue'] ), $view['next'] )
		);
		$this->assertNotContains( 'פנימי', array_column( $view['entries'], 'description' ), 'Hidden entries stay hidden.' );

		$this->id_of(
			$this->app->ledger_service->settle(
				$case,
				$request,
				array(
					'entry_date' => '2026-11-18',
					'method'     => 'transfer',
				),
				$manager
			)
		);
		$view = ( new CaseView( $this->app ) )->build( $this->fresh( $case ), $client, 'finance' );
		$done = array_values( array_filter( $view['entries'], static fn( array $row ): bool => 'done' === $row['group'] ) );

		$this->assertSame( array( 'מודד', 'תשלום שני', 'עם ההיתר' ), array_column( $view['next'], 'title' ) );
		$advance = array_values( array_filter( $view['entries'], static fn( array $row ): bool => 'מקדמה' === $row['description'] ) );
		$this->assertSame( array( array( '', false ), array( 'done', true ) ), self::sorted( array_map( static fn( array $row ): array => array( $row['group'], $row['positive'] ), $advance ) ), 'The payment is listed; the request it settled is not listed again.' );
		$this->assertCount( 1, array_filter( $done, static fn( array $row ): bool => 'מקדמה' === $row['description'] ) );
	}

	public function test_the_greeting_follows_the_hour_and_the_first_name(): void {
		$this->assertSame(
			array( 'לילה טוב, דנה', 'בוקר טוב, דנה', 'בוקר טוב, דנה', 'צהריים טובים, דנה', 'צהריים טובים, דנה', 'ערב טוב, דנה', 'ערב טוב, דנה', 'לילה טוב, דנה' ),
			array_map( static fn( int $hour ): string => Labels::greeting( $hour, 'דנה' ), array( 4, 5, 11, 12, 16, 17, 20, 21 ) )
		);
		$this->assertSame( 'בוקר טוב', Labels::greeting( 9, '' ), 'No name, no comma.' );

		$user = self::factory()->user->create( array( 'display_name' => 'Dana Levi' ) );
		$this->assertSame( 'Dana Levi', Labels::first_name( $user ) );
		update_user_meta( $user, 'first_name', 'דנה' );
		$this->assertSame( 'דנה', Labels::first_name( $user ) );
		$this->assertSame( '', Labels::first_name( 999999 ) );

		$this->assertSame( 10, $this->clock->hour(), 'UTC by default.' );
		update_option( 'timezone_string', 'Asia/Jerusalem' );
		$this->assertSame( 12, $this->clock->hour(), 'The site\'s time zone.' );
		$this->assertSame( 23, ( new Clock( self::NOW + 11 * HOUR_IN_SECONDS ) )->hour() );

		$manager = $this->manager();
		update_user_meta( $manager, 'first_name', 'יוסי' );
		wp_set_current_user( $manager );
		$this->assertSame( 'צהריים טובים, יוסי', ( new Pages( $this->app ) )->dashboard_data( $manager )['hello'] );
	}

	/**
	 * Pairs in a stable order.
	 *
	 * @param array<int, array{0:string, 1:bool}> $pairs Pairs.
	 * @return array<int, array{0:string, 1:bool}>
	 */
	private static function sorted( array $pairs ): array {
		sort( $pairs );

		return $pairs;
	}

	/**
	 * A payment request.
	 *
	 * @param string $description What for.
	 * @param string $due         Due date.
	 * @param string $amount      Shekels.
	 * @return array<string, string>
	 */
	private static function request( string $description, string $due, string $amount ): array {
		return array(
			'type'        => 'request',
			'entry_date'  => '2026-11-05',
			'due_date'    => $due,
			'amount'      => $amount,
			'description' => $description,
			'pay_to'      => 'diromax',
			'visible'     => '1',
			'notify'      => '',
		);
	}

	/**
	 * A plan payment of 2,000 ₪.
	 *
	 * @param string                $label     Label.
	 * @param array<string, string> $overrides Fields.
	 * @return array<string, string>
	 */
	private static function payment( string $label, array $overrides ): array {
		return array_merge(
			array(
				'label'        => $label,
				'trigger_on'   => 'stage',
				'stage'        => '2',
				'trigger_date' => '',
				'kind'         => 'fixed',
				'value'        => '2000',
				'pay_to'       => 'diromax',
				'payee'        => '',
				'days'         => '7',
			),
			$overrides
		);
	}

	/**
	 * The ID a service returned, checked to be a number.
	 *
	 * @param int|WP_Error $result Service result.
	 * @return int
	 */
	private function id_of( int|WP_Error $result ): int {
		$this->assertIsInt( $result, $result instanceof WP_Error ? $result->get_error_code() . ' ' . wp_json_encode( $result->get_error_data() ) : '' );

		return $result;
	}

	/**
	 * The error a service returned.
	 *
	 * @param bool|WP_Error $result Service result.
	 * @return WP_Error
	 */
	private function error( bool|WP_Error $result ): WP_Error {
		$this->assertInstanceOf( WP_Error::class, $result );

		return $result;
	}

	/**
	 * The case as stored now.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return CaseRecord
	 */
	private function fresh( CaseRecord $client_case ): CaseRecord {
		$found = $this->app->cases->find( $client_case->id );
		$this->assertNotNull( $found );

		return $found;
	}
}
