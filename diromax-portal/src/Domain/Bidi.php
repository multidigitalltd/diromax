<?php
/**
 * Right-to-left text in visual order.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * A one-line right-to-left paragraph in the order a PDF draws it, left to
 * right, for the lines the signed copy holds: Hebrew with names, dates,
 * times, addresses, IPs and browser strings.
 *
 * The rules of the Unicode bidi algorithm (UAX #9) that such lines need:
 * L (letters other than Hebrew and Arabic), R (Hebrew), EN (digits) and neutrals; a single . , : /
 * between digits joins them (W4); digits after Latin text are Latin (W7);
 * a bracket pair takes Latin direction when it holds Latin text after Latin
 * text (N0); other neutrals between two Latin characters are Latin, else
 * right-to-left, digits counting as right-to-left (N1, N2). Runs are then
 * laid out right to left: their order is reversed, and each right-to-left
 * run is reversed with its brackets mirrored. Latin and digit runs keep
 * their order.
 */
final class Bidi {

	/** Brackets swap in a right-to-left run. */
	private const MIRROR = array(
		'(' => ')',
		')' => '(',
		'[' => ']',
		']' => '[',
		'{' => '}',
		'}' => '{',
		'<' => '>',
		'>' => '<',
	);

	/** Opening bracket => closing bracket. */
	private const PAIRS = array(
		'(' => ')',
		'[' => ']',
		'{' => '}',
	);

	/**
	 * A right-to-left line in visual order.
	 *
	 * @param string $text One line.
	 * @return string
	 */
	public static function visual( string $text ): string {
		$chars = preg_split( '//u', Text::line( $text ), -1, PREG_SPLIT_NO_EMPTY );

		if ( false === $chars || array() === $chars ) {
			return '';
		}

		$types = self::resolve( $chars );

		// Runs of one direction: L and EN read left to right, R right to left.
		$run_ltr   = array();
		$run_chars = array();

		foreach ( $chars as $i => $char ) {
			$ltr  = 'R' !== $types[ $i ];
			$last = count( $run_ltr ) - 1;

			if ( $last >= 0 && $run_ltr[ $last ] === $ltr ) {
				$run_chars[ $last ][] = $char;
			} else {
				$run_ltr[]   = $ltr;
				$run_chars[] = array( $char );
			}
		}

		$out = '';

		for ( $r = count( $run_ltr ) - 1; $r >= 0; $r-- ) {
			$run  = $run_chars[ $r ];
			$out .= $run_ltr[ $r ] ? implode( '', $run ) : implode( '', array_map( static fn( string $c ): string => self::MIRROR[ $c ] ?? $c, array_reverse( $run ) ) );
		}

		return $out;
	}

	/**
	 * Resolved direction of each character: L, EN or R.
	 *
	 * @param string[] $chars Characters.
	 * @return string[]
	 */
	private static function resolve( array $chars ): array {
		$types = array_map( array( self::class, 'type' ), $chars );
		$count = count( $types );

		// W4: one separator between two digits joins them.
		for ( $i = 1; $i < $count - 1; $i++ ) {
			if ( 'CS' === $types[ $i ] && 'EN' === $types[ $i - 1 ] && 'EN' === $types[ $i + 1 ] ) {
				$types[ $i ] = 'EN';
			}
		}

		// W7: digits after Latin text are Latin. The paragraph starts right to left.
		$strong = 'R';

		foreach ( $types as $i => $type ) {
			if ( 'L' === $type || 'R' === $type ) {
				$strong = $type;
			} elseif ( 'EN' === $type && 'L' === $strong ) {
				$types[ $i ] = 'L';
			}
		}

		$types = array_map( static fn( string $type ): string => 'CS' === $type ? 'N' : $type, $types );

		// N0: a bracket pair with Latin text inside, after Latin text, is Latin.
		$open = array();

		foreach ( $chars as $i => $char ) {
			if ( isset( self::PAIRS[ $char ] ) ) {
				$open[] = $i;
			} elseif ( in_array( $char, self::PAIRS, true ) && array() !== $open ) {
				$start = (int) array_pop( $open );

				if ( self::PAIRS[ $chars[ $start ] ] === $char && in_array( 'L', array_slice( $types, $start + 1, $i - $start - 1 ), true ) && 'L' === self::before( $types, $start ) ) {
					$types[ $start ] = 'L';
					$types[ $i ]     = 'L';
				}
			}
		}

		// N1, N2: neutrals between two Latin characters are Latin; the rest right to left.
		for ( $i = 0; $i < $count; $i++ ) {
			if ( 'N' !== $types[ $i ] ) {
				continue;
			}

			$end = $i;

			while ( $end < $count && 'N' === $types[ $end ] ) {
				++$end;
			}

			$fill = 'L' === self::before( $types, $i ) && $end < $count && 'L' === $types[ $end ] ? 'L' : 'R';

			for ( $j = $i; $j < $end; $j++ ) {
				$types[ $j ] = $fill;
			}

			$i = $end - 1;
		}

		return $types;
	}

	/**
	 * Direction just before a position, for the neutral rules: digits count as R.
	 *
	 * @param string[] $types Types.
	 * @param int      $at    Position.
	 * @return string L or R.
	 */
	private static function before( array $types, int $at ): string {
		for ( $i = $at - 1; $i >= 0; $i-- ) {
			if ( 'N' !== $types[ $i ] && 'CS' !== $types[ $i ] ) {
				return 'L' === $types[ $i ] ? 'L' : 'R';
			}
		}

		return 'R';
	}

	/**
	 * Bidi class of one character: R (Hebrew or Arabic), EN (digit), L (any
	 * other letter), CS (a separator that joins digits) or N.
	 *
	 * Letters are matched by general category, not by script: PCRE2 10.43 and
	 * later match \p{Latin} by script extensions, which take in punctuation
	 * such as the middle dot (U+00B7), so the result would depend on the
	 * PCRE build.
	 *
	 * @param string $char Character.
	 * @return string
	 */
	private static function type( string $char ): string {
		return match ( true ) {
			1 === preg_match( '/^[\x{0590}-\x{08FF}\x{FB1D}-\x{FDFF}\x{FE70}-\x{FEFF}]$/u', $char ) => 'R',
			1 === preg_match( '/^\p{Nd}$/u', $char ) => 'EN',
			1 === preg_match( '/^\p{L}$/u', $char ) => 'L',
			in_array( $char, array( '.', ',', ':', '/' ), true ) => 'CS',
			default => 'N',
		};
	}
}
