<?php
/**
 * Text normalisation.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Normalises free text before validation (standard section 4.1.6).
 */
final class Text {

	/**
	 * Normalise a single line: NFC, no control characters, collapsed spaces, trimmed.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function line( string $value ): string {
		$value = self::nfc( $value );
		// Control and format characters (bidi overrides included) become spaces;
		// the LRM/RLM marks Hebrew text legitimately carries are kept, and so is
		// the joiner inside an emoji sequence (a family, a flag with a sign).
		$value = (string) preg_replace( '/(?![\x{200E}\x{200F}])(?!(?<=[\p{Extended_Pictographic}\x{FE0F}\p{Emoji_Modifier}])\x{200D}(?=\p{Extended_Pictographic}))[\p{Cc}\p{Cf}]/u', ' ', $value );
		$value = (string) preg_replace( '/\s+/u', ' ', $value );

		return trim( $value );
	}

	/**
	 * Normalise multi-line text: like line(), but keeps single line breaks.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function block( string $value ): string {
		$value = self::nfc( str_replace( array( "\r\n", "\r" ), "\n", $value ) );
		$lines = array_map( array( self::class, 'line' ), explode( "\n", $value ) );
		$value = implode( "\n", $lines );

		return trim( (string) preg_replace( "/\n{3,}/", "\n\n", $value ) );
	}

	/**
	 * Is the text only a few emoji, with nothing else? Such a message shows
	 * large, as in a phone's chat (spec 31).
	 *
	 * @param string $value Text.
	 * @param int    $most  Most pictographs; a flag counts as one.
	 * @return bool
	 */
	public static function emoji_only( string $value, int $most = 3 ): bool {
		$value = trim( $value );

		if ( '' === $value || 1 !== preg_match( '/^(?:[\p{Extended_Pictographic}\p{Emoji_Modifier}\p{Regional_Indicator}\x{FE0F}\x{200D}]|\s)+$/u', $value ) ) {
			return false;
		}

		// A sequence joined by U+200D is one picture.
		$count = (int) preg_match_all( '/\p{Regional_Indicator}{2}|\p{Extended_Pictographic}(?:[\x{FE0F}\p{Emoji_Modifier}]*\x{200D}\p{Extended_Pictographic})*/u', $value );

		return $count > 0 && $count <= $most;
	}

	/**
	 * Character length, Unicode-aware.
	 *
	 * @param string $value Value.
	 * @return int
	 */
	public static function length( string $value ): int {
		return mb_strlen( $value, 'UTF-8' );
	}

	/**
	 * Unicode NFC form when the intl extension is present; the value as is otherwise.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function nfc( string $value ): string {
		if ( ! mb_check_encoding( $value, 'UTF-8' ) ) {
			return '';
		}

		if ( class_exists( \Normalizer::class ) ) {
			$normalized = \Normalizer::normalize( $value, \Normalizer::FORM_C );

			return false === $normalized ? '' : $normalized;
		}

		return $value; // @codeCoverageIgnore -- only on hosts without the intl extension.
	}
}
