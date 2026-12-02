<?php
/**
 * The signed copy of a document.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Service;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Data\DocumentRecord;
use Diromax\Portal\Data\Logger;
use Diromax\Portal\Pdf\SignedPdf;
use Diromax\Portal\Plugin;
use Diromax\Portal\Support\TempFile;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Makes the signed copy of a PDF after each signature (spec 25): the
 * original with every valid signature so far stamped where the manager
 * chose at upload, and a confirmation page. The copy replaces the previous
 * one, is visible as the original is, and is listed with it.
 *
 * A copy that cannot be made never undoes a signature: the signature is
 * recorded first, the failure is logged, and the certificate page still
 * shows every detail.
 *
 * Copies of one document are made one at a time, under a lock, and each
 * reads the signatures once it holds it. Two people who sign at once each
 * make a copy in turn, and the last one holds both signatures: an older
 * copy can never replace a newer one.
 */
final class SignedCopyService {

	/** Seconds a signature waits for a copy of the same document still being made. */
	private const LOCK_WAIT = 30;

	/**
	 * Constructor.
	 *
	 * @param Plugin $app Object graph.
	 */
	public function __construct( private readonly Plugin $app ) {}

	/**
	 * Does this document get a signed copy?
	 *
	 * @param DocumentRecord $document Document.
	 * @return bool
	 */
	public static function stamps( DocumentRecord $document ): bool {
		return null === $document->signed_from && ( null !== $document->sign_spot || null !== $document->sign_marks ) && 'application/pdf' === $document->mime;
	}

	/**
	 * Make (or make again) the signed copy of a document.
	 *
	 * @param CaseRecord     $client_case Case.
	 * @param DocumentRecord $original    Signed document.
	 * @return DocumentRecord|null The new copy; null when the document gets none or it failed (logged).
	 */
	public function refresh( CaseRecord $client_case, DocumentRecord $original ): ?DocumentRecord {
		if ( ! self::stamps( $original ) || $original->case_id !== $client_case->id ) {
			return null;
		}

		/**
		 * Seconds a signature waits for a copy of the same document that
		 * another request is still making.
		 *
		 * @param int $wait Seconds.
		 */
		$wait = (int) apply_filters( 'dx_portal_signed_copy_wait', self::LOCK_WAIT );

		if ( ! $this->app->documents->lock_copy( $original->id, $wait ) ) {
			Logger::warning( 'signed_copy.busy', array( 'document' => $original->id ) );
			return null;
		}

		try {
			return $this->make( $client_case, $original );
		} finally {
			$this->app->documents->unlock_copy( $original->id );
		}
	}

	/**
	 * Make the copy, holding the lock: the signatures as they are now.
	 *
	 * @param CaseRecord     $client_case Case.
	 * @param DocumentRecord $original    Signed document.
	 * @return DocumentRecord|null
	 */
	private function make( CaseRecord $client_case, DocumentRecord $original ): ?DocumentRecord {
		$signatures = ( new SignatureService( $this->app ) )->of_document( $original );

		if ( array() === $signatures ) {
			return null;
		}

		$temp = array();

		try {
			$source = $this->decrypt( $original );
			$temp[] = $source;
			$people = array();

			foreach ( $signatures as $signature ) {
				$image = ( new SignatureService( $this->app ) )->image( $signature );
				$png   = null === $image || '' === $image ? null : self::png_file( $image );

				if ( null !== $png ) {
					$temp[] = $png;
				}

				$people[] = array(
					'name'      => (string) $signature['signer_name'],
					'email'     => (string) $signature['signer_email'],
					'signed_at' => self::when( (string) $signature['signed_at'] ),
					'method'    => 'link' === $signature['method'] ? __( 'בקישור שנשלח במייל, עם קוד חד-פעמי ותעודת זהות', 'diromax-portal' ) : __( 'באזור האישי, אחרי כניסה לחשבון', 'diromax-portal' ),
					'ip'        => (string) $signature['ip'],
					'device'    => (string) $signature['user_agent'],
					'verified'  => '' === (string) ( $signature['verified_at'] ?? '' ) ? '' : self::when( (string) $signature['verified_at'] ),
					'image'     => $png,
				);
			}

			$bytes = SignedPdf::build(
				$source,
				(int) $original->sign_page,
				(string) $original->sign_spot,
				$people,
				array(
					'title'   => $original->title,
					'file'    => $original->original_name,
					'case'    => $client_case->title,
					'sha256'  => $original->sha256,
					'made_at' => self::when( $this->app->clock->mysql() ),
				),
				$original->marks()
			);
		} catch ( \Throwable $error ) {
			Logger::warning(
				'signed_copy.failed',
				array(
					'document' => $original->id,
					'reason'   => $error->getMessage(),
				)
			);
			return null;
		} finally {
			foreach ( $temp as $path ) {
				wp_delete_file( $path );
			}
		}

		$previous = $this->app->documents->copy_of( $original->id );
		$copy     = $this->app->document_service->store_copy( $client_case, $original, $bytes );

		if ( $copy instanceof WP_Error ) {
			Logger::warning( 'signed_copy.store_failed', array( 'document' => $original->id ) );
			return null;
		}

		if ( null !== $previous ) {
			$this->app->document_service->discard( $previous );
		}

		$this->app->audit->record(
			'document.signed_copy',
			$client_case->id,
			'document',
			$original->id,
			array(
				'copy'       => $copy->id,
				'signatures' => count( $signatures ),
			),
			$this->app->clock->mysql()
		);

		return $copy;
	}

	/**
	 * The drawn signature as a temporary PNG file.
	 *
	 * @param string $png PNG bytes.
	 * @return string Path; the caller deletes it.
	 * @throws \RuntimeException When it cannot be written.
	 */
	private static function png_file( string $png ): string {
		$path = TempFile::create( 'dx-portal-sig' );

		if ( '' === $path || false === file_put_contents( $path, $png ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A private temporary file, deleted by the caller.
			throw new \RuntimeException( 'signed_copy.temp' );
		}

		return $path;
	}

	/**
	 * Decrypt a signed copy to a temporary file, to attach it to an email.
	 *
	 * @param DocumentRecord $copy Signed copy.
	 * @return string Path; the caller deletes it. '' on failure.
	 */
	public function to_temp( DocumentRecord $copy ): string {
		try {
			return $this->decrypt( $copy );
		} catch ( \RuntimeException ) {
			return '';
		}
	}

	/**
	 * Decrypt a document to a temporary file.
	 *
	 * @param DocumentRecord $document Document.
	 * @return string Path.
	 * @throws \RuntimeException When it cannot be read.
	 */
	private function decrypt( DocumentRecord $document ): string {
		$path = TempFile::create( 'dx-portal-pdf' );
		$out  = '' === $path ? false : fopen( $path, 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- A private temporary file.

		if ( false === $out ) {
			throw new \RuntimeException( 'signed_copy.temp' );
		}

		$ok = $this->app->store->read(
			$document->stored_name,
			$document->key_version,
			static function ( string $chunk ) use ( $out ): void {
				fwrite( $out, $chunk ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Streaming the plaintext to the temporary file.
			}
		);
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing the temporary file.

		if ( ! $ok ) {
			wp_delete_file( $path );
			throw new \RuntimeException( 'signed_copy.unreadable' );
		}

		return $path;
	}

	/**
	 * Local date and time with seconds, for the stamp and the confirmation page.
	 *
	 * @param string $utc UTC DATETIME.
	 * @return string
	 */
	private static function when( string $utc ): string {
		$time = strtotime( $utc . ' UTC' );

		return false === $time ? '' : (string) wp_date( 'd.m.Y H:i:s', $time );
	}
}
