<?php
/**
 * Property value estimates table.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Data;

use Diromax\Portal\Domain\PropertyValue;

defined( 'ABSPATH' ) || exit;

/**
 * Estimates of what each case's property is worth, over time (spec 38).
 *
 * @phpstan-type ValueRow array{id:int, case_id:int, valued_on:string, amount:int, source:string, note:string, visible:bool}
 */
final class ValueRepository {

	/** Columns read back. */
	private const COLUMNS = 'id, case_id, valued_on, amount, source, note, visible';

	/**
	 * Constructor.
	 *
	 * @param \wpdb $db Database.
	 */
	public function __construct( private readonly \wpdb $db ) {}

	/**
	 * Record an estimate.
	 *
	 * @param int                                                                           $case_id Case.
	 * @param array{valued_on:string, amount:int, source:string, note:string, visible:bool} $fields  Fields.
	 * @param int                                                                           $author  Staff member.
	 * @param string                                                                        $now     UTC DATETIME.
	 * @return int New ID, 0 on failure.
	 */
	public function insert( int $case_id, array $fields, int $author, string $now ): int {
		$row = self::columns( $fields ) + array(
			'case_id'    => $case_id,
			'created_by' => $author,
			'created_at' => $now,
			'updated_at' => $now,
		);

		return false === $this->db->insert( Schema::table( 'valuations' ), $row ) ? 0 : (int) $this->db->insert_id;
	}

	/**
	 * Change an estimate.
	 *
	 * @param int                                                                           $id     Estimate.
	 * @param array{valued_on:string, amount:int, source:string, note:string, visible:bool} $fields Fields.
	 * @param string                                                                        $now    UTC DATETIME.
	 * @return bool
	 */
	public function update( int $id, array $fields, string $now ): bool {
		return false !== $this->db->update( Schema::table( 'valuations' ), self::columns( $fields ) + array( 'updated_at' => $now ), array( 'id' => $id ) );
	}

	/**
	 * Delete an estimate.
	 *
	 * @param int $id Estimate.
	 */
	public function delete( int $id ): void {
		$this->db->delete( Schema::table( 'valuations' ), array( 'id' => $id ) );
	}

	/**
	 * One estimate.
	 *
	 * @param int $id Estimate.
	 * @return ValueRow|null
	 */
	public function find( int $id ): ?array {
		$row = $this->db->get_row( $this->db->prepare( 'SELECT ' . self::COLUMNS . ' FROM %i WHERE id = %d', Schema::table( 'valuations' ), $id ), ARRAY_A );

		return is_array( $row ) ? self::typed( $row ) : null;
	}

	/**
	 * A case's estimates, oldest first; of one day, in the order they were
	 * recorded.
	 *
	 * @param int  $case_id      Case.
	 * @param bool $visible_only Only those shown to the client.
	 * @return ValueRow[]
	 */
	public function for_case( int $case_id, bool $visible_only ): array {
		$rows = $this->db->get_results(
			$this->db->prepare(
				'SELECT ' . self::COLUMNS . ' FROM %i WHERE case_id = %d AND visible >= %d ORDER BY valued_on ASC, id ASC LIMIT %d',
				Schema::table( 'valuations' ),
				$case_id,
				$visible_only ? 1 : 0,
				PropertyValue::MAX_ESTIMATES
			),
			ARRAY_A
		);

		return array_map( array( self::class, 'typed' ), is_array( $rows ) ? $rows : array() );
	}

	/**
	 * Number of estimates in a case, hidden ones included.
	 *
	 * @param int $case_id Case.
	 * @return int
	 */
	public function count_for_case( int $case_id ): int {
		return (int) $this->db->get_var(
			$this->db->prepare( 'SELECT COUNT(*) FROM %i WHERE case_id = %d', Schema::table( 'valuations' ), $case_id )
		);
	}

	/**
	 * Columns to write.
	 *
	 * @param array{valued_on:string, amount:int, source:string, note:string, visible:bool} $fields Fields.
	 * @return array<string, int|string>
	 */
	private static function columns( array $fields ): array {
		return array(
			'valued_on' => $fields['valued_on'],
			'amount'    => $fields['amount'],
			'source'    => $fields['source'],
			'note'      => $fields['note'],
			'visible'   => $fields['visible'] ? 1 : 0,
		);
	}

	/**
	 * Typed row.
	 *
	 * @param array<string, string|null> $row Row.
	 * @return ValueRow
	 */
	private static function typed( array $row ): array {
		return array(
			'id'        => (int) $row['id'],
			'case_id'   => (int) $row['case_id'],
			'valued_on' => (string) $row['valued_on'],
			'amount'    => (int) $row['amount'],
			'source'    => (string) $row['source'],
			'note'      => (string) $row['note'],
			'visible'   => '1' === (string) $row['visible'],
		);
	}
}
