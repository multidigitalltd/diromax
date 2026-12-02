<?php
/**
 * The PDF libraries shipped in lib/.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Pdf;

defined( 'ABSPATH' ) || exit;

/**
 * Loads FPDI and tFPDF (lib/, copied by bin/build-lib.php) only when a
 * signed copy is made, never on a page view. When another plugin already
 * loaded the same classes, those are used.
 */
final class Library {

	/**
	 * Load the libraries.
	 */
	public static function load(): void {
		$lib = dirname( __DIR__, 2 ) . '/lib/';

		if ( ! class_exists( 'tFPDF', false ) ) {
			require_once $lib . 'tfpdf/tfpdf.php';
		}

		if ( ! class_exists( 'TTFontFile', false ) ) {
			require_once $lib . 'tfpdf/ttfonts.php';
		}

		if ( class_exists( \setasign\Fpdi\Tfpdf\Fpdi::class, false ) ) {
			return;
		}

		spl_autoload_register(
			static function ( string $class_name ) use ( $lib ): void {
				$prefix = 'setasign\\Fpdi\\';

				if ( str_starts_with( $class_name, $prefix ) ) {
					$file = $lib . 'fpdi/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';

					if ( is_file( $file ) ) {
						require_once $file;
					}
				}
			}
		);
	}
}
