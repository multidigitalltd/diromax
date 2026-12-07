<?php
/**
 * The live chat (spec 31): read marks, unread counts, email only to
 * someone who is not in the chat, and the REST endpoint.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Integration;

use Diromax\Portal\Admin\Pages;
use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Domain\MemberRole;
use Diromax\Portal\Portal\CaseView;
use Diromax\Portal\Portal\ChatApi;
use Diromax\Portal\Service\MessageService;
use Diromax\Portal\Service\Retention;
use WP_REST_Request;
use WP_REST_Response;

final class ChatTest extends PortalTestCase {

	public function set_up(): void {
		parent::set_up();
		( new ChatApi( $this->app ) )->register();
		do_action( 'rest_api_init' );
	}

	public function tear_down(): void {
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	/**
	 * A case with an owner and a viewer.
	 *
	 * @return array{0:CaseRecord, 1:int, 2:int}
	 */
	private function family(): array {
		$owner  = $this->client( 'owner' . wp_rand() . '@example.org' );
		$viewer = $this->client( 'viewer' . wp_rand() . '@example.org' );
		$case   = $this->case_for( $this->manager(), $owner );
		$this->app->members->upsert( $case->id, $viewer, MemberRole::Viewer, true, $this->clock->mysql() );

		return array( $case, $owner, $viewer );
	}

	/**
	 * Mails sent to a user.
	 *
	 * @param int $user_id User.
	 * @return array<int, array<string, mixed>>
	 */
	private function mails_to( int $user_id ): array {
		$to = (string) get_userdata( $user_id )->user_email;

		return array_values( array_filter( $this->mails, static fn( array $mail ): bool => $to === $mail['to'] ) );
	}

	/**
	 * Call the endpoint as a user.
	 *
	 * @param int                  $user   User, 0 for nobody.
	 * @param string               $method GET or POST.
	 * @param CaseRecord           $record Case.
	 * @param array<string, mixed> $params Parameters.
	 * @param string               $more   More of the route.
	 * @return WP_REST_Response
	 */
	private function api( int $user, string $method, CaseRecord $record, array $params = array(), string $more = '' ): WP_REST_Response {
		wp_set_current_user( $user );
		$request = new WP_REST_Request( $method, '/diromax-portal/v1/chat/' . $record->public_id . $more );

		if ( 'GET' === $method ) {
			$request->set_query_params( $params );
		} else {
			$request->set_body_params( $params );
		}

		return rest_get_server()->dispatch( $request );
	}

	public function test_unread_counts_what_others_wrote_since_the_viewer_last_looked(): void {
		[ $case, $owner ] = $this->family();
		$service          = new MessageService( $this->app );

		$first  = $service->post( $case, $owner, 'שלום' );
		$second = $service->post( $case, $owner, 'מתי מתחילים?' );
		$this->assertIsInt( $second );

		$this->assertSame( 2, $service->unread( $case, $case->manager_id ) );
		$this->assertSame( 0, $service->unread( $case, $owner ), 'What someone wrote is not new to them.' );

		$service->seen( $case, $case->manager_id, $first, false );
		$this->assertSame( 1, $service->unread( $case, $case->manager_id ) );

		$reply = $service->reply( $case, $case->manager_id, 'ביום ראשון' );
		$this->assertIsInt( $reply );
		$this->assertSame( 0, $service->unread( $case, $case->manager_id ), 'Writing marks what came before as seen.' );
		$this->assertSame( 1, $service->unread( $case, $owner ) );

		$this->assertTrue( $service->close( $case, $owner, $reply ) );
		$this->assertSame( 0, $service->unread( $case, $owner ), 'A closed conversation has nothing new.' );
	}

	public function test_seen_only_moves_forward_and_only_for_someone_who_sees_the_case(): void {
		[ $case, $owner ] = $this->family();
		$service          = new MessageService( $this->app );
		$id               = $service->post( $case, $owner, 'שלום' );
		$later            = $service->post( $case, $owner, 'ועוד' );
		$this->assertIsInt( $id );
		$this->assertIsInt( $later );

		$service->seen( $case, $case->manager_id, $later, false );
		$service->seen( $case, $case->manager_id, $id, false );
		$this->assertSame( $later, $this->app->chat_seen->last_seen( $case->id, $case->manager_id ) );

		$service->seen( $case, $case->manager_id, 999999, false );
		$this->assertSame( $later, $this->app->chat_seen->last_seen( $case->id, $case->manager_id ), 'Never past the latest message.' );

		$stranger = $this->client( 'stranger@example.org' );
		$service->seen( $case, $stranger, $later, true );
		$this->assertSame( 0, $this->app->chat_seen->last_seen( $case->id, $stranger ), 'Negative: someone outside the case records nothing.' );

		$other = $this->manager();
		$service->seen( $case, $other, $later, true );
		$this->assertSame( 0, $this->app->chat_seen->last_seen( $case->id, $other ), 'Negative: a manager of other cases records nothing.' );
	}

	public function test_read_marks_follow_the_other_side(): void {
		[ $case, $owner ] = $this->family();
		$service          = new MessageService( $this->app );
		$id               = $service->post( $case, $owner, 'שלום' );
		$this->assertIsInt( $id );

		$this->assertSame( 0, $service->conversations( $case, $owner, false )['seen'] );

		$service->live( $case, $case->manager_id, true, 0, true );
		$this->assertSame( $id, $service->conversations( $case, $owner, false )['seen'], 'The manager opened the chat: the client sees it read.' );
		$this->assertSame( $id, $service->conversations( $case, $case->manager_id, true )['seen'], 'The client wrote it, so their side saw it.' );
	}

	public function test_live_gives_the_open_conversation_then_only_what_is_new(): void {
		[ $case, $owner ] = $this->family();
		$service          = new MessageService( $this->app );
		$old              = $service->post( $case, $owner, 'שיחה ישנה' );
		$this->assertIsInt( $old );
		$this->assertTrue( $service->close( $case, $owner, $old ) );
		$open = $service->post( $case, $owner, 'שיחה חדשה' );
		$this->assertIsInt( $open );

		$first = $service->live( $case, $case->manager_id, true, 0, false );
		$this->assertSame( array( $open ), array_column( $first['messages'], 'id' ), 'The first call: the open conversation only.' );
		$this->assertSame( 1, $first['unread'], 'Without active, nothing is marked seen.' );

		$this->assertSame( array(), $service->live( $case, $case->manager_id, true, $open, true )['messages'] );
		$next = $service->post( $case, $owner, 'ועוד שאלה' );
		$this->assertIsInt( $next );

		$more = $service->live( $case, $case->manager_id, true, $open, true );
		$this->assertSame( array( $next ), array_column( $more['messages'], 'id' ) );
		$this->assertSame( 0, $more['unread'], 'Active: what was shown is seen.' );
	}

	public function test_a_chat_that_fell_behind_gets_the_oldest_waiting_first(): void {
		[ $case ] = $this->family();
		$service  = new MessageService( $this->app );
		$ids      = array();

		for ( $i = 1; $i <= 4; $i++ ) {
			$id = $service->reply( $case, $case->manager_id, 'הודעה ' . $i );
			$this->assertIsInt( $id );
			$ids[] = $id;
		}

		$this->assertSame( array_slice( $ids, 0, 2 ), array_column( $this->app->messages->after( $case->id, 0, 2 ), 'id' ), 'Regression: the oldest waiting come first, so the next call gets the rest.' );
		$this->assertSame( array_slice( $ids, 2, 2 ), array_column( $this->app->messages->after( $case->id, $ids[1], 2 ), 'id' ) );
		$this->assertSame( array_slice( $ids, 2, 2 ), array_column( $this->app->messages->latest( $case->id, 0, 2 ), 'id' ), 'Opening a chat shows the latest.' );
	}

	public function test_a_message_for_the_chat_screen(): void {
		[ $case, $owner ] = $this->family();
		$service          = new MessageService( $this->app );
		$hello            = $service->post( $case, $owner, '👍🏽 🙏' );
		$text             = $service->post( $case, $owner, 'I <3 it 😀' );
		$this->assertIsInt( $hello );
		$this->assertIsInt( $text );

		$client = $service->thread( $case, $owner, false );
		$this->assertTrue( $client[0]['ours'] && $client[0]['mine'] && $client[0]['big'], 'Only emoji: shown large.' );
		$this->assertFalse( $client[1]['big'] );
		$this->assertSame( 'I <3 it 😀', $client[1]['body'], 'The form stores "<" as an entity; the screen gets the text.' );
		$this->assertSame( 'היום', $client[0]['day_label'] );
		$this->assertSame( wp_date( 'Y-m-d', self::NOW ), $client[0]['day'] );
		$this->assertMatchesRegularExpression( '/^\d\d:\d\d$/', $client[0]['time'] );
		$this->assertStringStartsWith( 'ההודעה שלך', $client[0]['label'] );

		$staff = $service->thread( $case, $case->manager_id, true );
		$this->assertFalse( $staff[0]['ours'], 'On the staff screen, the clients are the other side.' );
		$this->assertStringContainsString( (string) get_userdata( $owner )->user_email, $staff[0]['note'], 'Staff see the address.' );

		$reply = $service->reply( $case, $case->manager_id, 'בשמחה' );
		$this->assertIsInt( $reply );
		$back = $service->one( $case, $reply, $owner, false );
		$this->assertIsArray( $back );
		$this->assertSame( array( false, true, 'מנהל הפרויקט' ), array( $back['ours'], $back['staff'], $back['tag'] ) );
		$this->assertNull( $service->one( $this->case_for( $this->manager() ), $reply, $owner, false ), 'Negative: a message of another case.' );
	}

	public function test_the_chat_day_heading(): void {
		$this->assertSame( 'היום', \Diromax\Portal\Service\Labels::chat_day( '2026-12-07', '2026-12-07' ) );
		$this->assertSame( 'אתמול', \Diromax\Portal\Service\Labels::chat_day( '2026-12-06', '2026-12-07' ) );
		$this->assertSame( 'אתמול', \Diromax\Portal\Service\Labels::chat_day( '2026-12-31', '2027-01-01' ) );
		$this->assertSame( '05.12.2026', \Diromax\Portal\Service\Labels::chat_day( '2026-12-05', '2026-12-07' ) );
	}

	public function test_someone_in_the_chat_gets_no_email_and_others_do(): void {
		[ $case, $owner ] = $this->family();
		$service          = new MessageService( $this->app );

		// The manager has the chat open.
		$service->live( $case, $case->manager_id, true, 0, true );
		$id = $service->post( $case, $owner, 'אתה כאן?' );
		$this->assertIsInt( $id );
		$this->assertSame( array(), $this->mails_to( $case->manager_id ), 'The manager reads it in the chat.' );
		$this->assertSame( 'saved', $this->app->messages->thread( $case->id )[0]['stage'] );
		$this->assertSame( array( 'emailed' => 0 ), $this->app->audit->for_case( $case->id )[0]['details'] );

		// Ninety seconds later the chat is no longer on their screen.
		$this->clock->advance( MessageService::ACTIVE_SECONDS + 1 );
		$this->assertIsInt( $service->post( $case, $owner, 'עדיין מחכה' ) );
		$mail = $this->mails_to( $case->manager_id );
		$this->assertCount( 1, $mail );
		$this->assertStringContainsString( 'הודעה ממשפחת כהן', (string) $mail[0]['subject'], 'Not the first message of the conversation.' );

		// The client has the chat open: the reply reaches them there; the viewer gets it by email.
		$service->live( $case, $owner, false, 0, true );
		$this->mails = array();
		$this->assertIsInt( $service->reply( $case, $case->manager_id, 'כן, הנה אני' ) );
		$this->assertSame( array(), $this->mails_to( $owner ) );
		$this->assertCount( 1, $this->mails );
	}

	public function test_leaving_the_chat_brings_email_back_at_once(): void {
		[ $case, $owner ] = $this->family();
		$service          = new MessageService( $this->app );

		$this->assertSame( 200, $this->api( $case->manager_id, 'GET', $case, array( 'active' => '1' ) )->get_status() );
		$this->assertIsInt( $service->post( $case, $owner, 'ראשונה' ) );
		$this->assertSame( array(), $this->mails_to( $case->manager_id ), 'The chat is on the manager\'s screen.' );
		$this->assertCount( 1, $this->api( $case->manager_id, 'GET', $case, array( 'active' => '1' ) )->get_data()['messages'], 'It shows there.' );

		$this->assertSame( 404, $this->api( $owner, 'POST', $this->case_for( $this->manager() ), array(), '/away' )->get_status(), 'Negative: another case.' );
		$this->assertSame( 401, $this->api( 0, 'POST', $case, array(), '/away' )->get_status(), 'Negative: signed out.' );
		$left = $this->api( $case->manager_id, 'POST', $case, array(), '/away' );
		$this->assertSame( 200, $left->get_status() );
		$this->assertStringContainsString( 'no-store', $left->get_headers()['Cache-Control'] );

		$this->assertIsInt( $service->post( $case, $owner, 'שנייה' ) );
		$this->assertCount( 1, $this->mails_to( $case->manager_id ), 'Gone from the chat: emailed, without waiting.' );
		$this->assertGreaterThan( 0, $this->app->chat_seen->last_seen( $case->id, $case->manager_id ), 'What they read stays read.' );
	}

	public function test_a_new_conversation_says_so_in_the_email(): void {
		[ $case, $owner ] = $this->family();
		$service          = new MessageService( $this->app );

		$this->assertIsInt( $service->reply( $case, $case->manager_id, 'שלום, פתחנו את התיק' ) );
		$mail = $this->mails_to( $owner );
		$this->assertCount( 1, $mail );
		$this->assertStringContainsString( 'שיחה חדשה ממנהל הפרויקט', (string) $mail[0]['subject'] );
		$this->assertStringContainsString( 'שלום, פתחנו את התיק', (string) $mail[0]['message'] );

		$this->assertIsInt( $service->reply( $case, $case->manager_id, 'ועוד דבר' ) );
		$this->assertStringContainsString( 'תשובה ממנהל הפרויקט', (string) $this->mails_to( $owner )[1]['subject'] );
	}

	public function test_staff_writing_is_rate_limited(): void {
		[ $case ] = $this->family();

		for ( $i = 0; $i < 200; $i++ ) {
			$this->app->limiter->attempt( 'staff_message', (string) $case->manager_id, 200, HOUR_IN_SECONDS );
		}

		$this->assertSame( 'dx_rate_limited', ( new MessageService( $this->app ) )->reply( $case, $case->manager_id, 'עוד אחת' )->get_error_code() );
	}

	public function test_the_screens_count_and_mark_read(): void {
		[ $case, $owner ] = $this->family();
		$service          = new MessageService( $this->app );
		$this->assertIsInt( $service->reply( $case, $case->manager_id, 'יש עדכון' ) );

		$view = ( new CaseView( $this->app ) )->build( $case, $owner, 'finance' );
		$this->assertSame( 1, $view['unread'] );
		$this->assertNull( $view['chat'], 'The conversation loads on its tab only.' );
		$this->assertSame( ChatApi::url( $case ), $view['chat_api'] );

		$view = ( new CaseView( $this->app ) )->build( $case, $owner, 'messages' );
		$this->assertSame( 0, $view['unread'], 'Opening the chat marks it read.' );
		$this->assertCount( 1, $view['chat']['open'] );

		$this->assertIsInt( $service->post( $case, $owner, 'תודה' ) );
		wp_set_current_user( $case->manager_id );
		$pages = new Pages( $this->app );
		$this->assertSame( array( 1, 1 ), array( $pages->case_data( $case, $case->manager_id, 'overview' )['unread'], $pages->case_data( $case, $case->manager_id, 'overview' )['counts']['messages'] ) );
		$this->assertSame( 0, $pages->case_data( $case, $case->manager_id, 'messages' )['unread'] );
	}

	public function test_the_floating_button_shows_on_case_screens_but_not_on_the_chat(): void {
		[ $case, $owner ] = $this->family();
		$this->assertIsInt( ( new MessageService( $this->app ) )->reply( $case, $case->manager_id, 'שלום' ) );
		wp_set_current_user( $owner );

		$html = $this->portal( $case, $owner, 'finance' );
		$this->assertStringContainsString( 'class="dxc-fab"', $html );
		$this->assertStringContainsString( '<dialog class="dxc-drawer"', $html );
		$this->assertMatchesRegularExpression( '/data-dxc-unread-n>1</', $html );
		$this->assertStringContainsString( 'name="dx_step" value="message"', $html, 'Without the endpoint the window\'s form still posts.' );

		$html = $this->portal( $case, $owner, 'messages' );
		$this->assertStringNotContainsString( 'class="dxc-fab"', $html );
		$this->assertStringContainsString( 'data-dxc="page"', $html );
		$this->assertStringContainsString( 'data-dxc-emoji', $html );
		$this->assertStringContainsString( '<template data-dxc-tpl>', $html );
	}

	/**
	 * The portal's case page.
	 *
	 * @param CaseRecord $record Case.
	 * @param int        $viewer Viewer.
	 * @param string     $tab    Tab.
	 * @return string
	 */
	private function portal( CaseRecord $record, int $viewer, string $tab ): string {
		$view           = ( new CaseView( $this->app ) )->build( $record, $viewer, $tab );
		$view['self']   = 'https://example.org/portal/case/';
		$view['notice'] = null;
		$view['hello']  = '';

		ob_start();
		include DX_PORTAL_DIR . 'templates/portal/case.php';

		return (string) ob_get_clean();
	}

	public function test_the_endpoint_reads_and_writes_for_the_people_of_the_case(): void {
		[ $case, $owner, $viewer ] = $this->family();

		$this->assertSame( 401, $this->api( 0, 'GET', $case )->get_status(), 'Negative: signed out.' );
		$this->assertSame( 404, $this->api( $this->client( 'other@example.org' ), 'GET', $case )->get_status(), 'Negative: a client of no case of theirs.' );
		$this->assertSame( 404, $this->api( $this->manager(), 'POST', $case, array( 'body' => 'לא שלי' ) )->get_status(), 'Negative: a manager of other cases.' );

		$sent = $this->api( $owner, 'POST', $case, array( 'body' => 'שלום 👋' ) );
		$this->assertSame( 201, $sent->get_status() );
		$this->assertSame( array( true, true, 'שלום 👋' ), array( $sent->get_data()['message']['mine'], $sent->get_data()['message']['ours'], $sent->get_data()['message']['body'] ) );
		$this->assertStringContainsString( 'no-store', $sent->get_headers()['Cache-Control'] );

		$this->assertSame( 400, $this->api( $owner, 'POST', $case, array( 'body' => "  \n" ) )->get_status() );
		$this->assertSame( 403, $this->api( $viewer, 'POST', $case, array( 'body' => 'צופה' ) )->get_status(), 'Negative: a viewer reads but does not write.' );

		$read = $this->api( $case->manager_id, 'GET', $case, array( 'active' => '1' ) );
		$this->assertSame( 200, $read->get_status() );
		$this->assertCount( 1, $read->get_data()['messages'] );
		$this->assertFalse( $read->get_data()['messages'][0]['ours'] );
		$this->assertSame( 0, $read->get_data()['unread'] );

		$answer = $this->api( $case->manager_id, 'POST', $case, array( 'body' => 'ברוכים הבאים' ) );
		$this->assertSame( 201, $answer->get_status() );
		$this->assertTrue( $answer->get_data()['message']['staff'], 'Staff write as the team.' );

		$poll = $this->api( $viewer, 'GET', $case, array( 'after' => (string) $read->get_data()['messages'][0]['id'] ) );
		$this->assertSame( array( 'ברוכים הבאים' ), array_column( $poll->get_data()['messages'], 'body' ), 'The viewer reads.' );
	}

	public function test_privacy_erasure_forgets_what_someone_read(): void {
		[ $case, $owner ] = $this->family();
		$service          = new MessageService( $this->app );
		$this->assertIsInt( $service->reply( $case, $case->manager_id, 'שלום' ) );
		$service->live( $case, $owner, false, 0, true );
		$this->assertGreaterThan( 0, $this->app->chat_seen->last_seen( $case->id, $owner ) );

		( new Retention( $this->app ) )->erase( (string) get_userdata( $owner )->user_email );
		$this->assertSame( 0, $this->app->chat_seen->last_seen( $case->id, $owner ) );
	}
}
