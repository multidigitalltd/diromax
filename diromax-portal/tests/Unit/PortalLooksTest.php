<?php
/**
 * Small presentation helpers of the portal: initials and icons.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Unit;

use Diromax\Portal\Portal\Icon;
use Diromax\Portal\Service\Contact;
use PHPUnit\Framework\TestCase;

final class PortalLooksTest extends TestCase {

	public function test_initials_take_the_first_letter_of_two_words(): void {
		$this->assertSame( 'דל', Contact::initials( 'דניאל לוי' ) );
		$this->assertSame( 'RI', Contact::initials( 'riki izkowitz' ) );
		$this->assertSame( 'צד', Contact::initials( '  צוות   דירומקס  ' ) );
		$this->assertSame( 'יכ', Contact::initials( 'יוסי כהן-לוי שני' ), 'Two letters at most.' );
		$this->assertSame( 'ש', Contact::initials( 'שרון' ) );
		$this->assertSame( '', Contact::initials( '   ' ) );
	}

	public function test_icons_are_fixed_and_hidden_from_screen_readers(): void {
		$svg = Icon::svg( 'chat', 20 );

		$this->assertStringStartsWith( '<svg class="dxp-ico dxp-ico--chat" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"', $svg );
		$this->assertStringEndsWith( '</svg>', $svg );
		$this->assertSame( '', Icon::svg( 'nothing' ), 'Negative: an unknown icon draws nothing.' );
		$this->assertSame( '', Icon::svg( '"><script>' ), 'Negative: a name is never written into the page.' );

		foreach ( array( 'phone', 'whatsapp', 'mail', 'calendar', 'pay', 'sign', 'upload', 'decide', 'compare', 'go' ) as $name ) {
			$this->assertStringContainsString( '<path', Icon::svg( $name ), $name );
		}
	}
}
