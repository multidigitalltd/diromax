<?php
/**
 * Signature lines marked on the pages of a PDF.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use Diromax\Portal\Domain\SignMarks;
use PHPUnit\Framework\TestCase;

final class SignMarksTest extends TestCase {

	/** A4 portrait, mm. */
	private const W = 210.0;

	/** A4 height, mm. */
	private const H = 297.0;

	public function test_marks_from_the_form_are_kept_in_signing_order(): void {
		$this->assertSame(
			array(
				array(
					'page' => 2,
					'x'    => 0.25,
					'y'    => 0.8123,
				),
				array(
					'page' => 1,
					'x'    => 0.0,
					'y'    => 1.0,
				),
			),
			SignMarks::parse( '[{"page":2,"x":0.25,"y":0.812345},{"page":1,"x":0,"y":1}]' )
		);
		$this->assertSame( array(), SignMarks::parse( '' ), 'None.' );
		$this->assertSame( 2, SignMarks::last_page( (array) SignMarks::parse( '[{"page":2,"x":0.5,"y":0.5},{"page":1,"x":0.5,"y":0.5}]' ) ) );
		$this->assertSame( 0, SignMarks::last_page( array() ) );
	}

	/**
	 * Anything else is refused whole.
	 *
	 * @return array<string, array{string}>
	 */
	public static function refused(): array {
		return array(
			'not JSON'         => array( 'page 2' ),
			'an object'        => array( '{"page":2,"x":0.5,"y":0.5}' ),
			'a page from 0'    => array( '[{"page":0,"x":0.5,"y":0.5}]' ),
			'a page as text'   => array( '[{"page":"2","x":0.5,"y":0.5}]' ),
			'a page past 999'  => array( '[{"page":1000,"x":0.5,"y":0.5}]' ),
			'off the page'     => array( '[{"page":1,"x":1.2,"y":0.5}]' ),
			'negative'         => array( '[{"page":1,"x":0.5,"y":-0.1}]' ),
			'missing y'        => array( '[{"page":1,"x":0.5}]' ),
			'an extra key'     => array( '[{"page":1,"x":0.5,"y":0.5,"name":"x"}]' ),
			'seven lines'      => array( '[' . implode( ',', array_fill( 0, 7, '{"page":1,"x":0.5,"y":0.5}' ) ) . ']' ),
			'nested too deep'  => array( '[{"page":1,"x":[0.5],"y":0.5}]' ),
			'a list with gaps' => array( '{"0":{"page":1,"x":0.5,"y":0.5},"2":{"page":1,"x":0.5,"y":0.5}}' ),
		);
	}

	/**
	 * @dataProvider refused
	 *
	 * @param string $json Posted marks.
	 */
	public function test_anything_else_is_refused( string $json ): void {
		$this->assertNull( SignMarks::parse( $json ) );
	}

	public function test_the_drawing_stands_on_the_line_centred_on_the_mark(): void {
		$box = SignMarks::box(
			self::W,
			self::H,
			array(
				'page' => 1,
				'x'    => 0.5,
				'y'    => 0.8,
			)
		);

		$this->assertSame( 80.0, $box['x'], '105 - 25.' );
		$this->assertSame( 237.6, $box['line'], '0.8 of 297.' );
		$this->assertSame( round( 237.6 - 50 / 3, 2 ), $box['y'], 'The drawing ends on the line.' );
		$this->assertSame( 50.0, $box['w'] );
		$this->assertSame( 16.67, $box['h'] );
	}

	public function test_a_mark_near_an_edge_keeps_the_signature_on_the_page(): void {
		$corner = SignMarks::box(
			self::W,
			self::H,
			array(
				'page' => 1,
				'x'    => 0.0,
				'y'    => 1.0,
			)
		);

		$this->assertSame( 3.0, $corner['x'], 'Inside the left edge.' );
		$this->assertSame( 286.0, $corner['line'], 'Room for the name and date under the line: 297 - 3 - 8.' );

		$top = SignMarks::box(
			self::W,
			self::H,
			array(
				'page' => 1,
				'x'    => 1.0,
				'y'    => 0.0,
			)
		);

		$this->assertSame( 157.0, $top['x'], 'Inside the right edge: 210 - 3 - 50.' );
		$this->assertSame( 3.0, $top['y'], 'The drawing starts inside the top edge.' );
	}

	public function test_each_signer_takes_the_next_line(): void {
		$marks = (array) SignMarks::parse( '[{"page":3,"x":0.7,"y":0.9},{"page":3,"x":0.3,"y":0.9},{"page":1,"x":0.5,"y":0.5}]' );

		$this->assertSame( array(), SignMarks::by_page( $marks, 0, 3 ), 'Nobody signed yet.' );
		$this->assertSame( array( 3 => array( 0 => $marks[0] ) ), SignMarks::by_page( $marks, 1, 3 ), 'The first signer on the first line.' );
		$this->assertSame(
			array(
				3 => array(
					0 => $marks[0],
					1 => $marks[1],
				),
				1 => array( 2 => $marks[2] ),
			),
			SignMarks::by_page( $marks, 5, 3 ),
			'Signers beyond the lines are not stamped.'
		);
		$this->assertSame( array( 2 => array( 0 => $marks[0] ) ), SignMarks::by_page( $marks, 1, 2 ), 'A line past the end of the file goes on the last page.' );
	}
}
