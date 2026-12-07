<?php
/**
 * How far each person has read the conversation of a case.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Data;

defined( 'ABSPATH' ) || exit;

/**
 * One row per case and person (spec 31): the last message they saw, and
 * when they last had the chat open on screen. The first gives the unread
 * count and the "read" marks; the second spares an email to someone who
 * is reading the chat at that moment.
 */
final class ChatSeenRepository {

	/**
	 * Constructor.
	 *
	 * @param \wpdb $db Database.
	 */
	public function __construct( private readonly \wpdb $db ) {}

	/**
	 * Record that someone saw the conversation up to a message. The mark
	 * only moves forward. With $active, they have the chat open now.
	 *
	 * @param int    $case_id Case.
	 * @param int    $user_id Person.
	 * @param string $side    staff or client.
	 * @param int    $up_to   Last message shown to them.
	 * @param bool   $active  The chat is on their screen.
	 * @param string $now     UTC DATETIME.
	 * @return bool Stored.
	 */
	public function mark( int $case_id, int $user_id, string $side, int $up_to, bool $active, string $now ): bool {
		$sql = $this->db->prepare(
			'INSERT INTO %i (case_id, user_id, side, last_seen_id, active_at) VALUES (%d, %d, %s, %d, IF(%d = 1, %s, NULL))
				 ON DUPLICATE KEY UPDATE side = VALUES(side), last_seen_id = GREATEST(last_seen_id, VALUES(last_seen_id)), active_at = IF(%d = 1, %s, active_at)',
			Schema::table( 'chat_seen' ),
			$case_id,
			$user_id,
			'staff' === $side ? 'staff' : 'client',
			max( 0, $up_to ),
			$active ? 1 : 0,
			$now,
			$active ? 1 : 0,
			$now
		);

		return null !== $sql && false !== $this->db->query( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared -- Prepared above.
	}

	/**
	 * The last message a person saw in a case.
	 *
	 * @param int $case_id Case.
	 * @param int $user_id Person.
	 * @return int 0 when they never opened the chat.
	 */
	public function last_seen( int $case_id, int $user_id ): int {
		return (int) $this->db->get_var(
			$this->db->prepare( 'SELECT last_seen_id FROM %i WHERE case_id = %d AND user_id = %d', Schema::table( 'chat_seen' ), $case_id, $user_id )
		);
	}

	/**
	 * The furthest message anyone on one side saw: the other side's
	 * messages up to it show as read.
	 *
	 * @param int    $case_id Case.
	 * @param string $side    staff or client.
	 * @return int
	 */
	public function seen_by_side( int $case_id, string $side ): int {
		return (int) $this->db->get_var(
			$this->db->prepare( 'SELECT MAX(last_seen_id) FROM %i WHERE case_id = %d AND side = %s', Schema::table( 'chat_seen' ), $case_id, 'staff' === $side ? 'staff' : 'client' )
		);
	}

	/**
	 * A person left the chat (closed it, or the page went out of view):
	 * from now on they are emailed again.
	 *
	 * @param int $case_id Case.
	 * @param int $user_id Person.
	 * @return bool Stored.
	 */
	public function away( int $case_id, int $user_id ): bool {
		return false !== $this->db->update(
			Schema::table( 'chat_seen' ),
			array( 'active_at' => null ),
			array(
				'case_id' => $case_id,
				'user_id' => $user_id,
			),
			array( '%s' ),
			array( '%d', '%d' )
		);
	}

	/**
	 * Did a person have the chat of a case open since a moment?
	 *
	 * @param int    $case_id Case.
	 * @param int    $user_id Person.
	 * @param string $since   UTC DATETIME.
	 * @return bool
	 */
	public function active_since( int $case_id, int $user_id, string $since ): bool {
		return null !== $this->db->get_var(
			$this->db->prepare( 'SELECT 1 FROM %i WHERE case_id = %d AND user_id = %d AND active_at >= %s', Schema::table( 'chat_seen' ), $case_id, $user_id, $since )
		);
	}

	/**
	 * Forget what a person read (privacy erasure).
	 *
	 * @param int $user_id Person.
	 * @return int Rows removed.
	 */
	public function forget_user( int $user_id ): int {
		$removed = $this->db->delete( Schema::table( 'chat_seen' ), array( 'user_id' => $user_id ) );

		return false === $removed ? 0 : (int) $removed;
	}
}
