<?php
/**
 * Where a signature goes on a page.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * The spot chosen at upload for the clients' signatures in the signed copy
 * of a PDF (spec 25): a page (0 = the last) and one of six places on it.
 * Each signature takes a box of 64 x 30 mm: the drawing, the name, the date.
 * Several signers stand side by side, the first nearest the chosen edge;
 * a row that is full continues above (bottom spots) or below (top spots).
 * The rest are on the confirmation page only.
 */
final class SignSpot {

	/** Places on the page; their labels are in Service\Labels::sign_spots(). */
	public const SPOTS = array( 'bottom-left', 'bottom-center', 'bottom-right', 'top-left', 'top-center', 'top-right' );

	/** Default place: where a Hebrew agreement keeps the client's line. */
	public const DEFAULT = 'bottom-left';

	/** Box of one signature, mm. */
	public const BOX_WIDTH = 64.0;

	/** Box height, mm: drawing 20, name and date 10. */
	public const BOX_HEIGHT = 30.0;

	/** Distance from the page edges, mm. */
	public const MARGIN = 12.0;

	/** Signatures stamped on the page at most; the rest are on the confirmation page. */
	public const MAX_ON_PAGE = 6;

	/** Highest page number accepted. */
	public const MAX_PAGE = 999;

	/**
	 * Is this a known place?
	 *
	 * @param string $spot Place.
	 * @return bool
	 */
	public static function valid( string $spot ): bool {
		return in_array( $spot, self::SPOTS, true );
	}

	/**
	 * The page to stamp, from what was chosen and how many pages there are.
	 *
	 * @param int $chosen 0 for the last page, else 1-based.
	 * @param int $pages  Pages in the document.
	 * @return int 1-based.
	 */
	public static function page( int $chosen, int $pages ): int {
		return $chosen < 1 || $chosen > $pages ? max( 1, $pages ) : $chosen;
	}

	/**
	 * Boxes for the signatures on one page, in signing order.
	 *
	 * @param float  $width  Page width, mm.
	 * @param float  $height Page height, mm.
	 * @param string $spot   Place (SPOTS key).
	 * @param int    $count  Signatures.
	 * @return array<int, array{x:float, y:float, w:float, h:float}> Top-left corners, mm.
	 */
	public static function boxes( float $width, float $height, string $spot, int $count ): array {
		$spot                      = self::valid( $spot ) ? $spot : self::DEFAULT;
		[ $vertical, $horizontal ] = explode( '-', $spot );
		$per_row                   = max( 1, (int) floor( ( $width - 2 * self::MARGIN ) / self::BOX_WIDTH ) );
		$count                     = max( 0, min( $count, self::MAX_ON_PAGE ) );
		$boxes                     = array();

		for ( $i = 0; $i < $count; $i++ ) {
			$row    = intdiv( $i, $per_row );
			$col    = $i % $per_row;
			$in_row = min( $per_row, $count - $row * $per_row );

			$x = match ( $horizontal ) {
				'left'  => self::MARGIN + $col * self::BOX_WIDTH,
				'right' => $width - self::MARGIN - ( $col + 1 ) * self::BOX_WIDTH,
				default => ( $width - $in_row * self::BOX_WIDTH ) / 2 + ( $in_row - 1 - $col ) * self::BOX_WIDTH,
			};
			$y = 'top' === $vertical
				? self::MARGIN + $row * self::BOX_HEIGHT
				: $height - self::MARGIN - ( $row + 1 ) * self::BOX_HEIGHT;

			$boxes[] = array(
				'x' => round( $x, 2 ),
				'y' => round( $y, 2 ),
				'w' => self::BOX_WIDTH,
				'h' => self::BOX_HEIGHT,
			);
		}

		return $boxes;
	}
}
