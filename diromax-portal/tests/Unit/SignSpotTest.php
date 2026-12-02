<?php
/**
 * Where the signatures go on the page.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use Diromax\Portal\Domain\SignSpot;
use PHPUnit\Framework\TestCase;

final class SignSpotTest extends TestCase {

	/** A4 portrait, mm. */
	private const W = 210.0;

	/** A4 height, mm. */
	private const H = 297.0;

	public function test_one_signature_in_each_corner(): void {
		$this->assertSame(
			array(
				'x' => 12.0,
				'y' => 255.0,
				'w' => 64.0,
				'h' => 30.0,
			),
			SignSpot::boxes( self::W, self::H, 'bottom-left', 1 )[0]
		);
		$this->assertSame( 134.0, SignSpot::boxes( self::W, self::H, 'bottom-right', 1 )[0]['x'], '210 - 12 - 64.' );
		$this->assertSame( 73.0, SignSpot::boxes( self::W, self::H, 'top-center', 1 )[0]['x'] );
		$this->assertSame( 12.0, SignSpot::boxes( self::W, self::H, 'top-center', 1 )[0]['y'] );
	}

	public function test_several_signers_stand_side_by_side_and_then_in_another_row(): void {
		$left = SignSpot::boxes( self::W, self::H, 'bottom-left', 4 );

		$this->assertSame( array( 12.0, 76.0, 12.0, 76.0 ), array_column( $left, 'x' ), 'Two fit across an A4 page (186 mm); the third starts a row.' );
		$this->assertSame( array( 255.0, 255.0, 225.0, 225.0 ), array_column( $left, 'y' ), 'The next row of a bottom spot is above.' );

		$right = SignSpot::boxes( self::W, self::H, 'bottom-right', 2 );
		$this->assertSame( array( 134.0, 70.0 ), array_column( $right, 'x' ), 'From the right edge, the first signer nearest it.' );

		$center = SignSpot::boxes( self::W, self::H, 'top-center', 3 );
		$this->assertSame( array( 105.0, 41.0, 73.0 ), array_column( $center, 'x' ), 'Centred, the first signer on the right, as Hebrew reads; a lone last one in the middle.' );
		$this->assertSame( array( 12.0, 12.0, 42.0 ), array_column( $center, 'y' ), 'The next row of a top spot is below.' );

		$this->assertCount( 3, SignSpot::boxes( 297.0, 210.0, 'bottom-left', 3 ) );
		$this->assertSame( array( 255.0 - 87.0, 255.0 - 87.0, 255.0 - 87.0 ), array_column( SignSpot::boxes( 297.0, 210.0, 'bottom-left', 3 ), 'y' ), 'A landscape page holds four across: one row.' );
	}

	public function test_at_most_six_on_the_page_and_an_unknown_spot_is_the_default(): void {
		$this->assertCount( SignSpot::MAX_ON_PAGE, SignSpot::boxes( self::W, self::H, 'bottom-left', 9 ) );
		$this->assertSame( array(), SignSpot::boxes( self::W, self::H, 'bottom-left', 0 ) );
		$this->assertSame( SignSpot::boxes( self::W, self::H, SignSpot::DEFAULT, 1 ), SignSpot::boxes( self::W, self::H, 'middle', 1 ) );
		$this->assertFalse( SignSpot::valid( 'middle' ) );
		$this->assertTrue( SignSpot::valid( 'top-right' ) );
	}

	public function test_the_page_to_stamp(): void {
		$this->assertSame( 5, SignSpot::page( 0, 5 ), '0: the last page.' );
		$this->assertSame( 2, SignSpot::page( 2, 5 ) );
		$this->assertSame( 5, SignSpot::page( 9, 5 ), 'Past the end: the last page.' );
		$this->assertSame( 1, SignSpot::page( 0, 0 ) );
	}
}
