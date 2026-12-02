<?php
/**
 * The signed copy of a PDF: the clients' signatures stamped where the
 * manager chose, and a confirmation page (spec 25).
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Integration;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Data\DocumentRecord;
use Diromax\Portal\Data\DocumentRepository;
use Diromax\Portal\Data\Schema;
use Diromax\Portal\Domain\MemberRole;
use Diromax\Portal\Pdf\SignedPdf;
use Diromax\Portal\Service\SignatureService;
use Diromax\Portal\Service\SignedCopyService;
use WP_Error;

final class SignedCopyTest extends PortalTestCase {

	/** A drawn signature, as the pad posts it. */
	private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

	/** A valid Israeli ID number. */
	private const ID = '123456782';

	/**
	 * A fixture PDF shaped like one $_FILES item.
	 *
	 * @param string $fixture File in tests/fixtures.
	 * @return array<string, mixed>
	 */
	private function pdf( string $fixture ): array {
		add_filter( 'dx_portal_is_uploaded_file', '__return_true' );

		$path             = (string) tempnam( sys_get_temp_dir(), 'dxt' );
		$this->fixtures[] = $path;
		copy( dirname( __DIR__ ) . '/fixtures/' . $fixture, $path );

		return array(
			'name'     => 'הסכם.pdf',
			'type'     => 'application/pdf',
			'tmp_name' => $path,
			'error'    => UPLOAD_ERR_OK,
			'size'     => (int) filesize( $path ),
		);
	}

	/**
	 * Upload a fixture with a place for the signatures.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param int        $manager     Manager.
	 * @param string     $fixture     File.
	 * @param string     $spot        Place.
	 * @param string     $page        Page, '' for the last.
	 * @param string     $kind        Kind.
	 * @param bool       $visible     Shown to the client.
	 * @return DocumentRecord|WP_Error
	 */
	private function upload( CaseRecord $client_case, int $manager, string $fixture = 'agreement.pdf', string $spot = 'bottom-left', string $page = '', string $kind = 'agreement', bool $visible = true ): DocumentRecord|WP_Error {
		return $this->app->document_service->upload(
			$client_case,
			$this->pdf( $fixture ),
			$kind,
			'הסכם ניהול',
			$visible,
			$manager,
			false,
			null,
			false,
			array(
				'spot' => $spot,
				'page' => $page,
			)
		);
	}

	/**
	 * Pages of a stored PDF, read back through the store.
	 *
	 * @param DocumentRecord $document Document.
	 * @return int|null
	 */
	private function pages( DocumentRecord $document ): ?int {
		$path = (string) ( new SignedCopyService( $this->app ) )->to_temp( $document );
		$this->assertNotSame( '', $path, 'The stored file decrypts.' );
		$this->fixtures[] = $path;

		return SignedPdf::pages( $path );
	}

	/**
	 * Sign in the portal.
	 *
	 * @param CaseRecord     $client_case Case.
	 * @param DocumentRecord $document    Document.
	 * @param int            $user        Client.
	 * @param string         $name        Name.
	 * @param string         $image       Drawing; '' to sign with the typed name.
	 */
	private function sign( CaseRecord $client_case, DocumentRecord $document, int $user, string $name, string $image = self::PNG ): void {
		$this->assertTrue(
			( new SignatureService( $this->app ) )->sign_document(
				$client_case,
				$document->id,
				$user,
				array(
					'name'    => $name,
					'image'   => $image,
					'no_draw' => '' === $image ? '1' : '',
					'confirm' => '1',
				)
			)
		);
	}

	public function test_the_place_is_kept_only_for_a_pdf_to_sign_that_the_stamper_reads(): void {
		$manager = $this->manager();
		$case    = $this->case_for( $manager, $this->client() );

		$last = $this->upload( $case, $manager );
		$this->assertInstanceOf( DocumentRecord::class, $last );
		$this->assertSame( array( 'bottom-left', 0 ), array( $last->sign_spot, $last->sign_page ), 'Empty page: the last.' );

		$second = $this->upload( $case, $manager, 'agreement.pdf', 'top-right', '2' );
		$this->assertInstanceOf( DocumentRecord::class, $second );
		$this->assertSame( array( 'top-right', 2 ), array( $second->sign_spot, $second->sign_page ) );

		$this->assertSame( array( 'sign_page' => 'too_high' ), $this->upload( $case, $manager, 'agreement.pdf', 'top-right', '3' )->get_error_data()['fields'], 'The fixture has two pages.' );
		$this->assertSame( array( 'sign_page' => 'invalid' ), $this->upload( $case, $manager, 'agreement.pdf', 'top-right', 'x' )->get_error_data()['fields'] );
		$this->assertSame( array( 'sign_spot' => 'invalid' ), $this->upload( $case, $manager, 'agreement.pdf', 'middle' )->get_error_data()['fields'] );

		$this->assertNull( $this->upload( $case, $manager, 'agreement.pdf', 'bottom-left', '', 'quote' )->sign_spot, 'Not for signature: no place.' );
		$this->assertNull( $this->upload( $case, $manager, 'agreement.pdf', 'bottom-left', '', 'agreement', false )->sign_spot, 'Hidden from the client: nobody signs it.' );
		$this->assertNull( $this->upload( $case, $manager, 'agreement.pdf', '' )->sign_spot, 'No place chosen.' );

		$word = $this->upload( $case, $manager, 'agreement-compressed.pdf' );
		$this->assertInstanceOf( DocumentRecord::class, $word, 'A PDF the free parser cannot read is still kept, to be signed.' );
		$this->assertNull( $word->sign_spot );
		$this->assertTrue( SignatureService::is_signable( $word ) );
	}

	public function test_each_signature_makes_the_signed_copy_again_with_every_signer(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$partner = $this->client();
		$case    = $this->case_for( $manager, $owner );
		$this->app->members->upsert( $case->id, $partner, MemberRole::Partner, true, $this->clock->mysql() );
		$original = $this->upload( $case, $manager );
		$this->assertInstanceOf( DocumentRecord::class, $original );
		$this->assertNull( $this->app->documents->copy_of( $original->id ), 'No copy before a signature.' );

		$this->sign( $case, $original, $owner, 'משפחת כהן' );
		$first = $this->app->documents->copy_of( $original->id );

		$this->assertNotNull( $first );
		$this->assertSame( $original->id, $first->signed_from );
		$this->assertSame( 'application/pdf', $first->mime );
		$this->assertSame( 'agreement', $first->kind );
		$this->assertSame( 'הסכם ניהול (חתום)', $first->title );
		$this->assertTrue( $first->visible );
		$this->assertNull( $first->sign_spot, 'A copy is never itself stamped or signed.' );
		$this->assertFalse( SignatureService::is_signable( $first ) || SignedCopyService::stamps( $first ) );
		$this->assertSame( 3, $this->pages( $first ), 'The two pages, and the confirmation page.' );
		$this->assertSame( array( $original->id ), array_map( static fn( DocumentRecord $d ): int => $d->id, $this->app->documents->for_case( $case->id, true ) ), 'The copy is listed with its original, not as a document of its own.' );

		$this->sign( $case, $original, $partner, 'דנה כהן', '' );
		$second = $this->app->documents->copy_of( $original->id );

		$this->assertNotNull( $second );
		$this->assertNotSame( $first->id, $second->id, 'Made again with both signatures.' );
		$this->assertNull( $this->app->documents->find( $first->id ), 'The previous copy is gone.' );
		$this->assertNull( $this->app->store->can_open( $first->stored_name, $first->key_version ), '…and its file.' );
		$this->assertCount( 1, $this->app->documents->copies_for( $case->id ) );
		$this->assertSame( 3, $this->pages( $second ) );
	}

	public function test_a_link_signer_receives_the_signed_copy_with_the_confirmation(): void {
		$manager  = $this->manager();
		$case     = $this->case_for( $manager, $this->client() );
		$original = $this->upload( $case, $manager );
		$service  = new SignatureService( $this->app );
		$this->assertInstanceOf( DocumentRecord::class, $original );

		$this->assertIsInt(
			$service->request(
				$case,
				$original->id,
				array(
					'signer_name'  => 'יוסי השכן',
					'signer_email' => 'yossi@example.org',
				),
				$manager
			)
		);

		$token = '';
		foreach ( array_reverse( $this->mails ) as $mail ) {
			if ( preg_match( '#/sign/([A-Za-z0-9_-]{43})/#', (string) $mail['message'], $match ) || preg_match( '#dx_portal_id=([A-Za-z0-9_-]{43})#', (string) $mail['message'], $match ) ) {
				$token = $match[1];
				break;
			}
		}
		$this->assertTrue( $service->send_code( $token ) );
		preg_match( '/קוד החתימה: (\d{6})/u', (string) end( $this->mails )['message'], $code );

		$this->assertTrue(
			$service->sign_with_link(
				$token,
				array(
					'code'      => $code[1],
					'name'      => 'יוסי כהן',
					'id_number' => self::ID,
					'image'     => self::PNG,
					'confirm'   => '1',
				)
			)
		);

		$confirmation = null;
		foreach ( $this->mails as $mail ) {
			if ( 'yossi@example.org' === $mail['to'] && str_contains( (string) $mail['subject'], 'החתימה התקבלה' ) ) {
				$confirmation = $mail;
			}
		}

		$this->assertNotNull( $confirmation );
		$this->assertCount( 1, (array) $confirmation['attachments'], 'The signed copy is attached.' );
		$this->assertSame( array( 'הסכם-signed.pdf' ), array_keys( $confirmation['attachments'] ), 'Named as a PDF, not as the temporary file.' );
		$this->assertStringContainsString( 'מצורף עותק של המסמך', (string) $confirmation['message'] );
		$this->assertFileDoesNotExist( (string) $confirmation['attachments']['הסכם-signed.pdf'], 'The decrypted attachment is deleted after the send.' );
		$this->assertNotNull( $this->app->documents->copy_of( $original->id ) );
	}

	public function test_copies_of_one_document_are_made_one_at_a_time(): void {
		$manager  = $this->manager();
		$owner    = $this->client();
		$partner  = $this->client();
		$case     = $this->case_for( $manager, $owner );
		$original = $this->upload( $case, $manager );
		$this->assertInstanceOf( DocumentRecord::class, $original );
		$this->app->members->upsert( $case->id, $partner, MemberRole::Partner, true, $this->clock->mysql() );

		// Another request, on its own connection, is making a copy of this document.
		$other = new \wpdb( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );
		$busy  = new DocumentRepository( $other );
		$this->assertTrue( $busy->lock_copy( $original->id, 0 ) );
		add_filter( 'dx_portal_signed_copy_wait', '__return_zero' );

		$this->sign( $case, $original, $owner, 'משפחת כהן' );
		$this->assertCount( 1, ( new SignatureService( $this->app ) )->of_document( $original ), 'The signature stands.' );
		$this->assertNull( $this->app->documents->copy_of( $original->id ), 'No copy while another is being made: it cannot overwrite a newer one.' );

		$other_document = $this->upload( $case, $manager );
		$this->assertInstanceOf( DocumentRecord::class, $other_document );
		$this->sign( $case, $other_document, $owner, 'משפחת כהן' );
		$this->assertNotNull( $this->app->documents->copy_of( $other_document->id ), 'The lock is per document.' );

		// The copy in the making is done; the next one reads every signature.
		$busy->unlock_copy( $original->id );
		$other->close();
		$this->sign( $case, $original, $partner, 'דנה כהן' );
		$copy = $this->app->documents->copy_of( $original->id );

		$this->assertNotNull( $copy );
		$this->assertSame( 2, $this->audited_signatures( $original->id ), 'The copy holds both signatures.' );
	}

	/**
	 * How many signatures the latest signed copy of a document was made with.
	 *
	 * @param int $id Original.
	 * @return int
	 */
	private function audited_signatures( int $id ): int {
		global $wpdb;

		$details = $wpdb->get_var( $wpdb->prepare( 'SELECT details FROM %i WHERE action = %s AND object_id = %d ORDER BY id DESC LIMIT 1', Schema::table( 'audit' ), 'document.signed_copy', $id ) );

		return (int) ( json_decode( (string) $details, true )['signatures'] ?? 0 );
	}

	public function test_hiding_or_deleting_the_original_takes_its_copy_along(): void {
		$manager  = $this->manager();
		$owner    = $this->client();
		$case     = $this->case_for( $manager, $owner );
		$original = $this->upload( $case, $manager );
		$this->assertInstanceOf( DocumentRecord::class, $original );
		$this->sign( $case, $original, $owner, 'משפחת כהן' );
		$copy = $this->app->documents->copy_of( $original->id );
		$this->assertNotNull( $copy );

		$this->assertTrue( $this->app->document_service->set_visible( $case, $original, false, $manager ) );
		$this->assertFalse( $this->app->documents->find( $copy->id )->visible ?? true, 'Hidden with its original.' );

		$this->assertTrue( $this->app->document_service->delete( $case, $original, $manager ) );
		$this->assertNull( $this->app->documents->find( $copy->id ) );
		$this->assertNull( $this->app->store->can_open( $copy->stored_name, $copy->key_version ), 'The copy\'s file is deleted too.' );
	}

	public function test_without_a_copy_the_signature_still_stands(): void {
		$manager = $this->manager();
		$owner   = $this->client();
		$case    = $this->case_for( $manager, $owner );

		$word = $this->upload( $case, $manager, 'agreement-compressed.pdf' );
		$this->assertInstanceOf( DocumentRecord::class, $word );
		$this->sign( $case, $word, $owner, 'משפחת כהן' );
		$this->assertCount( 1, ( new SignatureService( $this->app ) )->of_document( $word ) );
		$this->assertNull( $this->app->documents->copy_of( $word->id ), 'No place, no copy.' );

		// The original's file is gone: the copy cannot be made, the signature is recorded anyway.
		$other = $this->upload( $case, $manager );
		$this->assertInstanceOf( DocumentRecord::class, $other );
		$this->app->store->delete( $other->stored_name );
		$this->sign( $case, $other, $owner, 'משפחת כהן' );
		$this->assertCount( 1, ( new SignatureService( $this->app ) )->of_document( $other ) );
		$this->assertNull( $this->app->documents->copy_of( $other->id ) );
	}
}
