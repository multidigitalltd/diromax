<?php
/**
 * The staff screens and the chat speak the portal's design language (v4).
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class StaffLooksTest extends TestCase {

	/**
	 * The tokens a stylesheet defines, by name.
	 *
	 * @param string $file   File under assets/css.
	 * @param string $prefix Token prefix, such as "--a-".
	 * @return array<string, string>
	 */
	private static function tokens( string $file, string $prefix ): array {
		$css = (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/' . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the plugin's own stylesheet in a test.
		preg_match_all( '/(' . preg_quote( $prefix, '/' ) . '[a-z0-9-]+):\s*([^;]+);/', $css, $found, PREG_SET_ORDER );

		$tokens = array();
		foreach ( $found as [ , $name, $value ] ) {
			$tokens[ $name ] ??= trim( $value );
		}

		return $tokens;
	}

	/**
	 * WCAG contrast ratio of two #rrggbb colours.
	 *
	 * @param string $first  Colour.
	 * @param string $second Colour.
	 * @return float
	 */
	private static function contrast( string $first, string $second ): float {
		$luminance = static function ( string $hex ): float {
			$hex      = ltrim( $hex, '#' );
			$hex      = 3 === strlen( $hex ) ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex;
			$channels = array_map( static fn( string $pair ): float => hexdec( $pair ) / 255, str_split( $hex, 2 ) );
			$linear   = array_map( static fn( float $c ): float => $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4, $channels );

			return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
		};
		$light     = max( $luminance( $first ), $luminance( $second ) );
		$dark      = min( $luminance( $first ), $luminance( $second ) );

		return ( $light + 0.05 ) / ( $dark + 0.05 );
	}

	/**
	 * 1.30.0: the management screens had stayed on the 1.20.0 palette. They
	 * take the portal's text colours, page, and corners now, and so does the chat.
	 */
	public function test_staff_screens_and_chat_use_the_portal_palette(): void {
		$portal = self::tokens( 'portal.css', '--p-' );
		$staff  = self::tokens( 'admin.css', '--a-' );
		$chat   = self::tokens( 'chat.css', '--c-' );

		$this->assertSame( $portal['--p-hi'], $staff['--a-ink'] );
		$this->assertSame( $portal['--p-body'], $staff['--a-body'] );
		$this->assertSame( $portal['--p-muted'], $staff['--a-muted'] );
		$this->assertSame( $portal['--p-bg'], $staff['--a-bg'] );
		$this->assertSame( $portal['--p-r'], $staff['--a-r'] );
		$this->assertSame( $portal['--p-r-sm'], $staff['--a-r-sm'] );
		$this->assertSame( $portal['--p-btn-o'], $staff['--a-btn-o'] );
		$this->assertSame( $portal['--p-hi'], $chat['--c-ink'] );
		$this->assertSame( $portal['--p-body'], $chat['--c-body'] );
		$this->assertSame( $portal['--p-muted'], $chat['--c-muted'] );
	}

	public function test_staff_text_reads_on_every_surface(): void {
		$staff    = self::tokens( 'admin.css', '--a-' );
		$surfaces = array( '--a-white', '--a-bg', '--a-orange-tint', '--a-teal-tint', '--a-line-soft' );

		foreach ( array( '--a-ink', '--a-body', '--a-muted', '--a-blue', '--a-teal-deep', '--a-orange-text', '--a-red' ) as $text ) {
			foreach ( $surfaces as $surface ) {
				$this->assertGreaterThanOrEqual( 4.5, self::contrast( $staff[ $text ], $staff[ $surface ] ), "$text on $surface" );
			}
		}
		foreach ( array( '--a-on-bar', '--a-on-bar-2', '--a-white' ) as $text ) {
			$this->assertGreaterThanOrEqual( 4.5, self::contrast( $staff[ $text ], $staff['--a-bar'] ), "$text on the top bar" );
			$this->assertGreaterThanOrEqual( 4.5, self::contrast( $staff[ $text ], $staff['--a-bar-field'] ), "$text in the search field" );
		}
		// The blue stage at its lightest point.
		foreach ( array( '--a-white', '--a-on-stage', '--a-on-stage-accent' ) as $text ) {
			$this->assertGreaterThanOrEqual( 4.5, self::contrast( $staff[ $text ], '#264aaf' ), "$text on the page header" );
		}
		$this->assertStringContainsString( '#264aaf 0%', $staff['--a-stage'], 'The test checks the lightest blue of the page header.' );
		$this->assertGreaterThanOrEqual( 3.0, self::contrast( $staff['--a-field'], $staff['--a-white'] ), 'A field border shows (WCAG 1.4.11).' );
	}
}
