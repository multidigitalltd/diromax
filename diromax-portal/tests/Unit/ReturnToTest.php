<?php
/**
 * The page kept through a sign-in.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use Diromax\Portal\Portal\ReturnTo;
use PHPUnit\Framework\TestCase;

final class ReturnToTest extends TestCase {

	public function test_a_portal_page_is_kept_with_its_query(): void {
		$this->assertSame( '/portal/case/eba9270e67f5f322659cfeba/?tab=documents&sign=12', ReturnTo::clean( '/portal/case/eba9270e67f5f322659cfeba/?tab=documents&sign=12', '/portal/' ) );
		$this->assertSame( '/site/portal/', ReturnTo::clean( '/site/portal/', '/site/portal/' ), 'WordPress in a folder.' );
	}

	/**
	 * Addresses that are never kept.
	 *
	 * @return array<string, array{string}>
	 */
	public static function refused(): array {
		return array(
			'another host'        => array( '//evil.example/portal/' ),
			'a full URL'          => array( 'https://evil.example/portal/' ),
			'outside the portal'  => array( '/wp-admin/' ),
			'the sign-in page'    => array( '/portal/login/?dx_portal_id=abc' ),
			'a way up'            => array( '/portal/../wp-admin/' ),
			'a backslash'         => array( '/portal/\\evil.example' ),
			'markup'              => array( '/portal/?a=<b>' ),
			'a line break'        => array( "/portal/\r\nLocation: x" ),
			'too long'            => array( '/portal/' . str_repeat( 'a', 300 ) ),
			'empty'               => array( '' ),
			'a double slash deep' => array( '/portal//evil.example' ),
		);
	}

	/**
	 * @dataProvider refused
	 *
	 * @param string $uri Address.
	 */
	public function test_anything_else_is_refused( string $uri ): void {
		$this->assertSame( '', ReturnTo::clean( $uri, '/portal/' ) );
	}
}
