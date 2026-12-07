<?php
/**
 * The overview on top of the client's case page (spec 32).
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Integration;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Domain\MemberRole;
use Diromax\Portal\Portal\CaseView;
use Diromax\Portal\Service\DecisionService;
use Diromax\Portal\Service\DocRequestService;

final class OverviewTest extends PortalTestCase {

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
	 * One part of the page, from its opening tag to the matching close.
	 *
	 * @param string $html  Page.
	 * @param string $name  Class of the part.
	 * @param string $tag   Its element.
	 * @return string
	 */
	private static function part( string $html, string $name, string $tag ): string {
		$start = strpos( $html, '<' . $tag . ' class="' . $name . '"' );

		if ( false === $start ) {
			return '';
		}

		$end = strpos( $html, '</' . $tag . '>', $start );

		return substr( $html, $start, false === $end ? null : $end - $start );
	}

	public function test_a_payment_a_decision_and_a_document_wait_for_the_owner(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$case    = $this->case_for( $manager, $owner );

		$this->app->ledger_service->add(
			$case,
			array(
				'type'        => 'request',
				'entry_date'  => '2026-11-01',
				'due_date'    => '2026-12-20',
				'amount'      => '1000',
				'description' => 'אגרה',
				'pay_to'      => 'supplier',
				'payee'       => 'עירייה',
				'visible'     => '1',
			),
			$manager
		);
		$this->assertIsInt(
			( new DecisionService( $this->app ) )->create(
				$case,
				array(
					'title'       => 'צבע החזית',
					'body'        => 'לפי ההדמיה.',
					'amount'      => '',
					'document_id' => '',
					'due_date'    => '',
					'notify'      => '',
				),
				$manager
			)
		);
		$this->assertIsInt( ( new DocRequestService( $this->app ) )->create( $case, array( 'title' => 'נסח טאבו' ), $manager ) );

		$todo = self::part( $this->page( $case, $owner ), 'dxp-todo', 'section' );

		$this->assertStringContainsString( 'מחכה לך', $todo );
		$this->assertStringContainsString( 'דרישת תשלום פתוחה', $todo );
		$this->assertStringContainsString( '1,000 ₪', $todo );
		$this->assertStringContainsString( 'למי משלמים: עירייה', $todo );
		$this->assertStringContainsString( 'החלטה אחת שמחכה לאישורך', $todo );
		$this->assertStringContainsString( 'להעלות: נסח טאבו', $todo );
		$this->assertMatchesRegularExpression( '#<a class="dxp-act" href="[^"]*tab=decisions"#', $todo, 'Each task leads to the tab that does it.' );
		$this->assertStringContainsString( '<svg class="dxp-ico dxp-ico--decide"', $todo );
		$this->assertStringContainsString( 'aria-hidden="true" focusable="false"', $todo, 'Icons are hidden from screen readers.' );
	}

	public function test_a_viewer_is_not_asked_to_decide_and_nothing_waiting_shows_no_section(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$viewer  = $this->client( 'viewer' . wp_rand() . '@example.org' );
		$case    = $this->case_for( $manager, $owner );
		$this->app->members->upsert( $case->id, $viewer, MemberRole::Viewer, true, $this->clock->mysql() );

		$this->assertStringNotContainsString( 'class="dxp-todo"', $this->page( $case, $owner ) );

		$this->assertIsInt(
			( new DecisionService( $this->app ) )->create(
				$case,
				array(
					'title'       => 'צבע החזית',
					'body'        => 'לפי ההדמיה.',
					'amount'      => '',
					'document_id' => '',
					'due_date'    => '',
					'notify'      => '',
				),
				$manager
			)
		);

		$this->assertStringContainsString( 'החלטה אחת שמחכה לאישורך', $this->page( $case, $owner ) );
		$this->assertStringNotContainsString( 'class="dxp-todo"', $this->page( $case, $viewer ), 'Negative: a viewer cannot answer, so nothing waits for them.' );
	}

	public function test_the_money_is_one_card_with_the_budget_and_the_cost(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$case    = $this->case_for( $manager, $owner );
		$this->app->ledger_service->add( $case, self::expense( array( 'funding' => 'project' ) ), $manager );

		$html = $this->page( $case, $owner );
		$sum  = self::part( $html, 'dxp-sum', 'section' );

		$this->assertStringNotContainsString( 'dxp-kpi', $html, 'The five tiles are gone.' );
		$this->assertStringContainsString( 'המצב הכספי', $sum );
		$this->assertStringContainsString( 'עלות עד היום', $sum );
		$this->assertStringContainsString( 'תקציב מאושר', $sum );
		$this->assertStringContainsString( 'התחייבויות פתוחות', $sum );
		$this->assertMatchesRegularExpression( '#<div class="dxp-sum__item dxp-sum__item--hl">\s*<dt>יתרה בחשבון הפרויקט</dt>#u', $sum, 'The project account stands out.' );
		$this->assertSame(
			array( 'budget', 'cost', 'committed', 'balance' ),
			array_column( ( new CaseView( $this->app ) )->build( $case, $owner, 'finance' )['kpis'], 'key' )
		);
	}

	public function test_the_stages_show_a_check_the_current_step_and_no_text_for_what_is_ahead(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$case    = $this->case_for( $manager, $owner );
		$moved   = $this->app->case_service->move_to_stage( $case, 3, false, $manager );
		$this->assertInstanceOf( CaseRecord::class, $moved );

		$html = $this->page( $moved, $owner );

		$this->assertSame( 2, substr_count( $html, '<li class="dxp-stage dxp-stage--done">' ) );
		$this->assertMatchesRegularExpression( '#<li class="dxp-stage dxp-stage--done">\s*<span class="dxp-stage__n" aria-hidden="true">✓</span>#u', $html );
		$this->assertMatchesRegularExpression( '#<li class="dxp-stage dxp-stage--active" aria-current="step">\s*<span class="dxp-stage__n" aria-hidden="true">03</span>#u', $html );
		$this->assertMatchesRegularExpression( '#<span class="dxp-stage__s">בתהליך</span>#u', $html );
		$this->assertMatchesRegularExpression( '#<li class="dxp-stage dxp-stage--pending">.*?<span class="dxp-sr">טרם התחיל</span>#su', $html, 'What is ahead is told to screen readers only.' );
		$this->assertStringContainsString( '<ul class="dxp-tags">', $html );
		$this->assertStringContainsString( 'בוקר טוב, משפחת כהן', $html );
	}

	public function test_the_manager_card_has_initials_and_a_chat_button_into_the_window(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$case    = $this->case_for( $manager, $owner );
		wp_update_user(
			array(
				'ID'           => $manager,
				'display_name' => 'דניאל לוי',
			)
		);

		$pm = self::part( $this->page( $case, $owner ), 'dxp-pm', 'aside' );

		$this->assertStringContainsString( '<span class="dxp-pm__av" aria-hidden="true">דל</span>', $pm );
		$this->assertMatchesRegularExpression( '#<a class="dxp-btn dxp-btn--blue" href="[^"]*tab=messages\#dxc" data-dxc-also="dxc-drawer">#', $pm, 'Without JavaScript it is a link to the chat.' );

		$pm = self::part( $this->page( $case, $owner, 'messages' ), 'dxp-pm', 'aside' );
		$this->assertStringContainsString( '<a class="dxp-btn dxp-btn--blue" href="#dxc">', $pm, 'On the chat itself it goes to the chat.' );
	}

	public function test_staff_previewing_the_portal_have_the_chat_button_and_write_as_staff(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$case    = $this->case_for( $manager, $owner );

		$html = $this->page( $case, $manager );

		$this->assertStringContainsString( 'class="dxp-preview"', $html );
		$this->assertStringContainsString( 'class="dxc-fab"', $html );
		$this->assertStringContainsString( '<dialog class="dxc-drawer"', $html );
		$this->assertStringContainsString( 'שיחה עם הלקוחות', $html );
		$this->assertStringContainsString( 'name="action" value="dx_portal_reply_message"', $html, 'Without the endpoint the window posts as staff.' );
		$this->assertStringNotContainsString( 'name="dx_step" value="message"', $html, 'Negative: never the client\'s form.' );
		$this->assertMatchesRegularExpression( '#<a class="dxc-fab" href="[^"]*wp-admin[^"]*tab=messages\#dxc"#', $html );

		$this->assertStringNotContainsString( 'class="dxc-fab"', $this->page( $case, $manager, 'messages' ), 'Not over the chat itself.' );
	}
}
