<?php
/**
 * Copy the PDF libraries the plugin ships with from vendor/ into
 * diromax-portal/lib/: only the files the plugin loads, and their licenses.
 *
 * Composer locks and audits the versions (composer.json "require"); this
 * script is how they reach the plugin. CI runs it and fails when lib/ differs.
 *
 *   setasign/fpdi   src/**, LICENSE.txt          MIT
 *   setasign/tfpdf  tfpdf.php, ttfonts.php       LGPL-2.1
 *
 * Usage: php bin/build-lib.php
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

$root   = dirname( __DIR__ );
$vendor = $root . '/vendor/setasign';
$lib    = $root . '/diromax-portal/lib';

/**
 * Delete a directory tree.
 *
 * @param string $dir Directory.
 */
function dx_lib_clear( string $dir ): void {
	if ( ! is_dir( $dir ) ) {
		return;
	}

	$items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );

	foreach ( $items as $item ) {
		$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
	}

	rmdir( $dir );
}

/**
 * Copy one file, creating its directory.
 *
 * @param string $from Source.
 * @param string $to   Target.
 */
function dx_lib_copy( string $from, string $to ): void {
	if ( ! is_file( $from ) ) {
		fwrite( STDERR, "Missing $from: run composer install first.\n" );
		exit( 1 );
	}

	if ( ! is_dir( dirname( $to ) ) ) {
		mkdir( dirname( $to ), 0755, true );
	}

	copy( $from, $to );
}

$versions = array();
$lock     = json_decode( (string) file_get_contents( $root . '/composer.lock' ), true );

foreach ( (array) ( $lock['packages'] ?? array() ) as $package ) {
	$versions[ $package['name'] ] = $package['version'];
}

dx_lib_clear( $lib );

$src = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $vendor . '/fpdi/src', FilesystemIterator::SKIP_DOTS ) );

foreach ( $src as $file ) {
	if ( $file->isFile() ) {
		dx_lib_copy( $file->getPathname(), $lib . '/fpdi/src/' . substr( $file->getPathname(), strlen( $vendor . '/fpdi/src/' ) ) );
	}
}

dx_lib_copy( $vendor . '/fpdi/LICENSE.txt', $lib . '/fpdi/LICENSE.txt' );
dx_lib_copy( $vendor . '/tfpdf/tfpdf.php', $lib . '/tfpdf/tfpdf.php' );
dx_lib_copy( $vendor . '/tfpdf/font/unifont/ttfonts.php', $lib . '/tfpdf/ttfonts.php' );

$readme = "# Libraries shipped with the plugin\n\n"
	. "Copied from `vendor/` by `bin/build-lib.php`; do not edit by hand. Composer locks and audits the versions.\n\n"
	. "| Library | Version | License | Files |\n|---|---|---|---|\n"
	. '| setasign/fpdi | ' . ( $versions['setasign/fpdi'] ?? '?' ) . " | MIT (`fpdi/LICENSE.txt`) | `fpdi/src/` |\n"
	. '| setasign/tfpdf | ' . ( $versions['setasign/tfpdf'] ?? '?' ) . " | LGPL-2.1 (https://www.gnu.org/licenses/old-licenses/lgpl-2.1.html) | `tfpdf/tfpdf.php`, `tfpdf/ttfonts.php` |\n\n"
	. "Used only when a signed copy of a PDF is made (`Pdf\\Library::load()`), never on a page view.\n";
file_put_contents( $lib . '/README.md', $readme );

echo 'lib/: fpdi ' . ( $versions['setasign/fpdi'] ?? '?' ) . ', tfpdf ' . ( $versions['setasign/tfpdf'] ?? '?' ) . PHP_EOL;
