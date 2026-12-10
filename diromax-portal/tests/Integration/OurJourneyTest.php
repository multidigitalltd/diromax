<?php
/**
 * "Our journey" (spec 37): the celebration when a stage is done, and the
 * tab with the counters, before and after, and the moments.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Integration;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Domain\MemberRole;
use Diromax\Portal\Portal\CaseView;
use Diromax\Portal\Service\DocumentService;
use Diromax\Portal\Service\MeetingService;
use Diromax\Portal\Service\PhotoService;
use Diromax\Portal\Service\SignatureService;
use Diromax\Portal\Service\Stages;
use Diromax\Portal\Service\StoryService;

final class OurJourneyTest extends PortalTestCase {

	/**
	 * Temporary image files made by the tests.
	 *
	 * @var string[]
	 */
	private array $images = array();

	public function tear_down(): void {
		foreach ( $this->images as $path ) {
			if ( is_file( $path ) ) {
				unlink( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Test cleanup.
			}
		}

		parent::tear_down();
	}

	/**
	 * A case for a client, signed in July, with the given stage states.
	 *
	 * @param int    $manager  Manager.
	 * @param int    $client   Client.
	 * @param string $statuses Stage states, as the case form sends them.
	 * @return CaseRecord
	 */
	private function case_with( int $manager, int $client, string $statuses ): CaseRecord {
		$updated = $this->app->case_service->update_details(
			$this->case_for( $manager, $client ),
			array(
				'title'        => 'רח׳ הזית 14, קריית אונו',
				'signed_on'    => '2026-07-03',
				'stage_status' => $statuses,
			),
			$manager
		);

		$this->assertInstanceOf( CaseRecord::class, $updated );

		return $updated;
	}

	/**
	 * Add a photo to the journal as the case's manager.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param string     $stage       Stage number.
	 * @param string     $taken_on    Y-m-d.
	 * @param bool       $visible     Shown to the client.
	 * @return void
	 */
	private function photo( CaseRecord $client_case, string $stage, string $taken_on, bool $visible = true ): void {
		add_filter( 'dx_portal_is_uploaded_file', '__return_true' );

		$path  = (string) tempnam( sys_get_temp_dir(), 'dxp' );
		$image = imagecreatetruecolor( 400, 300 );
		imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 200, 120, 40 ) );
		imagejpeg( $image, $path, 90 );
		$this->images[] = $path;

		$result = ( new PhotoService( $this->app ) )->upload(
			$client_case,
			array(
				array(
					'name'     => 'roof.jpg',
					'type'     => 'image/jpeg',
					'tmp_name' => $path,
					'error'    => UPLOAD_ERR_OK,
					'size'     => (int) filesize( $path ),
				),
			),
			array(
				'stage'    => $stage,
				'taken_on' => $taken_on,
				'caption'  => '',
				'visible'  => $visible ? '1' : '',
				'notify'   => '',
			),
			$client_case->manager_id
		);

		$this->assertSame( 1, is_array( $result ) ? $result['stored'] : 0 );
	}

	/**
	 * The case page as a user gets it.
	 *
	 * @param CaseRecord $record Case.
	 * @param int        $viewer Viewer.
	 * @param string     $tab    Tab.
	 * @return string
	 */
	private function page( CaseRecord $record, int $viewer, string $tab = 'finance' ): string {
		wp_set_current_user( $viewer );
		$view           = ( new CaseView( $this->app ) )->build( $record, $viewer, $tab );
		$view['self']   = 'https://example.org/portal/case/x/';
		$view['notice'] = null;
		$view['hello']  = 'בוקר טוב, משפחת כהן';
		$view['export'] = 'https://example.org/portal/export/';

		ob_start();
		include DX_PORTAL_DIR . 'templates/portal/case.php';

		return (string) ob_get_clean();
	}

	/**
	 * The journey's counters as a viewer gets them.
	 *
	 * @param CaseRecord $record Case.
	 * @param int        $viewer Viewer.
	 * @return array<string, int>
	 */
	private function counters( CaseRecord $record, int $viewer ): array {
		$story = ( new CaseView( $this->app ) )->build( $record, $viewer, 'story' )['story'];
		$this->assertIsArray( $story );

		return array_column( $story['counters'], 'value', 'key' );
	}

	public function test_a_client_is_cheered_once_for_a_stage_just_done(): void {
		$manager = $this->manager();
		$client  = $this->client();
		$case    = $this->case_with( $manager, $client, '1:done,2:done,3:active' );

		$first = $this->page( $case, $client );
		$this->assertStringContainsString( 'data-dxp-cheer', $first );
		$this->assertStringContainsString( 'שלב <span class="dxp-num">' . Stages::built_in()->number( 2 ) . '</span> הושלם!', $first );
		$this->assertStringContainsString( 'dxp-stage--cheer', $first, 'The floor of the stage lights up in the building.' );
		$this->assertSame( array( $case->id => '2@' . $this->clock->today() ), get_user_meta( $client, StoryService::SEEN_META, true ) );

		$again = $this->page( $case, $client );
		$this->assertStringNotContainsString( 'data-dxp-cheer', $again, 'Seen once, not shown again.' );
		$this->assertStringNotContainsString( 'dxp-stage--cheer', $again );

		$next = $this->app->case_service->update_details(
			$case,
			array(
				'title'        => $case->title,
				'signed_on'    => '2026-07-03',
				'stage_status' => '1:done,2:done,3:done',
			),
			$manager
		);
		$this->assertInstanceOf( CaseRecord::class, $next );
		$this->assertStringContainsString( 'שלב <span class="dxp-num">' . Stages::built_in()->number( 3 ) . '</span> הושלם!', $this->page( $next, $client ), 'The next stage done is cheered too.' );
	}

	public function test_staff_see_the_cheer_without_using_it_up(): void {
		$manager = $this->manager();
		$client  = $this->client();
		$case    = $this->case_with( $manager, $client, '1:done,2:active' );

		$this->assertStringContainsString( 'data-dxp-cheer', $this->page( $case, $manager ) );
		$this->assertStringContainsString( 'data-dxp-cheer', $this->page( $case, $manager ), 'A preview shows it every time.' );
		$this->assertSame( '', get_user_meta( $manager, StoryService::SEEN_META, true ) );
		$this->assertStringContainsString( 'data-dxp-cheer', $this->page( $case, $client ), 'The client still gets it.' );
	}

	public function test_no_cheer_on_a_closed_case_or_long_after_a_stage(): void {
		$manager = $this->manager();
		$client  = $this->client();
		$case    = $this->case_with( $manager, $client, '1:done,2:active' );
		$closed  = $this->app->case_service->set_status( $case, 'closed', $manager );

		$this->assertInstanceOf( CaseRecord::class, $closed );
		$this->assertStringNotContainsString( 'data-dxp-cheer', $this->page( $closed, $client ) );

		$this->clock->advance( 15 * DAY_IN_SECONDS );
		$this->assertStringNotContainsString( 'data-dxp-cheer', $this->page( $case, $this->client() ), 'Fifteen days later, no longer news.' );
	}

	public function test_the_journey_tab_counts_compares_and_tells_the_moments(): void {
		$manager = $this->manager();
		$client  = $this->client();
		$case    = $this->case_with( $manager, $client, '1:done,2:done,3:active' );

		$this->photo( $case, '1', '2026-07-15' );
		$this->photo( $case, '2', '2026-11-10' );
		$this->photo( $case, '2', '2026-11-12', false );

		$view = ( new CaseView( $this->app ) )->build( $case, $client, 'story' );
		$this->assertIsArray( $view['story'] );

		$counters = array_column( $view['story']['counters'], 'value', 'key' );
		$this->assertSame( 140, $counters['days'], 'From 3 July to 19 November, counting the first day.' );
		$this->assertSame( 2, $counters['stages'] );
		$this->assertSame( 2, $counters['photos'], 'A photo hidden from the client is not counted.' );
		$this->assertArrayNotHasKey( 'meetings', $counters, 'Nothing to count, nothing shown.' );

		$this->assertSame( '2026-07-15', $view['story']['compare']['before']['iso'] ?? null );
		$this->assertSame( '2026-11-10', $view['story']['compare']['after']['iso'] ?? null, 'The hidden photo is not the "after".' );

		$moments = $view['story']['moments'];
		$this->assertSame( array( 'start', 'done', 'started', 'done', 'started' ), array_column( $moments, 'kind' ) );
		$this->assertSame( '2026-07-03', $moments[0]['date'] );
		$this->assertSame( '2026-11-10', $moments[3]['photo']['iso'] ?? null, 'A finished stage shows its latest photo.' );
		$this->assertFalse( $view['story']['finished'] );

		$html = $this->page( $case, $client, 'story' );
		$this->assertStringContainsString( 'מה עשינו יחד', $html );
		$this->assertStringContainsString( 'data-dxp-ba', $html );
		$this->assertStringContainsString( 'הרגעים שלנו', $html );
		$this->assertStringContainsString( 'יצאנו לדרך', $html );
		$this->assertStringContainsString( 'ממשיכים יחד, צעד אחרי צעד, אל החלום', $html );
	}

	public function test_the_journey_is_built_only_on_its_own_tab(): void {
		$manager = $this->manager();
		$client  = $this->client();
		$case    = $this->case_with( $manager, $client, '1:active' );

		$view = ( new CaseView( $this->app ) )->build( $case, $client, 'finance' );
		$this->assertNull( $view['story'] );
		$this->assertStringNotContainsString( 'מה עשינו יחד', $this->page( $case, $client ) );
		$this->assertStringContainsString( '?tab=story', $this->page( $case, $client ), 'The tab is there to open.' );
	}

	public function test_without_photos_on_two_days_there_is_no_before_and_after(): void {
		$manager = $this->manager();
		$client  = $this->client();
		$case    = $this->case_with( $manager, $client, '1:active' );

		$this->photo( $case, '1', '2026-11-10' );

		$html = $this->page( $case, $client, 'story' );
		$this->assertStringNotContainsString( 'data-dxp-ba', $html );
		$this->assertStringContainsString( 'הרגעים שלנו', $html );
	}

	public function test_the_printable_report_does_not_use_up_the_cheer(): void {
		$manager = $this->manager();
		$client  = $this->client();
		$case    = $this->case_with( $manager, $client, '1:done,2:active' );

		$report = ( new CaseView( $this->app ) )->report( $case, $client );
		$this->assertNull( $report['cheer'], 'The report does not show it.' );
		$this->assertSame( '', get_user_meta( $client, StoryService::SEEN_META, true ) );
		$this->assertStringContainsString( 'data-dxp-cheer', $this->page( $case, $client ), 'So the case page still does.' );
	}

	public function test_a_client_counts_only_the_meetings_they_were_invited_to(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$partner = $this->client();
		$case    = $this->case_with( $manager, $owner, '1:active' );
		$this->app->members->upsert( $case->id, $partner, MemberRole::Partner, true, $this->clock->mysql() );

		$meeting = ( new MeetingService( $this->app ) )->create(
			$case,
			array(
				'title'    => 'סיור בדירה',
				'kind'     => 'site',
				'date'     => '2026-11-24',
				'time'     => '09:30',
				'minutes'  => '60',
				'location' => '',
				'note'     => '',
				'notify'   => '',
			),
			array( $owner ),
			$manager
		);
		$this->assertIsInt( $meeting );
		$this->clock->advance( 10 * DAY_IN_SECONDS );

		$this->assertSame( 1, $this->counters( $case, $owner )['meetings'] ?? 0 );
		$this->assertArrayNotHasKey( 'meetings', $this->counters( $case, $partner ), 'Not invited, so not even its existence is shown.' );
		$this->assertSame( 1, $this->counters( $case, $manager )['meetings'] ?? 0, 'Staff previewing count every meeting.' );
	}

	public function test_signatures_count_only_on_what_the_client_still_sees(): void {
		$manager   = $this->manager();
		$client    = $this->client();
		$case      = $this->case_with( $manager, $client, '1:active' );
		$agreement = $this->add_document( $case, $manager, 'agreement' );

		$this->assertTrue(
			( new SignatureService( $this->app ) )->sign_document(
				$case,
				$agreement->id,
				$client,
				array(
					'name'    => 'משפחת כהן',
					'image'   => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
					'confirm' => '1',
				)
			)
		);
		$this->assertSame( 1, $this->counters( $case, $client )['signatures'] ?? 0 );

		$this->assertTrue( ( new DocumentService( $this->app ) )->set_visible( $case, $agreement, false, $manager ) );
		$this->assertArrayNotHasKey( 'signatures', $this->counters( $case, $client ), 'The document is hidden, so its signature is not counted.' );

		$story = ( new CaseView( $this->app ) )->build( $case, $client, 'story' )['story'];
		$this->assertIsArray( $story );
		$this->assertNotContains( 'signed', array_column( $story['moments'], 'kind' ), 'Nor told as a moment.' );
	}
}
