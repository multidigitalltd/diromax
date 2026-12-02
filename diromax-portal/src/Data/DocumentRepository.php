<?php
/**
 * Documents table.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Data;

defined( 'ABSPATH' ) || exit;

/**
 * Document metadata. File bytes are handled by Security\DocumentStore.
 */
final class DocumentRepository {

	/** Columns returned by every read. */
	private const COLUMNS = 'id, public_id, case_id, update_id, kind, title, original_name, stored_name, mime, size, sha256, key_version, visible, created_at, uploaded_by, sign_required, request_id, sign_page, sign_spot, signed_from, sign_marks';

	/**
	 * Constructor.
	 *
	 * @param \wpdb $db Database.
	 */
	public function __construct( private readonly \wpdb $db ) {}

	/**
	 * Insert metadata for a stored file.
	 *
	 * @param array{public_id:string, case_id:int, update_id:int|null, kind:string, title:string, original_name:string, stored_name:string, mime:string, size:int, sha256:string, key_version:int, visible:bool, sign_required?:bool, request_id?:int|null, sign_page?:int|null, sign_spot?:string|null, signed_from?:int|null, sign_marks?:string|null} $doc Fields.
	 * @param int                                                                                                                                                                                                                                                                                                                                        $user_id Uploader.
	 * @param string                                                                                                                                                                                                                                                                                                                                     $now     UTC DATETIME.
	 * @return int New ID, 0 on failure.
	 */
	public function insert( array $doc, int $user_id, string $now ): int {
		$doc['visible']       = $doc['visible'] ? 1 : 0;
		$doc['sign_required'] = empty( $doc['sign_required'] ) ? 0 : 1;
		$doc['uploaded_by']   = $user_id;
		$doc['created_at']    = $now;

		return false === $this->db->insert( Schema::table( 'documents' ), $doc ) ? 0 : (int) $this->db->insert_id;
	}

	/**
	 * Stored names of the latest documents of a key version.
	 *
	 * @param int $key_version Key version.
	 * @param int $limit       How many, 1–10.
	 * @return string[]
	 */
	public function latest_stored( int $key_version, int $limit ): array {
		return array_map(
			'strval',
			(array) $this->db->get_col(
				$this->db->prepare(
					'SELECT stored_name FROM %i WHERE key_version = %d ORDER BY id DESC LIMIT %d',
					Schema::table( 'documents' ),
					$key_version,
					max( 1, min( 10, $limit ) )
				)
			)
		);
	}

	/**
	 * Is any document stored at all?
	 *
	 * @return bool
	 */
	public function any(): bool {
		return null !== $this->db->get_var( $this->db->prepare( 'SELECT id FROM %i LIMIT 1', Schema::table( 'documents' ) ) );
	}

	/**
	 * Document by ID.
	 *
	 * @param int $id ID.
	 * @return DocumentRecord|null
	 */
	public function find( int $id ): ?DocumentRecord {
		$row = $this->db->get_row(
			$this->db->prepare( 'SELECT ' . self::COLUMNS . ' FROM %i WHERE id = %d', Schema::table( 'documents' ), $id ),
			ARRAY_A
		);

		return is_array( $row ) ? DocumentRecord::from_row( $row ) : null;
	}

	/**
	 * Documents of a case by ID, in one query.
	 *
	 * @param int   $case_id Case.
	 * @param int[] $ids     Documents.
	 * @return array<int, DocumentRecord> ID => document; documents of other cases are left out.
	 */
	public function find_many( int $case_id, array $ids ): array {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );

		if ( array() === $ids ) {
			return array();
		}

		$rows = $this->db->get_results(
			$this->db->prepare(
				'SELECT ' . self::COLUMNS . ' FROM %i WHERE case_id = %d AND id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')',
				Schema::table( 'documents' ),
				$case_id,
				...$ids
			),
			ARRAY_A
		);
		$map  = array();

		foreach ( (array) $rows as $row ) {
			$document             = DocumentRecord::from_row( $row );
			$map[ $document->id ] = $document;
		}

		return $map;
	}

	/**
	 * Document by public identifier.
	 *
	 * @param string $public_id Public ID.
	 * @return DocumentRecord|null
	 */
	public function find_by_public_id( string $public_id ): ?DocumentRecord {
		$row = $this->db->get_row(
			$this->db->prepare( 'SELECT ' . self::COLUMNS . ' FROM %i WHERE public_id = %s', Schema::table( 'documents' ), $public_id ),
			ARRAY_A
		);

		return is_array( $row ) ? DocumentRecord::from_row( $row ) : null;
	}

	/**
	 * Documents of a case, newest first. Signed copies are not listed: they
	 * are shown with the document they were made from (copies_for()).
	 *
	 * @param int  $case_id      Case.
	 * @param bool $visible_only Only those shown to the client.
	 * @return DocumentRecord[]
	 */
	public function for_case( int $case_id, bool $visible_only ): array {
		$rows = $this->db->get_results(
			$this->db->prepare(
				'SELECT ' . self::COLUMNS . ' FROM %i WHERE case_id = %d AND visible >= %d AND signed_from IS NULL ORDER BY created_at DESC, id DESC LIMIT 1000',
				Schema::table( 'documents' ),
				$case_id,
				$visible_only ? 1 : 0
			),
			ARRAY_A
		);

		return array_map( array( DocumentRecord::class, 'from_row' ), (array) $rows );
	}

	/**
	 * The signed copies of a case's documents, in one query.
	 *
	 * @param int $case_id Case.
	 * @return array<int, DocumentRecord> Original's ID => its signed copy.
	 */
	public function copies_for( int $case_id ): array {
		$rows = $this->db->get_results(
			$this->db->prepare( 'SELECT ' . self::COLUMNS . ' FROM %i WHERE case_id = %d AND signed_from IS NOT NULL ORDER BY id', Schema::table( 'documents' ), $case_id ),
			ARRAY_A
		);
		$map  = array();

		foreach ( (array) $rows as $row ) {
			$copy = DocumentRecord::from_row( $row );

			$map[ (int) $copy->signed_from ] = $copy;
		}

		return $map;
	}

	/**
	 * Take the lock that makes the signed copies of one document one at a
	 * time (a MySQL named lock, held by this connection until released or
	 * the connection ends).
	 *
	 * @param int $id   Original.
	 * @param int $wait Seconds to wait for another request that holds it.
	 * @return bool False when it is still held after the wait.
	 */
	public function lock_copy( int $id, int $wait ): bool {
		$sql = $this->db->prepare( 'SELECT GET_LOCK(%s, %d)', $this->copy_lock( $id ), max( 0, $wait ) );

		return null !== $sql && '1' === (string) $this->db->get_var( $sql );
	}

	/**
	 * Release the lock from lock_copy().
	 *
	 * @param int $id Original.
	 */
	public function unlock_copy( int $id ): void {
		$sql = $this->db->prepare( 'SELECT RELEASE_LOCK(%s)', $this->copy_lock( $id ) );

		if ( null !== $sql ) {
			$this->db->get_var( $sql );
		}
	}

	/**
	 * Name of the copy lock: named locks are server-wide, so it carries
	 * the site and the table.
	 *
	 * @param int $id Original.
	 * @return string At most 64 characters, as MySQL allows.
	 */
	private function copy_lock( int $id ): string {
		return 'dx_copy_' . md5( home_url() . '|' . Schema::table( 'documents' ) ) . '_' . $id;
	}

	/**
	 * The signed copy of a document, if there is one.
	 *
	 * @param int $id Original.
	 * @return DocumentRecord|null
	 */
	public function copy_of( int $id ): ?DocumentRecord {
		$row = $this->db->get_row(
			$this->db->prepare( 'SELECT ' . self::COLUMNS . ' FROM %i WHERE signed_from = %d ORDER BY id DESC LIMIT 1', Schema::table( 'documents' ), $id ),
			ARRAY_A
		);

		return is_array( $row ) ? DocumentRecord::from_row( $row ) : null;
	}

	/**
	 * Stored file names of every document of a case (for deleting the files).
	 *
	 * @param int $case_id Case.
	 * @return string[]
	 */
	public function stored_names( int $case_id ): array {
		$names = $this->db->get_col(
			$this->db->prepare( 'SELECT stored_name FROM %i WHERE case_id = %d', Schema::table( 'documents' ), $case_id )
		);

		return array_map( 'strval', (array) $names );
	}

	/**
	 * Show or hide a document from the client, and its signed copy with it.
	 *
	 * @param int  $id      Document.
	 * @param bool $visible Visibility.
	 */
	public function set_visible( int $id, bool $visible ): void {
		$sql = $this->db->prepare( 'UPDATE %i SET visible = %d WHERE id = %d OR signed_from = %d', Schema::table( 'documents' ), $visible ? 1 : 0, $id, $id );

		if ( null !== $sql ) {
			$this->db->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared above.
		}
	}

	/**
	 * Delete metadata.
	 *
	 * @param int $id Document.
	 */
	public function delete( int $id ): void {
		$this->db->delete( Schema::table( 'documents' ), array( 'id' => $id ) );
	}
}
