<?php
/**
 * Right-to-left lines in the order a PDF draws them.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use Diromax\Portal\Domain\Bidi;
use PHPUnit\Framework\TestCase;

final class BidiTest extends TestCase {

	public function test_hebrew_is_reversed_and_latin_and_digits_keep_their_order(): void {
		$this->assertSame( 'ןהכ תחפשמ', Bidi::visual( 'משפחת כהן' ) );
		$this->assertSame( '14:05 02.12.2026 · תילטיגיד םתחנ', Bidi::visual( 'נחתם דיגיטלית · 02.12.2026 14:05' ) );
		$this->assertSame( 'IP: 203.0.113.7 תבותכ', Bidi::visual( 'כתובת IP: 203.0.113.7' ), 'As a browser shows it: the address follows the Latin label.' );
		$this->assertSame( '14:05:31 2026.12.02 :המיתחה דעומ', Bidi::visual( 'מועד החתימה: 2026.12.02 14:05:31' ) );
	}

	public function test_a_latin_phrase_with_spaces_and_brackets_stays_one_run(): void {
		$this->assertSame( 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) :רישכמ', Bidi::visual( 'מכשיר: Mozilla/5.0 (iPhone; CPU iPhone OS 17_0)' ) );
		$this->assertSame( 'cohen@example.org :ל״אוד', Bidi::visual( 'דוא״ל: cohen@example.org' ) );
	}

	public function test_punctuation_is_neutral_whatever_the_pcre_build(): void {
		// PCRE2 10.43+ counts the middle dot as Latin by script extensions; it is punctuation.
		$this->assertSame( '2026 · ןהכ', Bidi::visual( 'כהן · 2026' ) );
		$this->assertSame( 'Ltd · ןהכ', Bidi::visual( 'כהן · Ltd' ) );
		$this->assertSame( 'Ελλάδα ,ןהכ', Bidi::visual( 'כהן, Ελλάδα' ), 'Any letter outside Hebrew reads left to right.' );
	}

	public function test_brackets_in_hebrew_are_mirrored(): void {
		$this->assertSame( '(םותח) םכסה', Bidi::visual( 'הסכם (חתום)' ) );
	}

	public function test_plain_latin_and_empty_lines(): void {
		$this->assertSame( '2d711642b726b044', Bidi::visual( '2d711642b726b044' ) );
		$this->assertSame( '', Bidi::visual( "  \n " ) );
	}
}
