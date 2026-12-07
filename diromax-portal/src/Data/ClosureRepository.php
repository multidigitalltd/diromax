<?php
/**
 * Closed conversations of a case.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Data;

defined( 'ABSPATH' ) || exit;

/**
 * Each row closes the conversation of a case up to a message (spec 29): the
 * messages up to last_message_id, after the previous closure, are one
 * closed conversation; the messages after the latest closure are the open
 * one. Messages themselves do not change.
 *
 * @phpstan-type ClosureRow array{id:int, case_id:int, last_message_id:int, closed_by:int|null, closed_name:string, side:string, closed_at:string}
 */
final class ClosureRepository {

	/** Columns read back. */
	private const COLUMNS = 'id, case_id, last_message_id, closed_by, closed_name, side, closed_at';

	/**
	 * Constructor.
	 *
	 * @param \wpdb $db Database.
	 */
	public function __construct( private readonly \wpdb $db ) {}

	/**
	 * Close the conversation up to a message.
	 *
	 * @param int    $case_id         Case.
	 * @param int    $last_message_id Last message of the conversation.
	 * @param int    $user_id         Who closed it.
	 * @param string $name            Their name, as shown.
	 * @param string $side            staff or client.
	 * @param string $now             UTC DATETIME.
	 * @return int New ID, 0 on failure.
	 */
	public function add( int $case_id, int $last_message_id, int $user_id, string $name, string $side, string $now ): int {
		$done = $this->db->insert(
			Schema::table( 'closures' ),
			array(
				'case_id'         => $case_id,
				'last_message_id' => $last_message_id,
				'closed_by'       => $user_id,
				'closed_name'     => mb_substr( $name, 0, 100 ),
				'side'            => 'staff' === $side ? 'staff' : 'client',
				'closed_at'       => $now,
			)
		);

		return false === $done ? 0 : (int) $this->db->insert_id;
	}

	/**
	 * Closures of a case, oldest first.
	 *
	 * @param int $case_id Case.
	 * @return array[]
	 * @phpstan-return list<ClosureRow>
	 */
	public function for_case( int $case_id ): array {
		$rows = $this->db->get_results(
			$this->db->prepare( 'SELECT ' . self::COLUMNS . ' FROM %i WHERE case_id = %d ORDER BY last_message_id, id', Schema::table( 'closures' ), $case_id ),
			ARRAY_A
		);

		return array_values( array_map( array( self::class, 'map' ), (array) $rows ) );
	}

	/**
	 * The last message closed in a case: the open conversation starts after it.
	 *
	 * @param int $case_id Case.
	 * @return int 0 when nothing was ever closed.
	 */
	public function closed_up_to( int $case_id ): int {
		return (int) $this->db->get_var(
			$this->db->prepare( 'SELECT MAX(last_message_id) FROM %i WHERE case_id = %d', Schema::table( 'closures' ), $case_id )
		);
	}

	/**
	 * Forget who closed conversations (privacy erasure): the closures stay, unnamed.
	 *
	 * @param int $user_id User.
	 * @return int Rows changed.
	 */
	public function forget_user( int $user_id ): int {
		$changed = $this->db->update(
			Schema::table( 'closures' ),
			array(
				'closed_by'   => null,
				'closed_name' => '',
			),
			array( 'closed_by' => $user_id )
		);

		return false === $changed ? 0 : (int) $changed;
	}

	/**
	 * Typed row.
	 *
	 * @param array<string, string|null> $row Row.
	 * @return array
	 * @phpstan-return ClosureRow
	 */
	private static function map( array $row ): array {
		return array(
			'id'              => (int) $row['id'],
			'case_id'         => (int) $row['case_id'],
			'last_message_id' => (int) $row['last_message_id'],
			'closed_by'       => null === $row['closed_by'] ? null : (int) $row['closed_by'],
			'closed_name'     => (string) $row['closed_name'],
			'side'            => (string) $row['side'],
			'closed_at'       => (string) $row['closed_at'],
		);
	}
}
