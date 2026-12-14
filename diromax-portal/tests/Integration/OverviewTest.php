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
use Diromax\Portal\Service\Stages;
use Diromax\Portal\Settings;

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

		$this->assertSame( 1, substr_count( $html, '<li class="dxp-stage dxp-stage--done">' ) );
		$this->assertSame( 1, substr_count( $html, '<li class="dxp-stage dxp-stage--done dxp-stage--cheer">' ), 'The stage just done lights up (spec 37).' );
		$this->assertMatchesRegularExpression( '#<li class="dxp-stage dxp-stage--done">\s*<span class="dxp-stage__n" aria-hidden="true">✓</span>#u', $html );
		$this->assertMatchesRegularExpression( '#<li class="dxp-stage dxp-stage--active" aria-current="step">\s*<span class="dxp-stage__n" aria-hidden="true">03</span>#u', $html );
		$this->assertMatchesRegularExpression( '#<span class="dxp-stage__s">בתהליך</span>#u', $html );
		$this->assertMatchesRegularExpression( '#<li class="dxp-stage dxp-stage--pending">.*?<span class="dxp-sr">טרם התחיל</span>#su', $html, 'What is ahead is told to screen readers only.' );
		$this->assertStringContainsString( '<ul class="dxp-tags">', $html );
		$this->assertStringContainsString( 'בוקר טוב, משפחת כהן', $html );
	}

	public function test_the_head_says_which_stage_we_are_in_what_happens_in_it_and_how_far_we_are(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$moved   = $this->app->case_service->move_to_stage( $this->case_for( $manager, $owner ), 3, false, $manager );
		$this->assertInstanceOf( CaseRecord::class, $moved );

		$html = $this->page( $moved, $owner );
		$now  = self::part( $html, 'dxp-now dxp-now--active', 'div' );

		$this->assertStringContainsString( 'אנחנו עכשיו בשלב', $now );
		$this->assertMatchesRegularExpression( '#שלב <span class="dxp-num">03</span> מתוך <span class="dxp-num">07</span>#u', $now );
		$this->assertStringContainsString( '<h2 class="dxp-now__t">ליווי תכנוני — אדריכל ויועצים</h2>', $html );
		$this->assertStringContainsString( Stages::built_in()->about( 3 ), $html, 'What happens in the stage, in the words of the home page.' );
		$this->assertMatchesRegularExpression( '#<span class="dxp-num">2</span> מתוך <span class="dxp-num">7</span> שלבים הושלמו#u', $html );
		$this->assertStringContainsString( '<span class="dxp-progress__bar" aria-hidden="true"><i style="width:28%"></i></span>', $html );
	}

	public function test_with_nothing_in_progress_the_next_stage_shows_and_a_finished_case_says_so(): void {
		$case  = $this->case_for( $this->manager() );
		$state = static fn( string $status ): array => array(
			'status'  => $status,
			'started' => null,
			'done'    => null,
			'due'     => null,
		);
		$with  = static fn( string ...$statuses ): CaseRecord => new CaseRecord( ...array_merge( get_object_vars( $case ), array( 'stages' => array_combine( range( 1, 7 ), array_map( $state, $statuses ) ) ) ) );

		$next = CaseView::journey( $with( 'done', 'done', 'pending', 'pending', 'pending', 'pending', 'pending' ) );
		$this->assertSame( 'next', $next['kind'] );
		$this->assertSame( '03', $next['stages'][0]['number'] );
		$this->assertSame( array( 2, 7, 28 ), array( $next['done'], $next['total'], $next['percent'] ) );

		$done = CaseView::journey( $with( 'done', 'done', 'done', 'skipped', 'done', 'done', 'done' ) );
		$this->assertSame( 'finished', $done['kind'] );
		$this->assertSame( array(), $done['stages'] );
		$this->assertSame( array( 6, 6, 100 ), array( $done['done'], $done['total'], $done['percent'] ), 'A stage that is not relevant counts in neither.' );

		$parallel = CaseView::journey( $with( 'done', 'active', 'active', 'pending', 'pending', 'pending', 'pending' ) );
		$this->assertSame( array( '02', '03' ), array_column( $parallel['stages'], 'number' ), 'Every stage in progress is shown.' );
	}

	public function test_every_stage_is_explained_in_a_fold(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$html    = $this->page( $this->case_for( $manager, $owner ), $owner );
		$about   = self::part( $html, 'dxp-about', 'details' );

		$this->assertStringContainsString( '<summary>מה קורה בכל שלב?</summary>', $about );
		$this->assertSame( 7, substr_count( $about, '<li class="dxp-about__item' ) );

		foreach ( range( 1, 7 ) as $number ) {
			$this->assertStringContainsString( Stages::built_in()->name( $number ), $about );
			$this->assertStringContainsString( Stages::built_in()->about( $number ), $about );
		}
	}

	public function test_nothing_waiting_says_so_and_each_section_has_an_icon_and_lands_on_the_sections(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$html    = $this->page( $this->case_for( $manager, $owner ), $owner );

		$this->assertStringContainsString( '<h2 class="dxp-clear__t" id="dxp-clear-title">אין כרגע משהו שמחכה לך</h2>', $html );
		$this->assertStringContainsString( '<nav class="dxp-tabs" id="dxp-tabs"', $html );
		$this->assertMatchesRegularExpression( '#<a class="dxp-tab" href="[^"]*tab=documents\#dxp-tabs">\s*<span class="dxp-tab__ico"><svg class="dxp-ico dxp-ico--doc"#', $html, 'A section opens where the sections are, not at the top of the page.' );
		$this->assertSame( substr_count( $html, '<a class="dxp-tab"' ), substr_count( $html, '<span class="dxp-tab__ico"><svg' ), 'Every section has its icon.' );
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
		$this->assertMatchesRegularExpression( '#<a class="dxp-btn dxp-btn--orange" href="[^"]*tab=messages\#dxc" data-dxc-also="dxc-drawer">#', $pm, 'Without JavaScript it is a link to the chat.' );

		$pm = self::part( $this->page( $case, $owner, 'messages' ), 'dxp-pm', 'aside' );
		$this->assertStringContainsString( '<a class="dxp-btn dxp-btn--orange" href="#dxc">', $pm, 'On the chat itself it goes to the chat.' );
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

	public function test_the_head_shows_what_the_project_is_and_the_city_in_orange(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$html    = $this->page( $this->case_for( $manager, $owner ), $owner );

		$this->assertStringContainsString( '<p class="dxp-scope"><i aria-hidden="true"></i>הוספת יחידת דיור על הגג</p>', $html );
		$this->assertMatchesRegularExpression( '#<h1 id="dxp-case-title">\s*רח׳ הזית 14,\s*<span class="dxp-go">קריית אונו</span>\s*</h1>#u', $html );
		$this->assertStringNotContainsString( '<li class="dxp-tag">הוספת יחידת דיור', $html, 'The project is said once, above the title.' );
	}

	public function test_the_vision_and_a_single_note_close_the_case_page(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$case    = $this->case_for( $manager, $owner );

		Settings::save(
			array(
				'vision'     => "שורה ראשונה\nשורה שנייה",
				'motivation' => 'המשפט של היום.',
			)
		);
		$html   = $this->page( $case, $owner, 'overview' );
		$spirit = self::part( $html, 'dxp-spirit', 'section' );

		$this->assertStringContainsString( 'aria-labelledby="dxp-spirit-title"', $html );
		$this->assertStringNotContainsString( 'החזון שלנו', $spirit, 'No small title over the vision (1.31.1).' );
		$this->assertStringNotContainsString( 'dxp-eyebrow', $spirit );
		$this->assertMatchesRegularExpression( '#<h2 class="dxp-spirit__t" id="dxp-spirit-title">\s*<span class="dxp-spirit__l">שורה ראשונה</span>\s*<span class="dxp-spirit__l dxp-go">שורה שנייה</span>\s*</h2>#u', $html, 'The last line in orange.' );
		$this->assertMatchesRegularExpression( '#<figure class="dxp-memo is-on">\s*<blockquote class="dxp-memo__q"><p>המשפט של היום.</p></blockquote>\s*<figcaption class="dxp-memo__by">צוות דירומקס</figcaption>#u', $html );
		$this->assertNotSame( '', $spirit );
		$this->assertStringNotContainsString( 'data-dxp-notes', $spirit, 'One note does not turn.' );
		$this->assertStringNotContainsString( 'dxp-notes__nav', $spirit );
		$this->assertGreaterThan( (int) strpos( $html, '<nav class="dxp-tabs"' ), (int) strpos( $html, '<section class="dxp-spirit"' ), 'Lower down, under the sections.' );
		$this->assertStringContainsString( '<section class="dxp-spirit"', $this->page( $case, $owner, 'finance' ), 'On every section of the case.' );
	}

	public function test_an_empty_vision_or_list_hides_that_part_and_both_empty_hide_the_section(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$case    = $this->case_for( $manager, $owner );

		Settings::save(
			array(
				'vision'     => '',
				'motivation' => 'רק משפט.',
			)
		);
		$html = $this->page( $case, $owner );
		$this->assertStringContainsString( '<section class="dxp-spirit" aria-label="פתקים מצוות דירומקס">', $html );
		$this->assertStringNotContainsString( 'dxp-spirit__t', $html );

		Settings::save(
			array(
				'vision'     => 'רק חזון.',
				'motivation' => "\n  \n",
			)
		);
		$html = $this->page( $case, $owner );
		$this->assertStringContainsString( 'dxp-spirit__in dxp-spirit__in--solo', $html );
		$this->assertStringNotContainsString( 'dxp-memo', $html );

		Settings::save(
			array(
				'vision'     => '',
				'motivation' => '',
			)
		);
		$this->assertStringNotContainsString( 'dxp-spirit', $this->page( $case, $owner ), 'Negative: nothing to say, no section.' );
	}

	public function test_the_lines_are_cleaned_cut_and_counted_and_escaped_on_the_page(): void {
		$saved = Settings::save(
			array(
				'vision'     => "  א  \n\nב\nג\nד",
				'motivation' => implode( "\n", array_fill( 0, 30, str_repeat( 'מ', 200 ) ) ),
			)
		);

		$this->assertSame( "א\nב\nג", $saved['vision'], 'Three lines at most, empty lines dropped.' );
		$this->assertCount( Settings::MOTIVATION_LINES, $saved['motivation'] );
		$this->assertSame( 140, mb_strlen( $saved['motivation'][0] ) );
		$this->assertSame( Settings::defaults()['motivation'], Settings::sanitize( array() )['motivation'], 'Not sent at all: the defaults.' );
		$this->assertSame( array(), Settings::sanitize( array( 'motivation' => array( 'x' => array( 'nested' ) ) ) )['motivation'], 'Negative: anything but lines is no lines.' );

		$manager = $this->manager();
		$owner   = $this->client();
		Settings::save(
			array(
				'vision'     => '<b>חזון</b>',
				'motivation' => '<script>alert(1)</script>',
			)
		);
		$html = $this->page( $this->case_for( $manager, $owner ), $owner );
		$this->assertStringNotContainsString( '<script>alert(1)</script>', $html, 'Negative: written as text.' );
		$this->assertStringNotContainsString( '<b>חזון</b>', $html );
	}

	public function test_several_notes_take_turns_from_todays_note_with_buttons_to_stop_and_turn(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$case    = $this->case_for( $manager, $owner );
		$lines   = array( 'פתק אלף', 'פתק בית', 'פתק גימל' );

		Settings::save( array( 'motivation' => implode( "\n", $lines ) ) );
		$order  = \Diromax\Portal\Domain\Motivation::from_today( $lines, $this->clock->today(), $case->public_id );
		$spirit = self::part( $this->page( $case, $owner ), 'dxp-spirit', 'section' );

		$this->assertStringContainsString( '<div class="dxp-notes dxp-notes--many" role="region" aria-roledescription="פתקים מתחלפים" aria-label="פתקים מצוות דירומקס" data-dxp-notes>', $spirit );
		$this->assertStringContainsString( '<div class="dxp-notes__stack" aria-live="off">', $spirit );
		$this->assertSame( 3, substr_count( $spirit, '<figure class="dxp-memo' ) );
		$this->assertSame( 1, substr_count( $spirit, 'dxp-memo is-on' ), 'Without JavaScript one note shows.' );
		$this->assertMatchesRegularExpression( '#<figure class="dxp-memo is-on" role="group" aria-roledescription="פתק" aria-label="1 מתוך 3">\s*<blockquote class="dxp-memo__q"><p>' . preg_quote( $order[0], '#' ) . '</p>#u', $spirit, 'Today\'s note first.' );
		$this->assertLessThan( strpos( $spirit, $order[2] ), strpos( $spirit, $order[1] ), 'Then the others in the office\'s order.' );
		$this->assertStringContainsString( '<div class="dxp-notes__nav" hidden>', $spirit, 'The buttons appear with the script.' );
		$this->assertStringContainsString( 'data-dxp-notes-play data-dxp-stop="עצירת החלפת הפתקים" data-dxp-start="הפעלת החלפת הפתקים" aria-label="עצירת החלפת הפתקים"', $spirit, 'A way to stop what moves (WCAG 2.2.2).' );
		$this->assertStringContainsString( 'data-dxp-notes-prev aria-label="הפתק הקודם"', $spirit );
		$this->assertStringContainsString( 'data-dxp-notes-next aria-label="הפתק הבא"', $spirit );
		$this->assertStringContainsString( 'aria-label="3 מתוך 3"', $spirit, 'A screen reader hears which note it is.' );
		$this->assertStringNotContainsString( 'dxp-notes__at', $spirit, 'No counter beside the buttons (1.31.1).' );
	}

	public function test_the_texts_of_the_first_version_follow_the_new_ones_until_someone_edits_them(): void {
		$first = Settings::save(
			array(
				'vision'     => "אנחנו לא מייעצים ונעלמים.\nאנחנו לוקחים את הנכס עד הסוף.",
				'motivation' => "מגיע לכם את המקסימום. אנחנו כאן כדי שתקבלו אותו.\nכל שלב שנסגר מקרב את הנכס לשווי החדש שלו.\nהבירוקרטיה, הספקים והחתימות עלינו. ההחלטות שלכם.\nשווי לא נבנה ביום אחד. הוא נבנה שלב אחרי שלב.\nנכס שמנוצל עד הסוף הוא נכס שעובד בשבילכם.",
			)
		);

		$this->assertSame( Settings::defaults()['vision'], $first['vision'] );
		$this->assertStringContainsString( 'עד הגשמת החלום', $first['vision'] );
		$this->assertSame( Settings::defaults()['motivation'], $first['motivation'] );
		$this->assertCount( 12, $first['motivation'] );

		$edited = Settings::save(
			array(
				'vision'     => "אנחנו לא מייעצים ונעלמים.\nשורה שלנו.",
				'motivation' => 'מגיע לכם את המקסימום. אנחנו כאן כדי שתקבלו אותו.',
			)
		);
		$this->assertSame( "אנחנו לא מייעצים ונעלמים.\nשורה שלנו.", $edited['vision'], 'Negative: an edited text stays.' );
		$this->assertSame( array( 'מגיע לכם את המקסימום. אנחנו כאן כדי שתקבלו אותו.' ), $edited['motivation'] );
	}
}
