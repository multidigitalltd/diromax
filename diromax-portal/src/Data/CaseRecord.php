<?php
/**
 * Case record.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Data;

use Diromax\Portal\Domain\CaseStatus;
use Diromax\Portal\Domain\StageProgress;
use Diromax\Portal\Domain\StageStatus;

defined( 'ABSPATH' ) || exit;

/**
 * One client case, as stored.
 */
final readonly class CaseRecord {

	/**
	 * Constructor.
	 *
	 * @param int                                                                                      $id            ID.
	 * @param string                                                                                   $public_id     Public identifier for URLs.
	 * @param string                                                                                   $number        Human case number, e.g. 2026-014.
	 * @param string                                                                                   $title         Property address.
	 * @param string                                                                                   $property_type Property type.
	 * @param string                                                                                   $track         Track, e.g. funding from the project.
	 * @param string                                                                                   $scope         What is being done at the property.
	 * @param string                                                                                   $fee_terms     Management fee, as in the agreement.
	 * @param string|null                                                                              $signed_on     Agreement date, Y-m-d.
	 * @param int                                                                                      $manager_id    Assigned project manager.
	 * @param CaseStatus                                                                               $status        Status.
	 * @param int                                                                                      $stage         Lead stage id.
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages Stage states keyed by stage id, in the case's order (spec 42).
	 * @param array<string, mixed>|null                                                                $summary       Cached manager summary.
	 * @param string                                                                                   $created_at    UTC.
	 * @param string|null                                                                              $closed_at     UTC.
	 * @param int|null                                                                                 $lead_id       Lead (theme dx_lead post) the case was opened from.
	 * @param int                                                                                      $plan_base     Base of the payment plan's shares, agorot; 0 for the budget's total.
	 * @param bool                                                                                     $schedule_visible The timeline is shown to the client.
	 * @param array<int, string>                                                                       $stage_names   The case's own stage names by id; a built-in stage left out keeps its name.
	 * @param array<int, string>                                                                       $stage_about   The case's own stage descriptions by id; empty for none.
	 * @param array<int, string>                                                                       $stages_gone   Stages taken out of the case: id => the name it had, for history.
	 */
	public function __construct(
		public int $id,
		public string $public_id,
		public string $number,
		public string $title,
		public string $property_type,
		public string $track,
		public string $scope,
		public string $fee_terms,
		public ?string $signed_on,
		public int $manager_id,
		public CaseStatus $status,
		public int $stage,
		public array $stages,
		public ?array $summary,
		public string $created_at,
		public ?string $closed_at,
		public ?int $lead_id = null,
		public int $plan_base = 0,
		public bool $schedule_visible = false,
		public array $stage_names = array(),
		public array $stage_about = array(),
		public array $stages_gone = array(),
	) {}

	/**
	 * Build from a database row.
	 *
	 * @param array<string, string|null> $row Row.
	 * @return self
	 */
	public static function from_row( array $row ): self {
		$stages  = self::decode_stages( (string) ( $row['stages'] ?? '' ) );
		$summary = json_decode( (string) ( $row['summary'] ?? '' ), true );

		return new self(
			id: (int) $row['id'],
			public_id: (string) $row['public_id'],
			number: (string) $row['number'],
			title: (string) $row['title'],
			property_type: (string) $row['property_type'],
			track: (string) $row['track'],
			scope: (string) $row['scope'],
			fee_terms: (string) $row['fee_terms'],
			signed_on: $row['signed_on'] ?? null,
			manager_id: (int) $row['manager_id'],
			status: CaseStatus::tryFrom( (string) $row['status'] ) ?? CaseStatus::Active,
			stage: (int) $row['stage'],
			stages: $stages['states'],
			summary: is_array( $summary ) ? $summary : null,
			created_at: (string) $row['created_at'],
			closed_at: $row['closed_at'] ?? null,
			lead_id: isset( $row['lead_id'] ) ? (int) $row['lead_id'] : null,
			plan_base: (int) ( $row['plan_base'] ?? 0 ),
			schedule_visible: '1' === (string) ( $row['schedule_visible'] ?? '0' ),
			stage_names: $stages['names'],
			stage_about: $stages['about'],
			stages_gone: $stages['gone'],
		);
	}

	/**
	 * These stage states as stored, with this case's own names,
	 * descriptions and removed stages.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages States in the case's order.
	 * @return string
	 */
	public function stages_json( array $stages ): string {
		return self::encode_stages( $stages, $this->stage_names, $this->stage_about, $this->stages_gone );
	}

	/**
	 * The stored form of a case's stages (spec 42): a list in the case's
	 * order, each with its id and state, and its own name and description
	 * only where the case has them, plus the stages taken out.
	 *
	 * @param array<int, array{status:string, started:string|null, done:string|null, due:string|null}> $stages States in order.
	 * @param array<int, string>                                                                       $names  Own names by id.
	 * @param array<int, string>                                                                       $about  Own descriptions by id.
	 * @param array<int, string>                                                                       $gone   Removed stages: id => name.
	 * @return string
	 */
	public static function encode_stages( array $stages, array $names, array $about, array $gone ): string {
		$list = array();

		foreach ( $stages as $id => $state ) {
			$item = array( 'id' => (int) $id ) + $state;

			if ( isset( $names[ $id ] ) ) {
				$item['name'] = $names[ $id ];
			}

			if ( isset( $about[ $id ] ) ) {
				$item['about'] = $about[ $id ];
			}

			$list[] = $item;
		}

		return (string) wp_json_encode(
			array(
				'v'    => 2,
				'list' => $list,
				'gone' => (object) $gone,
			),
			JSON_UNESCAPED_UNICODE
		);
	}

	/**
	 * The seven built-in stages, not started.
	 *
	 * @return array<int, array{status:string, started:string|null, done:string|null, due:string|null}>
	 */
	public static function default_stages(): array {
		$stages = array();

		for ( $i = 1; $i <= 7; $i++ ) {
			$stages[ $i ] = array(
				'status'  => 'pending',
				'started' => null,
				'done'    => null,
				'due'     => null,
			);
		}

		return $stages;
	}

	/**
	 * Read the stored stages: the list form (spec 42), or the older map of
	 * the seven built-in stages keyed 1–7. Anything unexpected is dropped,
	 * and a case left with no stage gets the seven built-in ones.
	 *
	 * @param string $json Stored JSON.
	 * @return array{states: array<int, array{status:string, started:string|null, done:string|null, due:string|null}>, names: array<int, string>, about: array<int, string>, gone: array<int, string>}
	 */
	private static function decode_stages( string $json ): array {
		$decoded = json_decode( $json, true );
		$read    = array(
			'states' => array(),
			'names'  => array(),
			'about'  => array(),
			'gone'   => array(),
		);

		if ( ! is_array( $decoded ) ) {
			$read['states'] = self::default_stages();
			return $read;
		}

		if ( ! isset( $decoded['list'] ) || ! is_array( $decoded['list'] ) ) {
			foreach ( self::default_stages() as $number => $stage ) {
				$read['states'][ $number ] = is_array( $decoded[ $number ] ?? null ) ? self::state( $decoded[ $number ] ) : $stage;
			}

			return $read;
		}

		foreach ( $decoded['list'] as $item ) {
			$id = is_array( $item ) && is_int( $item['id'] ?? null ) ? $item['id'] : 0;

			if ( $id < 1 || $id > StageProgress::MAX_ID || isset( $read['states'][ $id ] ) ) {
				continue;
			}

			$read['states'][ $id ] = self::state( $item );

			if ( is_string( $item['name'] ?? null ) ) {
				$read['names'][ $id ] = $item['name'];
			}

			if ( is_string( $item['about'] ?? null ) ) {
				$read['about'][ $id ] = $item['about'];
			}
		}

		foreach ( is_array( $decoded['gone'] ?? null ) ? $decoded['gone'] : array() as $id => $name ) {
			if ( is_int( $id ) && $id >= 1 && $id <= StageProgress::MAX_ID && is_string( $name ) && ! isset( $read['states'][ $id ] ) ) {
				$read['gone'][ $id ] = $name;
			}
		}

		if ( array() === $read['states'] ) {
			$read['states'] = self::default_stages();
		}

		return $read;
	}

	/**
	 * One stage's state from decoded JSON. An unknown status reads as not
	 * started.
	 *
	 * @param array<mixed> $value Decoded stage.
	 * @return array{status:string, started:string|null, done:string|null, due:string|null}
	 */
	private static function state( array $value ): array {
		$status = is_string( $value['status'] ?? null ) ? StageStatus::tryFrom( $value['status'] ) : null;

		return array(
			'status'  => ( $status ?? StageStatus::Pending )->value,
			'started' => is_string( $value['started'] ?? null ) ? $value['started'] : null,
			'done'    => is_string( $value['done'] ?? null ) ? $value['done'] : null,
			'due'     => is_string( $value['due'] ?? null ) ? $value['due'] : null,
		);
	}
}
