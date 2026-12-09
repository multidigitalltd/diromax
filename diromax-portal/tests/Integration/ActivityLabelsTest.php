<?php
/**
 * Every recorded action has a readable name in the activity lists.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Integration;

use Diromax\Portal\Admin\Pages;
use Diromax\Portal\Service\Labels;
use Diromax\Portal\Service\ValueService;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ActivityLabelsTest extends PortalTestCase {

	/**
	 * 1.30.0 regression: 13 actions (value estimates, chat, settings and
	 * more) showed in "פעילות אחרונה" by their code, such as value.added.
	 * Every action the code records has a Hebrew name.
	 */
	public function test_every_recorded_action_has_a_readable_name(): void {
		$recorded = array();
		$files    = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( DX_PORTAL_DIR . 'src' ) );
		foreach ( $files as $file ) {
			if ( ! $file->isFile() || 'php' !== $file->getExtension() ) {
				continue;
			}
			preg_match_all( "/->record\\(\\s*'([a-z_]+\\.[a-z_]+)'/", (string) file_get_contents( $file->getPathname() ), $found ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the plugin's own source in a test.
			$recorded = array_merge( $recorded, $found[1] );
		}
		$recorded = array_values( array_unique( $recorded ) );

		$this->assertGreaterThan( 60, count( $recorded ), 'The scan finds the recorded actions.' );
		$this->assertSame( array(), array_values( array_diff( $recorded, array_keys( Labels::audit_actions() ) ) ), 'Actions without a readable name.' );
	}

	public function test_a_value_estimate_shows_by_name_in_the_activity_feed(): void {
		$manager     = $this->manager();
		$client_case = $this->case_for( $manager, $this->client() );
		$added       = ( new ValueService( $this->app ) )->add(
			$client_case,
			array(
				'valued_on' => '2026-11-10',
				'amount'    => '3,150,000',
				'source'    => 'שמאי מקרקעין',
				'note'      => '',
				'visible'   => '1',
				'notify'    => '',
			),
			$manager
		);
		$this->assertIsInt( $added );

		$recent = ( new Pages( $this->app ) )->dashboard_data( $manager )['recent'];
		$this->assertContains( 'value.added', array_column( $recent, 'action' ) );
		$this->assertSame( 'נוספה הערכת שווי', Labels::audit_actions()['value.added'] );
	}
}
