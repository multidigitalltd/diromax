<?php
/**
 * Notification events table.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Data;

use Diromax\Portal\Support\Db;

defined( 'ABSPATH' ) || exit;

/**
 * Things that happened in a case and should reach its members by email.
 *
 * Status: pending → sent | cancelled | failed. Recipients are resolved at send
 * time, so a member added in between also gets the batch.
 */
final class EventRepository {

	/** Events per page of a digest query. */
	public const DIGEST_PAGE = 200;

	/** Event kinds. */
	/** Cases per page when walking every case with failed events. */
	public const PAGE = 500;

	public const KINDS = array( 'entry_created', 'entry_updated', 'entry_voided', 'request_created', 'request_settled', 'update_published', 'document_added', 'request_reminder', 'decision_created', 'photos_added' );

	/**
	 * Constructor.
	 *
	 * @param \wpdb $db Database.
	 */
	public function __construct( private readonly \wpdb $db ) {}

	/**
	 * Queue an event.
	 *
	 * @param int    $case_id   Case.
	 * @param string $kind      One of KINDS.
	 * @param int    $object_id Ledger entry, update or document ID.
	 * @param bool   $immediate Send without waiting for the batch window.
	 * @param string $now       UTC DATETIME.
	 * @return int New ID.
	 */
	public function add( int $case_id, string $kind, int $object_id, bool $immediate, string $now ): int {
		$this->db->insert(
			Schema::table( 'events' ),
			array(
				'case_id'    => $case_id,
				'kind'       => $kind,
				'object_id'  => $object_id,
				'immediate'  => $immediate ? 1 : 0,
				'status'     => 'pending',
				'created_at' => $now,
			)
		);

		return (int) $this->db->insert_id;
	}

	/**
	 * Pending events of one case, oldest first.
	 *
	 * @param int $case_id Case.
	 * @return array<int, array{id:int, case_id:int, kind:string, object_id:int, immediate:bool, attempts:int, next_attempt_at:string|null, created_at:string}>
	 */
	public function pending_for_case( int $case_id ): array {
		$rows = $this->db->get_results(
			$this->db->prepare(
				"SELECT id, case_id, kind, object_id, immediate, attempts, next_attempt_at, created_at FROM %i WHERE status = 'pending' AND case_id = %d ORDER BY id LIMIT 200",
				Schema::table( 'events' ),
				$case_id
			),
			ARRAY_A
		);

		return array_map( array( self::class, 'map' ), (array) $rows );
	}

	/**
	 * Point events of a kind from one object to another (pending and sent
	 * alike, since the daily digest reads sent ones too). Used when the
	 * object an event names is deleted but what it stands for remains.
	 *
	 * @param string $kind Event kind.
	 * @param int    $from Object the events name now.
	 * @param int    $to   Object they should name.
	 */
	public function repoint( string $kind, int $from, int $to ): void {
		$this->db->update(
			Schema::table( 'events' ),
			array( 'object_id' => $to ),
			array(
				'kind'      => $kind,
				'object_id' => $from,
			)
		);
	}

	/**
	 * A case's batched events in a time window, for a daily digest.
	 *
	 * Immediate events are left out: digest members received them at once.
	 * Cancelled ones are left out: the manager withdrew them.
	 *
	 * One page, by ID; call again with the last ID until a page comes back
	 * shorter than DIGEST_PAGE.
	 *
	 * @param int    $case_id  Case.
	 * @param string $after    UTC DATETIME, exclusive.
	 * @param string $until    UTC DATETIME, inclusive.
	 * @param int    $after_id Last event ID of the previous page, 0 for the first.
	 * @return array<int, array{id:int, case_id:int, kind:string, object_id:int, immediate:bool, attempts:int, next_attempt_at:string|null, created_at:string}>
	 */
	public function for_digest( int $case_id, string $after, string $until, int $after_id = 0 ): array {
		$rows = $this->db->get_results(
			$this->db->prepare(
				"SELECT id, case_id, kind, object_id, immediate, attempts, next_attempt_at, created_at FROM %i
				  WHERE case_id = %d AND immediate = 0 AND status <> 'cancelled' AND created_at > %s AND created_at <= %s AND id > %d
				  ORDER BY id LIMIT %d",
				Schema::table( 'events' ),
				$case_id,
				$after,
				$until,
				$after_id,
				self::DIGEST_PAGE
			),
			ARRAY_A
		);

		return array_map( array( self::class, 'map' ), (array) $rows );
	}

	/**
	 * Cases with pending events.
	 *
	 * @return int[]
	 */
	public function cases_with_pending(): array {
		$ids = $this->db->get_col(
			$this->db->prepare( "SELECT DISTINCT case_id FROM %i WHERE status = 'pending' LIMIT 500", Schema::table( 'events' ) )
		);

		return array_map( 'intval', (array) $ids );
	}

	/**
	 * Set the status of several events.
	 *
	 * @param int[]       $ids    Event IDs.
	 * @param string      $status sent, cancelled or failed (dismissed comes from dismiss_failed()).
	 * @param string|null $now    UTC DATETIME for sent_at.
	 */
	public function set_status( array $ids, string $status, ?string $now = null ): void {
		foreach ( $ids as $id ) {
			$this->db->update(
				Schema::table( 'events' ),
				array(
					'status'  => $status,
					'sent_at' => 'sent' === $status ? $now : null,
				),
				array(
					'id'     => (int) $id,
					'status' => 'pending',
				)
			);
		}
	}

	/**
	 * Record a failed attempt and when to retry.
	 *
	 * @param int[]  $ids      Event IDs.
	 * @param int    $attempts Attempts made so far.
	 * @param string $retry_at UTC DATETIME of the next attempt.
	 */
	public function schedule_retry( array $ids, int $attempts, string $retry_at ): void {
		foreach ( $ids as $id ) {
			$this->db->update(
				Schema::table( 'events' ),
				array(
					'attempts'        => $attempts,
					'next_attempt_at' => $retry_at,
				),
				array( 'id' => (int) $id )
			);
		}
	}

	/**
	 * Number of events that failed for good since a date and nobody
	 * cleared, on the cases a manager runs.
	 *
	 * @param int    $manager Manager, 0 for every case.
	 * @param string $since   UTC DATETIME; older failures no longer count.
	 * @return int
	 */
	public function failed_count( int $manager, string $since ): int {
		return (int) $this->db->get_var(
			$this->db->prepare(
				"SELECT COUNT(*) FROM %i e INNER JOIN %i c ON c.id = e.case_id
				  WHERE e.status = 'failed' AND e.created_at >= %s AND ( %d = 0 OR c.manager_id = %d )",
				Schema::table( 'events' ),
				Schema::table( 'cases' ),
				$since,
				$manager,
				$manager
			)
		);
	}

	/**
	 * A page of the cases a manager runs that have events which failed for
	 * good and nobody cleared, in ID order after a given case (keyset
	 * pagination: the scope applies before the page is cut).
	 *
	 * @param int $manager Manager, 0 for every case.
	 * @param int $after   Last case ID of the previous page, 0 for the first.
	 * @param int $limit   Page size.
	 * @return int[]
	 */
	public function cases_with_failed( int $manager, int $after = 0, int $limit = self::PAGE ): array {
		return array_map(
			'intval',
			$this->db->get_col(
				$this->db->prepare(
					"SELECT DISTINCT e.case_id FROM %i e INNER JOIN %i c ON c.id = e.case_id
					  WHERE e.status = 'failed' AND e.case_id > %d AND ( %d = 0 OR c.manager_id = %d )
					  ORDER BY e.case_id LIMIT %d",
					Schema::table( 'events' ),
					Schema::table( 'cases' ),
					$after,
					$manager,
					$manager,
					$limit
				)
			)
		);
	}

	/**
	 * Clear the failed events of a case: the warning about them goes away.
	 * The mail log of the case still shows each failed send.
	 *
	 * @param int $case_id Case.
	 * @return int Events cleared.
	 */
	public function dismiss_failed( int $case_id ): int {
		return max( 0, Db::write( $this->db, "UPDATE %i SET status = 'dismissed' WHERE status = 'failed' AND case_id = %d", Schema::table( 'events' ), $case_id ) );
	}

	/**
	 * Delete finished events older than the cut-off (retention).
	 *
	 * @param string $before UTC DATETIME.
	 * @return int Rows deleted.
	 */
	public function purge( string $before ): int {
		return max( 0, Db::write( $this->db, "DELETE FROM %i WHERE status <> 'pending' AND created_at < %s LIMIT 5000", Schema::table( 'events' ), $before ) );
	}

	/**
	 * Typed row.
	 *
	 * @param array<string, string|null> $row Row.
	 * @return array{id:int, case_id:int, kind:string, object_id:int, immediate:bool, attempts:int, next_attempt_at:string|null, created_at:string}
	 */
	private static function map( array $row ): array {
		return array(
			'id'              => (int) $row['id'],
			'case_id'         => (int) $row['case_id'],
			'kind'            => (string) $row['kind'],
			'object_id'       => (int) $row['object_id'],
			'immediate'       => '1' === (string) $row['immediate'],
			'attempts'        => (int) $row['attempts'],
			'next_attempt_at' => $row['next_attempt_at'] ?? null,
			'created_at'      => (string) $row['created_at'],
		);
	}
}
