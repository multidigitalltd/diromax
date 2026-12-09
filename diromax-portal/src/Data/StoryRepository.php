<?php
/**
 * Queries behind the client's "our journey" tab.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Data;

defined( 'ABSPATH' ) || exit;

/**
 * What the case did so far, in a few fixed queries (spec 37): the counters
 * in one statement, and one statement per kind of moment. Only what the
 * client may see: visible photos, visits and documents; signatures on a
 * visible document as it stands or on a decision; meetings the viewer was
 * invited to.
 */
final class StoryRepository {

	/** Moments of one kind, at most. */
	private const LIMIT = 100;

	/**
	 * Constructor.
	 *
	 * @param \wpdb $db Database.
	 */
	public function __construct( private readonly \wpdb $db ) {}

	/**
	 * Counters for a case.
	 *
	 * @param int    $case_id Case.
	 * @param string $now     UTC DATETIME; meetings that started before it count.
	 * @param int    $viewer  Client whose meetings count; 0 for staff, who see every meeting with someone invited.
	 * @return array{signatures:int, visits:int, photos:int, meetings:int, messages:int, decisions:int}
	 */
	public function counts( int $case_id, string $now, int $viewer ): array {
		$row = (array) $this->db->get_row(
			$this->db->prepare(
				"SELECT
				  (SELECT COUNT(*) FROM %i s WHERE s.case_id = %d AND (
				     (s.subject_type = 'document' AND EXISTS (SELECT 1 FROM %i d WHERE d.id = s.subject_id AND d.case_id = s.case_id AND d.visible = 1 AND d.signed_from IS NULL AND d.sha256 = s.sha256))
				     OR (s.subject_type = 'decision' AND EXISTS (SELECT 1 FROM %i c WHERE c.id = s.subject_id AND c.case_id = s.case_id)))) AS signatures,
				  (SELECT COUNT(*) FROM %i WHERE case_id = %d AND visible = 1) AS visits,
				  (SELECT COUNT(*) FROM %i WHERE case_id = %d AND visible = 1) AS photos,
				  (SELECT COUNT(*) FROM %i m WHERE m.case_id = %d AND m.status = 'scheduled' AND m.starts_at < %s
				     AND EXISTS (SELECT 1 FROM %i p WHERE p.meeting_id = m.id AND (%d = 0 OR p.user_id = %d))) AS meetings,
				  (SELECT COUNT(*) FROM %i WHERE case_id = %d AND stage <> 'saving') AS messages,
				  (SELECT COUNT(*) FROM %i WHERE case_id = %d AND status IN ('approved', 'declined')) AS decisions",
				Schema::table( 'signatures' ),
				$case_id,
				Schema::table( 'documents' ),
				Schema::table( 'decisions' ),
				Schema::table( 'visits' ),
				$case_id,
				Schema::table( 'photos' ),
				$case_id,
				Schema::table( 'meetings' ),
				$case_id,
				$now,
				Schema::table( 'meeting_people' ),
				$viewer,
				$viewer,
				Schema::table( 'messages' ),
				$case_id,
				Schema::table( 'decisions' ),
				$case_id
			),
			ARRAY_A
		);

		return array(
			'signatures' => (int) ( $row['signatures'] ?? 0 ),
			'visits'     => (int) ( $row['visits'] ?? 0 ),
			'photos'     => (int) ( $row['photos'] ?? 0 ),
			'meetings'   => (int) ( $row['meetings'] ?? 0 ),
			'messages'   => (int) ( $row['messages'] ?? 0 ),
			'decisions'  => (int) ( $row['decisions'] ?? 0 ),
		);
	}

	/**
	 * How many documents were first signed, decisions approved and quotes
	 * chosen in a period, by the same rules as the lists below. Counted in the
	 * database, so a long history never crowds out what is new (spec 39).
	 *
	 * @param int    $case_id Case.
	 * @param string $from    UTC DATETIME, the first moment.
	 * @param string $to      UTC DATETIME, the first moment after.
	 * @return array{signed:int, approved:int, chosen:int}
	 */
	public function between( int $case_id, string $from, string $to ): array {
		$row = $this->db->get_row(
			$this->db->prepare(
				"SELECT
				  (SELECT COUNT(*) FROM (SELECT d.id FROM %i s INNER JOIN %i d ON d.id = s.subject_id AND d.case_id = s.case_id AND d.sha256 = s.sha256
				     WHERE s.case_id = %d AND s.subject_type = 'document' AND d.visible = 1 AND d.signed_from IS NULL
				     GROUP BY d.id HAVING MIN(s.signed_at) >= %s AND MIN(s.signed_at) < %s) AS first_signed) AS signed,
				  (SELECT COUNT(*) FROM %i WHERE case_id = %d AND status = 'approved' AND answered_at >= %s AND answered_at < %s) AS approved,
				  (SELECT COUNT(*) FROM %i c INNER JOIN %i o ON o.id = c.chosen_offer_id AND o.case_id = c.case_id
				     WHERE c.case_id = %d AND c.status IN ('chosen', 'committed') AND c.chosen_at >= %s AND c.chosen_at < %s) AS chosen",
				Schema::table( 'signatures' ),
				Schema::table( 'documents' ),
				$case_id,
				$from,
				$to,
				Schema::table( 'decisions' ),
				$case_id,
				$from,
				$to,
				Schema::table( 'comparisons' ),
				Schema::table( 'offers' ),
				$case_id,
				$from,
				$to
			),
			ARRAY_A
		);
		$row = is_array( $row ) ? $row : array();

		return array(
			'signed'   => (int) ( $row['signed'] ?? 0 ),
			'approved' => (int) ( $row['approved'] ?? 0 ),
			'chosen'   => (int) ( $row['chosen'] ?? 0 ),
		);
	}

	/**
	 * Visible documents of a case that were signed as they stand, with the
	 * first signature's time, oldest first.
	 *
	 * @param int $case_id Case.
	 * @return array<int, array{title:string, at:string}>
	 */
	public function signed_documents( int $case_id ): array {
		$rows = $this->db->get_results(
			$this->db->prepare(
				"SELECT d.title AS title, MIN(s.signed_at) AS at FROM %i s INNER JOIN %i d ON d.id = s.subject_id AND d.case_id = s.case_id AND d.sha256 = s.sha256
				  WHERE s.case_id = %d AND s.subject_type = 'document' AND d.visible = 1 AND d.signed_from IS NULL
				  GROUP BY d.id, d.title ORDER BY at, d.id LIMIT %d",
				Schema::table( 'signatures' ),
				Schema::table( 'documents' ),
				$case_id,
				self::LIMIT
			),
			ARRAY_A
		);

		return array_map(
			static fn( array $row ): array => array(
				'title' => (string) $row['title'],
				'at'    => (string) $row['at'],
			),
			(array) $rows
		);
	}

	/**
	 * Decisions the clients approved, oldest first.
	 *
	 * @param int $case_id Case.
	 * @return array<int, array{title:string, at:string}>
	 */
	public function approved_decisions( int $case_id ): array {
		$rows = $this->db->get_results(
			$this->db->prepare(
				"SELECT title, answered_at AS at FROM %i WHERE case_id = %d AND status = 'approved' AND answered_at IS NOT NULL ORDER BY answered_at, id LIMIT %d",
				Schema::table( 'decisions' ),
				$case_id,
				self::LIMIT
			),
			ARRAY_A
		);

		return array_map(
			static fn( array $row ): array => array(
				'title' => (string) $row['title'],
				'at'    => (string) $row['at'],
			),
			(array) $rows
		);
	}

	/**
	 * Quotes the clients chose, with the supplier, oldest first.
	 *
	 * @param int $case_id Case.
	 * @return array<int, array{title:string, supplier:string, at:string}>
	 */
	public function chosen_offers( int $case_id ): array {
		$rows = $this->db->get_results(
			$this->db->prepare(
				"SELECT c.title AS title, o.supplier AS supplier, c.chosen_at AS at FROM %i c INNER JOIN %i o ON o.id = c.chosen_offer_id AND o.case_id = c.case_id
				  WHERE c.case_id = %d AND c.status IN ('chosen', 'committed') AND c.chosen_at IS NOT NULL
				  ORDER BY c.chosen_at, c.id LIMIT %d",
				Schema::table( 'comparisons' ),
				Schema::table( 'offers' ),
				$case_id,
				self::LIMIT
			),
			ARRAY_A
		);

		return array_map(
			static fn( array $row ): array => array(
				'title'    => (string) $row['title'],
				'supplier' => (string) $row['supplier'],
				'at'       => (string) $row['at'],
			),
			(array) $rows
		);
	}
}
