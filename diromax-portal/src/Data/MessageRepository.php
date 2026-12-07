<?php
/**
 * Messages table: client replies by email.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Data;

defined( 'ABSPATH' ) || exit;

/**
 * A client's email reply, kept in the case (spec 17.3): who sent it, the
 * subject, the reply text and the files that came with it. The files
 * themselves are case documents; this row lists them by ID, with the
 * names of files that were not kept and why.
 *
 * @phpstan-type MessageFile array{name:string, document_id:int|null, reason:string}
 * @phpstan-type MessageRow array{id:int, case_id:int, user_id:int|null, provider_id:string, sender_name:string, sender_email:string, subject:string, body:string, files:MessageFile[], stage:string, direction:string, channel:string, received_at:string}
 */
final class MessageRepository {

	/** Columns read back. */
	private const COLUMNS = 'id, case_id, user_id, provider_id, sender_name, sender_email, subject, body, files, stage, direction, channel, received_at';

	/**
	 * Constructor.
	 *
	 * @param \wpdb $db Database.
	 */
	public function __construct( private readonly \wpdb $db ) {}

	/**
	 * Store a new message. A client's email reply starts in stage "saving"
	 * (its files follow); a message written on the site is saved at once.
	 *
	 * @param array{case_id:int, user_id:int|null, provider_id:string, sender_name:string, sender_email:string, subject:string, body:string, direction?:string, channel?:string, stage?:string} $fields Fields: direction "in" (from a client) or "out" (from staff), channel "email" or "portal".
	 * @param string                                                                                                                                                                            $now    UTC DATETIME.
	 * @return int New ID; 0 when it failed or the message is already stored.
	 */
	public function insert( array $fields, string $now ): int {
		$ok = $this->db->insert(
			Schema::table( 'messages' ),
			array(
				'case_id'      => $fields['case_id'],
				'user_id'      => $fields['user_id'],
				'provider_id'  => mb_substr( $fields['provider_id'], 0, 64 ),
				'sender_name'  => mb_substr( $fields['sender_name'], 0, 100 ),
				'sender_email' => mb_substr( $fields['sender_email'], 0, 190 ),
				'subject'      => mb_substr( $fields['subject'], 0, 255 ),
				'body'         => $fields['body'],
				'files'        => '[]',
				'stage'        => $fields['stage'] ?? 'saving',
				'direction'    => $fields['direction'] ?? 'in',
				'channel'      => $fields['channel'] ?? 'email',
				'received_at'  => $now,
			)
		);

		return false === $ok ? 0 : (int) $this->db->insert_id;
	}

	/**
	 * Record the files handled so far.
	 *
	 * @param int           $id    Message.
	 * @param MessageFile[] $files Files, in the order of the email.
	 */
	public function set_files( int $id, array $files ): void {
		$this->db->update( Schema::table( 'messages' ), array( 'files' => (string) wp_json_encode( array_values( $files ) ) ), array( 'id' => $id ) );
	}

	/**
	 * Move a message to its next stage: saved (files done) or forwarded.
	 *
	 * @param int    $id    Message.
	 * @param string $stage saved or forwarded.
	 */
	public function set_stage( int $id, string $stage ): void {
		$this->db->update( Schema::table( 'messages' ), array( 'stage' => $stage ), array( 'id' => $id ) );
	}

	/**
	 * A message of a case, once its files are saved.
	 *
	 * @param int $case_id Case.
	 * @param int $id      Message.
	 * @return MessageRow|null
	 */
	public function find_in_case( int $case_id, int $id ): ?array {
		$row = $this->db->get_row(
			$this->db->prepare( 'SELECT ' . self::COLUMNS . " FROM %i WHERE id = %d AND case_id = %d AND stage <> 'saving'", Schema::table( 'messages' ), $id, $case_id ),
			ARRAY_A
		);

		return is_array( $row ) ? self::map( $row ) : null;
	}

	/**
	 * A stored message by its provider ID.
	 *
	 * @param string $provider_id Provider message ID.
	 * @return MessageRow|null
	 */
	public function find_by_provider( string $provider_id ): ?array {
		$row = $this->db->get_row(
			$this->db->prepare( 'SELECT ' . self::COLUMNS . ' FROM %i WHERE provider_id = %s', Schema::table( 'messages' ), $provider_id ),
			ARRAY_A
		);

		return is_array( $row ) ? self::map( $row ) : null;
	}

	/**
	 * Messages of a case, newest first; one still saving its files is left out.
	 *
	 * @param int $case_id Case.
	 * @param int $limit   Maximum rows, 1–500.
	 * @return MessageRow[]
	 */
	public function for_case( int $case_id, int $limit = 200 ): array {
		$rows = $this->db->get_results(
			$this->db->prepare(
				'SELECT ' . self::COLUMNS . " FROM %i WHERE case_id = %d AND stage <> 'saving' ORDER BY received_at DESC, id DESC LIMIT %d",
				Schema::table( 'messages' ),
				$case_id,
				max( 1, min( 500, $limit ) )
			),
			ARRAY_A
		);

		return array_map( array( self::class, 'map' ), (array) $rows );
	}

	/**
	 * The conversation of a case in the order it happened: the latest
	 * messages, oldest first.
	 *
	 * @param int $case_id Case.
	 * @param int $limit   Maximum rows, 1–500.
	 * @return MessageRow[]
	 */
	public function thread( int $case_id, int $limit = 200 ): array {
		return array_reverse( $this->for_case( $case_id, $limit ) );
	}

	/**
	 * The next messages of a case after a given one, oldest first: what a
	 * live chat has not shown yet. With more waiting than $limit, the
	 * oldest come first and the next call gets the rest, so none is
	 * skipped.
	 *
	 * @param int $case_id Case.
	 * @param int $after   Last message already shown.
	 * @param int $limit   Maximum rows, 1–200.
	 * @return MessageRow[]
	 */
	public function after( int $case_id, int $after, int $limit = 100 ): array {
		$rows = $this->db->get_results(
			$this->db->prepare(
				'SELECT ' . self::COLUMNS . " FROM %i WHERE case_id = %d AND id > %d AND stage <> 'saving' ORDER BY id ASC LIMIT %d",
				Schema::table( 'messages' ),
				$case_id,
				max( 0, $after ),
				max( 1, min( 200, $limit ) )
			),
			ARRAY_A
		);

		return array_map( array( self::class, 'map' ), (array) $rows );
	}

	/**
	 * The latest messages of a case after a given one, oldest first: what
	 * a chat shows when it opens.
	 *
	 * @param int $case_id Case.
	 * @param int $after   Messages up to this one are not shown (a closed conversation).
	 * @param int $limit   Maximum rows, 1–200.
	 * @return MessageRow[]
	 */
	public function latest( int $case_id, int $after, int $limit ): array {
		$rows = $this->db->get_results(
			$this->db->prepare(
				'SELECT ' . self::COLUMNS . " FROM %i WHERE case_id = %d AND id > %d AND stage <> 'saving' ORDER BY id DESC LIMIT %d",
				Schema::table( 'messages' ),
				$case_id,
				max( 0, $after ),
				max( 1, min( 200, $limit ) )
			),
			ARRAY_A
		);

		return array_reverse( array_map( array( self::class, 'map' ), (array) $rows ) );
	}

	/**
	 * Messages of a case after a given one that someone else wrote: what a
	 * person has not read yet.
	 *
	 * @param int $case_id Case.
	 * @param int $after   Last message they saw, or the last closed one.
	 * @param int $viewer  The person.
	 * @return int
	 */
	public function count_unread( int $case_id, int $after, int $viewer ): int {
		return (int) $this->db->get_var(
			$this->db->prepare(
				"SELECT COUNT(*) FROM %i WHERE case_id = %d AND id > %d AND stage <> 'saving' AND ( user_id IS NULL OR user_id <> %d )",
				Schema::table( 'messages' ),
				$case_id,
				max( 0, $after ),
				$viewer
			)
		);
	}

	/**
	 * Cases whose latest message is from a client: waiting for an answer.
	 * A conversation someone closed waits for nothing.
	 *
	 * @param int $manager Manager, 0 for all.
	 * @return array<int, array{case_id:int, case_title:string, number:string, sender_name:string, received_at:string}>
	 */
	public function awaiting_reply( int $manager ): array {
		$rows = $this->db->get_results(
			$this->db->prepare(
				"SELECT m.case_id, c.title AS case_title, c.number, m.sender_name, m.received_at
				   FROM %i m
				   INNER JOIN ( SELECT case_id, MAX(id) AS id FROM %i WHERE stage <> 'saving' GROUP BY case_id ) last ON last.id = m.id
				   INNER JOIN %i c ON c.id = m.case_id
				  WHERE m.direction = 'in' AND c.status = 'active' AND ( %d = 0 OR c.manager_id = %d )
				    AND NOT EXISTS ( SELECT 1 FROM %i cl WHERE cl.case_id = m.case_id AND cl.last_message_id >= m.id )
				  ORDER BY m.id LIMIT 50",
				Schema::table( 'messages' ),
				Schema::table( 'messages' ),
				Schema::table( 'cases' ),
				$manager,
				$manager,
				Schema::table( 'closures' )
			),
			ARRAY_A
		);

		return array_map(
			static fn( array $row ): array => array(
				'case_id'     => (int) $row['case_id'],
				'case_title'  => (string) $row['case_title'],
				'number'      => (string) $row['number'],
				'sender_name' => (string) $row['sender_name'],
				'received_at' => (string) $row['received_at'],
			),
			(array) $rows
		);
	}

	/**
	 * Messages in a case.
	 *
	 * @param int $case_id Case.
	 * @return int
	 */
	public function count_for_case( int $case_id ): int {
		return (int) $this->db->get_var(
			$this->db->prepare( "SELECT COUNT(*) FROM %i WHERE case_id = %d AND stage <> 'saving'", Schema::table( 'messages' ), $case_id )
		);
	}

	/**
	 * The latest message of a case.
	 *
	 * @param int $case_id Case.
	 * @return int 0 when there is none.
	 */
	public function last_id( int $case_id ): int {
		return (int) $this->db->get_var(
			$this->db->prepare( "SELECT MAX(id) FROM %i WHERE case_id = %d AND stage <> 'saving'", Schema::table( 'messages' ), $case_id )
		);
	}

	/**
	 * The first message of a case after a given one that is still saving
	 * its files: it is not shown yet.
	 *
	 * @param int $case_id Case.
	 * @param int $after   Message.
	 * @return int 0 when none.
	 */
	public function first_saving_after( int $case_id, int $after ): int {
		return (int) $this->db->get_var(
			$this->db->prepare( "SELECT MIN(id) FROM %i WHERE case_id = %d AND id > %d AND stage = 'saving'", Schema::table( 'messages' ), $case_id, $after )
		);
	}

	/**
	 * Messages of a case after a message: the open conversation.
	 *
	 * @param int $case_id Case.
	 * @param int $after   Last closed message, 0 for none.
	 * @return int
	 */
	public function count_after( int $case_id, int $after ): int {
		return (int) $this->db->get_var(
			$this->db->prepare( "SELECT COUNT(*) FROM %i WHERE case_id = %d AND id > %d AND stage <> 'saving'", Schema::table( 'messages' ), $case_id, $after )
		);
	}

	/**
	 * Messages of a case in a range of IDs, (after, up_to].
	 *
	 * @param int $case_id Case.
	 * @param int $after   Last closed message, 0 for none.
	 * @param int $up_to   Last message to count.
	 * @return int
	 */
	public function count_between( int $case_id, int $after, int $up_to ): int {
		return (int) $this->db->get_var(
			$this->db->prepare( "SELECT COUNT(*) FROM %i WHERE case_id = %d AND id > %d AND id <= %d AND stage <> 'saving'", Schema::table( 'messages' ), $case_id, $after, $up_to )
		);
	}

	/**
	 * Messages a user sent (privacy export).
	 *
	 * @param int $user_id User.
	 * @return MessageRow[]
	 */
	public function for_user( int $user_id ): array {
		$rows = $this->db->get_results(
			$this->db->prepare( 'SELECT ' . self::COLUMNS . ' FROM %i WHERE user_id = %d ORDER BY id DESC LIMIT 1000', Schema::table( 'messages' ), $user_id ),
			ARRAY_A
		);

		return array_map( array( self::class, 'map' ), (array) $rows );
	}

	/**
	 * Delete the messages a user sent (privacy erasure).
	 *
	 * @param int $user_id User.
	 * @return int Rows removed.
	 */
	public function remove_user( int $user_id ): int {
		$removed = $this->db->delete( Schema::table( 'messages' ), array( 'user_id' => $user_id ) );

		return false === $removed ? 0 : (int) $removed;
	}

	/**
	 * Typed row.
	 *
	 * @param array<string, string|null> $row Row.
	 * @return MessageRow
	 */
	private static function map( array $row ): array {
		$files = json_decode( (string) $row['files'], true );

		return array(
			'id'           => (int) $row['id'],
			'case_id'      => (int) $row['case_id'],
			'user_id'      => null === $row['user_id'] ? null : (int) $row['user_id'],
			'provider_id'  => (string) $row['provider_id'],
			'sender_name'  => (string) $row['sender_name'],
			'sender_email' => (string) $row['sender_email'],
			'subject'      => (string) $row['subject'],
			'body'         => (string) $row['body'],
			'stage'        => (string) $row['stage'],
			'direction'    => (string) $row['direction'],
			'channel'      => (string) $row['channel'],
			'files'        => array_values(
				array_map(
					static fn( $file ): array => array(
						'name'        => is_array( $file ) ? (string) ( $file['name'] ?? '' ) : '',
						'document_id' => is_array( $file ) && isset( $file['document_id'] ) ? (int) $file['document_id'] : null,
						'reason'      => is_array( $file ) ? (string) ( $file['reason'] ?? '' ) : '',
					),
					is_array( $files ) ? $files : array()
				)
			),
			'received_at'  => (string) $row['received_at'],
		);
	}
}
