<?php
/**
 * The signed copy of a PDF.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Pdf;

use Diromax\Portal\Domain\Bidi;
use Diromax\Portal\Domain\SignMarks;
use Diromax\Portal\Domain\SignSpot;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the signed copy of a PDF (spec 25): every page of the original as
 * it is, the clients' signatures stamped on the chosen page and spot (the
 * drawing, the name, the date and time), and a confirmation page at the end
 * with each signer's details and the original's SHA-256. When the manager
 * marked the signature lines on the pages (spec 26), each signer signs on
 * a line instead: the drawing just above it, the name and the date below.
 *
 * Pages are imported with FPDI's free parser, which reads PDF 1.4 and the
 * PDFs most tools write, but not compressed cross-reference streams (Word's
 * default): pages() says so before a file is chosen for stamping. Hebrew is
 * drawn with a subset of DejaVu Sans, in visual order (Domain\Bidi).
 *
 * @phpstan-type Signer array{name:string, email:string, signed_at:string, method:string, ip:string, device:string, verified:string, image:string|null}
 * @phpstan-type Subject array{title:string, file:string, case:string, sha256:string, made_at:string}
 * @phpstan-import-type Mark from SignMarks
 */
final class SignedPdf {

	/** Fonts shipped with the plugin. */
	private const FONTS = array(
		''  => 'dejavu-hebrew.ttf',
		'B' => 'dejavu-hebrew-bold.ttf',
	);

	/** Ink of the stamp. */
	private const INK = array( 21, 23, 28 );

	/**
	 * How many pages the free parser reads in this PDF; null when it cannot.
	 *
	 * @param string $path PDF on disk.
	 * @return int|null
	 */
	public static function pages( string $path ): ?int {
		Library::load();

		try {
			$pdf   = new \setasign\Fpdi\Tfpdf\Fpdi();
			$count = $pdf->setSourceFile( $path );

			return $count > 0 ? $count : null;
		} catch ( \Throwable ) {
			return null;
		}
	}

	/**
	 * Build the signed copy.
	 *
	 * @param string  $path    The original PDF on disk.
	 * @param int     $page    Page to stamp: 0 for the last.
	 * @param string  $spot    SignSpot place.
	 * @param array[] $signers In signing order; image is a PNG path, null when the typed name is the signature.
	 * @param array   $subject What was signed.
	 * @param array[] $marks   Signature lines marked on the pages, in signing order; when given, page and spot are not used.
	 * @return string PDF bytes.
	 * @phpstan-param list<Signer> $signers
	 * @phpstan-param Subject $subject
	 * @phpstan-param list<Mark> $marks
	 * @throws \RuntimeException When the original cannot be read.
	 */
	public static function build( string $path, int $page, string $spot, array $signers, array $subject, array $marks = array() ): string {
		Library::load();
		$fonts = self::font_dir();

		try {
			$pdf = new class( $fonts ) extends \setasign\Fpdi\Tfpdf\Fpdi {

				/**
				 * Constructor.
				 *
				 * @param string $fonts Directory holding unifont/ with the TTF files.
				 */
				public function __construct( string $fonts ) {
					parent::__construct();
					// tFPDF finds TTF files, and writes its metric cache, under fontpath/unifont/: a temporary directory.
					$this->fontpath = $fonts;
				}
			};

			$pdf->SetAutoPageBreak( false );
			$pdf->SetCompression( true );
			$pdf->SetCreator( 'Diromax' );
			$pdf->SetTitle( $subject['title'], true );

			foreach ( self::FONTS as $style => $file ) {
				$pdf->AddFont( 'dx', $style, $file, true );
			}

			try {
				$count = $pdf->setSourceFile( $path );
			} catch ( \Throwable $error ) {
				throw new \RuntimeException( 'signed_pdf.unreadable', 0, $error );
			}

			$target = SignSpot::page( $page, $count );
			$lines  = SignMarks::by_page( $marks, count( $signers ), $count );

			for ( $n = 1; $n <= $count; $n++ ) {
				$template = $pdf->importPage( $n );
				$size     = $pdf->getTemplateSize( $template );

				if ( ! is_array( $size ) ) {
					throw new \RuntimeException( 'signed_pdf.page' );
				}

				$pdf->AddPage( $size['orientation'], array( $size['width'], $size['height'] ) );
				$pdf->useTemplate( $template );

				if ( array() !== $marks ) {
					foreach ( $lines[ $n ] ?? array() as $i => $mark ) {
						self::on_line( $pdf, SignMarks::box( (float) $size['width'], (float) $size['height'], $mark ), $signers[ $i ] );
					}
				} elseif ( $n === $target ) {
					foreach ( SignSpot::boxes( (float) $size['width'], (float) $size['height'], $spot, count( $signers ) ) as $i => $box ) {
						self::stamp( $pdf, $box, $signers[ $i ] );
					}
				}
			}

			self::confirmation( $pdf, $signers, $subject );

			return $pdf->Output( 'S' );
		} finally {
			self::remove_dir( $fonts );
		}
	}

	/**
	 * One signature in its box: the drawing (or the typed name), the name, the date.
	 *
	 * @param \setasign\Fpdi\Tfpdf\Fpdi                 $pdf    Document.
	 * @param array{x:float, y:float, w:float, h:float} $box    Box, mm.
	 * @param array                                     $signer Signer.
	 * @phpstan-param Signer $signer
	 */
	private static function stamp( \setasign\Fpdi\Tfpdf\Fpdi $pdf, array $box, array $signer ): void {
		[ $r, $g, $b ] = self::INK;
		$pdf->SetTextColor( $r, $g, $b );
		$pdf->SetDrawColor( 150, 150, 150 );

		if ( null !== $signer['image'] && is_file( $signer['image'] ) ) {
			// The pad is 600 x 200: 3:1, as the 60 x 20 mm area.
			$pdf->Image( $signer['image'], $box['x'] + 2, $box['y'], 60, 20, 'PNG' );
		} else {
			$pdf->SetFont( 'dx', 'B', 14 );
			$pdf->SetXY( $box['x'], $box['y'] + 6 );
			$pdf->Cell( $box['w'], 10, Bidi::visual( $signer['name'] ), 0, 0, 'C' );
		}

		$pdf->Line( $box['x'] + 2, $box['y'] + 20.5, $box['x'] + $box['w'] - 2, $box['y'] + 20.5 );
		$pdf->SetFont( 'dx', 'B', 8 );
		$pdf->SetXY( $box['x'], $box['y'] + 21 );
		$pdf->Cell( $box['w'], 4, Bidi::visual( $signer['name'] ), 0, 2, 'C' );
		$pdf->SetFont( 'dx', '', 7 );
		/* translators: %s: date and time. */
		$pdf->Cell( $box['w'], 4, Bidi::visual( sprintf( __( 'נחתם דיגיטלית · %s', 'diromax-portal' ), $signer['signed_at'] ) ), 0, 0, 'C' );
	}

	/**
	 * One signature on a line of the document: the drawing (or the typed
	 * name) just above it, the name and the date in small type below it.
	 * The document's own line stays the line; none is drawn.
	 *
	 * @param \setasign\Fpdi\Tfpdf\Fpdi                             $pdf    Document.
	 * @param array{x:float, y:float, w:float, h:float, line:float} $box    From SignMarks::box(), mm.
	 * @param array                                                 $signer Signer.
	 * @phpstan-param Signer $signer
	 */
	private static function on_line( \setasign\Fpdi\Tfpdf\Fpdi $pdf, array $box, array $signer ): void {
		[ $r, $g, $b ] = self::INK;
		$pdf->SetTextColor( $r, $g, $b );

		if ( null !== $signer['image'] && is_file( $signer['image'] ) ) {
			$pdf->Image( $signer['image'], $box['x'], $box['y'], $box['w'], $box['h'], 'PNG' );
		} else {
			$pdf->SetFont( 'dx', 'B', 13 );
			$pdf->SetXY( $box['x'], $box['line'] - 7 );
			$pdf->Cell( $box['w'], 6, Bidi::visual( $signer['name'] ), 0, 0, 'C' );
		}

		$pdf->SetFont( 'dx', 'B', 7 );
		$pdf->SetXY( $box['x'], $box['line'] + 0.8 );
		$pdf->Cell( $box['w'], 3.2, Bidi::visual( $signer['name'] ), 0, 2, 'C' );
		$pdf->SetFont( 'dx', '', 6 );
		/* translators: %s: date and time. */
		$pdf->Cell( $box['w'], 3.2, Bidi::visual( sprintf( __( 'נחתם דיגיטלית · %s', 'diromax-portal' ), $signer['signed_at'] ) ), 0, 0, 'C' );
	}

	/**
	 * The confirmation page(s): what was signed, and each signer's details.
	 *
	 * @param \setasign\Fpdi\Tfpdf\Fpdi $pdf     Document.
	 * @param array[]                   $signers Signers.
	 * @param array                     $subject Subject.
	 * @phpstan-param Signer[] $signers
	 * @phpstan-param Subject $subject
	 */
	private static function confirmation( \setasign\Fpdi\Tfpdf\Fpdi $pdf, array $signers, array $subject ): void {
		[ $r, $g, $b ] = self::INK;
		$pdf->AddPage( 'P', 'A4' );
		$pdf->SetMargins( 18, 18, 18 );
		$pdf->SetXY( 18, 18 );
		$pdf->SetTextColor( $r, $g, $b );
		$line = static function ( string $text, int $size = 10, string $style = '', float $height = 6.5 ) use ( $pdf ): void {
			if ( $pdf->GetY() > 275 ) {
				$pdf->AddPage( 'P', 'A4' );
				$pdf->SetXY( 18, 18 );
			}

			$pdf->SetFont( 'dx', $style, $size );
			$pdf->Cell( 0, $height, Bidi::visual( $text ), 0, 1, 'R' );
		};

		$line( __( 'אישור חתימה אלקטרונית', 'diromax-portal' ), 16, 'B', 10 );
		/* translators: %s: document title. */
		$line( sprintf( __( 'מסמך: %s', 'diromax-portal' ), $subject['title'] ) );
		/* translators: %s: file name. */
		$line( sprintf( __( 'קובץ מקורי: %s', 'diromax-portal' ), $subject['file'] ) );
		/* translators: %s: case address. */
		$line( sprintf( __( 'תיק: %s', 'diromax-portal' ), $subject['case'] ) );
		$line( __( 'טביעת אצבע (SHA-256) של הקובץ המקורי:', 'diromax-portal' ) );
		$line( $subject['sha256'], 8, '', 5 );
		$pdf->Ln( 3 );

		foreach ( $signers as $i => $signer ) {
			$line( ( $i + 1 ) . '. ' . $signer['name'], 11, 'B', 8 );
			/* translators: %s: email address. */
			$line( sprintf( __( 'דוא״ל: %s', 'diromax-portal' ), $signer['email'] ) );
			/* translators: %s: date and time. */
			$line( sprintf( __( 'מועד החתימה: %s', 'diromax-portal' ), $signer['signed_at'] ) );
			/* translators: %s: how the signer signed. */
			$line( sprintf( __( 'אופן: %s', 'diromax-portal' ), $signer['method'] ) );

			if ( '' !== $signer['verified'] ) {
				/* translators: %s: date and time. */
				$line( sprintf( __( 'קוד חד-פעמי למייל אומת: %s', 'diromax-portal' ), $signer['verified'] ) );
			}

			/* translators: %s: IP address. */
			$line( sprintf( __( 'כתובת IP: %s', 'diromax-portal' ), $signer['ip'] ) );
			/* translators: %s: browser and device. */
			$line( sprintf( __( 'מכשיר: %s', 'diromax-portal' ), mb_strimwidth( $signer['device'], 0, 90, '…' ) ), 9 );
			$pdf->Ln( 2 );
		}

		$pdf->Ln( 2 );
		/* translators: %s: date and time. */
		$line( sprintf( __( 'העותק נוצר %s מהקובץ המקורי שטביעת האצבע שלו למעלה.', 'diromax-portal' ), $subject['made_at'] ), 8, '', 5 );
		$line( __( 'זו חתימה אלקטרונית פשוטה. כל הפרטים נשמרו במערכת בשעת החתימה.', 'diromax-portal' ), 8, '', 5 );
	}

	/**
	 * A temporary directory with unifont/ holding the fonts, so tFPDF's metric
	 * cache is written there and never into the plugin.
	 *
	 * @return string With a trailing slash.
	 * @throws \RuntimeException When it cannot be made.
	 */
	private static function font_dir(): string {
		$dir = trailingslashit( get_temp_dir() ) . 'dx-pdf-' . bin2hex( random_bytes( 8 ) ) . '/';

		if ( ! wp_mkdir_p( $dir . 'unifont' ) ) {
			throw new \RuntimeException( 'signed_pdf.temp' );
		}

		foreach ( self::FONTS as $file ) {
			if ( ! copy( dirname( __DIR__, 2 ) . '/assets/fonts/pdf/' . $file, $dir . 'unifont/' . $file ) ) {
				self::remove_dir( $dir );
				throw new \RuntimeException( 'signed_pdf.font' );
			}
		}

		return $dir;
	}

	/**
	 * Delete the temporary font directory.
	 *
	 * @param string $dir Directory.
	 */
	private static function remove_dir( string $dir ): void {
		foreach ( array( 'unifont/', '' ) as $sub ) {
			foreach ( (array) glob( $dir . $sub . '*' ) as $file ) {
				if ( is_string( $file ) && is_file( $file ) ) {
					wp_delete_file( $file );
				}
			}
		}

		if ( is_dir( $dir . 'unifont' ) ) {
			rmdir( $dir . 'unifont' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- An empty temporary directory this class made.
		}

		if ( is_dir( $dir ) ) {
			rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- An empty temporary directory this class made.
		}
	}
}
