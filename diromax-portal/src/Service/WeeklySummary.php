<?php
/**
 * "What progressed this week": the weekly email.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Service;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Data\Logger;
use Diromax\Portal\Data\MemberRecord;
use Diromax\Portal\Data\StoryRepository;
use Diromax\Portal\Domain\StageStatus;
use Diromax\Portal\Domain\WeekWindow;
use Diromax\Portal\Plugin;
use Diromax\Portal\Portal\Router;
use Diromax\Portal\Settings;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Every Friday, a short email to each client of an active case about what
 * moved in it during the week, with one photo from the site inside the
 * email (spec 39). Only what the client sees in the portal counts; a case
 * where nothing moved gets no email.
 *
 * Each send is logged under a key unique to the case and the week, and
 * checked before sending, so a second run never repeats one.
 *
 * @phpstan-import-type PhotoRow from \Diromax\Portal\Data\PhotoRepository
 * @phpstan-type WeekPhoto array{src:string, alt:string, caption:string, date:string, stage:string, width:int, height:int}
 */
final class WeeklySummary {

	/** Option: the first day (Y-m-d) of the week whose email already went out. */
	public const OPTION = 'dx_portal_weekly_for';

	/** User meta: '1' when the user asked not to get the weekly email. */
	public const OFF_META = 'dx_portal_weekly_off';

	/** Days after the week during which failed emails are retried. */
	private const RETRY_DAYS = 2;

	/** Content ID of the photo inside the email. */
	private const CID = 'dx-week-photo';

	/** Widest the photo is shown in the email, pixels (the card's inner width). */
	private const PHOTO_WIDTH = 532;

	/**
	 * Constructor.
	 *
	 * @param Plugin $app Object graph.
	 */
	public function __construct( private readonly Plugin $app ) {}

	/**
	 * Send the email about the week that ended, once.
	 *
	 * The first run after installation only records the current week, so a
	 * new site does not send about a week it did not track.
	 *
	 * @return int Emails sent.
	 */
	public function run(): int {
		$local         = $this->local_now();
		[ $from, $to ] = WeekWindow::last( $local );
		$period        = $from->format( 'Y-m-d' );
		$done          = get_option( self::OPTION );

		if ( false === $done || ! Settings::all()['weekly_summary'] ) {
			update_option( self::OPTION, $period, false );
			return 0;
		}

		if ( $done >= $period || ! WeekWindow::sends_on( $local ) ) {
			return 0;
		}

		[ $sent, $failed ] = $this->send_week( $from, $to, 5 === (int) $local->format( 'N' ) );

		if ( 0 === $failed || WeekWindow::days_after( $to, $local ) >= self::RETRY_DAYS ) {
			update_option( self::OPTION, $period, false );
		}

		if ( $failed > 0 ) {
			Logger::warning( 'mail.weekly_failed', array( 'failed' => $failed ) );
		}

		return $sent;
	}

	/**
	 * The email of the week so far, for staff: what goes out on Friday if
	 * nothing more happens.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param int        $actor       Acting user.
	 * @return string|WP_Error HTML, or '' when nothing moved yet this week.
	 */
	public function preview( CaseRecord $client_case, int $actor ): string|WP_Error {
		if ( ! $this->app->policy->can_manage_case( $actor, $client_case ) ) {
			return Errors::forbidden();
		}

		// Up to and including this second: what was just added shows.
		[ $from, $to ] = WeekWindow::current( $this->local_now()->modify( '+1 second' ) );
		$week          = $this->week( $client_case, $from, $to, true );

		if ( null === $week ) {
			return '';
		}

		// Staff see the photo from the portal; the email itself carries it inside.
		$photo = null === $week['photo'] ? null : self::photo_view( $week['photo'], Router::photo_url( $week['photo']['public_id'], true ) );

		return $this->app->renderer->weekly( $client_case, $week['cards'], $photo, __( 'שם הלקוח', 'diromax-portal' ), self::range( $from, $to ) )->html;
	}

	/**
	 * Does the user get the weekly email (when their case sends email)?
	 *
	 * @param int $user_id User.
	 * @return bool
	 */
	public static function receives( int $user_id ): bool {
		return '1' !== (string) get_user_meta( $user_id, self::OFF_META, true );
	}

	/**
	 * Turn the weekly email on or off for a user.
	 *
	 * @param int  $user_id User.
	 * @param bool $on      Get it.
	 */
	public static function set_receives( int $user_id, bool $on ): void {
		if ( $on ) {
			delete_user_meta( $user_id, self::OFF_META );
		} else {
			update_user_meta( $user_id, self::OFF_META, '1' );
		}
	}

	/**
	 * Send one week's email to every member who gets it.
	 *
	 * @param \DateTimeImmutable $from   First moment of the week, local.
	 * @param \DateTimeImmutable $to     First moment after it, local.
	 * @param bool               $friday Sent on Friday (the greeting).
	 * @return array{0:int, 1:int} Sent and failed.
	 */
	private function send_week( \DateTimeImmutable $from, \DateTimeImmutable $to, bool $friday ): array {
		$range  = self::range( $from, $to->modify( '-1 day' ) );
		$sent   = 0;
		$failed = 0;

		foreach ( $this->app->cases->active() as $client_case ) {
			$batch   = sha1( 'weekly|' . $client_case->id . '|' . $from->format( 'Y-m-d' ) );
			$members = $this->waiting( $client_case, $batch );

			if ( array() === $members ) {
				continue;
			}

			$week = $this->week( $client_case, $from, $to, $friday );

			if ( null === $week ) {
				continue;
			}

			$file   = null === $week['photo'] ? '' : ( new PhotoService( $this->app ) )->thumb_to_temp( $week['photo'] );
			$photo  = '' === $file || null === $week['photo'] ? null : self::photo_view( $week['photo'], 'cid:' . self::CID );
			$inline = null === $photo || null === $week['photo'] ? array() : array(
				array(
					'cid'  => self::CID,
					'path' => $file,
					'name' => 'photo.' . PhotoService::extension( $week['photo']['mime'] ),
					'type' => $week['photo']['mime'],
				),
			);

			try {
				foreach ( $members as $member ) {
					$message = $this->app->renderer->weekly( $client_case, $week['cards'], $photo, $member->name, $range );

					if ( $this->app->notifier->send_to_member( $client_case, $member->user_id, $member->email, 'weekly', $message, $batch, array(), $inline ) ) {
						++$sent;
					} else {
						++$failed;
					}
				}
			} finally {
				if ( '' !== $file ) {
					wp_delete_file( $file );
				}
			}
		}

		return array( $sent, $failed );
	}

	/**
	 * Members of a case who get the weekly email and did not get this one yet.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param string     $batch       Send key of the case's week.
	 * @return MemberRecord[]
	 */
	private function waiting( CaseRecord $client_case, string $batch ): array {
		$members = $this->app->members->for_case( $client_case->id, true );

		if ( array() === $members ) {
			return array();
		}

		update_meta_cache( 'user', array_map( static fn( MemberRecord $member ): int => $member->user_id, $members ) );

		return array_values(
			array_filter(
				$members,
				fn( MemberRecord $member ): bool => self::receives( $member->user_id ) && ! $this->app->mail_log->delivered( $batch, $member->user_id )
			)
		);
	}

	/**
	 * What moved in a case during a week, as the client sees it: the card,
	 * and the newest photo shown to the client. Null when nothing moved.
	 *
	 * @param CaseRecord         $client_case Case.
	 * @param \DateTimeImmutable $from        First moment, local.
	 * @param \DateTimeImmutable $to          First moment after, local.
	 * @param bool               $friday      Sent on Friday (the greeting).
	 * @return array{cards:array<int, MailCard>, photo:PhotoRow|null}|null
	 */
	private function week( CaseRecord $client_case, \DateTimeImmutable $from, \DateTimeImmutable $to, bool $friday ): ?array {
		$from_utc = gmdate( 'Y-m-d H:i:s', $from->getTimestamp() );
		$to_utc   = gmdate( 'Y-m-d H:i:s', $to->getTimestamp() );
		$from_day = $from->format( 'Y-m-d' );
		$last_day = $to->modify( '-1 second' )->format( 'Y-m-d' );
		$in_week  = static fn( string $utc ): bool => $utc >= $from_utc && $utc < $to_utc;
		$in_days  = static fn( ?string $day ): bool => null !== $day && $day >= $from_day && $day <= $last_day;

		[ $started, $done ] = self::stages( $client_case, $in_days );
		$story              = new StoryRepository( $this->app->db );
		$updates            = array_values( array_filter( $this->app->updates->for_case( $client_case->id, true ), static fn( array $update ): bool => $in_week( $update['created_at'] ) ) );
		$photos             = array_values( array_filter( $this->app->photos->for_case( $client_case->id, true ), static fn( array $photo ): bool => $in_week( $photo['created_at'] ) ) );
		$count              = static fn( array $items ): string => array() === $items ? '' : (string) count( $items );

		$rows = array_filter(
			array(
				array( __( 'שלבים שהושלמו', 'diromax-portal' ), implode( ', ', $done ) ),
				array( __( 'שלבים שהתחילו', 'diromax-portal' ), implode( ', ', $started ) ),
				array( __( 'עדכוני התקדמות', 'diromax-portal' ), self::updates_line( $updates ) ),
				array( __( 'צילומים חדשים מהשטח', 'diromax-portal' ), $count( $photos ) ),
				array( __( 'מסמכים חדשים', 'diromax-portal' ), $count( array_filter( $this->app->documents->for_case( $client_case->id, true ), static fn( $document ): bool => $in_week( $document->created_at ) ) ) ),
				array( __( 'ביקורים באתר', 'diromax-portal' ), $count( array_filter( $this->app->visits->visits_for( $client_case->id, true ), static fn( array $visit ): bool => $in_days( $visit['visit_on'] ) ) ) ),
				array( __( 'מסמכים שנחתמו', 'diromax-portal' ), $count( array_filter( $story->signed_documents( $client_case->id ), static fn( array $signed ): bool => $in_week( $signed['at'] ) ) ) ),
				array( __( 'החלטות שאושרו', 'diromax-portal' ), $count( array_filter( $story->approved_decisions( $client_case->id ), static fn( array $decision ): bool => $in_week( $decision['at'] ) ) ) ),
				array( __( 'הצעות שנבחרו', 'diromax-portal' ), $count( array_filter( $story->chosen_offers( $client_case->id ), static fn( array $offer ): bool => $in_week( $offer['at'] ) ) ) ),
			),
			static fn( array $row ): bool => '' !== $row[1]
		);

		if ( array() === $rows ) {
			return null;
		}

		usort( $photos, static fn( array $a, array $b ): int => array( $b['created_at'], $b['id'] ) <=> array( $a['created_at'], $a['id'] ) );

		$card = new MailCard(
			tone: 'teal',
			badge: __( 'השבוע בתיק', 'diromax-portal' ),
			title: DigestService::stage_title( $client_case ),
			rows: array_values( $rows ),
			amount: null,
			note: $friday ? __( 'שבת שלום מכל הצוות!', 'diromax-portal' ) : __( 'שבוע טוב מכל הצוות!', 'diromax-portal' ),
			stage: $client_case->stage,
			link: array() === $photos ? null : array(
				'label' => __( 'לכל הצילומים באזור האישי', 'diromax-portal' ),
				'url'   => Router::case_url( $client_case, 'photos' ),
			),
			subject: '',
			progress: Stages::statuses( $client_case->stages ),
		);

		return array(
			'cards' => array( $card ),
			'photo' => $photos[0] ?? null,
		);
	}

	/**
	 * Names of the stages that started and that finished in the week. A stage
	 * that did both is named once, as finished.
	 *
	 * @param CaseRecord              $client_case Case.
	 * @param callable(?string): bool $in_days     Whether a local day is in the week.
	 * @return array{0:array<int, string>, 1:array<int, string>} Started and finished.
	 */
	private static function stages( CaseRecord $client_case, callable $in_days ): array {
		$started = array();
		$done    = array();

		foreach ( $client_case->stages as $number => $state ) {
			if ( StageStatus::Skipped->value === $state['status'] ) {
				continue;
			}

			if ( StageStatus::Done->value === $state['status'] && $in_days( $state['done'] ) ) {
				$done[] = Stages::name( $number );
			} elseif ( $in_days( $state['started'] ) ) {
				$started[] = Stages::name( $number );
			}
		}

		return array( $started, $done );
	}

	/**
	 * The updates line: the title of one, or how many and the newest.
	 *
	 * @param array<int, array{title:string, created_at:string, id:int}> $updates The week's updates.
	 * @return string
	 */
	private static function updates_line( array $updates ): string {
		if ( array() === $updates ) {
			return '';
		}

		usort( $updates, static fn( array $a, array $b ): int => array( $b['created_at'], $b['id'] ) <=> array( $a['created_at'], $a['id'] ) );

		return 1 === count( $updates )
			? $updates[0]['title']
			/* translators: 1: number of updates, 2: title of the newest. */
			: sprintf( __( '%1$d, האחרון: %2$s', 'diromax-portal' ), count( $updates ), $updates[0]['title'] );
	}

	/**
	 * The photo as the email shows it: no wider than the card, and a photo
	 * taken upright no taller than a square.
	 *
	 * @param array  $photo Photo.
	 * @param string $src   Where the email takes it from.
	 * @return WeekPhoto
	 * @phpstan-param PhotoRow $photo
	 */
	private static function photo_view( array $photo, string $src ): array {
		$w     = max( 1, $photo['thumb_width'] );
		$h     = max( 1, $photo['thumb_height'] );
		$width = $w >= $h ? min( self::PHOTO_WIDTH, $w ) : min( $w, (int) round( self::PHOTO_WIDTH * $w / $h ) );

		return array(
			'src'     => $src,
			'alt'     => $photo['caption'],
			'caption' => $photo['caption'],
			'date'    => Labels::date( $photo['taken_on'] ),
			'stage'   => $photo['stage'] >= 1 ? Stages::name( $photo['stage'] ) : '',
			'width'   => $width,
			'height'  => max( 1, (int) round( $width * $h / $w ) ),
		);
	}

	/**
	 * The week's days for the intro: "between 4.12 and 10.12.2026".
	 *
	 * @param \DateTimeImmutable $from First day.
	 * @param \DateTimeImmutable $last Last day.
	 * @return string
	 */
	private static function range( \DateTimeImmutable $from, \DateTimeImmutable $last ): string {
		/* translators: 1: first day, 2: last day with the year. */
		return sprintf( __( 'שבין %1$s ל-%2$s', 'diromax-portal' ), $from->format( 'j.n' ), $last->format( 'j.n.Y' ) );
	}

	/**
	 * Now, in the site's time zone.
	 *
	 * @return \DateTimeImmutable
	 */
	private function local_now(): \DateTimeImmutable {
		return ( new \DateTimeImmutable( '@' . $this->app->clock->now() ) )->setTimezone( wp_timezone() );
	}
}
