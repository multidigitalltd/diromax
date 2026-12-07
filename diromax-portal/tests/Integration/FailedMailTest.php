<?php
/**
 * Clearing the "not sent" warning (spec 33).
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Integration;

use Diromax\Portal\Admin\Actions;
use Diromax\Portal\Admin\Admin;
use Diromax\Portal\Admin\Pages;
use Diromax\Portal\Data\CaseRecord;
use WP_Error;

/**
 * Staff clear failed updates per case or all at once; nobody clears
 * another manager's case; failures older than 30 days drop off by themselves.
 */
final class FailedMailTest extends PortalTestCase {

	public function test_clearing_a_case_takes_its_warning_off_the_dashboard_and_the_notice(): void {
		$manager = $this->manager();
		$case    = $this->case_for( $manager, $this->client() );
		$this->failed_events( $case, 2 );

		$failed = $this->dashboard( $manager );
		$this->assertCount( 1, $failed );
		$this->assertSame( '2', (string) $failed[0]['failed'] );
		$this->assertTrue( $this->has_warning( $manager ) );

		$this->assertSame( 2, $this->app->notifier->dismiss_failed( $case, $manager ) );

		$this->assertSame( array(), $this->dashboard( $manager ) );
		$this->assertFalse( $this->has_warning( $manager ), 'The notice on every screen goes away too.' );
		$this->assertContains( 'mail.failed_cleared', array_column( $this->app->audit->for_case( $case->id ), 'action' ) );
		$this->assertSame( 0, $this->app->notifier->dismiss_failed( $case, $manager ), 'Clearing again changes nothing.' );
	}

	public function test_nobody_clears_a_case_they_do_not_manage(): void {
		$manager = $this->manager();
		$client  = $this->client();
		$case    = $this->case_for( $manager, $client );
		$this->failed_events( $case, 1 );

		$this->assertInstanceOf( WP_Error::class, $this->app->notifier->dismiss_failed( $case, $this->manager() ), 'Another manager.' );
		$this->assertInstanceOf( WP_Error::class, $this->app->notifier->dismiss_failed( $case, $client ), 'A client of the case.' );
		$this->assertInstanceOf( WP_Error::class, $this->app->notifier->dismiss_all_failed( $client ), 'A client may not clear all either.' );
		$this->assertCount( 1, $this->dashboard( $manager ), 'The warning is still there.' );
	}

	public function test_clear_all_clears_only_the_cases_the_user_manages(): void {
		$first  = $this->manager();
		$second = $this->manager();
		$mine   = $this->case_for( $first );
		$other  = $this->case_for( $second );
		$this->failed_events( $mine, 1 );
		$this->failed_events( $this->case_for( $first ), 2 );
		$this->failed_events( $other, 1 );

		$this->assertSame( 3, $this->app->notifier->dismiss_all_failed( $first ) );
		$this->assertSame( array(), $this->dashboard( $first ) );
		$this->assertCount( 1, $this->dashboard( $second ), "The other manager's case stays." );

		$admin = $this->admin();
		$this->assertSame( 1, $this->app->notifier->dismiss_all_failed( $admin ), 'An administrator clears every case.' );
		$this->assertFalse( $this->has_warning( $admin ) );
	}

	/**
	 * Regression (PR 36 review): the page of cases to clear is cut after the
	 * manager scope, so other managers' cases never crowd out the user's own,
	 * and the pages go on until every case is reached.
	 */
	public function test_the_cases_to_clear_are_scoped_before_the_page_is_cut(): void {
		$first  = $this->manager();
		$second = $this->manager();

		for ( $i = 0; $i < 3; $i++ ) {
			$this->failed_events( $this->case_for( $second ), 1 );
		}

		$mine = array();

		for ( $i = 0; $i < 3; $i++ ) {
			$case   = $this->case_for( $first );
			$mine[] = $case->id;
			$this->failed_events( $case, 1 );
		}

		$page = $this->app->events->cases_with_failed( $first, 0, 2 );
		$this->assertSame( array_slice( $mine, 0, 2 ), $page, "Other managers' cases do not take the page." );
		$this->assertSame( array( $mine[2] ), $this->app->events->cases_with_failed( $first, $page[1], 2 ), 'The next page goes on after the last case.' );
		$this->assertCount( 6, $this->app->events->cases_with_failed( 0 ), 'An administrator walks every case.' );
	}

	public function test_the_notice_counts_only_the_cases_of_the_manager(): void {
		$first  = $this->manager();
		$second = $this->manager();
		$this->failed_events( $this->case_for( $first ), 1 );

		$this->assertTrue( $this->has_warning( $first ) );
		$this->assertFalse( $this->has_warning( $second ), 'Not about a case they cannot clear.' );
		$this->assertTrue( $this->has_warning( $this->admin() ), 'An administrator sees every case.' );
	}

	public function test_failures_older_than_thirty_days_drop_off(): void {
		$manager = $this->manager();
		$this->failed_events( $this->case_for( $manager ), 1 );

		$this->clock->advance( 29 * DAY_IN_SECONDS );
		$this->assertCount( 1, $this->dashboard( $manager ) );

		$this->clock->advance( 2 * DAY_IN_SECONDS );
		$this->assertSame( array(), $this->dashboard( $manager ) );
		$this->assertFalse( $this->has_warning( $manager ) );
	}

	public function test_the_forms_refuse_a_forged_nonce_and_a_case_of_another_manager(): void {
		$manager = $this->manager();
		$case    = $this->case_for( $manager );
		$this->failed_events( $case, 1 );

		wp_set_current_user( $manager );
		$_REQUEST['_wpnonce'] = 'forged';

		try {
			( new Actions( $this->app ) )->dismiss_all_failed();
			$this->fail( 'A forged nonce must be refused.' );
		} catch ( \WPDieException $error ) {
			$this->assertCount( 1, $this->dashboard( $manager ) );
		} finally {
			unset( $_REQUEST['_wpnonce'] );
		}

		( new Actions( $this->app ) )->register();
		$other = $this->manager();
		wp_set_current_user( $other );
		$nonce                = wp_create_nonce( 'dx_portal_dismiss_failed_' . $case->id );
		$_POST['case_id']     = (string) $case->id;
		$_POST['_wpnonce']    = $nonce;
		$_REQUEST['_wpnonce'] = $nonce;

		try {
			do_action( 'admin_post_dx_portal_dismiss_failed' );
			$this->fail( "Another manager must not clear this case's warning." );
		} catch ( \WPDieException $error ) {
			$this->assertStringContainsString( 'אין הרשאה', $error->getMessage() );
		} finally {
			unset( $_POST['case_id'], $_POST['_wpnonce'], $_REQUEST['_wpnonce'] );
		}

		$this->assertCount( 1, $this->dashboard( $manager ) );
	}

	/**
	 * Events that failed for good, as the notifier leaves them.
	 */
	private function failed_events( CaseRecord $client_case, int $count ): void {
		for ( $i = 0; $i < $count; $i++ ) {
			$id = $this->app->events->add( $client_case->id, 'entry_created', $i + 1, false, $this->clock->mysql() );
			$this->app->events->set_status( array( $id ), 'failed' );
		}
	}

	/**
	 * The dashboard card of a user.
	 *
	 * @return array<int, array<string, string|null>>
	 */
	private function dashboard( int $user ): array {
		return ( new Pages( $this->app ) )->dashboard_data( $user )['failed'];
	}

	private function has_warning( int $user ): bool {
		return in_array( 'warning', array_column( ( new Admin( $this->app ) )->config_notices( $user ), 0 ), true );
	}
}
