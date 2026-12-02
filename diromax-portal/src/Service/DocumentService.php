<?php
/**
 * Document use cases.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Service;

use Diromax\Portal\Admin\Admin;
use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Data\DocumentRecord;
use Diromax\Portal\Data\Logger;
use Diromax\Portal\Domain\CaseStatus;
use Diromax\Portal\Domain\SignMarks;
use Diromax\Portal\Domain\SignSpot;
use Diromax\Portal\Domain\Text;
use Diromax\Portal\Pdf\SignedPdf;
use Diromax\Portal\Plugin;
use Diromax\Portal\Security\DocumentStore;
use Diromax\Portal\Support\Ids;
use Diromax\Portal\Support\TempFile;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Upload, visibility and download of case documents (standard 4.3).
 */
final class DocumentService {

	/** Allowed extensions and their MIME types. No scripts, HTML or SVG. */
	public const TYPES = array(
		'pdf'  => 'application/pdf',
		'jpg'  => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'png'  => 'image/png',
		'webp' => 'image/webp',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
	);

	/** Content sniffing reports Office files as ZIP on some systems. */
	private const ZIP_CONTAINERS = array( 'docx', 'xlsx' );

	/** Uploads a client may make in an hour (spec 16.4). */
	public const CLIENT_UPLOADS_PER_HOUR = 20;

	/** The sign_spot choice that means "on the lines marked on the pages" (spec 26). */
	public const MARKS = 'marks';

	/**
	 * Constructor.
	 *
	 * @param Plugin $app Object graph.
	 */
	public function __construct( private readonly Plugin $app ) {}

	/**
	 * Why documents cannot be stored right now, or null when they can.
	 *
	 * @return WP_Error|null
	 */
	public function storage_error(): ?WP_Error {
		return match ( $this->key_status() ) {
			'missing' => new WP_Error( 'dx_no_key', __( 'העלאת מסמכים חסומה: לא הוגדר מפתח הצפנה (DX_PORTAL_KEY).', 'diromax-portal' ), array( 'status' => 503 ) ),
			'changed' => new WP_Error( 'dx_key_changed', __( 'העלאת מסמכים חסומה: מפתח ההצפנה השתנה מאז שהועלו המסמכים הקיימים. יש להחזיר את המפתח הקודם ל-wp-config.php.', 'diromax-portal' ), array( 'status' => 503 ) ),
			default   => null,
		};
	}

	/**
	 * State of the encryption key: missing, changed (not the key the stored
	 * documents were encrypted with, so they cannot be opened), or ok.
	 *
	 * The key is remembered by its fingerprint. With no documents stored, a
	 * new key is simply adopted. On a site that stored documents before the
	 * fingerprint existed, the key is first tried on the latest stored files,
	 * and adopted only if it opens them.
	 *
	 * @return string
	 */
	public function key_status(): string {
		$current = $this->app->store->fingerprint();

		if ( null === $current ) {
			return 'missing';
		}

		$known = $this->app->store->known_fingerprint();

		if ( '' !== $known && hash_equals( $known, $current ) ) {
			return 'ok';
		}

		// Photos are encrypted with the same key (spec 18.2): they count too.
		if ( ! $this->app->documents->any() && ! $this->app->photos->any() ) {
			$this->app->store->remember_key();
			return 'ok';
		}

		return '' === $known ? $this->adopt_if_it_opens() : 'changed';
	}

	/**
	 * First check on a site with documents or photos and no remembered key:
	 * adopt the key if it opens the latest stored file it can find.
	 *
	 * @return string ok or changed.
	 */
	private function adopt_if_it_opens(): string {
		$stored = array_merge(
			$this->app->documents->latest_stored( DocumentStore::KEY_VERSION, 3 ),
			$this->app->photos->latest_stored( DocumentStore::KEY_VERSION, 3 )
		);

		foreach ( $stored as $stored_name ) {
			$opens = $this->app->store->can_open( $stored_name, DocumentStore::KEY_VERSION );

			if ( true === $opens ) {
				$this->app->store->remember_key();
				return 'ok';
			}

			if ( false === $opens ) {
				Logger::error( 'document.key_mismatch' );
				return 'changed';
			}
		}

		// None of the files is on disk to check against: nothing to protect.
		return 'ok';
	}

	/**
	 * The checks an upload can pass or fail without touching the file: it
	 * arrived, its size, and that its content matches an allowed type. For
	 * forms that must refuse a bad file before saving anything else.
	 *
	 * @param array<string, mixed> $file One $_FILES item.
	 * @return WP_Error|null
	 */
	public function precheck( array $file ): ?WP_Error {
		$path = is_string( $file['tmp_name'] ?? null ) ? $file['tmp_name'] : '';
		$name = is_string( $file['name'] ?? null ) ? sanitize_file_name( $file['name'] ) : '';
		$size = is_int( $file['size'] ?? null ) ? $file['size'] : 0;

		if ( UPLOAD_ERR_OK !== ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) || '' === $path || ! apply_filters( 'dx_portal_is_uploaded_file', is_uploaded_file( $path ), $path ) ) {
			return Errors::invalid( array( 'file' => 'missing' ) );
		}

		if ( $size <= 0 || $size > DocumentStore::MAX_BYTES ) {
			return Errors::invalid( array( 'file' => 'too_large' ) );
		}

		$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		$mime = self::TYPES[ $ext ] ?? null;

		if ( null === $mime || ! $this->content_matches( $path, $name, $ext, $mime ) ) {
			return Errors::invalid( array( 'file' => 'type' ) );
		}

		return null;
	}

	/**
	 * Validate, encrypt and record an uploaded file.
	 *
	 * @param CaseRecord                                     $client_case      Case.
	 * @param array<string, mixed>                           $file      One $_FILES item.
	 * @param string                                         $kind      Document kind.
	 * @param string                                         $title     Title; the file name when empty.
	 * @param bool                                           $visible   Shown to the client.
	 * @param int                                            $actor     Acting user.
	 * @param bool                                           $notify    Email the client about it.
	 * @param int|null                                       $update_id Update it belongs to.
	 * @param bool                                           $sign_required The clients are asked to sign it.
	 * @param array{spot:string, page:string, marks?:string} $stamp Where the signatures go in the signed copy of a PDF: a SignSpot place, or '' for none, and a page number, or '' for the last (spec 25); or spot 'marks' and the signature lines marked on the pages, JSON (Domain\SignMarks, spec 26).
	 * @return DocumentRecord|WP_Error A PDF the parser cannot read is kept without a place (sign_spot and sign_marks null): signed as before, with no signed copy.
	 */
	public function upload( CaseRecord $client_case, array $file, string $kind, string $title, bool $visible, int $actor, bool $notify, ?int $update_id = null, bool $sign_required = false, array $stamp = array(
		'spot'  => '',
		'page'  => '',
		'marks' => '',
	) ): DocumentRecord|WP_Error {
		if ( ! $this->app->policy->can_manage_case( $actor, $client_case ) ) {
			return Errors::forbidden();
		}

		$blocked = $this->storage_error();

		if ( null !== $blocked ) {
			return $blocked;
		}

		$place = self::check_stamp( $stamp );

		if ( $place instanceof WP_Error ) {
			return $place;
		}

		$checked = $this->check_upload( $file );

		if ( $checked instanceof WP_Error ) {
			return $checked;
		}

		$signable = $visible && ( 'agreement' === $kind || $sign_required );
		$extra    = array();

		if ( null !== $place && $signable && 'application/pdf' === $checked['mime'] ) {
			$pages = SignedPdf::pages( $checked['path'] );
			$field = array() === $place['marks'] ? 'sign_page' : 'sign_marks';

			if ( null !== $pages && max( $place['page'], SignMarks::last_page( $place['marks'] ) ) > $pages ) {
				if ( $checked['temporary'] ) {
					wp_delete_file( $checked['path'] );
				}

				return Errors::invalid( array( $field => 'too_high' ) );
			}

			$extra = self::place_columns( $place, $pages );
		}

		return $this->store_file( $client_case, $checked, $kind, $title, $visible, $actor, $notify, $update_id, $sign_required && $visible, null, $extra );
	}

	/**
	 * The columns that keep the place for the signatures; none when the
	 * parser cannot read the PDF.
	 *
	 * @param array    $place Checked place.
	 * @phpstan-param array{spot:string, page:int, marks:list<array{page:int, x:float, y:float}>} $place
	 * @param int|null $pages Pages the parser read.
	 * @return array{sign_spot?:string, sign_page?:int, sign_marks?:string}
	 */
	private static function place_columns( array $place, ?int $pages ): array {
		if ( null === $pages ) {
			return array();
		}

		if ( array() !== $place['marks'] ) {
			return array( 'sign_marks' => (string) wp_json_encode( $place['marks'] ) );
		}

		return array(
			'sign_spot' => $place['spot'],
			'sign_page' => $place['page'],
		);
	}

	/**
	 * The place chosen for the signatures.
	 *
	 * @param array{spot:string, page:string, marks?:string} $stamp Raw choice.
	 * @return array|WP_Error|null Null for none.
	 * @phpstan-return array{spot:string, page:int, marks:list<array{page:int, x:float, y:float}>}|WP_Error|null
	 */
	private static function check_stamp( array $stamp ): array|WP_Error|null {
		$spot = (string) ( $stamp['spot'] ?? '' );
		$page = trim( (string) ( $stamp['page'] ?? '' ) );

		if ( '' === $spot ) {
			return null;
		}

		if ( self::MARKS === $spot ) {
			$marks = SignMarks::parse( (string) ( $stamp['marks'] ?? '' ) );

			return null === $marks || array() === $marks ? Errors::invalid( array( 'sign_marks' => 'invalid' ) ) : array(
				'spot'  => $spot,
				'page'  => 0,
				'marks' => $marks,
			);
		}

		if ( ! SignSpot::valid( $spot ) ) {
			return Errors::invalid( array( 'sign_spot' => 'invalid' ) );
		}

		if ( '' !== $page && ( 1 !== preg_match( '/^[0-9]{1,3}$/', $page ) || (int) $page < 1 ) ) {
			return Errors::invalid( array( 'sign_page' => 'invalid' ) );
		}

		return array(
			'spot'  => $spot,
			'page'  => '' === $page ? 0 : (int) $page,
			'marks' => array(),
		);
	}

	/**
	 * Store a signed copy made from a document (spec 25): a PDF like the
	 * original, visible as it is, linked to it, never itself to be signed.
	 *
	 * @param CaseRecord     $client_case Case.
	 * @param DocumentRecord $original    Document it was made from.
	 * @param string         $bytes       PDF.
	 * @return DocumentRecord|WP_Error
	 */
	public function store_copy( CaseRecord $client_case, DocumentRecord $original, string $bytes ): DocumentRecord|WP_Error {
		$path = TempFile::create( 'dx-portal-signed' );

		if ( '' === $path || false === file_put_contents( $path, $bytes ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A private temporary file, encrypted into the store and deleted.
			return Errors::storage();
		}

		$name = pathinfo( $original->original_name, PATHINFO_FILENAME );
		/* translators: %s: document title. */
		$title = sprintf( __( '%s (חתום)', 'diromax-portal' ), $original->title );

		return $this->store_file(
			$client_case,
			array(
				'path'      => $path,
				'name'      => mb_substr( ( '' === $name ? 'document' : $name ) . '-signed.pdf', 0, 200 ),
				'ext'       => 'pdf',
				'mime'      => 'application/pdf',
				'temporary' => true,
			),
			$original->kind,
			$title,
			$original->visible,
			$original->uploaded_by,
			false,
			null,
			false,
			null,
			array( 'signed_from' => $original->id )
		);
	}

	/**
	 * Remove a stored document and its file, without the checks of delete():
	 * for a signed copy that a newer one replaces.
	 *
	 * @param DocumentRecord $document Document.
	 */
	public function discard( DocumentRecord $document ): void {
		$this->app->store->delete( $document->stored_name );
		$this->app->documents->delete( $document->id );
	}

	/**
	 * A client uploads a document to their case (spec 16.4), optionally in
	 * answer to a document request. Owners and partners of a case that is
	 * not closed may; 20 uploads an hour each. The project manager is told.
	 *
	 * @param CaseRecord           $client_case Case.
	 * @param array<string, mixed> $file        One $_FILES item.
	 * @param string               $title       Title.
	 * @param int                  $user_id     Client.
	 * @param int|null             $request_id  Document request it answers.
	 * @return DocumentRecord|WP_Error
	 */
	public function upload_from_client( CaseRecord $client_case, array $file, string $title, int $user_id, ?int $request_id ): DocumentRecord|WP_Error {
		if ( ! $this->app->policy->can_view_case( $user_id, $client_case ) || $this->app->policy->can_use_admin( $user_id ) ) {
			return Errors::not_found();
		}

		if ( ! DecisionService::may_answer( $this->app->members->role( $client_case->id, $user_id ) ) || CaseStatus::Closed === $client_case->status ) {
			return Errors::forbidden();
		}

		$request = null === $request_id ? null : $this->app->doc_requests->find( $request_id );

		if ( null !== $request_id && ( null === $request || $request['case_id'] !== $client_case->id || 'open' !== $request['status'] ) ) {
			return Errors::invalid( array( 'request' => 'closed' ) );
		}

		$title = Text::line( $title );

		if ( '' === $title && null !== $request ) {
			$title = $request['title'];
		}

		if ( '' === $title ) {
			return Errors::invalid( array( 'title' => 'required' ) );
		}

		if ( ! $this->app->limiter->attempt( 'client_upload', (string) $user_id, self::CLIENT_UPLOADS_PER_HOUR, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'dx_rate_limited', __( 'הועלו הרבה מסמכים בשעה האחרונה. אפשר להמשיך בעוד שעה.', 'diromax-portal' ) );
		}

		$blocked = $this->storage_error();

		if ( null !== $blocked ) {
			return $blocked;
		}

		$checked = $this->check_upload( $file );

		if ( $checked instanceof WP_Error ) {
			return $checked;
		}

		$document = $this->store_file( $client_case, $checked, 'client', $title, true, $user_id, false, null, false, $request_id );

		if ( $document instanceof WP_Error ) {
			return $document;
		}

		$now = $this->app->clock->mysql();
		$this->app->audit->record( 'document.client_upload', $client_case->id, 'document', $document->id, array( 'request' => $request_id ), $now );

		if ( null !== $request && $this->app->doc_requests->close( $request['id'], 'done', $document->id, $now ) ) {
			$this->app->audit->record( 'docrequest.fulfilled', $client_case->id, 'docrequest', $request['id'], array( 'document' => $document->id ), $now );
		}

		$this->tell_manager_of_upload( $client_case, $document, $user_id, $request );

		return $document;
	}

	/**
	 * Show or hide a document from the client.
	 *
	 * @param CaseRecord     $client_case     Case.
	 * @param DocumentRecord $document Document.
	 * @param bool           $visible  Visibility.
	 * @param int            $actor    Acting user.
	 * @return true|WP_Error
	 */
	public function set_visible( CaseRecord $client_case, DocumentRecord $document, bool $visible, int $actor ): bool|WP_Error {
		if ( ! $this->app->policy->can_manage_case( $actor, $client_case ) || $document->case_id !== $client_case->id ) {
			return Errors::forbidden();
		}

		$this->app->documents->set_visible( $document->id, $visible );
		$this->app->audit->record( 'document.visibility', $client_case->id, 'document', $document->id, array( 'visible' => $visible ), $this->app->clock->mysql() );

		return true;
	}

	/**
	 * Delete a document and its encrypted file.
	 *
	 * @param CaseRecord     $client_case     Case.
	 * @param DocumentRecord $document Document.
	 * @param int            $actor    Acting user.
	 * @return true|WP_Error
	 */
	public function delete( CaseRecord $client_case, DocumentRecord $document, int $actor ): bool|WP_Error {
		if ( ! $this->app->policy->can_manage_case( $actor, $client_case ) || $document->case_id !== $client_case->id ) {
			return Errors::forbidden();
		}

		if ( $this->app->decisions->uses_document( $document->id ) ) {
			// The decision's record of what the client saw depends on this file.
			return new WP_Error( 'dx_document_in_use', __( 'המסמך מצורף להחלטה בתיק, ולכן אי אפשר למחוק אותו. אפשר להסתיר אותו מהלקוח.', 'diromax-portal' ) );
		}

		$copy = $this->app->documents->copy_of( $document->id );

		if ( null !== $copy ) {
			$this->discard( $copy );
		}

		$this->app->store->delete( $document->stored_name );
		$this->app->documents->delete( $document->id );
		$this->app->audit->record( 'document.deleted', $client_case->id, 'document', $document->id, array( 'title' => $document->title ), $this->app->clock->mysql() );

		return true;
	}

	/**
	 * Decrypt and send a document to the browser as an attachment.
	 *
	 * @param CaseRecord     $client_case     Case.
	 * @param DocumentRecord $document Document.
	 * @param int            $viewer   Requesting user.
	 * @return true|WP_Error Error before any output; true once the file was sent.
	 */
	public function send( CaseRecord $client_case, DocumentRecord $document, int $viewer ): bool|WP_Error {
		if ( ! $this->app->policy->can_download( $viewer, $client_case, $document ) ) {
			return Errors::not_found();
		}

		$this->app->audit->record( 'document.downloaded', $client_case->id, 'document', $document->id, array(), $this->app->clock->mysql() );
		$this->stream( $document );

		return true;
	}

	/**
	 * Send the document behind a signing link. The caller checked the link
	 * (SignatureService::by_token); this is the only document it opens.
	 *
	 * @param CaseRecord     $client_case Case.
	 * @param DocumentRecord $document    The link's document.
	 * @param int            $request_id  Signing request.
	 */
	public function send_to_signer( CaseRecord $client_case, DocumentRecord $document, int $request_id ): void {
		$this->app->audit->record( 'document.downloaded', $client_case->id, 'document', $document->id, array( 'sign_request' => $request_id ), $this->app->clock->mysql() );
		$this->stream( $document );
	}

	/**
	 * Decrypt a document to the response, with private, no-store headers.
	 *
	 * @param DocumentRecord $document Document.
	 */
	private function stream( DocumentRecord $document ): void {
		nocache_headers();
		header( 'Content-Type: ' . $document->mime );
		header( 'Content-Disposition: ' . self::disposition( $document ) );
		header( 'Content-Length: ' . $document->size );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'Referrer-Policy: no-referrer' );

		$ok = $this->app->store->read(
			$document->stored_name,
			$document->key_version,
			static function ( string $chunk ): void {
				echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary file body.
				flush();
			}
		);

		if ( ! $ok ) {
			Logger::error( 'document.decrypt_failed', array( 'document' => $document->id ) );
		}
	}

	/**
	 * Every check an upload must pass (standard 4.3.1–4.3.2, 4.3.6).
	 *
	 * @param array<string, mixed> $file One $_FILES item.
	 * @return array{path:string, name:string, ext:string, mime:string, temporary:bool}|WP_Error
	 */
	private function check_upload( array $file ): array|WP_Error {
		$problem = $this->precheck( $file );

		if ( null !== $problem ) {
			return $problem;
		}

		return $this->prepare( (string) $file['tmp_name'], sanitize_file_name( (string) $file['name'] ), false );
	}

	/**
	 * Re-encode and scan a file whose type was already checked.
	 *
	 * @param string $path      Path.
	 * @param string $name      Sanitized file name with an allowed extension.
	 * @param bool   $temporary The path is ours to delete.
	 * @return array{path:string, name:string, ext:string, mime:string, temporary:bool}|WP_Error
	 */
	private function prepare( string $path, string $name, bool $temporary ): array|WP_Error {
		$ext       = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		$mime      = self::TYPES[ $ext ];
		$file_info = array(
			'path'      => $path,
			'name'      => $name,
			'ext'       => $ext,
			'mime'      => $mime,
			'temporary' => $temporary,
		);

		if ( str_starts_with( $mime, 'image/' ) ) {
			$encoded = $this->reencode_image( $file_info );

			if ( $temporary ) {
				wp_delete_file( $path );
			}

			$file_info = $encoded;
		}

		if ( $file_info instanceof WP_Error ) {
			return $file_info;
		}

		if ( ! apply_filters( 'dx_portal_scan_upload', true, $file_info['path'] ) ) {
			if ( $file_info['temporary'] ) {
				wp_delete_file( $file_info['path'] );
			}

			return Errors::invalid( array( 'file' => 'rejected' ) );
		}

		return $file_info;
	}

	/**
	 * Store a file a client attached to an email reply (spec 17.3): the same
	 * type, content, size and scan checks as an upload, kind "client",
	 * visible to the case's clients, encrypted like every document.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param string     $name        File name from the email.
	 * @param string     $bytes       Content.
	 * @param int        $user_id     Client who sent it.
	 * @return DocumentRecord|WP_Error
	 */
	public function store_from_mail( CaseRecord $client_case, string $name, string $bytes, int $user_id ): DocumentRecord|WP_Error {
		$blocked = $this->storage_error();

		if ( null !== $blocked ) {
			return $blocked;
		}

		$name = sanitize_file_name( $name );
		$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		$mime = self::TYPES[ $ext ] ?? null;
		$size = strlen( $bytes );

		if ( $size <= 0 || $size > DocumentStore::MAX_BYTES ) {
			return Errors::invalid( array( 'file' => 'too_large' ) );
		}

		if ( null === $mime ) {
			return Errors::invalid( array( 'file' => 'type' ) );
		}

		$path = TempFile::create( 'dx-portal-mail' );

		if ( '' === $path || false === file_put_contents( $path, $bytes ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A private temporary file, encrypted into the store and deleted.
			return Errors::storage();
		}

		if ( ! $this->content_matches( $path, $name, $ext, $mime ) ) {
			wp_delete_file( $path );
			return Errors::invalid( array( 'file' => 'type' ) );
		}

		$checked = $this->prepare( $path, $name, true );

		if ( $checked instanceof WP_Error ) {
			return $checked;
		}

		return $this->store_file( $client_case, $checked, 'client', pathinfo( $name, PATHINFO_FILENAME ), true, $user_id, false, null );
	}

	/**
	 * Does the content match the extension? WordPress's check plus the file's magic bytes.
	 *
	 * @param string $path Temp path.
	 * @param string $name Original name.
	 * @param string $ext  Extension.
	 * @param string $mime Expected MIME.
	 * @return bool
	 */
	private function content_matches( string $path, string $name, string $ext, string $mime ): bool {
		$wp = wp_check_filetype_and_ext( $path, $name, array( $ext => $mime ) );

		if ( $mime !== $wp['type'] ) {
			return false;
		}

		$sniffed = ( new \finfo( FILEINFO_MIME_TYPE ) )->file( $path );

		if ( $sniffed === $mime ) {
			return true;
		}

		return in_array( $ext, self::ZIP_CONTAINERS, true ) && 'application/zip' === $sniffed;
	}

	/**
	 * Re-encode an image to drop EXIF and location data (standard 4.3.6).
	 *
	 * @param array{path:string, name:string, ext:string, mime:string, temporary:bool} $file Checked upload.
	 * @return array{path:string, name:string, ext:string, mime:string, temporary:bool}|WP_Error
	 */
	private function reencode_image( array $file ): array|WP_Error {
		$editor = wp_get_image_editor( $file['path'] );

		if ( $editor instanceof WP_Error ) {
			return Errors::invalid( array( 'file' => 'type' ) );
		}

		$target = TempFile::create( 'dx-portal-image' ) . '.' . $file['ext'];
		$saved  = $editor->save( $target, $file['mime'] );

		if ( $saved instanceof WP_Error || ! is_array( $saved ) || ! isset( $saved['path'] ) ) {
			return Errors::invalid( array( 'file' => 'type' ) );
		}

		$file['path']      = (string) $saved['path'];
		$file['temporary'] = true;

		return $file;
	}

	/**
	 * Encrypt into the store and record the metadata.
	 *
	 * @param CaseRecord                                                                     $client_case      Case.
	 * @param array{path:string, name:string, ext:string, mime:string, temporary:bool}       $file      Checked upload.
	 * @param string                                                                         $kind      Kind.
	 * @param string                                                                         $title     Title.
	 * @param bool                                                                           $visible   Visibility.
	 * @param int                                                                            $actor     Acting user.
	 * @param bool                                                                           $notify    Email the client.
	 * @param int|null                                                                       $update_id Update.
	 * @param bool                                                                           $sign_required The clients are asked to sign it.
	 * @param int|null                                                                       $request_id    The document request it answers.
	 * @param array{sign_spot?:string, sign_page?:int, sign_marks?:string, signed_from?:int} $extra         Columns for a signed PDF: its place for the signatures, or the document a copy was made from.
	 * @return DocumentRecord|WP_Error
	 */
	private function store_file( CaseRecord $client_case, array $file, string $kind, string $title, bool $visible, int $actor, bool $notify, ?int $update_id, bool $sign_required = false, ?int $request_id = null, array $extra = array() ): DocumentRecord|WP_Error {
		$stored = $this->app->store->new_name();

		try {
			$meta = $this->app->store->put( $file['path'], $stored );
		} catch ( \RuntimeException $error ) {
			Logger::error( 'document.store_failed', array( 'reason' => $error->getMessage() ) );
			return Errors::storage();
		} finally {
			if ( $file['temporary'] ) {
				wp_delete_file( $file['path'] );
			}
		}

		if ( '' === $this->app->store->known_fingerprint() ) {
			$this->app->store->remember_key();
		}

		$title = mb_substr( Text::line( $title ), 0, 200 );
		$now   = $this->app->clock->mysql();
		$id    = $this->app->documents->insert(
			array(
				'public_id'     => Ids::public_id(),
				'case_id'       => $client_case->id,
				'update_id'     => $update_id,
				'kind'          => in_array( $kind, DocumentRecord::KINDS, true ) ? $kind : 'other',
				'title'         => '' === $title ? mb_substr( $file['name'], 0, 200 ) : $title,
				'original_name' => mb_substr( $file['name'], 0, 200 ),
				'stored_name'   => $stored,
				'mime'          => $file['mime'],
				'size'          => $meta['size'],
				'sha256'        => $meta['sha256'],
				'key_version'   => DocumentStore::KEY_VERSION,
				'visible'       => $visible,
				'sign_required' => $sign_required,
				'request_id'    => $request_id,
			) + $extra,
			$actor,
			$now
		);

		$document = $id ? $this->app->documents->find( $id ) : null;

		if ( null === $document ) {
			$this->app->store->delete( $stored );
			return Errors::storage();
		}

		$this->app->audit->record( 'document.uploaded', $client_case->id, 'document', $id, array( 'kind' => $document->kind ), $now );

		// A document to sign is emailed at once, past the batch and the daily digest; others wait for the batch.
		if ( $notify && $visible ) {
			$this->app->notifier->enqueue( $client_case->id, 'document_added', $id, SignatureService::is_signable( $document ) );
		}

		return $document;
	}

	/**
	 * Email the project manager about a client's upload.
	 *
	 * @param CaseRecord                                      $client_case Case.
	 * @param DocumentRecord                                  $document    Document.
	 * @param int                                             $user_id     Client.
	 * @param array{id:int, title:string, status:string}|null $request     Request it answered.
	 */
	private function tell_manager_of_upload( CaseRecord $client_case, DocumentRecord $document, int $user_id, ?array $request ): void {
		$user = get_userdata( $user_id );
		$rows = array( array( __( 'מי העלה', 'diromax-portal' ), $user ? (string) $user->display_name : '' ) );

		if ( null !== $request ) {
			$rows[] = array( __( 'בתשובה לבקשה', 'diromax-portal' ), $request['title'] );
		}

		$card = new MailCard(
			tone: 'teal',
			badge: __( 'הלקוח העלה מסמך', 'diromax-portal' ),
			title: $document->title,
			rows: $rows,
			amount: null,
			note: '',
			stage: null,
			link: null,
			subject: __( 'מסמך חדש מהלקוח', 'diromax-portal' ),
		);

		$this->app->notifier->send_to_manager( $client_case, $this->app->renderer->manager_notice( $client_case, $card, Admin::case_url( $client_case->id, 'documents' ) ) );
	}

	/**
	 * Content-Disposition with an ASCII fallback and the UTF-8 name (RFC 6266).
	 *
	 * @param DocumentRecord $document Document.
	 * @return string
	 */
	private static function disposition( DocumentRecord $document ): string {
		$ext      = strtolower( pathinfo( $document->original_name, PATHINFO_EXTENSION ) );
		$name     = Text::line( $document->title );
		$name     = str_ends_with( strtolower( $name ), '.' . $ext ) ? $name : $name . '.' . $ext;
		$fallback = 'document-' . $document->public_id . '.' . $ext;

		return 'attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode( $name );
	}
}
