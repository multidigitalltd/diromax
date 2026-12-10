<?php
/**
 * Stage names, numbers and descriptions.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Service;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Domain\StageEdit;
use Diromax\Portal\Domain\StageProgress;

defined( 'ABSPATH' ) || exit;

/**
 * The stages of one case, as the office set them (spec 42).
 *
 * Every case starts with the seven built-in stages, named exactly as on the
 * site's home page (the "process" section of the Diromax theme). The office
 * can rename them, change their order, add stages and take stages out, in
 * that case only. A stage keeps its id for good, so photos, milestones and
 * payments stay attached to it; the number people see ("03") is its place
 * in the case's order.
 */
final class Stages {

	/** The built-in stages, ids 1–7. */
	public const BUILT_IN = 7;

	/** Most stages one case can have. */
	public const MAX = StageEdit::MAX;

	/** Longest stage name. */
	public const NAME_MAX = StageEdit::NAME_MAX;

	/** Longest stage description. */
	public const ABOUT_MAX = StageEdit::ABOUT_MAX;

	/**
	 * Constructor.
	 *
	 * @param int[]              $ids   Stage ids in the case's order.
	 * @param array<int, string> $names Own names by id.
	 * @param array<int, string> $about Own descriptions by id.
	 * @param array<int, string> $gone  Stages taken out: id => name.
	 */
	private function __construct(
		private array $ids,
		private array $names,
		private array $about,
		private array $gone,
	) {}

	/**
	 * The stages of a case.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return self
	 */
	public static function of( CaseRecord $client_case ): self {
		return new self( array_map( 'intval', array_keys( $client_case->stages ) ), $client_case->stage_names, $client_case->stage_about, $client_case->stages_gone );
	}

	/**
	 * The seven built-in stages, as a new case gets them.
	 *
	 * @return self
	 */
	public static function built_in(): self {
		return new self( array_keys( self::defaults() ), array(), array(), array() );
	}

	/**
	 * Built-in names, matching the theme defaults, keyed 1–7.
	 *
	 * @return array<int, string>
	 */
	public static function defaults(): array {
		return array(
			1 => __( 'בדיקת פוטנציאל וזכויות בנייה', 'diromax-portal' ),
			2 => __( 'אסטרטגיה ותוכנית עבודה', 'diromax-portal' ),
			3 => __( 'ליווי תכנוני — אדריכל ויועצים', 'diromax-portal' ),
			4 => __( 'החתמת שכנים והסכמות', 'diromax-portal' ),
			5 => __( 'הוצאת היתר בנייה', 'diromax-portal' ),
			6 => __( 'ניהול ביצוע ופיקוח על הקבלנים', 'diromax-portal' ),
			7 => __( 'שיווק ומכירה בשווי החדש', 'diromax-portal' ),
		);
	}

	/**
	 * What happens in a built-in stage, in one sentence: the text the site's
	 * home page gives each step of the process. Empty for any other id.
	 *
	 * @param int $id Stage id.
	 * @return string
	 */
	public static function default_about( int $id ): string {
		return array(
			1 => __( 'בודקים מה התוכניות מתירות מול מה שבנוי — ואתה יודע מה מותר ומה זה שווה.', 'diromax-portal' ),
			2 => __( 'בוחרים את המסלול המשתלם ביותר וקובעים תקציב, שלבים ולוח זמנים.', 'diromax-portal' ),
			3 => __( 'אדריכל, מודד ויועצים עובדים תחת הניהול שלנו. אתה לא רץ בין ספקים.', 'diromax-portal' ),
			4 => __( 'החלק שתוקע את רוב התהליכים. אנחנו מביאים את החתימות — במקומך.', 'diromax-portal' ),
			5 => __( 'הגשה לוועדה, תיקונים והשלמות עד ההיתר. אנחנו רודפים אחרי התיק — לא אתה.', 'diromax-portal' ),
			6 => __( 'השוואת קבלנים, חוזים ופיקוח בשטח. אנחנו עומדים מול הקבלן לאורך כל הביצוע.', 'diromax-portal' ),
			7 => __( 'כאן ההשבחה הופכת לכסף: מתמחרים מחדש, משווקים ומנהלים את המכירה.', 'diromax-portal' ),
		)[ $id ] ?? '';
	}

	/**
	 * A place as shown: 01, 02, … 12.
	 *
	 * @param int $place Place, from 1.
	 * @return string
	 */
	public static function pad( int $place ): string {
		return str_pad( (string) $place, 2, '0', STR_PAD_LEFT );
	}

	/**
	 * Status of each stage, keyed by id, in order.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages Stage states.
	 * @return array<int, string>
	 */
	public static function statuses( array $stages ): array {
		return array_map( static fn( array $state ): string => $state['status'], $stages );
	}

	/**
	 * Stage ids in order.
	 *
	 * @return int[]
	 */
	public function ids(): array {
		return $this->ids;
	}

	/**
	 * Number of stages in the case.
	 *
	 * @return int
	 */
	public function count(): int {
		return count( $this->ids );
	}

	/**
	 * Is this one of the case's stages (not one taken out)?
	 *
	 * @param int $id Stage id.
	 * @return bool
	 */
	public function has( int $id ): bool {
		return in_array( $id, $this->ids, true );
	}

	/**
	 * Names keyed by id, in order.
	 *
	 * @return array<int, string>
	 */
	public function names(): array {
		$names = array();

		foreach ( $this->ids as $id ) {
			$names[ $id ] = $this->name( $id );
		}

		return $names;
	}

	/**
	 * Descriptions keyed by id, in order.
	 *
	 * @return array<int, string>
	 */
	public function abouts(): array {
		$about = array();

		foreach ( $this->ids as $id ) {
			$about[ $id ] = $this->about( $id );
		}

		return $about;
	}

	/**
	 * Id the next stage added to the case gets: past every id it has had,
	 * so a stage taken out never comes back as another one.
	 *
	 * @return int
	 */
	public function next_id(): int {
		return max( array_merge( $this->ids, array_keys( $this->gone ), array( self::BUILT_IN ) ) ) + 1;
	}

	/**
	 * Name of one stage: the case's own, the name a stage taken out had (so
	 * history reads as it was written, a renamed built-in stage included),
	 * or the built-in one.
	 *
	 * @param int $id Stage id.
	 * @return string
	 */
	public function name( int $id ): string {
		return $this->names[ $id ] ?? $this->gone[ $id ] ?? self::defaults()[ $id ] ?? '';
	}

	/**
	 * What happens in a stage: the case's own description, or the home
	 * page's text for a built-in stage.
	 *
	 * @param int $id Stage id.
	 * @return string
	 */
	public function about( int $id ): string {
		return $this->about[ $id ] ?? self::default_about( $id );
	}

	/**
	 * Place of a stage in the case's order, from 1; 0 for a stage the case
	 * does not have.
	 *
	 * @param int $id Stage id.
	 * @return int
	 */
	public function place( int $id ): int {
		$index = array_search( $id, $this->ids, true );

		return false === $index ? 0 : (int) $index + 1;
	}

	/**
	 * Place as shown ("03"); empty for a stage the case does not have.
	 *
	 * @param int $id Stage id.
	 * @return string
	 */
	public function number( int $id ): string {
		$place = $this->place( $id );

		return 0 === $place ? '' : self::pad( $place );
	}

	/**
	 * Number of stages as shown ("07").
	 *
	 * @return string
	 */
	public function total(): string {
		return self::pad( $this->count() );
	}

	/**
	 * "03 · name"; just the name for a stage taken out.
	 *
	 * @param int $id Stage id.
	 * @return string
	 */
	public function label( int $id ): string {
		$number = $this->number( $id );

		return '' === $number ? $this->name( $id ) : $number . ' · ' . $this->name( $id );
	}

	/**
	 * Where a case stands, in a few words: the stage in progress, the
	 * stages in progress when there are several, the next stage when none
	 * is, or that all are done.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages Stage states.
	 * @return string
	 */
	public function summary( array $stages ): string {
		$active = StageProgress::active( $stages );

		if ( 1 === count( $active ) ) {
			return $this->label( $active[0] );
		}

		if ( count( $active ) > 1 ) {
			/* translators: %s: stage numbers, e.g. "03, 04". */
			return sprintf( __( 'שלבים %s בתהליך', 'diromax-portal' ), implode( ', ', array_map( array( $this, 'number' ), $active ) ) );
		}

		if ( StageProgress::finished( $stages ) ) {
			return __( 'כל השלבים הושלמו', 'diromax-portal' );
		}

		/* translators: %s: stage number and name. */
		return sprintf( __( 'הבא: %s', 'diromax-portal' ), $this->label( StageProgress::lead( $stages ) ) );
	}
}
