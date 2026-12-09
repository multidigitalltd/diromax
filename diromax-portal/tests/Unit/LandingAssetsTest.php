<?php
/**
 * The theme's landing page files (theme 3.1.0): the approved page's CSS and
 * JS stay exactly as delivered, and the rules landing.css copies from the
 * site's style.css stay in step with it.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class LandingAssetsTest extends TestCase {

	private const THEME = __DIR__ . '/../../../diromax-theme';

	/**
	 * Where landing.css stops copying style.css and starts its own rules.
	 */
	private const OWN_RULES = '/* Contrast (WCAG 1.4.3): two small grey hints';

	/**
	 * The delivered files are served as they are (handoff: "copy unchanged").
	 * A new delivery replaces the file and its hash here, in the same commit.
	 */
	public function test_the_approved_files_are_unchanged(): void {
		$this->assertSame( '171c34840a530cb942cf67fef81f95f6ef9a9203161e5249cec4edf2a6550f89', hash_file( 'sha256', self::THEME . '/assets/css/diromax-landing.css' ) );
		$this->assertSame( '2d6c0838c9bb6239139bf2fda6f5dc10d21a7428b5b0542436f3cb4e40fa9602', hash_file( 'sha256', self::THEME . '/assets/js/diromax-landing.js' ) );
	}

	/**
	 * Every rule landing.css shares with the site (skip link, admin bar,
	 * footer legal line, privacy notice, accessibility toolbar) is a line
	 * of style.css, so the two pages look the same and a fix reaches both.
	 */
	public function test_the_shared_rules_are_copies_of_the_sites(): void {
		$landing = $this->read( 'assets/css/landing.css' );
		$cut     = strpos( $landing, self::OWN_RULES );

		$this->assertNotFalse( $cut, 'landing.css marks where its own rules begin.' );

		$site   = array_flip( $this->rule_lines( $this->read( 'style.css' ) ) );
		$shared = $this->rule_lines( substr( $landing, 0, (int) $cut ) );

		$this->assertGreaterThan( 50, count( $shared ), 'The shared part is there.' );
		$this->assertSame( array(), array_values( array_filter( $shared, static fn( string $line ): bool => ! isset( $site[ $line ] ) ) ), 'Lines of landing.css that style.css no longer has.' );
	}

	public function test_the_toolbar_privacy_notice_and_legal_line_are_all_shared(): void {
		$landing = $this->read( 'assets/css/landing.css' );

		foreach ( array( '.dx-skip {', '.dx-legal {', '.dx-privacy {', '.dx-a11y {', '.dx-hp {', '.dx-form-err {' ) as $selector ) {
			$this->assertStringContainsString( $selector, $landing );
		}
	}

	/**
	 * A file of the theme.
	 *
	 * @param string $path Path inside the theme.
	 * @return string
	 */
	private function read( string $path ): string {
		return (string) file_get_contents( self::THEME . '/' . $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the theme's own stylesheet in a test.
	}

	/**
	 * The CSS lines of a file without comments, trimmed, blank lines dropped.
	 *
	 * @param string $css Stylesheet.
	 * @return string[]
	 */
	private function rule_lines( string $css ): array {
		$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );

		return array_values( array_filter( array_map( 'trim', explode( "\n", $css ) ), static fn( string $line ): bool => '' !== $line ) );
	}
}
