<?php
/**
 * The stage form of one case.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use Diromax\Portal\Domain\StageEdit;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Diromax\Portal\Domain\StageEdit
 */
final class StageEditTest extends TestCase {

	private const IDS = array( 1, 2, 3 );

	private const NAMES = array(
		1 => 'פגישת היכרות',
		2 => 'תכנון',
		3 => 'ביצוע',
	);

	private const ABOUT = array(
		1 => 'נפגשים ומכירים.',
		2 => 'משרטטים.',
		3 => 'בונים.',
	);

	/**
	 * The form applied to the three stages above.
	 *
	 * @param array<string, string> $input Form fields.
	 * @param int[]                 $ids   Stage ids in order.
	 * @return array{order:int[], names:array<int, string>, about:array<int, string>, removed:int[], added:int|null, errors:array<string, string>}
	 */
	private static function apply( array $input, array $ids = self::IDS ): array {
		return StageEdit::apply( $ids, self::NAMES, self::ABOUT, $input, 8 );
	}

	public function test_an_empty_form_keeps_everything(): void {
		$result = self::apply( array() );

		$this->assertSame( self::IDS, $result['order'] );
		$this->assertSame( self::NAMES, $result['names'] );
		$this->assertSame( self::ABOUT, $result['about'] );
		$this->assertSame( array(), $result['removed'] );
		$this->assertNull( $result['added'] );
		$this->assertSame( array(), $result['errors'] );
	}

	public function test_rename_and_describe(): void {
		$result = self::apply(
			array(
				'2.name'  => "  תכנון   והיתרים\u{202E} ",
				'2.about' => 'מגישים לוועדה.',
			)
		);

		$this->assertSame( 'תכנון והיתרים', $result['names'][2], 'Spaces and direction marks are cleaned.' );
		$this->assertSame( 'מגישים לוועדה.', $result['about'][2] );
		$this->assertSame( array(), $result['errors'] );
	}

	public function test_move_one_stage_up_or_down(): void {
		$this->assertSame( array( 1, 3, 2 ), self::apply( array( 'move' => '3:up' ) )['order'] );
		$this->assertSame( array( 2, 1, 3 ), self::apply( array( 'move' => '1:down' ) )['order'] );
		$this->assertSame( self::IDS, self::apply( array( 'move' => '1:up' ) )['order'], 'The first cannot go up.' );
		$this->assertSame( self::IDS, self::apply( array( 'move' => '3:down' ) )['order'], 'The last cannot go down.' );
		$this->assertSame( self::IDS, self::apply( array( 'move' => '9:up' ) )['order'], 'A stage the case does not have.' );
		$this->assertSame( self::IDS, self::apply( array( 'move' => '2:sideways' ) )['order'] );
	}

	public function test_take_a_stage_out(): void {
		$result = self::apply( array( '2.remove' => '1' ) );

		$this->assertSame( array( 1, 3 ), $result['order'] );
		$this->assertSame( array( 2 ), $result['removed'] );
		$this->assertArrayNotHasKey( 2, $result['names'] );
		$this->assertSame( array(), $result['errors'] );
	}

	public function test_the_last_stage_cannot_go(): void {
		$result = self::apply(
			array(
				'1.remove' => '1',
				'2.remove' => '1',
				'3.remove' => '1',
			)
		);

		$this->assertSame( array( 'stages' => 'none_left' ), $result['errors'] );
	}

	public function test_add_a_stage_at_the_end(): void {
		$result = self::apply(
			array(
				'add.name'  => 'גמר',
				'add.about' => 'ניקיון ומסירה.',
			)
		);

		$this->assertSame( array( 1, 2, 3, 8 ), $result['order'] );
		$this->assertSame( 8, $result['added'] );
		$this->assertSame( 'גמר', $result['names'][8] );
		$this->assertSame( 'ניקיון ומסירה.', $result['about'][8] );
		$this->assertSame( array(), $result['errors'] );
	}

	public function test_a_new_stage_needs_a_name(): void {
		$this->assertSame( array( 'add.name' => 'required' ), self::apply( array( 'add.about' => 'בלי שם' ) )['errors'] );
	}

	public function test_names_and_descriptions_are_checked(): void {
		$result = self::apply(
			array(
				'1.name'  => '',
				'2.name'  => str_repeat( 'א', StageEdit::NAME_MAX + 1 ),
				'3.about' => str_repeat( 'ב', StageEdit::ABOUT_MAX + 1 ),
			)
		);

		$this->assertSame(
			array(
				'1.name'  => 'required',
				'2.name'  => 'too_long',
				'3.about' => 'too_long',
			),
			$result['errors']
		);
		$this->assertSame( array(), self::apply( array( '2.name' => str_repeat( 'א', StageEdit::NAME_MAX ) ) )['errors'], 'Exactly the limit is fine.' );
	}

	public function test_two_stages_cannot_share_a_name(): void {
		$this->assertSame( array( '3.name' => 'duplicate' ), self::apply( array( '3.name' => 'תכנון ' ) )['errors'] );
		$this->assertSame( array( 'add.name' => 'duplicate' ), self::apply( array( 'add.name' => 'ביצוע' ) )['errors'] );
		$this->assertSame(
			array(),
			self::apply(
				array(
					'2.remove' => '1',
					'add.name' => 'תכנון',
				)
			)['errors'],
			'A name taken out can be used again.'
		);
	}

	public function test_at_most_twelve_stages(): void {
		$ids   = range( 1, StageEdit::MAX );
		$names = array_combine( $ids, array_map( static fn( int $id ): string => 'שלב ' . $id, $ids ) );

		$full = StageEdit::apply( $ids, $names, array(), array( 'add.name' => 'עוד אחד' ), 13 );
		$this->assertSame( array( 'add.name' => 'too_many' ), $full['errors'] );

		$swap = StageEdit::apply(
			$ids,
			$names,
			array(),
			array(
				'4.remove' => '1',
				'add.name' => 'עוד אחד',
			),
			13
		);
		$this->assertSame( array(), $swap['errors'], 'Taking one out makes room in the same save.' );
	}

	public function test_a_stage_missing_from_the_form_keeps_its_name(): void {
		$result = self::apply( array( '1.name' => 'היכרות' ), array( 1, 2, 3 ) );

		$this->assertSame( 'תכנון', $result['names'][2], 'Added elsewhere after the page was opened.' );
	}
}
