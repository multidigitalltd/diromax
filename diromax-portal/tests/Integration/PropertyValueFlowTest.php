<?php
/**
 * The property's value (spec 38): staff record estimates, the client sees
 * the value then and now, the rise, and a chart; an email when asked.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Integration;

use Diromax\Portal\Admin\Pages;
use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Data\Schema;
use Diromax\Portal\Domain\MemberRole;
use Diromax\Portal\Domain\PropertyValue;
use Diromax\Portal\Portal\CaseView;
use Diromax\Portal\Service\MailItems;
use Diromax\Portal\Service\ValueService;
use WP_Error;

final class PropertyValueFlowTest extends PortalTestCase {

	/**
	 * An estimate form.
	 *
	 * @param string $date    Y-m-d.
	 * @param string $amount  Shekels.
	 * @param bool   $visible Shown to the client.
	 * @param bool   $notify  Email the client.
	 * @return array<string, string>
	 */
	private static function form( string $date, string $amount, bool $visible = true, bool $notify = false ): array {
		return array(
			'valued_on' => $date,
			'amount'    => $amount,
			'source'    => 'שמאי מקרקעין',
			'note'      => '',
			'visible'   => $visible ? '1' : '',
			'notify'    => $notify ? '1' : '',
		);
	}

	/**
	 * A case with a manager and a client.
	 *
	 * @return array{0:CaseRecord, 1:int, 2:int} Case, manager, client.
	 */
	private function family(): array {
		$manager = $this->manager();
		$client  = $this->client();

		return array( $this->case_for( $manager, $client ), $manager, $client );
	}

	/**
	 * The case page as a user gets it.
	 *
	 * @param CaseRecord $record Case.
	 * @param int        $viewer Viewer.
	 * @return string
	 */
	private function page( CaseRecord $record, int $viewer ): string {
		wp_set_current_user( $viewer );
		$view           = ( new CaseView( $this->app ) )->build( $record, $viewer, 'finance' );
		$view['self']   = 'https://example.org/portal/case/x/';
		$view['notice'] = null;
		$view['hello']  = 'בוקר טוב, משפחת כהן';
		$view['export'] = 'https://example.org/portal/export/';

		ob_start();
		include DX_PORTAL_DIR . 'templates/portal/case.php';

		return (string) ob_get_clean();
	}

	public function test_the_client_sees_the_value_grow_from_the_first_estimate(): void {
		[ $case, $manager, $client ] = $this->family();
		$service                     = new ValueService( $this->app );

		$this->assertIsInt( $service->add( $case, self::form( '2026-07-01', '2,400,000' ), $manager ) );
		$this->assertIsInt( $service->add( $case, self::form( '2026-09-01', '2,800,000', false ), $manager ) );
		$this->assertIsInt( $service->add( $case, self::form( '2026-11-10', '3,150,000 ₪' ), $manager ) );

		$value = $service->for_client( $case );
		$this->assertIsArray( $value );
		$this->assertSame( '3,150,000 ₪', $value['now'] );
		$this->assertSame( '10.11.2026', $value['now_date'] );
		$this->assertSame( '01.07.2026', $value['first_date'] );
		$this->assertSame( '750,000 ₪', $value['change'] );
		$this->assertSame( 31, $value['percent'] );
		$this->assertTrue( $value['grew'] );
		$this->assertCount( 2, $value['points'], 'The internal estimate is not on the chart.' );
		$this->assertCount( 3, $service->for_staff( $case )['rows'], 'Staff see every estimate.' );

		$html = $this->page( $case, $client );
		$this->assertStringContainsString( 'שווי הנכס', $html );
		$this->assertStringContainsString( 'שווי מוערך היום', $html );
		$this->assertStringContainsString( 'dxp-vchart', $html );
		$this->assertStringContainsString( '<span class="dxp-num">750,000 ₪</span>', $html );
		$this->assertStringContainsString( '<span class="dxp-num">31%</span>', $html );
		$this->assertStringContainsString( 'aria-label="10.11.2026: 3,150,000 ₪, שמאי מקרקעין"', $html, 'Each point is named for a screen reader and the keyboard.' );
		$this->assertStringContainsString( 'כל ההערכות', $html, 'The numbers are in a table too.' );
		$this->assertStringNotContainsString( '2,800,000', $html );
	}

	public function test_one_estimate_shows_the_value_without_a_chart_and_none_shows_nothing(): void {
		[ $case, $manager, $client ] = $this->family();
		$service                     = new ValueService( $this->app );

		$this->assertStringNotContainsString( 'dxp-value', $this->page( $case, $client ) );
		$this->assertNull( $service->for_client( $case ) );

		$this->assertIsInt( $service->add( $case, self::form( '2026-07-01', '2,400,000', false ), $manager ) );
		$this->assertNull( $service->for_client( $case ), 'Only internal estimates: nothing for the client.' );

		$this->assertIsInt( $service->add( $case, self::form( '2026-08-01', '2,500,000' ), $manager ) );
		$html = $this->page( $case, $client );
		$this->assertStringContainsString( 'לפי הערכה מ-01.08.2026', $html );
		$this->assertStringContainsString( '2,500,000 ₪', $html );
		$this->assertStringNotContainsString( 'dxp-vchart', $html );
	}

	public function test_only_the_case_staff_change_estimates(): void {
		[ $case, $manager, $client ] = $this->family();
		$service                     = new ValueService( $this->app );
		$id                          = $service->add( $case, self::form( '2026-07-01', '2,400,000' ), $manager );
		$this->assertIsInt( $id );

		$partner = $this->client();
		$this->app->members->upsert( $case->id, $partner, MemberRole::Partner, true, $this->clock->mysql() );

		foreach ( array( $client, $partner, $this->manager(), $this->client() ) as $intruder ) {
			$this->assertSame( 'dx_forbidden', self::code( $service->add( $case, self::form( '2026-08-01', '9,000,000' ), $intruder ) ) );
			$this->assertSame( 'dx_forbidden', self::code( $service->update( $case, $id, self::form( '2026-08-01', '9,000,000' ), $intruder ) ) );
			$this->assertSame( 'dx_forbidden', self::code( $service->delete( $case, $id, $intruder ) ) );
		}

		$this->assertCount( 1, $service->for_staff( $case )['rows'] );
		$this->assertSame( 240000000, $service->for_staff( $case )['rows'][0]['amount'], 'Unchanged.' );
		$this->assertIsInt( $service->add( $case, self::form( '2026-08-01', '2,450,000' ), $this->admin() ), 'An administrator may.' );
	}

	public function test_an_estimate_of_another_case_is_not_found(): void {
		[ $case, $manager ] = $this->family();
		[ $other, $owner ]  = $this->family();
		$service            = new ValueService( $this->app );
		$theirs             = $service->add( $other, self::form( '2026-07-01', '2,400,000' ), $owner );
		$this->assertIsInt( $theirs );

		$this->assertSame( 'dx_not_found', self::code( $service->update( $case, $theirs, self::form( '2026-07-01', '1' ), $manager ) ) );
		$this->assertSame( 'dx_not_found', self::code( $service->delete( $case, $theirs, $manager ) ) );
		$this->assertSame( 240000000, $service->for_staff( $other )['rows'][0]['amount'] );
	}

	public function test_bad_input_is_refused_field_by_field(): void {
		[ $case, $manager ] = $this->family();
		$service            = new ValueService( $this->app );

		$result = $service->add(
			$case,
			array(
				'valued_on' => '2027-01-01',
				'amount'    => '0',
				'source'    => str_repeat( 'א', 121 ),
				'note'      => str_repeat( 'ב', 301 ),
			),
			$manager
		);

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame(
			array(
				'valued_on' => 'future',
				'amount'    => 'invalid',
				'source'    => 'too_long',
				'note'      => 'too_long',
			),
			$result->get_error_data()['fields']
		);
		$this->assertSame( array( 'valued_on' => 'date' ), self::fields( $service->add( $case, self::form( '2026-02-30', '100' ), $manager ) ) );
		$this->assertSame( array( 'amount' => 'invalid' ), self::fields( $service->add( $case, self::form( '2026-02-03', '12abc' ), $manager ) ) );
		$this->assertSame( array(), $service->for_staff( $case )['rows'] );
	}

	/**
	 * Regression: past the listing's limit, newer estimates dropped out of the
	 * page, and the client saw an old one as the value of today.
	 */
	public function test_a_case_holds_no_more_estimates_than_the_page_lists(): void {
		[ $case, $manager, $client ] = $this->family();
		$service                     = new ValueService( $this->app );
		$start                       = new \DateTimeImmutable( '2018-01-01' );

		for ( $n = 0; $n < PropertyValue::MAX_ESTIMATES; $n++ ) {
			$fields = array(
				'valued_on' => $start->modify( '+' . $n . ' weeks' )->format( 'Y-m-d' ),
				'amount'    => 100000000 + $n * 100000,
				'source'    => '',
				'note'      => '',
				'visible'   => true,
			);
			$this->assertGreaterThan( 0, $this->app->valuations->insert( $case->id, $fields, $manager, '2026-06-01 10:00:00' ) );
		}

		$this->assertSame( array( 'valued_on' => 'too_many' ), self::fields( $service->add( $case, self::form( '2026-06-01', '3,000,000' ), $manager ) ) );

		$rows = $service->for_staff( $case )['rows'];
		$this->assertCount( PropertyValue::MAX_ESTIMATES, $rows );
		$this->assertSame( 100000000 + ( PropertyValue::MAX_ESTIMATES - 1 ) * 100000, end( $rows )['amount'] );

		// After one is deleted, a new one fits again and becomes the value of today.
		$this->assertTrue( $service->delete( $case, $rows[0]['id'], $manager ) );
		$this->assertIsInt( $service->add( $case, self::form( '2026-06-01', '3,000,000' ), $manager ) );
		$this->assertStringContainsString( '3,000,000 ₪', $this->page( $case, $client ) );
	}

	public function test_a_closed_case_keeps_its_estimates_as_they_are(): void {
		[ $case, $manager, $client ] = $this->family();
		$service                     = new ValueService( $this->app );
		$id                          = $service->add( $case, self::form( '2026-07-01', '2,400,000' ), $manager );
		$this->assertIsInt( $id );
		$closed = $this->app->case_service->set_status( $case, 'closed', $manager );
		$this->assertInstanceOf( CaseRecord::class, $closed );

		$this->assertSame( 'dx_closed', self::code( $service->add( $closed, self::form( '2026-08-01', '2,500,000' ), $manager ) ) );
		$this->assertSame( 'dx_closed', self::code( $service->update( $closed, $id, self::form( '2026-08-01', '2,500,000' ), $manager ) ) );
		$this->assertSame( 'dx_closed', self::code( $service->delete( $closed, $id, $manager ) ) );
		$this->assertStringContainsString( '2,400,000 ₪', $this->page( $closed, $client ), 'The client still sees it.' );
	}

	public function test_changes_are_audited(): void {
		[ $case, $manager ] = $this->family();
		$service            = new ValueService( $this->app );
		$id                 = $service->add( $case, self::form( '2026-07-01', '2,400,000' ), $manager );
		$this->assertIsInt( $id );

		$this->assertTrue( $service->update( $case, $id, self::form( '2026-07-01', '2,450,000' ), $manager ) );
		$this->assertSame( 245000000, $service->for_staff( $case )['rows'][0]['amount'] );
		$this->assertTrue( $service->delete( $case, $id, $manager ) );
		$this->assertSame( array(), $service->for_staff( $case )['rows'] );

		$actions = array_column( $this->app->audit->for_case( $case->id ), 'action' );
		$this->assertSame( array( 'value.deleted', 'value.updated', 'value.added' ), array_slice( array_values( array_filter( $actions, static fn( string $action ): bool => str_starts_with( $action, 'value.' ) ) ), 0, 3 ) );
	}

	public function test_the_client_is_emailed_only_when_asked_and_only_what_they_see(): void {
		[ $case, $manager ] = $this->family();
		$service            = new ValueService( $this->app );
		$items              = new MailItems( $this->app );

		$this->assertIsInt( $service->add( $case, self::form( '2026-07-01', '2,400,000' ), $manager ) );
		$this->assertIsInt( $service->add( $case, self::form( '2026-08-01', '2,600,000', false, true ), $manager ) );
		$this->assertSame( array(), $this->value_events( $case ), 'Not asked, or internal: no email.' );

		$id = $service->add( $case, self::form( '2026-11-10', '3,150,000', true, true ), $manager );
		$this->assertIsInt( $id );
		$this->assertSame( array( $id ), $this->value_events( $case ) );

		$cards = $items->build(
			$case,
			array(
				array(
					'kind'      => 'value_added',
					'object_id' => $id,
				),
			),
			false
		);
		$this->assertCount( 1, $cards );
		$this->assertSame( 'הערכת שווי חדשה לנכס', $cards[0]->title );
		$this->assertSame( '3,150,000 ₪', $cards[0]->amount );
		$this->assertContains( array( 'עלייה מאז ההערכה הראשונה', '750,000 ₪ (31%)' ), $cards[0]->rows );

		$hidden = $items->build(
			$case,
			array(
				array(
					'kind'      => 'value_added',
					'object_id' => $id,
				),
			),
			true
		);
		$this->assertNull( $hidden[0]->amount, 'The office hides amounts.' );
		$this->assertStringNotContainsString( '750,000', (string) wp_json_encode( $hidden[0]->rows ) );

		$this->assertTrue( $service->update( $case, $id, self::form( '2026-11-10', '3,150,000', false ), $manager ) );
		$this->assertSame(
			array(),
			$items->build(
				$case,
				array(
					array(
						'kind'      => 'value_added',
						'object_id' => $id,
					),
				),
				false
			),
			'Hidden before the email went out.'
		);

		[ $other ] = $this->family();
		$this->assertSame(
			array(),
			$items->build(
				$other,
				array(
					array(
						'kind'      => 'value_added',
						'object_id' => $id,
					),
				),
				false
			),
			'Not another case\'s.'
		);
	}

	public function test_the_staff_tab_and_deleting_the_case(): void {
		global $wpdb;
		[ $case, $manager ] = $this->family();
		$service            = new ValueService( $this->app );
		$this->assertIsInt( $service->add( $case, self::form( '2026-07-01', '2,400,000' ), $manager ) );
		$this->assertIsInt( $service->add( $case, self::form( '2026-11-10', '3,150,000' ), $manager ) );

		wp_set_current_user( $manager );
		$view = ( new Pages( $this->app ) )->case_data( $case, $manager, 'value' );
		$this->assertSame( 'value', $view['tab'] );
		$case = $view['case'];
		ob_start();
		include DX_PORTAL_DIR . 'templates/admin/tabs/value.php';
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'הערכת שווי חדשה', $html );
		$this->assertStringContainsString( 'מ-2,400,000 ₪ ל-3,150,000 ₪ (+31%)', $html );
		$this->assertSame( 2, substr_count( $html, 'name="action" value="dx_portal_update_value"' ) );
		$this->assertSame( 2, substr_count( $html, 'name="action" value="dx_portal_delete_value"' ) );

		$this->assertIsInt( $this->app->case_service->delete( $case, $this->admin() ) );
		$this->assertSame( '0', $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE case_id = %d', Schema::table( 'valuations' ), $case->id ) ) );
	}

	public function test_the_database_refuses_a_value_that_is_not_positive(): void {
		[ $case, $manager ] = $this->family();

		$this->app->db->suppress_errors( true );
		$id = $this->app->valuations->insert(
			$case->id,
			array(
				'valued_on' => '2026-07-01',
				'amount'    => 0,
				'source'    => '',
				'note'      => '',
				'visible'   => true,
			),
			$manager,
			$this->clock->mysql()
		);
		$this->app->db->suppress_errors( false );

		$this->assertSame( 0, $id );
	}

	/**
	 * Estimates waiting to be emailed for a case.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return int[]
	 */
	private function value_events( CaseRecord $client_case ): array {
		$events = array_filter( $this->app->events->pending_for_case( $client_case->id ), static fn( array $event ): bool => 'value_added' === $event['kind'] );

		return array_values( array_map( static fn( array $event ): int => (int) $event['object_id'], $events ) );
	}

	/**
	 * The error code of a result.
	 *
	 * @param mixed $result Result.
	 * @return string
	 */
	private static function code( mixed $result ): string {
		return $result instanceof WP_Error ? (string) $result->get_error_code() : 'no error';
	}

	/**
	 * The field errors of a result.
	 *
	 * @param mixed $result Result.
	 * @return array<string, string>
	 */
	private static function fields( mixed $result ): array {
		return $result instanceof WP_Error ? (array) ( $result->get_error_data()['fields'] ?? array() ) : array();
	}
}
