<?php
/**
 * Editing a case's stages.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * The stage form of one case (spec 42): rename stages, describe them, move
 * one up or down, take stages out and add one. Pure: the caller stores the
 * result and moves what was attached to a stage taken out.
 *
 * Form fields, flat: "{id}.name", "{id}.about", "{id}.remove" ('1'),
 * "add.name", "add.about", and "move" as "{id}:up" or "{id}:down".
 */
final class StageEdit {

	/** Most stages one case can have. */
	public const MAX = 12;

	/** Longest stage name. */
	public const NAME_MAX = 60;

	/** Longest stage description. */
	public const ABOUT_MAX = 200;

	/**
	 * Apply the form to the case's stages.
	 *
	 * A stage whose fields are missing from the form (added elsewhere since
	 * the page was opened) keeps its name and description. The order is the
	 * stored one, with the one move applied, so a stale page cannot reorder
	 * stages by accident.
	 *
	 * @param int[]                 $ids     Stage ids in the case's order.
	 * @param array<int, string>    $names   Current names by id.
	 * @param array<int, string>    $about   Current descriptions by id.
	 * @param array<string, string> $input   Form fields.
	 * @param int                   $next_id Id a new stage gets.
	 * @return array{order:int[], names:array<int, string>, about:array<int, string>, removed:int[], added:int|null, errors:array<string, string>}
	 */
	public static function apply( array $ids, array $names, array $about, array $input, int $next_id ): array {
		$result = array(
			'order'   => array(),
			'names'   => array(),
			'about'   => array(),
			'removed' => array(),
			'added'   => null,
			'errors'  => array(),
		);

		foreach ( $ids as $id ) {
			if ( '1' === ( $input[ $id . '.remove' ] ?? '' ) ) {
				$result['removed'][] = $id;
				continue;
			}

			$result['order'][]      = $id;
			$result['names'][ $id ] = Text::line( $input[ $id . '.name' ] ?? ( $names[ $id ] ?? '' ) );
			$result['about'][ $id ] = Text::line( $input[ $id . '.about' ] ?? ( $about[ $id ] ?? '' ) );
			$result['errors']      += self::check( (string) $id, $result['names'][ $id ], $result['about'][ $id ] );
		}

		$add_name  = Text::line( $input['add.name'] ?? '' );
		$add_about = Text::line( $input['add.about'] ?? '' );

		if ( '' !== $add_name || '' !== $add_about ) {
			$result['added']             = $next_id;
			$result['order'][]           = $next_id;
			$result['names'][ $next_id ] = $add_name;
			$result['about'][ $next_id ] = $add_about;
			$result['errors']           += self::check( 'add', $add_name, $add_about );

			if ( $next_id > StageProgress::MAX_ID || count( $result['order'] ) > self::MAX ) {
				$result['errors']['add.name'] = 'too_many';
			}
		}

		if ( array() === $result['order'] ) {
			$result['errors']['stages'] = 'none_left';
		}

		$result['errors'] += self::duplicates( $result['names'], $result['added'] );
		$result['order']   = self::move( $result['order'], (string) ( $input['move'] ?? '' ) );

		return $result;
	}

	/**
	 * Errors of one stage's name and description.
	 *
	 * @param string $prefix Field prefix: the id, or "add".
	 * @param string $name   Name.
	 * @param string $about  Description.
	 * @return array<string, string>
	 */
	private static function check( string $prefix, string $name, string $about ): array {
		$errors = array();

		if ( '' === $name ) {
			$errors[ $prefix . '.name' ] = 'required';
		} elseif ( Text::length( $name ) > self::NAME_MAX ) {
			$errors[ $prefix . '.name' ] = 'too_long';
		}

		if ( Text::length( $about ) > self::ABOUT_MAX ) {
			$errors[ $prefix . '.about' ] = 'too_long';
		}

		return $errors;
	}

	/**
	 * Two stages with one name would read the same everywhere: the second
	 * one is refused. Case and spacing do not make a name different.
	 *
	 * @param array<int, string> $names Names by id, in order.
	 * @param int|null           $added Id of the new stage, if any.
	 * @return array<string, string>
	 */
	private static function duplicates( array $names, ?int $added ): array {
		$seen   = array();
		$errors = array();

		foreach ( $names as $id => $name ) {
			$key = mb_strtolower( $name );

			if ( '' === $key ) {
				continue;
			}

			if ( isset( $seen[ $key ] ) ) {
				$errors[ ( $id === $added ? 'add' : (string) $id ) . '.name' ] = 'duplicate';
			}

			$seen[ $key ] = true;
		}

		return $errors;
	}

	/**
	 * One stage up or down. Anything else leaves the order as it is.
	 *
	 * @param int[]  $order Ids in order (a list).
	 * @param string $move  "{id}:up" or "{id}:down".
	 * @return int[]
	 */
	private static function move( array $order, string $move ): array {
		if ( 1 !== preg_match( '/^(\d{1,3}):(up|down)$/', $move, $match ) ) {
			return $order;
		}

		$order = array_values( $order );
		$from  = array_search( (int) $match[1], $order, true );

		if ( false === $from ) {
			return $order;
		}

		$to = 'up' === $match[2] ? $from - 1 : $from + 1;

		if ( $to < 0 || $to >= count( $order ) ) {
			return $order;
		}

		[ $order[ $from ], $order[ $to ] ] = array( $order[ $to ], $order[ $from ] );

		return array_values( $order );
	}
}
