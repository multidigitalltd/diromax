<?php
/**
 * "Our journey": the celebration of a finished stage, and the tab with
 * the counters, before and after, and the moments of the case.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Service;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Data\StoryRepository;
use Diromax\Portal\Domain\CaseStatus;
use Diromax\Portal\Domain\StageProgress;
use Diromax\Portal\Domain\StageStatus;
use Diromax\Portal\Domain\Story;
use Diromax\Portal\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the client's story of a case (spec 37). Everything comes from
 * what the case already holds; nothing here is entered by hand.
 *
 * @phpstan-type Photo array{id:int, date:string, iso:string, caption:string, alt:string, thumb:string, full:string, width:int, height:int, visible:bool}
 * @phpstan-type Counter array{key:string, value:int, label:string}
 * @phpstan-type Moment array{date:string, kind:string, icon:string, title:string, text:string, photo:Photo|null}
 */
final class StoryService {

	/** User meta: the celebration each client saw last, by case. */
	public const SEEN_META = 'dx_portal_cheers';

	/**
	 * Constructor.
	 *
	 * @param Plugin $app Plugin.
	 */
	public function __construct( private readonly Plugin $app ) {}

	/**
	 * The finished stage to celebrate for this viewer, or null. A client
	 * sees each celebration once: it is remembered as soon as it is given.
	 * Staff previewing the portal see it every time, and it is not
	 * remembered for them.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param int        $viewer      Viewer.
	 * @param bool       $remember    Remember that the viewer saw it (clients).
	 * @return array{stage:int, number:string, name:string}|null
	 */
	public function cheer( CaseRecord $client_case, int $viewer, bool $remember ): ?array {
		if ( CaseStatus::Closed === $client_case->status ) {
			return null;
		}

		$seen  = $remember ? self::seen( $viewer ) : array();
		$cheer = Story::cheer( $client_case->stages, $this->app->clock->today(), (string) ( $seen[ $client_case->id ] ?? '' ) );

		if ( null === $cheer ) {
			return null;
		}

		if ( $remember ) {
			$seen[ $client_case->id ] = $cheer['key'];
			update_user_meta( $viewer, self::SEEN_META, $seen );
		}

		$stages = Stages::of( $client_case );

		return array(
			'stage'  => $cheer['stage'],
			'number' => $stages->number( $cheer['stage'] ),
			'name'   => $stages->name( $cheer['stage'] ),
		);
	}

	/**
	 * The "our journey" tab.
	 *
	 * @param CaseRecord                                                              $client_case Case.
	 * @param array<int, array{number:string, name:string, photos:array<int, Photo>}> $journal     The client's photo journal, by stage (PhotoService::journal).
	 * @param int                                                                     $viewer      Client viewing; 0 for staff previewing.
	 * @return array{counters:array<int, Counter>, compare:array{before:Photo, after:Photo}|null, moments:array<int, Moment>, finished:bool}
	 */
	public function for_client( CaseRecord $client_case, array $journal, int $viewer ): array {
		$story  = new StoryRepository( $this->app->db );
		$photos = array();
		$latest = array();

		foreach ( $journal as $stage_photos ) {
			foreach ( $stage_photos['photos'] as $photo ) {
				$photos[] = $photo;
				// The journal lists each stage's photos oldest first; the last one stands for the stage.
				$latest[ (int) $stage_photos['number'] ] = $photo;
			}
		}

		return array(
			'counters' => $this->counters( $client_case, $story, $viewer ),
			'compare'  => Story::compare( $photos ),
			'moments'  => $this->moments( $client_case, $story, $latest ),
			'finished' => StageProgress::finished( $client_case->stages ),
		);
	}

	/**
	 * The counters that are not zero, days together first.
	 *
	 * @param CaseRecord      $client_case Case.
	 * @param StoryRepository $story       Queries.
	 * @param int             $viewer      Client viewing; 0 for staff previewing.
	 * @return array<int, Counter>
	 */
	private function counters( CaseRecord $client_case, StoryRepository $story, int $viewer ): array {
		$counts   = $story->counts( $client_case->id, $this->app->clock->mysql(), $viewer );
		$done     = StageProgress::tally( $client_case->stages )['done'];
		$values   = array(
			'days'       => Story::days( $this->start( $client_case ), $this->app->clock->today() ),
			'stages'     => $done,
			'decisions'  => $counts['decisions'],
			'signatures' => $counts['signatures'],
			'visits'     => $counts['visits'],
			'meetings'   => $counts['meetings'],
			'photos'     => $counts['photos'],
			'messages'   => $counts['messages'],
		);
		$labels   = array(
			'days'       => array( __( 'יום יחד', 'diromax-portal' ), __( 'ימים יחד', 'diromax-portal' ) ),
			'stages'     => array( __( 'שלב הושלם', 'diromax-portal' ), __( 'שלבים הושלמו', 'diromax-portal' ) ),
			'decisions'  => array( __( 'החלטה משותפת', 'diromax-portal' ), __( 'החלטות משותפות', 'diromax-portal' ) ),
			'signatures' => array( __( 'חתימה דיגיטלית', 'diromax-portal' ), __( 'חתימות דיגיטליות', 'diromax-portal' ) ),
			'visits'     => array( __( 'ביקור באתר', 'diromax-portal' ), __( 'ביקורים באתר', 'diromax-portal' ) ),
			'meetings'   => array( __( 'פגישה', 'diromax-portal' ), __( 'פגישות', 'diromax-portal' ) ),
			'photos'     => array( __( 'צילום מהשטח', 'diromax-portal' ), __( 'צילומים מהשטח', 'diromax-portal' ) ),
			'messages'   => array( __( 'הודעה', 'diromax-portal' ), __( 'הודעות', 'diromax-portal' ) ),
		);
		$counters = array();

		foreach ( $values as $key => $value ) {
			if ( $value > 0 ) {
				$counters[] = array(
					'key'   => $key,
					'value' => $value,
					'label' => $labels[ $key ][ 1 === $value ? 0 : 1 ],
				);
			}
		}

		return $counters;
	}

	/**
	 * The moments of the case, oldest first: the start, each stage that
	 * started and finished, the documents signed, the decisions approved
	 * and the quotes chosen.
	 *
	 * @param CaseRecord        $client_case Case.
	 * @param StoryRepository   $story       Queries.
	 * @param array<int, Photo> $latest      The latest visible photo of each stage, by stage number.
	 * @return array<int, Moment>
	 */
	private function moments( CaseRecord $client_case, StoryRepository $story, array $latest ): array {
		$moments = array(
			self::moment(
				$this->start( $client_case ),
				'start',
				'flag',
				__( 'יצאנו לדרך', 'diromax-portal' ),
				__( 'הצעד הראשון בדרך אל החלום.', 'diromax-portal' )
			),
		);

		$stages = Stages::of( $client_case );
		$first  = array_key_first( $client_case->stages );

		foreach ( $client_case->stages as $number => $state ) {
			if ( StageStatus::Skipped->value === $state['status'] ) {
				continue;
			}

			// The first stage starts with the case itself; its start is the first moment already.
			if ( null !== $state['started'] && $number !== $first ) {
				/* translators: %s: stage name. */
				$moments[] = self::moment( $state['started'], 'started', 'go', sprintf( __( 'התחלנו: %s', 'diromax-portal' ), $stages->name( $number ) ), '' );
			}

			if ( StageStatus::Done->value === $state['status'] && null !== $state['done'] ) {
				$moments[] = self::moment(
					$state['done'],
					'done',
					'check',
					/* translators: %s: stage name. */
					sprintf( __( 'הושלם: %s', 'diromax-portal' ), $stages->name( $number ) ),
					__( 'עוד קומה בבניין.', 'diromax-portal' ),
					$latest[ $number ] ?? null
				);
			}
		}

		foreach ( $story->signed_documents( $client_case->id ) as $signed ) {
			/* translators: %s: document title. */
			$moments[] = self::moment( self::local_day( $signed['at'] ), 'signed', 'sign', sprintf( __( 'נחתם: %s', 'diromax-portal' ), $signed['title'] ), '' );
		}

		foreach ( $story->approved_decisions( $client_case->id ) as $decision ) {
			/* translators: %s: decision title. */
			$moments[] = self::moment( self::local_day( $decision['at'] ), 'decided', 'decide', sprintf( __( 'החלטנו יחד: %s', 'diromax-portal' ), $decision['title'] ), '' );
		}

		foreach ( $story->chosen_offers( $client_case->id ) as $offer ) {
			$moments[] = self::moment(
				self::local_day( $offer['at'] ),
				'chosen',
				'compare',
				/* translators: %s: what the quotes were for. */
				sprintf( __( 'נבחרה הצעה: %s', 'diromax-portal' ), $offer['title'] ),
				$offer['supplier']
			);
		}

		return Story::in_order( $moments );
	}

	/**
	 * One moment.
	 *
	 * @param string     $date  Y-m-d.
	 * @param string     $kind  start, started, done, signed, decided or chosen.
	 * @param string     $icon  Icon name.
	 * @param string     $title What happened.
	 * @param string     $text  A line more, or ''.
	 * @param Photo|null $photo A photo from the journal, or null.
	 * @return Moment
	 */
	private static function moment( string $date, string $kind, string $icon, string $title, string $text, ?array $photo = null ): array {
		return array(
			'date'  => $date,
			'kind'  => $kind,
			'icon'  => $icon,
			'title' => $title,
			'text'  => $text,
			'photo' => $photo,
		);
	}

	/**
	 * The day the case started: the agreement's date, or the day it was opened.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return string Y-m-d.
	 */
	private function start( CaseRecord $client_case ): string {
		return null !== $client_case->signed_on && '' !== $client_case->signed_on ? $client_case->signed_on : self::local_day( $client_case->created_at );
	}

	/**
	 * The site's local day of a UTC time.
	 *
	 * @param string $utc UTC DATETIME.
	 * @return string Y-m-d, or '' for a bad time.
	 */
	private static function local_day( string $utc ): string {
		$time = strtotime( $utc . ' UTC' );

		return false === $time ? '' : (string) wp_date( 'Y-m-d', $time );
	}

	/**
	 * Celebrations a client saw, by case.
	 *
	 * @param int $user User.
	 * @return array<int, string>
	 */
	private static function seen( int $user ): array {
		$seen = get_user_meta( $user, self::SEEN_META, true );

		return is_array( $seen ) ? array_map( 'strval', $seen ) : array();
	}
}
