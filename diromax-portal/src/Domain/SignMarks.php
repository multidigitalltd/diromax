<?php
/**
 * Signature lines marked on the pages of a PDF.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * The lines the manager marked on a preview of the PDF, where each signer
 * signs as with a pen (spec 26). A mark is a page and a point on it, as
 * fractions of the page's width and height from its top left corner: the
 * point on the line, under the middle of the signature.
 *
 * The first signer signs on the first mark, the second on the second.
 * Signers beyond the marks appear only on the confirmation page.
 *
 * @phpstan-type Mark array{page:int, x:float, y:float}
 */
final class SignMarks {

	/** Most lines on one document. */
	public const MAX = 6;

	/** Width of the drawn signature, mm. */
	public const WIDTH = 50.0;

	/** Its height, mm: 3:1, as the signature pad. */
	public const HEIGHT = 50.0 / 3;

	/** Under the line: the name and the date, mm. */
	public const BELOW = 8.0;

	/** The signature stays this far inside the page, mm. */
	public const MARGIN = 3.0;

	/** Decimals kept of a fraction: a tenth of a millimetre on A4. */
	private const DECIMALS = 4;

	/**
	 * The marks posted by the form, checked; [] for none.
	 *
	 * @param string $json JSON list of {page, x, y}.
	 * @return array[]|null Null when anything is wrong: the whole list is refused.
	 * @phpstan-return list<Mark>|null
	 */
	public static function parse( string $json ): ?array {
		if ( '' === trim( $json ) ) {
			return array();
		}

		if ( strlen( $json ) > 1000 ) {
			return null;
		}

		$list = json_decode( $json, true, 3 );

		if ( ! is_array( $list ) || ! array_is_list( $list ) || count( $list ) > self::MAX ) {
			return null;
		}

		$marks = array();

		foreach ( $list as $item ) {
			$mark = self::mark( $item );

			if ( null === $mark ) {
				return null;
			}

			$marks[] = $mark;
		}

		return $marks;
	}

	/**
	 * The highest page marked.
	 *
	 * @param array[] $marks Marks.
	 * @phpstan-param list<Mark> $marks
	 * @return int 0 for none.
	 */
	public static function last_page( array $marks ): int {
		return array() === $marks ? 0 : max( array_column( $marks, 'page' ) );
	}

	/**
	 * Which mark each signer takes, by page.
	 *
	 * @param array[] $marks   Marks, in signing order.
	 * @param int     $signers Signers so far.
	 * @param int     $pages   Pages of the file: a mark past the end goes on the last.
	 * @phpstan-param list<Mark> $marks
	 * @return array<int, array<int, array>> Page => [ signer index => mark ].
	 * @phpstan-return array<int, array<int, Mark>>
	 */
	public static function by_page( array $marks, int $signers, int $pages ): array {
		$out = array();

		foreach ( array_slice( $marks, 0, max( 0, $signers ) ) as $signer => $mark ) {
			$out[ min( $mark['page'], max( 1, $pages ) ) ][ $signer ] = $mark;
		}

		return $out;
	}

	/**
	 * Where a signature goes on a page: the drawing just above the line,
	 * centred on the mark, kept inside the page with the name and the date
	 * under the line.
	 *
	 * @param float $width  Page width, mm.
	 * @param float $height Page height, mm.
	 * @param array $mark   Mark.
	 * @phpstan-param Mark $mark
	 * @return array{x:float, y:float, w:float, h:float, line:float} The drawing's box, and the line's height on the page, mm.
	 */
	public static function box( float $width, float $height, array $mark ): array {
		$x    = $mark['x'] * $width - self::WIDTH / 2;
		$x    = max( self::MARGIN, min( $x, $width - self::MARGIN - self::WIDTH ) );
		$line = $mark['y'] * $height;
		$line = max( self::MARGIN + self::HEIGHT, min( $line, $height - self::MARGIN - self::BELOW ) );

		return array(
			'x'    => round( $x, 2 ),
			'y'    => round( $line - self::HEIGHT, 2 ),
			'w'    => self::WIDTH,
			'h'    => round( self::HEIGHT, 2 ),
			'line' => round( $line, 2 ),
		);
	}

	/**
	 * One mark, checked: exactly page, x and y; a page from 1; x and y
	 * fractions of the page.
	 *
	 * @param mixed $item Decoded item.
	 * @return array|null
	 * @phpstan-return Mark|null
	 */
	private static function mark( mixed $item ): ?array {
		if ( ! is_array( $item ) || array( 'page', 'x', 'y' ) !== array_keys( $item ) ) {
			return null;
		}

		$page = $item['page'];

		if ( ! is_int( $page ) || $page < 1 || $page > SignSpot::MAX_PAGE ) {
			return null;
		}

		$point = array();

		foreach ( array( 'x', 'y' ) as $axis ) {
			$value = $item[ $axis ];

			if ( ( ! is_int( $value ) && ! is_float( $value ) ) || $value < 0 || $value > 1 ) {
				return null;
			}

			$point[ $axis ] = round( (float) $value, self::DECIMALS );
		}

		return array(
			'page' => $page,
			'x'    => $point['x'],
			'y'    => $point['y'],
		);
	}
}
