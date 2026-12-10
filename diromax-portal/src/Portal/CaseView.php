<?php
/**
 * Portal view models.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Portal;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Data\DocumentRecord;
use Diromax\Portal\Data\LedgerRow;
use Diromax\Portal\Domain\BudgetTree;
use Diromax\Portal\Domain\CaseStatus;
use Diromax\Portal\Domain\CaseSummary;
use Diromax\Portal\Domain\EntryStatus;
use Diromax\Portal\Domain\EntryType;
use Diromax\Portal\Domain\LedgerEntry;
use Diromax\Portal\Domain\Money;
use Diromax\Portal\Domain\Motivation;
use Diromax\Portal\Domain\StageProgress;
use Diromax\Portal\Domain\StageStatus;
use Diromax\Portal\Plugin;
use Diromax\Portal\Service\Contact;
use Diromax\Portal\Service\DecisionService;
use Diromax\Portal\Service\Labels;
use Diromax\Portal\Service\MeetingService;
use Diromax\Portal\Service\MessageService;
use Diromax\Portal\Service\PhotoService;
use Diromax\Portal\Service\PlanService;
use Diromax\Portal\Service\QuoteService;
use Diromax\Portal\Service\ScheduleService;
use Diromax\Portal\Service\VisitService;
use Diromax\Portal\Service\SignatureService;
use Diromax\Portal\Service\Stages;
use Diromax\Portal\Service\StoryService;
use Diromax\Portal\Service\ValueService;
use Diromax\Portal\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Builds what the portal templates print. Only data the client may see goes
 * in: visible entries, documents and updates; no internal notes; no audit log.
 */
final class CaseView {

	/**
	 * Constructor.
	 *
	 * @param Plugin $app Object graph.
	 */
	public function __construct( private readonly Plugin $app ) {}

	/**
	 * The "my cases" list.
	 *
	 * @param CaseRecord[] $cases Cases the user may view.
	 * @return array{cases: array<int, array{title:string, number:string, scope:string, stage:string, status:string, url:string}>}
	 */
	public static function list( array $cases ): array {
		return array(
			'cases' => array_map(
				static fn( CaseRecord $client_case ): array => array(
					'title'  => $client_case->title,
					'number' => $client_case->number,
					'scope'  => $client_case->scope,
					'stage'  => Stages::of( $client_case )->summary( $client_case->stages ),
					'status' => Labels::case_statuses()[ $client_case->status->value ] ?? '',
					'url'    => Router::case_url( $client_case ),
				),
				$cases
			),
		);
	}

	/**
	 * The case page.
	 *
	 * @param CaseRecord $client_case   Case.
	 * @param int        $viewer Viewing user.
	 * @param string     $tab    Requested tab.
	 * @return array<string, mixed>
	 */
	public function build( CaseRecord $client_case, int $viewer, string $tab ): array {
		return $this->compose( $client_case, $viewer, $tab, true );
	}

	/**
	 * The case page's data.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param int        $viewer      Viewing user.
	 * @param string     $tab         Requested tab.
	 * @param bool       $celebrate   Show, and so use up, the celebration of a stage just done; the printable report does not.
	 * @return array<string, mixed>
	 */
	private function compose( CaseRecord $client_case, int $viewer, string $tab, bool $celebrate ): array {
		$rows       = $this->app->ledger->for_case( $client_case->id, true );
		$summary    = $this->app->case_service->summary( $client_case, true );
		$tree       = $this->app->budget->tree( $client_case->id );
		$budget     = self::categories( $summary, $tree );
		$signatures = new SignatureService( $this->app );
		$signer     = $signatures->may_sign( $client_case, $viewer );
		$active     = in_array( $tab, Router::CASE_TABS, true ) ? $tab : 'finance';
		$entries    = $this->entries( $rows, $tree );
		$messages   = new MessageService( $this->app );

		// Opening the chat marks it read, before the badges count what is new.
		if ( 'messages' === $active ) {
			$messages->seen( $client_case, $viewer, $this->app->messages->last_id( $client_case->id ), true );
		}

		// Only the finance tab shows the plan.
		$plan = 'finance' === $active ? ( new PlanService( $this->app ) )->for_client( $client_case ) : array();

		$is_manager = $this->app->policy->can_manage_case( $viewer, $client_case );
		$photos     = ( new PhotoService( $this->app ) )->journal( $client_case, true );
		$story      = new StoryService( $this->app );

		return array(
			'case'       => array(
				'title'  => $client_case->title,
				'number' => $client_case->number,
				'scope'  => $client_case->scope,
				'track'  => $client_case->track,
				'closed' => 'closed' === $client_case->status->value,
			),
			'is_manager' => $is_manager,
			'manager'    => Contact::manager( $client_case->manager_id ),
			'stages'     => self::stages( $client_case ),
			'journey'    => self::journey( $client_case ),
			'title_line' => self::title_parts( $client_case->title ),
			'spirit'     => self::spirit( $client_case, $this->app->clock->today() ),
			'request'    => $this->request( $rows, $summary ),
			'kpis'       => self::kpis( $summary ),
			'entries'    => $entries,
			'next'       => self::next( $entries, $plan ),
			'categories' => $budget,
			'balance'    => $summary->has_project_account ? array(
				'payments' => Money::format( $summary->payments - $summary->refunds ),
				'spent'    => Money::format( $summary->payments - $summary->refunds - $summary->project_balance ),
				'balance'  => Money::format( $summary->project_balance ),
			) : null,
			'agreement'  => $this->agreement( $client_case, $viewer ),
			'decisions'  => $this->decisions( $client_case ),
			'can_answer' => DecisionService::may_answer( $this->app->members->role( $client_case->id, $viewer ) ),
			'to_sign'    => array_map(
				static fn( DocumentRecord $document ): array => array(
					'id'    => $document->id,
					'title' => $document->title,
				),
				$signatures->waiting_for( $client_case, $viewer )
			),
			'requests'   => $signer ? array_map(
				static fn( array $request ): array => array(
					'id'    => $request['id'],
					'title' => $request['title'],
					'note'  => $request['note'],
				),
				$this->app->doc_requests->for_case( $client_case->id, true )
			) : array(),
			'can_upload' => $signer && CaseStatus::Closed !== $client_case->status,
			'signing'    => $this->signing( $client_case, $viewer, $signatures ),
			'report'     => Router::report_url( $client_case ),
			'case_id'    => $client_case->id,
			'documents'  => $this->documents( $client_case ),
			'updates'    => $this->updates( $client_case ),
			'photos'     => $photos,
			// A finished stage is celebrated once for each client; staff previewing see it without using it up.
			'cheer'      => $celebrate ? $story->cheer( $client_case, $viewer, ! $is_manager ) : null,
			// The story loads only on its own tab; a client counts only their own meetings.
			'story'      => 'story' === $active ? $story->for_client( $client_case, $photos, $is_manager ? 0 : $viewer ) : null,
			// What the property is worth, on the overview of every tab: one small query.
			'value'      => ( new ValueService( $this->app ) )->for_client( $client_case ),
			// The conversation loads on its tab; the other tabs show the chat button.
			'chat'       => 'messages' === $active ? $messages->conversations( $client_case, $viewer, false ) : null,
			'chat_api'   => ChatApi::url( $client_case ),
			'chat_away'  => ChatApi::away_url( $client_case ),
			'chat_url'   => Router::case_url( $client_case, 'messages' ),
			'chat_last'  => $this->app->messages->last_id( $client_case->id ),
			'unread'     => $messages->unread( $client_case, $viewer ),
			'meetings'   => ( new MeetingService( $this->app ) )->for_client( $client_case, $viewer ),
			'plan'       => $plan,
			// The tab shows only once the manager publishes the timeline.
			'schedule'   => ( new ScheduleService( $this->app ) )->for_client( $client_case ),
			'quotes'     => ( new QuoteService( $this->app ) )->for_client( $client_case ),
			// The tab shows once a visit is shown; the reports load only on it.
			'visits'     => 'visits' === $active ? ( new VisitService( $this->app ) )->for_client( $client_case ) : ( $this->app->visits->visits_for( $client_case->id, true ) ? array() : null ),
			'can_write'  => MessageService::may_write( $this->app->members->role( $client_case->id, $viewer ) ) && CaseStatus::Closed !== $client_case->status,
			'tab'        => $active,
		);
	}

	/**
	 * Stage tracker. Several stages can be in progress; only a single one
	 * is marked as the current step for assistive technology. Due dates are
	 * internal: they are given only for staff screens, when $today is set.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param string     $today       Y-m-d for staff screens; '' for the client.
	 * @return array<int, array{number:string, name:string, about:string, status:string, label:string, when:string, current:bool, due:string, late:bool}>
	 */
	public static function stages( CaseRecord $client_case, string $today = '' ): array {
		$labels = Labels::stage_statuses();
		$single = 1 === count( StageProgress::active( $client_case->stages ) );
		$stages = Stages::of( $client_case );
		$list   = array();

		foreach ( $stages->names() as $number => $name ) {
			$state  = $client_case->stages[ $number ] ?? null;
			$status = null !== $state && isset( $labels[ $state['status'] ] ) ? $state['status'] : StageStatus::Pending->value;
			$staff  = '' !== $today && null !== $state;
			$list[] = array(
				'number'  => $stages->number( $number ),
				'name'    => $name,
				'about'   => $stages->about( $number ),
				'status'  => $status,
				'label'   => $labels[ $status ],
				'when'    => null === $state ? '' : Labels::stage_when( $state ),
				'current' => $single && StageStatus::Active->value === $status,
				'due'     => $staff && null !== $state['due'] && ! in_array( $status, array( 'done', 'skipped' ), true ) ? Labels::date( $state['due'] ) : '',
				'late'    => $staff && StageProgress::is_late( $state, $today ),
			);
		}

		return $list;
	}

	/**
	 * Where the client stands, for the head of the case page: the stages in
	 * progress (or the next one, or none when all are done), each with what
	 * happens in it, and how many stages are done out of those that count.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return array{kind:string, stages:array<int, array{number:string, name:string, about:string}>, count:string, done:int, total:int, percent:int}
	 */
	public static function journey( CaseRecord $client_case ): array {
		$active = StageProgress::active( $client_case->stages );
		$tally  = StageProgress::tally( $client_case->stages );
		$stages = Stages::of( $client_case );

		if ( array() !== $active ) {
			$kind = 'active';
			$show = $active;
		} elseif ( StageProgress::finished( $client_case->stages ) ) {
			$kind = 'finished';
			$show = array();
		} else {
			$kind = 'next';
			$show = array( StageProgress::lead( $client_case->stages ) );
		}

		return array(
			'kind'    => $kind,
			'stages'  => array_map(
				static fn( int $number ): array => array(
					'number' => $stages->number( $number ),
					'name'   => $stages->name( $number ),
					'about'  => $stages->about( $number ),
				),
				$show
			),
			'count'   => $stages->total(),
			'done'    => $tally['done'],
			'total'   => $tally['total'],
			'percent' => $tally['total'] > 0 ? intdiv( 100 * $tally['done'], $tally['total'] ) : 0,
		);
	}

	/**
	 * The case title in two parts, for a head whose last part is in orange:
	 * split at the last comma ("רח׳ הזית 14," and "קריית אונו"). A title
	 * without one stays whole.
	 *
	 * @param string $title Case title.
	 * @return array{lead:string, tail:string}
	 */
	public static function title_parts( string $title ): array {
		$at = mb_strrpos( $title, ',' );

		if ( false === $at || '' === trim( mb_substr( $title, 0, $at ) ) || '' === trim( mb_substr( $title, $at + 1 ) ) ) {
			return array(
				'lead' => $title,
				'tail' => '',
			);
		}

		return array(
			'lead' => trim( mb_substr( $title, 0, $at + 1 ) ),
			'tail' => trim( mb_substr( $title, $at + 1 ) ),
		);
	}

	/**
	 * The bottom of the case page (spec 35, 36): the office's vision, a line
	 * at a time, and the notes that take turns, from today's line for this case.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param string     $today       Date, Y-m-d.
	 * @return array{vision:array<int, string>, notes:array<int, string>}
	 */
	public static function spirit( CaseRecord $client_case, string $today ): array {
		$settings = Settings::all();

		return array(
			'vision' => '' === $settings['vision'] ? array() : explode( "\n", $settings['vision'] ),
			'notes'  => Motivation::from_today( $settings['motivation'], $today, $client_case->public_id ),
		);
	}

	/**
	 * The open request with the nearest due date, for the orange banner.
	 *
	 * @param LedgerRow[] $rows    Visible entries.
	 * @param CaseSummary $summary Client summary.
	 * @return array{amount:string, due:string, description:string, pay_to:string, details:string, overdue:bool, more:int}|null
	 */
	private function request( array $rows, CaseSummary $summary ): ?array {
		foreach ( $rows as $row ) {
			if ( $row->entry->id !== $summary->next_request_id ) {
				continue;
			}

			$details = '' !== $row->payment_details ? $row->payment_details : ( '' === $row->entry->payee ? Settings::all()['payment_details'] : '' );

			return array(
				'amount'      => Money::format( $row->entry->total ),
				'due'         => Labels::date( $row->entry->due_date ),
				'description' => $row->entry->description,
				'pay_to'      => Labels::pay_to( $row->entry->pay_to, $row->entry->payee ),
				'details'     => $details,
				'overdue'     => $row->entry->is_overdue( $this->app->clock->today() ),
				'more'        => $summary->open_request_count - 1,
			);
		}

		return null;
	}

	/**
	 * Money figures for the summary card: the budget and the cost to date
	 * with their bar, then the others. The project-account figure appears
	 * only when the account is used.
	 *
	 * @param CaseSummary $summary Client summary.
	 * @return array<int, array{key:string, label:string, value:string, note:string, highlight:bool, bar:array{paid:int, forecast:int}|null}>
	 */
	private static function kpis( CaseSummary $summary ): array {
		$tiles = array(
			array(
				'key'       => 'budget',
				'label'     => __( 'תקציב מאושר', 'diromax-portal' ),
				'value'     => Money::format( $summary->budget ),
				'note'      => '',
				'highlight' => false,
				'bar'       => null,
			),
			array(
				'key'       => 'cost',
				'label'     => __( 'עלות עד היום', 'diromax-portal' ),
				'value'     => Money::format( $summary->cost_to_date ),
				/* translators: 1: paid share, 2: share including commitments. */
				'note'      => $summary->budget > 0 ? sprintf( __( '%1$s שולם · %2$s כולל התחייבויות', 'diromax-portal' ), Money::percent( $summary->utilization_bps() ), Money::percent( $summary->forecast_bps() ) ) : '',
				'highlight' => false,
				'bar'       => $summary->budget > 0 ? array(
					'paid'     => min( 10000, $summary->utilization_bps() ),
					'forecast' => min( 10000, $summary->forecast_bps() ),
				) : null,
			),
			array(
				'key'       => 'committed',
				'label'     => __( 'התחייבויות פתוחות', 'diromax-portal' ),
				'value'     => Money::format( $summary->committed ),
				'note'      => '',
				'highlight' => false,
				'bar'       => null,
			),
		);

		if ( $summary->has_project_account ) {
			$tiles[] = array(
				'key'       => 'balance',
				'label'     => __( 'יתרה בחשבון הפרויקט', 'diromax-portal' ),
				'value'     => Money::format( $summary->project_balance ),
				'note'      => $summary->project_balance >= 0 ? '' : __( 'דירומקס הקדימה את הסכום', 'diromax-portal' ),
				'highlight' => true,
				'bar'       => null,
			);
		}

		if ( $summary->deferred > 0 ) {
			$tiles[] = array(
				'key'       => 'deferred',
				'label'     => __( 'לפירעון מהתמורה', 'diromax-portal' ),
				'value'     => Money::format( $summary->deferred ),
				'note'      => '',
				'highlight' => false,
				'bar'       => null,
			);
		}

		return $tiles;
	}

	/**
	 * Ledger rows for the table.
	 *
	 * @param LedgerRow[] $rows Visible entries.
	 * @param BudgetTree  $tree The case's budget.
	 * @return array<int, array<string, mixed>>
	 */
	private function entries( array $rows, BudgetTree $tree ): array {
		$documents = array();

		foreach ( $this->app->documents->for_case( $rows[0]->entry->case_id ?? 0, true ) as $document ) {
			$documents[ $document->id ] = $document;
		}

		$list  = array();
		$today = $this->app->clock->today();

		foreach ( $rows as $row ) {
			$entry    = $row->entry;
			$document = null === $entry->document_id ? null : ( $documents[ $entry->document_id ] ?? null );
			$due      = (string) ( $entry->due_date ?? $entry->entry_date );
			$list[]   = array(
				'group'       => self::group( $entry ),
				'key'         => $due,
				'due'         => Labels::date( $due ),
				'overdue'     => EntryType::Request === $entry->type && $entry->is_overdue( $today ),
				'to'          => EntryType::Request === $entry->type ? Labels::pay_to( $entry->pay_to, $entry->payee ) : $entry->payee,
				'date'        => Labels::date( $entry->entry_date ),
				'tag'         => Labels::entry_tag( $entry ),
				'tone'        => self::tone( $entry->type, $entry->status ),
				'description' => $entry->description,
				'sub'         => self::subline( $row ),
				'category'    => EntryType::Expense === $entry->type || '' !== $entry->category ? Labels::budget_line( $tree, $entry->category ) : '—',
				'amount'      => ( EntryType::Payment === $entry->type ? '+' : '' ) . Money::format( $entry->total ),
				'positive'    => EntryType::Payment === $entry->type,
				'voided'      => $entry->voided,
				'void_reason' => $row->void_reason,
				'doc_url'     => null === $document ? '' : Router::document_url( $document ),
				'doc_label'   => null === $document ? '' : ( Labels::document_kinds()[ $document->kind ] ?? '' ),
			);
		}

		return $list;
	}

	/**
	 * Second line under the description.
	 *
	 * @param LedgerRow $row Row.
	 * @return string
	 */
	private static function subline( LedgerRow $row ): string {
		$entry = $row->entry;

		if ( EntryType::Request === $entry->type ) {
			$state = EntryStatus::Open === $entry->status ? __( 'פתוחה', 'diromax-portal' ) : __( 'שולמה', 'diromax-portal' );

			/* translators: 1: open/paid, 2: due date, 3: addressee. */
			return sprintf( __( '%1$s · עד %2$s · %3$s', 'diromax-portal' ), $state, Labels::date( $entry->due_date ), Labels::pay_to( $entry->pay_to, $entry->payee ) );
		}

		$parts = array_filter(
			array(
				EntryType::Expense === $entry->type ? $entry->payee : '',
				EntryType::Payment === $entry->type ? ( Labels::methods()[ $row->method ] ?? '' ) : '',
				'' !== $row->reference ? sprintf( /* translators: %s: reference. */ __( 'אסמכתא %s', 'diromax-portal' ), $row->reference ) : '',
				EntryType::Expense === $entry->type && EntryStatus::Committed === $entry->status ? __( 'טרם שולם', 'diromax-portal' ) : '',
			)
		);

		return implode( ' · ', $parts );
	}

	/**
	 * Where an entry shows in the finance tab (spec 30.3): "next" for an
	 * open request or a commitment not yet paid, "done" for what was paid
	 * (and voided entries, struck through), "" for a settled request, since
	 * the payment that settled it is listed.
	 *
	 * @param LedgerEntry $entry Entry.
	 * @return string
	 */
	private static function group( LedgerEntry $entry ): string {
		return match ( true ) {
			$entry->voided                                                                 => 'done',
			EntryType::Request === $entry->type && EntryStatus::Open === $entry->status    => 'next',
			EntryType::Expense === $entry->type && EntryStatus::Committed === $entry->status => 'next',
			EntryType::Request === $entry->type                                            => '',
			default                                                                        => 'done',
		};
	}

	/**
	 * Next payments for the client: open requests and commitments by date,
	 * then the plan payments not yet requested, in the plan's order.
	 *
	 * @param array<int, array<string, mixed>> $entries Ledger rows for the table.
	 * @param array<int, array<string, mixed>> $plan    Plan for the client.
	 * @return array<int, array{title:string, sub:string, when:string, overdue:bool, chip:string, tone:string, amount:string}>
	 */
	private static function next( array $entries, array $plan ): array {
		$open = array_values( array_filter( $entries, static fn( array $row ): bool => 'next' === $row['group'] ) );

		usort( $open, static fn( array $a, array $b ): int => array( $a['key'], $a['description'] ) <=> array( $b['key'], $b['description'] ) );

		$list = array_map(
			static fn( array $row ): array => array(
				'title'   => (string) $row['description'],
				'sub'     => (string) $row['to'],
				'when'    => (string) $row['due'],
				'overdue' => (bool) $row['overdue'],
				'chip'    => 'req' === $row['tone'] ? __( 'לתשלום', 'diromax-portal' ) : __( 'התחייבות', 'diromax-portal' ),
				'tone'    => 'req' === $row['tone'] ? 'req' : 'com',
				'amount'  => (string) $row['amount'],
			),
			$open
		);

		foreach ( $plan as $payment ) {
			if ( 'planned' === $payment['state'] ) {
				$list[] = array(
					'title'   => (string) $payment['label'],
					'sub'     => '',
					'when'    => (string) $payment['when'],
					'overdue' => false,
					'chip'    => __( 'מתוכנן', 'diromax-portal' ),
					'tone'    => 'plan',
					'amount'  => (string) $payment['amount'],
				);
			}
		}

		return $list;
	}

	/**
	 * Tag style per entry.
	 *
	 * @param EntryType   $type   Type.
	 * @param EntryStatus $status Status.
	 * @return string exp, com, pay, req.
	 */
	private static function tone( EntryType $type, EntryStatus $status ): string {
		return match ( $type ) {
			EntryType::Expense => EntryStatus::Committed === $status ? 'com' : 'exp',
			EntryType::Payment, EntryType::Refund => 'pay',
			EntryType::Request => 'req',
		};
	}

	/**
	 * Budget against actuals for the client (spec 19.2): each section with
	 * its total, and under it the sub-sections, plus a "general" line for
	 * what is charged to the section itself, so the lines add up. A line
	 * with no amount and nothing spent is left out.
	 *
	 * @param CaseSummary $summary Client summary.
	 * @param BudgetTree  $tree    The case's budget.
	 * @return array<int, array{key:string, label:string, paid:string, planned:string, committed:string, paid_pct:float, committed_pct:float, children:array<int, array{key:string, label:string, paid:string, planned:string, committed:string, paid_pct:float, committed_pct:float}>}>
	 */
	private static function categories( CaseSummary $summary, BudgetTree $tree ): array {
		$list = array();

		foreach ( $summary->categories as $key => $line ) {
			$key = (string) $key;

			if ( '' !== $line['parent'] || ! self::shows( $line ) ) {
				continue;
			}

			$children = array();
			$own      = $line;

			foreach ( $summary->categories as $child_key => $child ) {
				if ( $key !== $child['parent'] ) {
					continue;
				}

				$own['planned']   -= $child['planned'];
				$own['paid']      -= $child['paid'];
				$own['committed'] -= $child['committed'];

				if ( self::shows( $child ) ) {
					$children[] = self::budget_row( (string) $child_key, (string) ( $tree->find( (string) $child_key )['label'] ?? $child_key ), $child );
				}
			}

			if ( array() !== $children && self::shows( $own ) ) {
				/* translators: %s: budget section. */
				$children[] = self::budget_row( $key, sprintf( __( '%s (כללי)', 'diromax-portal' ), Labels::budget_line( $tree, $key ) ), $own );
			}

			$list[] = self::budget_row( $key, Labels::budget_line( $tree, $key ), $line ) + array( 'children' => $children );
		}

		return $list;
	}

	/**
	 * Does a budget line have anything to show?
	 *
	 * @param array{planned:int, paid:int, committed:int, parent:string} $line Line.
	 * @return bool
	 */
	private static function shows( array $line ): bool {
		return 0 !== $line['planned'] || 0 !== $line['paid'] || 0 !== $line['committed'];
	}

	/**
	 * One budget line, formatted.
	 *
	 * @param string                                                     $key   Key.
	 * @param string                                                     $label Label.
	 * @param array{planned:int, paid:int, committed:int, parent:string} $line  Numbers.
	 * @return array{key:string, label:string, paid:string, planned:string, committed:string, paid_pct:float, committed_pct:float}
	 */
	private static function budget_row( string $key, string $label, array $line ): array {
		$base = max( $line['planned'], $line['paid'] + $line['committed'], 1 );

		return array(
			'key'           => $key,
			'label'         => $label,
			'paid'          => Money::plain( $line['paid'] ),
			'planned'       => Money::format( $line['planned'] ),
			'committed'     => $line['committed'] > 0 ? Money::plain( $line['committed'] ) : '',
			'paid_pct'      => round( $line['paid'] * 100 / $base, 1 ),
			'committed_pct' => round( ( $line['paid'] + $line['committed'] ) * 100 / $base, 1 ),
		);
	}

	/**
	 * Agreement card: terms from the case, file from the newest agreement document.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param int        $viewer      Viewing user.
	 * @return array{signed:string, scope:string, track:string, fee:string, url:string, size:string, id:int, confirmed:string, can_ack:bool}
	 */
	private function agreement( CaseRecord $client_case, int $viewer ): array {
		$url  = '';
		$size = '';
		$id   = 0;

		foreach ( $this->app->documents->for_case( $client_case->id, true ) as $document ) {
			if ( 'agreement' === $document->kind ) {
				$url  = Router::document_url( $document );
				$size = size_format( $document->size, 1 );
				$id   = $document->id;
				break;
			}
		}

		$confirmed = '';

		foreach ( $this->app->acknowledgements->for_case( $client_case->id )[ $id ] ?? array() as $ack ) {
			if ( $ack['user_id'] === $viewer ) {
				$confirmed = Labels::datetime( $ack['created_at'] );
			}
		}

		return array(
			'signed'    => Labels::date( $client_case->signed_on ),
			'scope'     => $client_case->scope,
			'track'     => $client_case->track,
			'fee'       => $client_case->fee_terms,
			'url'       => $url,
			'size'      => (string) $size,
			'id'        => $id,
			'confirmed' => $confirmed,
			'can_ack'   => 0 !== $id && $this->app->members->is_member( $client_case->id, $viewer ),
		);
	}

	/**
	 * The printable report: the case page's data, every tab at once, and the
	 * signatures on visible documents and on decisions.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param int        $viewer      Viewing user.
	 * @return array<string, mixed>
	 */
	public function report( CaseRecord $client_case, int $viewer ): array {
		$view      = $this->compose( $client_case, $viewer, 'finance', false );
		$visible   = array();
		$decisions = array();
		$signed    = array();

		foreach ( $this->app->documents->for_case( $client_case->id, true ) as $document ) {
			$visible[ $document->id ] = $document;
		}

		foreach ( $this->app->decisions->for_case( $client_case->id ) as $decision ) {
			$decisions[ $decision->id ] = $decision;
		}

		foreach ( $this->app->signatures->for_case( $client_case->id ) as $signature ) {
			$document = 'document' === $signature['subject_type'] ? ( $visible[ $signature['subject_id'] ] ?? null ) : null;
			$decision = 'decision' === $signature['subject_type'] ? ( $decisions[ $signature['subject_id'] ] ?? null ) : null;
			$valid    = null !== $document ? hash_equals( $document->sha256, $signature['sha256'] ) : null !== $decision;

			if ( ! $valid ) {
				continue;
			}

			$signed[] = array(
				'what'   => null !== $document ? $document->title : (string) $decision?->title,
				'kind'   => null !== $document ? __( 'מסמך', 'diromax-portal' ) : __( 'החלטה', 'diromax-portal' ),
				'signer' => $signature['signer_name'],
				'when'   => Labels::datetime( $signature['signed_at'] ),
				'how'    => 'link' === $signature['method'] ? __( 'קישור במייל וקוד', 'diromax-portal' ) : __( 'אזור אישי', 'diromax-portal' ),
				'sha256' => $signature['sha256'],
			);
		}

		$view['signed']  = $signed;
		$view['summary'] = Stages::of( $client_case )->summary( $client_case->stages );

		return $view;
	}

	/**
	 * Signing state of each signable document, for the documents tab.
	 *
	 * @param CaseRecord       $client_case Case.
	 * @param int              $viewer      Viewing user.
	 * @param SignatureService $signatures  Service.
	 * @return array<int, array{signed:string, can_sign:bool, copy:string}> Document ID => state; copy is the signed copy's URL, '' when there is none.
	 */
	private function signing( CaseRecord $client_case, int $viewer, SignatureService $signatures ): array {
		$may    = $signatures->may_sign( $client_case, $viewer );
		$copies = $this->app->documents->copies_for( $client_case->id );
		$state  = array();

		foreach ( $this->app->documents->for_case( $client_case->id, true ) as $document ) {
			if ( ! SignatureService::is_signable( $document ) ) {
				continue;
			}

			$mine = '';

			foreach ( $signatures->of_document( $document ) as $signature ) {
				if ( $signature['user_id'] === $viewer ) {
					$mine = Labels::datetime( (string) $signature['signed_at'] );
				}
			}

			$copy = $copies[ $document->id ] ?? null;

			$state[ $document->id ] = array(
				'signed'   => $mine,
				'can_sign' => $may && '' === $mine,
				'copy'     => null !== $copy && $copy->visible ? Router::document_url( $copy ) : '',
			);
		}

		return $state;
	}

	/**
	 * Decisions of the case for the portal.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return array<int, array<string, mixed>>
	 */
	private function decisions( CaseRecord $client_case ): array {
		$statuses = Labels::decision_statuses();
		$list     = array();

		foreach ( $this->app->decisions->for_case( $client_case->id ) as $decision ) {
			$document = null === $decision->document_id ? null : $this->app->documents->find( $decision->document_id );
			$answerer = null === $decision->answered_by ? false : get_userdata( $decision->answered_by );
			$list[]   = array(
				'id'       => $decision->id,
				'title'    => $decision->title,
				'body'     => $decision->body,
				'amount'   => null === $decision->amount ? '' : Money::format( $decision->amount ),
				'due'      => Labels::date( $decision->due_date ),
				'status'   => $decision->status->value,
				'label'    => $statuses[ $decision->status->value ] ?? '',
				'pending'  => $decision->is_pending(),
				'sent'     => Labels::date( $decision->created_at ),
				/* translators: 1: who, 2: date and time. */
				'answered' => null === $decision->answered_at ? '' : sprintf( __( '%1$s, %2$s', 'diromax-portal' ), $answerer ? (string) $answerer->display_name : '', Labels::datetime( $decision->answered_at ) ),
				'note'     => $decision->answer_note,
				'reason'   => $decision->withdraw_reason,
				'doc'      => null !== $document && $document->visible ? array(
					'title' => $document->title,
					'url'   => Router::document_url( $document ),
				) : null,
			);
		}

		return $list;
	}

	/**
	 * Visible documents grouped by kind.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return array<string, array<int, array{id:int, title:string, url:string, date:string, meta:string}>>
	 */
	private function documents( CaseRecord $client_case ): array {
		$kinds  = Labels::document_kinds();
		$groups = array();

		foreach ( $this->app->documents->for_case( $client_case->id, true ) as $document ) {
			$label              = $kinds[ $document->kind ] ?? $kinds['other'];
			$groups[ $label ][] = array(
				'id'    => $document->id,
				'title' => $document->title,
				'url'   => Router::document_url( $document ),
				'date'  => Labels::date( $document->created_at ),
				'meta'  => strtoupper( (string) pathinfo( $document->original_name, PATHINFO_EXTENSION ) ) . ' · ' . size_format( $document->size, 1 ),
			);
		}

		return $groups;
	}

	/**
	 * Visible updates, newest first, with their attachments.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return array<int, array{date:string, iso:string, title:string, body:string, stage:string, files:array<int, array{title:string, url:string}>}>
	 */
	private function updates( CaseRecord $client_case ): array {
		$files = array();

		foreach ( $this->app->documents->for_case( $client_case->id, true ) as $document ) {
			if ( null !== $document->update_id ) {
				$files[ $document->update_id ][] = array(
					'title' => $document->title,
					'url'   => Router::document_url( $document ),
				);
			}
		}

		$stages = Stages::of( $client_case );

		return array_map(
			static fn( array $update ): array => array(
				'date'  => Labels::date( $update['created_at'] ),
				'iso'   => substr( $update['created_at'], 0, 10 ),
				'title' => $update['title'],
				'body'  => $update['body'],
				'stage' => null === $update['stage'] ? '' : self::moved_to( $stages, $update['stage'] ),
				'files' => $files[ $update['id'] ] ?? array(),
			),
			$this->app->updates->for_case( $client_case->id, true )
		);
	}

	/**
	 * "We moved on to stage 03: name", or just the name for a stage the
	 * case no longer has (spec 42).
	 *
	 * @param Stages $stages The case's stages.
	 * @param int    $stage  Stage id.
	 * @return string
	 */
	private static function moved_to( Stages $stages, int $stage ): string {
		return '' === $stages->number( $stage )
			/* translators: %s: stage name. */
			? sprintf( __( 'עברנו לשלב: %s', 'diromax-portal' ), $stages->name( $stage ) )
			/* translators: 1: stage number, 2: stage name. */
			: sprintf( __( 'עברנו לשלב %1$s: %2$s', 'diromax-portal' ), $stages->number( $stage ), $stages->name( $stage ) );
	}
}
