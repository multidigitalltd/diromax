<?php
/**
 * Display labels.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Service;

use Diromax\Portal\Domain\BudgetTree;
use Diromax\Portal\Domain\CaseStatus;
use Diromax\Portal\Domain\EntryStatus;
use Diromax\Portal\Domain\EntryType;
use Diromax\Portal\Domain\Funding;
use Diromax\Portal\Domain\LedgerEntry;
use Diromax\Portal\Domain\DecisionStatus;
use Diromax\Portal\Domain\MemberRole;
use Diromax\Portal\Domain\NotifyMode;
use Diromax\Portal\Domain\PayTo;
use Diromax\Portal\Domain\StageStatus;
use Diromax\Portal\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The one vocabulary shared by the admin screens, the portal and the emails,
 * so a term never reads differently in two places.
 */
final class Labels {

	/**
	 * Entry type, as a short tag.
	 *
	 * @param LedgerEntry $entry Entry.
	 * @return string
	 */
	public static function entry_tag( LedgerEntry $entry ): string {
		return match ( $entry->type ) {
			EntryType::Expense => EntryStatus::Committed === $entry->status ? __( 'התחייבות', 'diromax-portal' ) : __( 'הוצאה', 'diromax-portal' ),
			EntryType::Payment => __( 'תשלום', 'diromax-portal' ),
			EntryType::Refund  => __( 'החזר', 'diromax-portal' ),
			EntryType::Request => __( 'דרישת תשלום', 'diromax-portal' ),
		};
	}

	/**
	 * A greeting for the hour of the day, with the person's name (spec 30.4).
	 *
	 * @param int    $hour Hour, 0 to 23, in the site's time zone.
	 * @param string $name First name, or empty.
	 * @return string
	 */
	public static function greeting( int $hour, string $name ): string {
		$words = match ( true ) {
			$hour >= 5 && $hour < 12  => __( 'בוקר טוב', 'diromax-portal' ),
			$hour >= 12 && $hour < 17 => __( 'צהריים טובים', 'diromax-portal' ),
			$hour >= 17 && $hour < 21 => __( 'ערב טוב', 'diromax-portal' ),
			default                   => __( 'לילה טוב', 'diromax-portal' ),
		};

		/* translators: 1: greeting, 2: first name. */
		return '' === $name ? $words : sprintf( __( '%1$s, %2$s', 'diromax-portal' ), $words, $name );
	}

	/**
	 * What to call a user: the first name, else the display name.
	 *
	 * @param int $user User.
	 * @return string
	 */
	public static function first_name( int $user ): string {
		$data = get_userdata( $user );

		if ( false === $data ) {
			return '';
		}

		$first = trim( (string) $data->first_name );

		return '' !== $first ? $first : trim( (string) $data->display_name );
	}

	/**
	 * A ledger entry's budget line: "Section › Sub-section" from the case's
	 * budget; "Other" for none; the old settings label for a key the
	 * budget does not have.
	 *
	 * @param BudgetTree $tree The case's budget.
	 * @param string     $key  The entry's key.
	 * @return string
	 */
	public static function budget_line( BudgetTree $tree, string $key ): string {
		$label = '' === $key ? '' : $tree->label( $key );

		return '' !== $label ? $label : Settings::category_label( $key );
	}

	/**
	 * The new-payment form's "מה קרה?" choices (spec 30), by entry type.
	 *
	 * @return array<string, string>
	 */
	public static function entry_kinds(): array {
		return array(
			EntryType::Expense->value => __( 'תשלום לספק', 'diromax-portal' ),
			EntryType::Payment->value => __( 'התקבל מהלקוח', 'diromax-portal' ),
			EntryType::Request->value => __( 'לבקש מהלקוח', 'diromax-portal' ),
			EntryType::Refund->value  => __( 'החזר ללקוח', 'diromax-portal' ),
		);
	}

	/**
	 * Funding sources, as the client reads them.
	 *
	 * @return array<string, string>
	 */
	public static function funding(): array {
		return array(
			Funding::Client->value   => __( 'הלקוח ישירות', 'diromax-portal' ),
			Funding::Project->value  => __( 'חשבון הפרויקט', 'diromax-portal' ),
			Funding::Proceeds->value => __( 'מתוך התמורה', 'diromax-portal' ),
			Funding::Partner->value  => __( 'שותף משביח', 'diromax-portal' ),
		);
	}

	/**
	 * Payment methods.
	 *
	 * @return array<string, string>
	 */
	public static function methods(): array {
		return array(
			'transfer' => __( 'העברה בנקאית', 'diromax-portal' ),
			'check'    => __( 'צ׳ק', 'diromax-portal' ),
			'card'     => __( 'כרטיס אשראי', 'diromax-portal' ),
			'cash'     => __( 'מזומן', 'diromax-portal' ),
			'other'    => __( 'אחר', 'diromax-portal' ),
		);
	}

	/**
	 * Request addressee.
	 *
	 * @param PayTo|null $pay_to Addressee.
	 * @param string     $payee  Supplier name.
	 * @return string
	 */
	public static function pay_to( ?PayTo $pay_to, string $payee ): string {
		return PayTo::Supplier === $pay_to ? $payee : __( 'דירומקס (חשבון הפרויקט)', 'diromax-portal' );
	}

	/**
	 * Case statuses.
	 *
	 * @return array<string, string>
	 */
	public static function case_statuses(): array {
		return array(
			CaseStatus::Active->value => __( 'פעיל', 'diromax-portal' ),
			CaseStatus::OnHold->value => __( 'מושהה', 'diromax-portal' ),
			CaseStatus::Closed->value => __( 'סגור', 'diromax-portal' ),
		);
	}

	/**
	 * Stage statuses, in the order the editor offers them.
	 *
	 * @return array<string, string>
	 */
	public static function stage_statuses(): array {
		return array(
			StageStatus::Pending->value => __( 'טרם התחיל', 'diromax-portal' ),
			StageStatus::Active->value  => __( 'בתהליך', 'diromax-portal' ),
			StageStatus::Done->value    => __( 'הושלם', 'diromax-portal' ),
			StageStatus::Skipped->value => __( 'לא רלוונטי', 'diromax-portal' ),
		);
	}

	/**
	 * When a stage started or finished, e.g. "מאז 12.11.2026"; empty when
	 * it has no date for its status.
	 *
	 * @param array{status:string, started:string|null, done:string|null, due:string|null} $state One stage.
	 * @return string
	 */
	public static function stage_when( array $state ): string {
		if ( StageStatus::Active->value === $state['status'] && null !== $state['started'] ) {
			/* translators: %s: date. */
			return sprintf( __( 'מאז %s', 'diromax-portal' ), self::date( $state['started'] ) );
		}

		if ( StageStatus::Done->value === $state['status'] && null !== $state['done'] ) {
			/* translators: %s: date. */
			return sprintf( __( 'הושלם %s', 'diromax-portal' ), self::date( $state['done'] ) );
		}

		return '';
	}

	/**
	 * Member roles.
	 *
	 * @return array<string, string>
	 */
	public static function roles(): array {
		return array(
			MemberRole::Owner->value   => __( 'בעלים', 'diromax-portal' ),
			MemberRole::Partner->value => __( 'שותף / יורש', 'diromax-portal' ),
			MemberRole::Viewer->value  => __( 'צופה', 'diromax-portal' ),
		);
	}

	/**
	 * Email modes of a member.
	 *
	 * @return array<string, string>
	 */
	public static function notify_modes(): array {
		return array(
			NotifyMode::Instant->value => __( 'מייל על כל עדכון', 'diromax-portal' ),
			NotifyMode::Daily->value   => __( 'סיכום יומי', 'diromax-portal' ),
			NotifyMode::Off->value     => __( 'בלי מיילים', 'diromax-portal' ),
		);
	}

	/**
	 * Decision statuses.
	 *
	 * @return array<string, string>
	 */
	public static function decision_statuses(): array {
		return array(
			DecisionStatus::Pending->value   => __( 'ממתינה לתשובה', 'diromax-portal' ),
			DecisionStatus::Approved->value  => __( 'אושרה', 'diromax-portal' ),
			DecisionStatus::Declined->value  => __( 'נדחתה', 'diromax-portal' ),
			DecisionStatus::Withdrawn->value => __( 'בוטלה', 'diromax-portal' ),
		);
	}

	/**
	 * Readable names of audit actions, for activity lists.
	 *
	 * @return array<string, string>
	 */
	public static function audit_actions(): array {
		return array(
			'case.created'                => __( 'התיק נפתח', 'diromax-portal' ),
			'case.updated'                => __( 'פרטי התיק עודכנו', 'diromax-portal' ),
			'case.stage_changed'          => __( 'שלב התיק השתנה', 'diromax-portal' ),
			'case.stages_edited'          => __( 'השלבים של התיק נערכו', 'diromax-portal' ),
			'case.status_changed'         => __( 'סטטוס התיק השתנה', 'diromax-portal' ),
			'member.added'                => __( 'לקוח נוסף', 'diromax-portal' ),
			'member.removed'              => __( 'לקוח הוסר', 'diromax-portal' ),
			'member.invited'              => __( 'נשלחה הזמנה', 'diromax-portal' ),
			'member.mode'                 => __( 'העדפת המיילים של לקוח השתנתה', 'diromax-portal' ),
			'budget.updated'              => __( 'התקציב עודכן', 'diromax-portal' ),
			'ledger.created'              => __( 'נוספה תנועה', 'diromax-portal' ),
			'ledger.updated'              => __( 'עודכנה תנועה', 'diromax-portal' ),
			'ledger.voided'               => __( 'בוטלה תנועה', 'diromax-portal' ),
			'ledger.request_settled'      => __( 'דרישת תשלום סומנה כשולמה', 'diromax-portal' ),
			'reminder.sent'               => __( 'נשלחה תזכורת תשלום', 'diromax-portal' ),
			'update.published'            => __( 'פורסם עדכון', 'diromax-portal' ),
			'decision.created'            => __( 'נשלחה החלטה לאישור', 'diromax-portal' ),
			'decision.answered'           => __( 'הלקוח ענה על החלטה', 'diromax-portal' ),
			'decision.withdrawn'          => __( 'החלטה בוטלה', 'diromax-portal' ),
			'agreement.acknowledged'      => __( 'הלקוח אישר קריאת הסכם', 'diromax-portal' ),
			'document.uploaded'           => __( 'הועלה מסמך', 'diromax-portal' ),
			'document.downloaded'         => __( 'הורד מסמך', 'diromax-portal' ),
			'document.deleted'            => __( 'נמחק מסמך', 'diromax-portal' ),
			'document.visibility'         => __( 'שונתה נראות של מסמך', 'diromax-portal' ),
			'portal.case_viewed'          => __( 'הלקוח צפה בתיק', 'diromax-portal' ),
			'portal.signed_in'            => __( 'הלקוח נכנס לאזור האישי', 'diromax-portal' ),
			'portal.password_changed'     => __( 'הלקוח עדכן סיסמה', 'diromax-portal' ),
			'mail.sent_now'               => __( 'עדכונים נשלחו ידנית', 'diromax-portal' ),
			'mail.cancelled'              => __( 'שליחת עדכונים בוטלה', 'diromax-portal' ),
			'task.added'                  => __( 'נוספה משימה', 'diromax-portal' ),
			'task.done'                   => __( 'משימה בוצעה', 'diromax-portal' ),
			'task.reopened'               => __( 'משימה חזרה לפתוחות', 'diromax-portal' ),
			'task.deleted'                => __( 'נמחקה משימה', 'diromax-portal' ),
			'docrequest.created'          => __( 'נשלחה בקשת מסמך ללקוח', 'diromax-portal' ),
			'docrequest.fulfilled'        => __( 'הלקוח העלה מסמך שהתבקש', 'diromax-portal' ),
			'docrequest.cancelled'        => __( 'בקשת מסמך בוטלה', 'diromax-portal' ),
			'document.client_upload'      => __( 'הלקוח העלה מסמך', 'diromax-portal' ),
			'signature.requested'         => __( 'נשלחה בקשת חתימה', 'diromax-portal' ),
			'signature.cancelled'         => __( 'בקשת חתימה בוטלה', 'diromax-portal' ),
			'signature.code_sent'         => __( 'נשלח קוד חתימה', 'diromax-portal' ),
			'signature.signed'            => __( 'מסמך נחתם', 'diromax-portal' ),
			'signature.viewed'            => __( 'נפתח אישור חתימה', 'diromax-portal' ),
			'plan.added'                  => __( 'נוסף תשלום לתוכנית', 'diromax-portal' ),
			'plan.updated'                => __( 'עודכן תשלום בתוכנית', 'diromax-portal' ),
			'plan.deleted'                => __( 'נמחק תשלום מהתוכנית', 'diromax-portal' ),
			'plan.base'                   => __( 'השתנה הבסיס של תוכנית התשלומים', 'diromax-portal' ),
			'plan.drafted'                => __( 'נוצרה טיוטה של דרישת תשלום', 'diromax-portal' ),
			'plan.sent'                   => __( 'טיוטה אושרה ונשלחה כדרישת תשלום', 'diromax-portal' ),
			'plan.reopened'               => __( 'טיוטה חזרה לתוכנית', 'diromax-portal' ),
			'plan.cancelled'              => __( 'בוטל תשלום בתוכנית', 'diromax-portal' ),
			'case.schedule'               => __( 'יעדי השלבים השתנו', 'diromax-portal' ),
			'schedule.updated'            => __( 'לוח הזמנים עודכן', 'diromax-portal' ),
			'schedule.milestone_added'    => __( 'נוספה אבן דרך', 'diromax-portal' ),
			'schedule.milestone_updated'  => __( 'עודכנה אבן דרך', 'diromax-portal' ),
			'schedule.milestone_done'     => __( 'אבן דרך הושגה', 'diromax-portal' ),
			'schedule.milestone_reopened' => __( 'אבן דרך חזרה לפתוחות', 'diromax-portal' ),
			'schedule.milestone_deleted'  => __( 'נמחקה אבן דרך', 'diromax-portal' ),
			'visit.added'                 => __( 'נרשם ביקור באתר', 'diromax-portal' ),
			'visit.updated'               => __( 'עודכן ביקור באתר', 'diromax-portal' ),
			'visit.deleted'               => __( 'נמחק ביקור באתר', 'diromax-portal' ),
			'finding.added'               => __( 'נרשם ממצא', 'diromax-portal' ),
			'finding.updated'             => __( 'עודכן ממצא', 'diromax-portal' ),
			'finding.fixed'               => __( 'ממצא סומן כתוקן', 'diromax-portal' ),
			'finding.reopened'            => __( 'ממצא נפתח מחדש', 'diromax-portal' ),
			'finding.deleted'             => __( 'נמחק ממצא', 'diromax-portal' ),
			'quote.created'               => __( 'נפתחה השוואת הצעות מחיר', 'diromax-portal' ),
			'quote.offer_added'           => __( 'נוספה הצעת מחיר', 'diromax-portal' ),
			'quote.offer_deleted'         => __( 'הוסרה הצעת מחיר', 'diromax-portal' ),
			'quote.sent'                  => __( 'הצעות המחיר נשלחו ללקוח לבחירה', 'diromax-portal' ),
			'quote.withdrawn'             => __( 'השוואת הצעות בוטלה', 'diromax-portal' ),
			'quote.chosen'                => __( 'הלקוח בחר הצעת מחיר', 'diromax-portal' ),
			'quote.committed'             => __( 'ההצעה שנבחרה נרשמה כהתחייבות', 'diromax-portal' ),
			'message.posted'              => __( 'הלקוח כתב בצ׳אט', 'diromax-portal' ),
			'message.replied'             => __( 'הצוות ענה בצ׳אט', 'diromax-portal' ),
			'meeting.cancelled'           => __( 'פגישה בוטלה', 'diromax-portal' ),
			'photo.deleted'               => __( 'נמחק צילום מהיומן', 'diromax-portal' ),
			'value.added'                 => __( 'נוספה הערכת שווי', 'diromax-portal' ),
			'value.updated'               => __( 'עודכנה הערכת שווי', 'diromax-portal' ),
			'value.deleted'               => __( 'נמחקה הערכת שווי', 'diromax-portal' ),
			'mail.failed_cleared'         => __( 'נוקו התראות על מיילים שלא נשלחו', 'diromax-portal' ),
			'export.forecast'             => __( 'יוצאה תחזית התשלומים', 'diromax-portal' ),
			'settings.updated'            => __( 'ההגדרות עודכנו', 'diromax-portal' ),
			'settings.integrations'       => __( 'הגדרות החיבורים עודכנו', 'diromax-portal' ),
			'settings.webhook_key'        => __( 'הוחלף מפתח החיבור למיילים נכנסים', 'diromax-portal' ),
			'privacy.erased'              => __( 'נמחקו פרטים אישיים לפי מדיניות השמירה', 'diromax-portal' ),
			'case.deleted'                => __( 'תיק נמחק', 'diromax-portal' ),
			'photos.added'                => __( 'נוספו צילומים ליומן', 'diromax-portal' ),
			'document.signed_copy'        => __( 'נשמר עותק חתום של מסמך', 'diromax-portal' ),
			'meeting.created'             => __( 'נקבעה פגישה', 'diromax-portal' ),
			'meeting.updated'             => __( 'פגישה עודכנה', 'diromax-portal' ),
			'message.received'            => __( 'התקבלה תשובה במייל', 'diromax-portal' ),
			'conversation.closed'         => __( 'שיחה בצ׳אט נסגרה', 'diromax-portal' ),
			'export.csv'                  => __( 'יוצא קובץ CSV של התיק', 'diromax-portal' ),
		);
	}

	/**
	 * Document kinds.
	 *
	 * @return array<string, string>
	 */
	public static function document_kinds(): array {
		return array(
			'agreement' => __( 'הסכם', 'diromax-portal' ),
			'addendum'  => __( 'נספח להסכם', 'diromax-portal' ),
			'plan'      => __( 'תוכנית', 'diromax-portal' ),
			'permit'    => __( 'היתר ורישוי', 'diromax-portal' ),
			'contract'  => __( 'הסכם ספק', 'diromax-portal' ),
			'quote'     => __( 'הצעת מחיר', 'diromax-portal' ),
			'invoice'   => __( 'חשבונית', 'diromax-portal' ),
			'receipt'   => __( 'קבלה / אישור תשלום', 'diromax-portal' ),
			'photo'     => __( 'צילום', 'diromax-portal' ),
			'client'    => __( 'מהלקוח', 'diromax-portal' ),
			'other'     => __( 'אחר', 'diromax-portal' ),
		);
	}

	/**
	 * Places for the signatures in the signed copy of a PDF (spec 25), in SignSpot::SPOTS order.
	 *
	 * @return array<string, string>
	 */
	public static function sign_spots(): array {
		return array(
			'bottom-left'   => __( 'למטה משמאל', 'diromax-portal' ),
			'bottom-center' => __( 'למטה באמצע', 'diromax-portal' ),
			'bottom-right'  => __( 'למטה מימין', 'diromax-portal' ),
			'top-left'      => __( 'למעלה משמאל', 'diromax-portal' ),
			'top-center'    => __( 'למעלה באמצע', 'diromax-portal' ),
			'top-right'     => __( 'למעלה מימין', 'diromax-portal' ),
		);
	}

	/**
	 * Kinds of meeting (spec 20.1).
	 *
	 * @return array<string, string>
	 */
	public static function meeting_kinds(): array {
		return array(
			'office' => __( 'פגישה במשרד', 'diromax-portal' ),
			'site'   => __( 'סיור בשטח', 'diromax-portal' ),
			'call'   => __( 'שיחת טלפון', 'diromax-portal' ),
			'video'  => __( 'שיחת וידאו', 'diromax-portal' ),
		);
	}

	/**
	 * When a meeting is, in the site's time zone: "יום שלישי, 24.11.2026, 09:30–11:00".
	 *
	 * @param string $utc     Start, UTC DATETIME.
	 * @param int    $minutes Length.
	 * @return string
	 */
	public static function meeting_when( string $utc, int $minutes ): string {
		$start = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $utc, new \DateTimeZone( 'UTC' ) );

		if ( false === $start ) {
			return '';
		}

		$start = $start->setTimezone( wp_timezone() );
		$days  = array( __( 'יום ראשון', 'diromax-portal' ), __( 'יום שני', 'diromax-portal' ), __( 'יום שלישי', 'diromax-portal' ), __( 'יום רביעי', 'diromax-portal' ), __( 'יום חמישי', 'diromax-portal' ), __( 'יום שישי', 'diromax-portal' ), __( 'שבת', 'diromax-portal' ) );

		return $days[ (int) $start->format( 'w' ) ] . ', ' . $start->format( 'd.m.Y' ) . ', ' . $start->format( 'H:i' ) . '–' . $start->modify( '+' . $minutes . ' minutes' )->format( 'H:i' );
	}

	/**
	 * Date for display: 12.11.2026.
	 *
	 * @param string|null $date Y-m-d or a DATETIME.
	 * @return string
	 */
	public static function date( ?string $date ): string {
		if ( null === $date || '' === $date ) {
			return '';
		}

		$parts = explode( '-', substr( $date, 0, 10 ) );

		return 3 === count( $parts ) ? $parts[2] . '.' . $parts[1] . '.' . $parts[0] : '';
	}

	/**
	 * A day heading in the chat: today, yesterday, or the date (spec 31).
	 *
	 * @param string $day   Y-m-d, local.
	 * @param string $today Y-m-d, local.
	 * @return string
	 */
	public static function chat_day( string $day, string $today ): string {
		$yesterday = \DateTimeImmutable::createFromFormat( '!Y-m-d', $today );

		return match ( true ) {
			$day === $today => __( 'היום', 'diromax-portal' ),
			false !== $yesterday && $day === $yesterday->modify( '-1 day' )->format( 'Y-m-d' ) => __( 'אתמול', 'diromax-portal' ),
			default         => self::date( $day ),
		};
	}

	/**
	 * Why a file that came with an email was not kept in the case.
	 *
	 * @return array<string, string>
	 */
	public static function file_reasons(): array {
		return array(
			'type'        => __( 'סוג קובץ שלא מתקבל', 'diromax-portal' ),
			'too_large'   => __( 'גדול מדי', 'diromax-portal' ),
			'not_allowed' => __( 'השולח צופה בתיק ולא מעלה מסמכים', 'diromax-portal' ),
			'storage'     => __( 'השמירה נכשלה', 'diromax-portal' ),
		);
	}

	/**
	 * Local date of a UTC DATETIME, e.g. 12.11.2026 14:32.
	 *
	 * @param string|null $utc UTC DATETIME.
	 * @return string
	 */
	public static function datetime( ?string $utc ): string {
		if ( null === $utc || '' === $utc ) {
			return '';
		}

		$time = strtotime( $utc . ' UTC' );

		$local = false === $time ? false : wp_date( 'd.m.Y H:i', $time );

		return false === $local ? '' : $local;
	}
}
