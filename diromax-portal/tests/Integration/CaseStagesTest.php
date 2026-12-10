<?php
/**
 * A case's own stages (spec 42): rename, describe, reorder, add and take
 * out stages in one case, and everything else follows that case's list.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Integration;

use Diromax\Portal\Admin\Messages;
use Diromax\Portal\Admin\Pages;
use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Data\Schema;
use Diromax\Portal\Portal\CaseView;
use Diromax\Portal\Service\PlanService;
use Diromax\Portal\Service\ScheduleService;
use Diromax\Portal\Service\Stages;
use WP_Error;

final class CaseStagesTest extends PortalTestCase {

	/**
	 * Edit the stages and expect it to work.
	 *
	 * @param CaseRecord            $client_case Case.
	 * @param array<string, string> $input       Form fields.
	 * @param int                   $actor       Acting user.
	 * @return CaseRecord
	 */
	private function edit( CaseRecord $client_case, array $input, int $actor ): CaseRecord {
		$result = $this->app->case_service->edit_stages( $client_case, $input, $actor );
		$this->assertInstanceOf( CaseRecord::class, $result, $result instanceof WP_Error ? (string) wp_json_encode( $result->get_error_data() ) : '' );

		return $result;
	}

	/**
	 * Field errors of a refused edit.
	 *
	 * @param CaseRecord|WP_Error $result Service result.
	 * @return array<string, string>
	 */
	private function errors( CaseRecord|WP_Error $result ): array {
		$this->assertInstanceOf( WP_Error::class, $result );

		return $result->get_error_data()['fields'] ?? array();
	}

	/**
	 * Stage names of the case, in its order.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return array<int, string>
	 */
	private static function names( CaseRecord $client_case ): array {
		return Stages::of( $client_case )->names();
	}

	public function test_a_new_case_has_the_seven_stages_of_the_office(): void {
		$case = $this->case_for( $this->manager() );

		$this->assertSame( Stages::defaults(), self::names( $case ) );
		$this->assertSame( array(), $case->stage_names, 'Nothing of its own yet.' );
	}

	public function test_rename_and_describe_change_only_this_case(): void {
		$manager = $this->manager();
		$case    = $this->case_for( $manager );
		$other   = $this->case_for( $manager );

		$case = $this->edit(
			$case,
			array(
				'2.name'  => 'תכנון והיתרים',
				'2.about' => 'מגישים את התוכניות לוועדה.',
				'3.name'  => Stages::defaults()[3],
			),
			$manager
		);

		$this->assertSame( 'תכנון והיתרים', self::names( $case )[2] );
		$this->assertSame( 'מגישים את התוכניות לוועדה.', Stages::of( $case )->about( 2 ) );
		$this->assertSame( array( 2 => 'תכנון והיתרים' ), $case->stage_names, 'A name typed as it was is not the case\'s own.' );
		$this->assertSame( Stages::defaults(), self::names( $this->app->cases->find( $other->id ) ?? $other ), 'Another case keeps the office stages.' );

		$entry = $this->app->audit->for_case( $case->id, 1 )[0];
		$this->assertSame( 'case.stages_edited', $entry['action'] );
		$this->assertStringEndsWith( '→ תכנון והיתרים', $entry['details']['renamed'][0] ?? '' );

		$steps = CaseView::stages( $case );
		$this->assertSame( 'תכנון והיתרים', $steps[1]['name'], 'The client sees the case\'s own name.' );
		$this->assertSame( 'מגישים את התוכניות לוועדה.', $steps[1]['about'] );
	}

	public function test_saving_without_a_change_changes_nothing(): void {
		$manager = $this->manager();
		$case    = $this->case_for( $manager );
		$before  = count( $this->app->audit->for_case( $case->id, 50 ) );

		$this->edit( $case, array(), $manager );

		$this->assertCount( $before, $this->app->audit->for_case( $case->id, 50 ), 'No entry for a save that changed nothing.' );
	}

	public function test_reorder_and_progress_follows_the_case_order(): void {
		$manager = $this->manager();
		$case    = $this->edit( $this->case_for( $manager ), array( 'move' => '3:up' ), $manager );

		$this->assertSame( array( 1, 3, 2, 4, 5, 6, 7 ), array_keys( $case->stages ) );
		$this->assertSame( '02', Stages::of( $case )->number( 3 ), 'The number is the place in this case.' );
		$this->assertSame( '03', Stages::of( $case )->number( 2 ) );

		$case = $this->app->case_service->move_to_stage( $case, 3, false, $manager );
		$this->assertInstanceOf( CaseRecord::class, $case );
		$this->assertSame(
			array( 'done', 'active', 'pending' ),
			array( $case->stages[1]['status'], $case->stages[3]['status'], $case->stages[2]['status'] ),
			'Moving to the second stage finishes the first only.'
		);
		$this->assertSame( 3, $case->stage );
	}

	public function test_a_stage_added_gets_its_own_id_and_works_like_any_other(): void {
		$manager = $this->manager();
		$case    = $this->edit(
			$this->case_for( $manager ),
			array(
				'add.name'  => 'גמר ומסירה',
				'add.about' => 'ניקיון, תיקונים ומסירת מפתח.',
			),
			$manager
		);

		$this->assertSame( array( 1, 2, 3, 4, 5, 6, 7, 8 ), array_keys( $case->stages ) );
		$this->assertSame( 'גמר ומסירה', self::names( $case )[8] );
		$this->assertSame( 'pending', $case->stages[8]['status'] );

		$case = $this->app->case_service->move_to_stage( $case, 8, false, $manager );
		$this->assertInstanceOf( CaseRecord::class, $case );
		$this->assertSame( 8, $case->stage, 'The database takes a stage past the seventh.' );
		$this->assertSame( '08 · גמר ומסירה', Stages::of( $case )->summary( $case->stages ) );

		$plan = new PlanService( $this->app );
		$this->assertIsInt(
			$plan->add(
				$case,
				array(
					'label'        => 'תשלום אחרון',
					'trigger_on'   => 'stage',
					'stage'        => '8',
					'trigger_date' => '',
					'kind'         => 'percent',
					'value'        => '10',
					'pay_to'       => 'diromax',
					'payee'        => '',
					'days'         => '7',
				),
				$manager
			),
			'A payment can wait for the new stage.'
		);

		// Ids are never used twice, even after the stage is taken out.
		$case = $this->edit( $case, array( '8.remove' => '1' ), $manager );
		$case = $this->edit( $case, array( 'add.name' => 'עוד שלב' ), $manager );
		$this->assertArrayHasKey( 9, $case->stages );
		$this->assertArrayNotHasKey( 8, $case->stages );
	}

	public function test_taking_a_stage_out_moves_its_photos_milestones_and_payments_to_the_stage_before(): void {
		global $wpdb;

		$manager = $this->manager();
		$case    = $this->case_for( $manager, $this->client() );
		$now     = $this->clock->mysql();

		$photo = $this->app->photos->insert(
			array(
				'public_id'    => wp_generate_password( 24, false ),
				'case_id'      => $case->id,
				'stage'        => 3,
				'taken_on'     => $this->clock->today(),
				'caption'      => 'יציקת רצפה',
				'batch_key'    => 'b1',
				'stored_name'  => 'a.bin',
				'thumb_name'   => 'a-t.bin',
				'mime'         => 'image/jpeg',
				'size'         => 10,
				'width'        => 10,
				'height'       => 10,
				'thumb_width'  => 10,
				'thumb_height' => 10,
				'sha256'       => str_repeat( 'a', 64 ),
				'key_version'  => 1,
				'visible'      => true,
				'uploaded_by'  => $manager,
			),
			$now
		);
		$this->assertGreaterThan( 0, $photo );

		$milestone = ( new ScheduleService( $this->app ) )->add_milestone(
			$case,
			array(
				'label' => 'קבלת היתר',
				'stage' => '3',
				'date'  => '2027-02-15',
			),
			$manager
		);
		$this->assertIsInt( $milestone );
		$this->assertGreaterThan( 0, $this->app->schedule->insert( $case->id, 'stage', array( 'stage' => 3 ), $now ) );

		$payment = ( new PlanService( $this->app ) )->add(
			$case,
			array(
				'label'        => 'עם ההיתר',
				'trigger_on'   => 'stage',
				'stage'        => '3',
				'trigger_date' => '',
				'kind'         => 'fixed',
				'value'        => '1000',
				'pay_to'       => 'diromax',
				'payee'        => '',
				'days'         => '7',
			),
			$manager
		);
		$this->assertIsInt( $payment );

		$name = Stages::of( $case )->name( 3 );
		$case = $this->edit( $case, array( '3.remove' => '1' ), $manager );

		$this->assertSame( array( 1, 2, 4, 5, 6, 7 ), array_keys( $case->stages ) );
		$this->assertSame( array( 3 => $name ), $case->stages_gone, 'The name stays for the history.' );
		$this->assertSame( $name, Stages::of( $case )->label( 3 ), 'Updates written in it still name it.' );
		$this->assertSame( 2, $this->app->photos->find( $photo )['stage'] ?? 0 );
		$this->assertSame( 2, $this->app->schedule->find( $milestone )['stage'] ?? 0 );
		$this->assertSame( 2, $this->app->plan->find( $payment )['stage'] ?? 0 );
		$this->assertSame(
			0,
			(int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE case_id = %d AND kind = 'stage' AND stage = 3", Schema::table( 'schedule' ), $case->id ) ),
			'The stage\'s own row in the timeline goes with it.'
		);
		$this->assertSame( 'שלבים: הוסר ' . $name, 'שלבים: הוסר ' . ( $this->app->audit->for_case( $case->id, 1 )[0]['details']['removed'][0] ?? '' ) );

		// The first stage hands over to the next one.
		$case = $this->edit( $case, array( '1.remove' => '1' ), $manager );
		$this->assertSame( 2, array_key_first( $case->stages ) );
	}

	/**
	 * Regression (PR review): a built-in stage renamed and then taken out
	 * fell back to the office name in history, not the name it had.
	 */
	public function test_a_renamed_stage_taken_out_keeps_the_name_it_had(): void {
		$manager = $this->manager();
		$case    = $this->edit( $this->case_for( $manager ), array( '3.name' => 'יציקות ושלד' ), $manager );
		$case    = $this->edit( $case, array( '3.remove' => '1' ), $manager );

		$this->assertSame( array( 3 => 'יציקות ושלד' ), $case->stages_gone );
		$this->assertSame( 'יציקות ושלד', Stages::of( $case )->label( 3 ), 'Updates written in it still name it as it was.' );
		$this->assertArrayNotHasKey( 3, $case->stage_names );
	}

	/**
	 * Regression (PR review): taking out every stage while adding one in the
	 * same save failed with a server error; what was attached goes to the
	 * stage added.
	 */
	public function test_every_stage_replaced_by_a_new_one_in_one_save(): void {
		$manager = $this->manager();
		$case    = $this->case_for( $manager );
		$photo   = $this->app->photos->insert(
			array(
				'public_id'    => wp_generate_password( 24, false ),
				'case_id'      => $case->id,
				'stage'        => 2,
				'taken_on'     => $this->clock->today(),
				'caption'      => '',
				'batch_key'    => 'b2',
				'stored_name'  => 'b.bin',
				'thumb_name'   => 'b-t.bin',
				'mime'         => 'image/jpeg',
				'size'         => 10,
				'width'        => 10,
				'height'       => 10,
				'thumb_width'  => 10,
				'thumb_height' => 10,
				'sha256'       => str_repeat( 'b', 64 ),
				'key_version'  => 1,
				'visible'      => true,
				'uploaded_by'  => $manager,
			),
			$this->clock->mysql()
		);
		$this->assertGreaterThan( 0, $photo );

		$input = array_fill_keys( array_map( static fn( int $id ): string => $id . '.remove', range( 1, 7 ) ), '1' );
		$case  = $this->edit( $case, $input + array( 'add.name' => 'שלב יחיד' ), $manager );

		$this->assertSame( array( 8 ), array_keys( $case->stages ) );
		$this->assertSame( 8, $case->stage );
		$this->assertSame( 8, $this->app->photos->find( $photo )['stage'] ?? 0, 'The photos go to the stage added.' );
	}

	public function test_a_payment_handed_to_a_stage_already_done_falls_due(): void {
		$manager = $this->manager();
		$case    = $this->case_for( $manager, $this->client() );
		$this->assertTrue( $this->app->case_service->save_budget( $case, array( 'consultants.planned' => '200000' ), $manager ) );

		$plan    = new PlanService( $this->app );
		$payment = $plan->add(
			$case,
			array(
				'label'        => 'עם תחילת הביצוע',
				'trigger_on'   => 'stage',
				'stage'        => '4',
				'trigger_date' => '',
				'kind'         => 'percent',
				'value'        => '10',
				'pay_to'       => 'diromax',
				'payee'        => '',
				'days'         => '7',
			),
			$manager
		);
		$this->assertIsInt( $payment );

		$case = $this->app->case_service->move_to_stage( $case, 4, false, $manager );
		$this->assertInstanceOf( CaseRecord::class, $case );
		$this->assertSame( 'planned', $this->app->plan->find( $payment )['status'] ?? '' );

		$case = $this->edit( $case, array( '4.remove' => '1' ), $manager );

		$this->assertSame( 'draft', $this->app->plan->find( $payment )['status'] ?? '', 'Stage 3 is done: the payment is due, waiting for approval.' );
		$this->assertSame( 5, $case->stage, 'The next stage that waits leads.' );
	}

	public function test_bad_edits_are_refused_and_nothing_is_stored(): void {
		$manager = $this->manager();
		$case    = $this->case_for( $manager );
		$json    = $case->stages_json( $case->stages );

		$this->assertSame( array( '3.name' => 'duplicate' ), $this->errors( $this->app->case_service->edit_stages( $case, array( '3.name' => Stages::defaults()[2] ), $manager ) ) );
		$this->assertSame( array( '2.name' => 'required' ), $this->errors( $this->app->case_service->edit_stages( $case, array( '2.name' => ' ' ), $manager ) ) );
		$this->assertSame(
			array( 'stages' => 'none_left' ),
			$this->errors( $this->app->case_service->edit_stages( $case, array_fill_keys( array_map( static fn( int $id ): string => $id . '.remove', range( 1, 7 ) ), '1' ), $manager ) )
		);

		for ( $i = 1; $i <= 5; $i++ ) {
			$case = $this->edit( $case, array( 'add.name' => 'שלב נוסף ' . $i ), $manager );
		}

		$this->assertCount( 12, $case->stages );
		$this->assertSame( array( 'add.name' => 'too_many' ), $this->errors( $this->app->case_service->edit_stages( $case, array( 'add.name' => 'שלב 13' ), $manager ) ) );
		$this->assertSame( 'בתיק יכולים להיות עד 12 שלבים.', Messages::field( 'add.name', 'too_many' ) );
		$this->assertSame( 'כבר יש בתיק שלב בשם הזה. בוחרים שם אחר.', Messages::field( '3.name', 'duplicate' ) );

		$closed = $this->case_for( $manager );
		$this->assertTrue( $this->app->case_service->set_status( $closed, 'closed', $manager ) instanceof CaseRecord );
		$this->assertSame( array( 'stages' => 'case_closed' ), $this->errors( $this->app->case_service->edit_stages( $closed, array( '1.name' => 'חדש' ), $manager ) ) );
		$this->assertSame( $json, ( $this->app->cases->find( $closed->id ) ?? $closed )->stages_json( $closed->stages ) );
	}

	public function test_only_the_case_manager_and_admins_edit_its_stages(): void {
		$manager = $this->manager();
		$client  = $this->client();
		$case    = $this->case_for( $manager, $client );

		foreach ( array( $this->manager(), $client, 0 ) as $who ) {
			$result = $this->app->case_service->edit_stages( $case, array( '1.name' => 'פריצה' ), $who );
			$this->assertInstanceOf( WP_Error::class, $result );
			$this->assertSame( 'dx_forbidden', $result->get_error_code() );
		}

		$this->assertSame( Stages::defaults(), self::names( $this->app->cases->find( $case->id ) ?? $case ) );
		$this->assertSame( 'הוצאת שם', self::names( $this->edit( $case, array( '1.name' => 'הוצאת שם' ), $this->admin() ) )[1] );
	}

	public function test_stages_stored_by_an_earlier_version_are_read(): void {
		global $wpdb;

		$case = $this->case_for( $this->manager() );
		$old  = array();

		foreach ( range( 1, 7 ) as $id ) {
			$old[ $id ] = array(
				'status'  => $id < 3 ? 'done' : ( 3 === $id ? 'active' : 'pending' ),
				'started' => null,
				'done'    => null,
				'due'     => null,
			);
		}

		$wpdb->update( Schema::table( 'cases' ), array( 'stages' => wp_json_encode( $old ) ), array( 'id' => $case->id ) );
		$read = $this->app->cases->find( $case->id );

		$this->assertNotNull( $read );
		$this->assertSame( range( 1, 7 ), array_keys( $read->stages ) );
		$this->assertSame( 'active', $read->stages[3]['status'] );
		$this->assertSame( Stages::defaults(), self::names( $read ) );
	}

	public function test_the_update_email_names_the_case_stage(): void {
		$manager = $this->manager();
		$case    = $this->edit(
			$this->case_for( $manager, $this->client() ),
			array(
				'add.name' => 'גמר ומסירה',
				'1.remove' => '1',
			),
			$manager
		);

		$update = ( new \Diromax\Portal\Service\UpdateService( $this->app ) )->publish(
			$case,
			array(
				'title'   => 'מתחילים את הגמר',
				'body'    => 'צבע וניקיון.',
				'stage'   => '8',
				'visible' => '1',
				'notify'  => '1',
			),
			array(),
			$manager
		);
		$this->assertIsInt( $update );

		$this->app->notifier->process_case( $case->id, true );
		$this->assertStringContainsString( 'התקדמנו לשלב 07: גמר ומסירה', $this->mails[0]['subject'], 'Its place in this case, and its own name.' );
		$this->assertStringContainsString( 'שלב 07 מתוך 07: גמר ומסירה', $this->mails[0]['message'] );
	}

	public function test_the_board_and_the_details_tab_show_the_case_stages(): void {
		$manager = $this->manager();
		$case    = $this->edit(
			$this->case_for( $manager ),
			array(
				'add.name' => 'גמר ומסירה',
				'move'     => '2:down',
			),
			$manager
		);
		$case    = $this->app->case_service->move_to_stage( $case, 8, false, $manager );
		$this->assertInstanceOf( CaseRecord::class, $case );

		$board = ( new Pages( $this->app ) )->board_data( $manager );
		$names = array_column( $board['columns'], 'name' );
		$this->assertContains( 'גמר ומסירה', $names, 'A column for the case\'s own stage, after the office stages.' );
		$this->assertSame( array_values( Stages::defaults() ), array_slice( $names, 0, 7 ) );

		$view = ( new Pages( $this->app ) )->case_data( $case, $manager, 'details' );
		ob_start();
		include DX_PORTAL_DIR . 'templates/admin/tabs/details.php';
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'id="form-stages"', $html );
		$this->assertStringContainsString( 'name="stages[8][name]" value="גמר ומסירה"', $html );
		$this->assertStringContainsString( 'name="move" value="3:up"', $html );
		$this->assertStringContainsString( 'name="stages[add][name]"', $html );
		$this->assertSame( 8, substr_count( $html, '][remove]"' ), 'Each stage can be taken out.' );
		$this->assertMatchesRegularExpression( '/<label class="screen-reader-text" for="dxa-stages-8name">/', $html, 'Every field has a label.' );
	}
}
