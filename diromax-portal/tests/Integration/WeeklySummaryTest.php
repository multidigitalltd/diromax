<?php
/**
 * "What progressed this week" (spec 39): one email a week to each client of
 * a case that moved, with one photo inside it; never on Saturday; only what
 * the client sees; a client can stop it.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Integration;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Data\Schema;
use Diromax\Portal\Domain\NotifyMode;
use Diromax\Portal\Portal\Router;
use Diromax\Portal\Service\Mailer;
use Diromax\Portal\Service\MailMessage;
use Diromax\Portal\Service\PhotoService;
use Diromax\Portal\Service\Stages;
use Diromax\Portal\Service\UpdateService;
use Diromax\Portal\Service\WeeklySummary;
use Diromax\Portal\Settings;
use Diromax\Portal\Support\MailTrace;
use WP_Error;

final class WeeklySummaryTest extends PortalTestCase {

	/**
	 * Images shown inside each captured email, as sent.
	 *
	 * @var array<int, array<int, array{cid:string, type:string, existed:bool}>>
	 */
	private array $inline = array();

	/**
	 * Photo files made for the tests.
	 *
	 * @var string[]
	 */
	private array $images = array();

	public function set_up(): void {
		parent::set_up();
		update_option( 'timezone_string', 'Asia/Jerusalem' );
		add_filter( 'pre_wp_mail', array( $this, 'capture_inline' ), 5, 2 );
	}

	public function tear_down(): void {
		remove_filter( 'pre_wp_mail', array( $this, 'capture_inline' ), 5 );
		remove_filter( 'pre_wp_mail', '__return_false' );
		update_option( 'timezone_string', '' );
		delete_option( WeeklySummary::OPTION );
		delete_option( Settings::OPTION );

		foreach ( $this->images as $file ) {
			if ( is_file( $file ) ) {
				unlink( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Test cleanup.
			}
		}

		parent::tear_down();
	}

	/**
	 * Record the images the mailer put inside the message, and whether their
	 * files were there when it was sent.
	 *
	 * @param null|bool            $short Short-circuit value.
	 * @param array<string, mixed> $atts  wp_mail arguments.
	 * @return null|bool
	 */
	public function capture_inline( $short, array $atts ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Filter signature.
		$this->inline[] = array_map(
			static fn( array $image ): array => array(
				'cid'     => $image['cid'],
				'type'    => $image['type'],
				'existed' => is_file( $image['path'] ) && filesize( $image['path'] ) > 0,
				'path'    => $image['path'],
			),
			MailTrace::$inline
		);

		return $short;
	}

	/**
	 * Move the clock to a local time in Jerusalem.
	 *
	 * @param string $local Y-m-d H:i.
	 */
	private function move_clock( string $local ): void {
		$target = ( new \DateTimeImmutable( $local, new \DateTimeZone( 'Asia/Jerusalem' ) ) )->getTimestamp();
		$this->clock->advance( $target - $this->clock->now() );
	}

	/**
	 * A case with a manager and a client.
	 *
	 * @return array{0:CaseRecord, 1:int, 2:int} Case, manager, client.
	 */
	private function family(): array {
		$manager = $this->manager();
		$client  = $this->client();

		return array( $this->case_for( $manager, $client ), $manager, $client );
	}

	/**
	 * Publish an update as the case's manager.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param string     $title       Title.
	 * @param bool       $visible     Shown to the client.
	 */
	private function update( CaseRecord $client_case, string $title, bool $visible = true ): void {
		$id = ( new UpdateService( $this->app ) )->publish(
			$client_case,
			array(
				'title'   => $title,
				'body'    => 'גוף העדכון',
				'stage'   => '',
				'visible' => $visible ? '1' : '',
				'notify'  => '',
			),
			array(),
			$client_case->manager_id
		);
		$this->assertIsInt( $id );
	}

	/**
	 * Add a photo to the journal as the case's manager.
	 *
	 * @param CaseRecord $client_case Case.
	 * @param string     $caption     Caption.
	 * @param bool       $visible     Shown to the client.
	 * @param int        $width       Pixels.
	 * @param int        $height      Pixels.
	 */
	private function photo( CaseRecord $client_case, string $caption, bool $visible = true, int $width = 800, int $height = 600 ): void {
		add_filter( 'dx_portal_is_uploaded_file', '__return_true' );

		$path  = (string) tempnam( sys_get_temp_dir(), 'dxp' );
		$image = imagecreatetruecolor( $width, $height );
		imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 40, 120, 200 ) );
		imagejpeg( $image, $path, 90 );
		$this->images[] = $path;

		$result = ( new PhotoService( $this->app ) )->upload(
			$client_case,
			array(
				array(
					'name'     => 'site.jpg',
					'type'     => 'image/jpeg',
					'tmp_name' => $path,
					'error'    => UPLOAD_ERR_OK,
					'size'     => (int) filesize( $path ),
				),
			),
			array(
				'stage'    => '3',
				'taken_on' => '2026-11-18',
				'caption'  => $caption,
				'visible'  => $visible ? '1' : '',
				'notify'   => '',
			),
			$client_case->manager_id
		);

		$this->assertSame( 1, is_array( $result ) ? $result['stored'] : 0 );
	}

	/**
	 * Ready to send the week of 13–19 November 2026 (it ends Friday the 20th):
	 * the week before went out already.
	 */
	private function sent_up_to_the_week_before(): void {
		update_option( WeeklySummary::OPTION, '2026-11-06' );
	}

	public function test_the_first_run_only_records_the_week(): void {
		$this->family();
		$this->move_clock( '2026-11-20 09:00' );

		$this->assertSame( 0, ( new WeeklySummary( $this->app ) )->run() );
		$this->assertSame( '2026-11-13', get_option( WeeklySummary::OPTION ) );
		$this->assertSame( array(), $this->mails );
	}

	public function test_a_week_that_moved_goes_out_once_on_friday_with_its_photo_inside(): void {
		[ $case ] = $this->family();
		$this->move_clock( '2026-11-17 11:00' );
		$this->update( $case, 'יציקת רצפת הגג' );
		$this->move_clock( '2026-11-18 15:00' );
		$this->update( $case, 'הנחת קורות הפלדה' );
		$this->photo( $case, 'הקורות במקומן' );
		$this->sent_up_to_the_week_before();
		$this->mails = array();
		$this->move_clock( '2026-11-20 09:00' );

		$weekly = new WeeklySummary( $this->app );
		$this->assertSame( 1, $weekly->run() );
		$this->assertCount( 1, $this->mails );

		$mail = $this->mails[0];
		$this->assertStringContainsString( 'מה התקדם השבוע · רח׳ הזית 14, קריית אונו', $mail['subject'] );
		$this->assertStringContainsString( 'שבין 13.11 ל-19.11.2026', $mail['message'] );
		$this->assertStringContainsString( '2, האחרון: הנחת קורות הפלדה', $mail['message'] );
		$this->assertStringContainsString( 'צילומים חדשים מהשטח', $mail['message'] );
		$this->assertStringContainsString( 'src="cid:dx-week-photo"', $mail['message'] );
		$this->assertStringContainsString( 'alt="הקורות במקומן"', $mail['message'] );
		$this->assertStringContainsString( 'שבת שלום מכל הצוות!', $mail['message'] );
		$this->assertStringNotContainsString( $this->app->photos->for_case( $case->id, true )[0]['public_id'], $mail['message'], 'No link to the photo file: it travels inside the email.' );

		$this->assertCount( 1, $this->inline[0] );
		$this->assertSame( 'dx-week-photo', $this->inline[0][0]['cid'] );
		$this->assertSame( 'image/jpeg', $this->inline[0][0]['type'] );
		$this->assertTrue( $this->inline[0][0]['existed'], 'The decrypted photo was there when the email went out.' );
		$this->assertFileDoesNotExist( $this->inline[0][0]['path'], 'And it is deleted afterwards.' );

		$this->assertSame( '2026-11-13', get_option( WeeklySummary::OPTION ) );
		$this->assertSame( 0, $weekly->run(), 'Never twice for one week.' );
		$this->move_clock( '2026-11-22 09:00' );
		$this->assertSame( 0, $weekly->run() );
	}

	public function test_only_what_the_client_sees_counts(): void {
		[ $case ] = $this->family();
		$this->move_clock( '2026-11-18 15:00' );
		$this->update( $case, 'הערה פנימית', false );
		$this->photo( $case, 'צילום פנימי', false );
		$this->sent_up_to_the_week_before();
		$this->mails = array();
		$this->move_clock( '2026-11-20 09:00' );

		$this->assertSame( 0, ( new WeeklySummary( $this->app ) )->run(), 'Nothing the client sees moved: no email.' );

		// A visible update the next week: the email, without the hidden photo.
		$this->update( $case, 'עדכון גלוי' );
		$this->move_clock( '2026-11-27 09:00' );
		$this->assertSame( 1, ( new WeeklySummary( $this->app ) )->run() );
		$this->assertStringContainsString( 'עדכון גלוי', $this->mails[0]['message'] );
		$this->assertStringNotContainsString( 'cid:', $this->mails[0]['message'] );
		$this->assertStringNotContainsString( 'צילום פנימי', $this->mails[0]['message'] );
		$this->assertSame( array(), $this->inline[0] );
	}

	public function test_a_stage_finished_in_the_week_is_named(): void {
		[ $case, $manager ] = $this->family();
		$this->move_clock( '2026-11-16 10:00' );
		$updated = $this->app->case_service->update_details(
			$case,
			array(
				'title'        => $case->title,
				'stage_status' => '1:done,2:active',
			),
			$manager
		);
		$this->assertInstanceOf( CaseRecord::class, $updated );
		$this->sent_up_to_the_week_before();
		$this->mails = array();
		$this->move_clock( '2026-11-20 09:00' );

		$this->assertSame( 1, ( new WeeklySummary( $this->app ) )->run() );
		$message = $this->mails[0]['message'];
		$this->assertStringContainsString( 'שלבים שהושלמו', $message );
		$this->assertStringContainsString( 'שלבים שהתחילו', $message );
		$this->assertSame( 1, substr_count( $message, esc_html( Stages::built_in()->name( 1 ) ) ), 'A stage that started and finished in the week is named once, as finished.' );
	}

	public function test_what_is_new_counts_even_after_a_long_history(): void {
		global $wpdb;
		[ $case, $manager ] = $this->family();

		for ( $i = 1; $i <= 101; $i++ ) {
			$at = 101 === $i ? '2026-11-18 08:00:00' : '2026-10-01 08:00:00';
			$wpdb->insert(
				Schema::table( 'decisions' ),
				array(
					'case_id'     => $case->id,
					'title'       => 'החלטה ' . $i,
					'body'        => '',
					'status'      => 'approved',
					'answered_by' => $manager,
					'answered_at' => $at,
					'created_by'  => $manager,
					'created_at'  => $at,
					'updated_at'  => $at,
				)
			);
		}

		$this->sent_up_to_the_week_before();
		$this->move_clock( '2026-11-20 09:00' );

		$this->assertSame( 1, ( new WeeklySummary( $this->app ) )->run() );
		$this->assertMatchesRegularExpression( '#החלטות שאושרו</th>\s*<td[^>]*>1</td>#u', $this->mails[0]['message'], 'The 101st approval, made this week, counts.' );
	}

	public function test_no_email_on_saturday_and_a_missed_friday_goes_out_on_sunday(): void {
		[ $case ] = $this->family();
		$this->move_clock( '2026-11-18 15:00' );
		$this->update( $case, 'יציקת רצפת הגג' );
		$this->sent_up_to_the_week_before();
		$this->mails = array();

		$this->move_clock( '2026-11-21 10:00' );
		$this->assertSame( 0, ( new WeeklySummary( $this->app ) )->run() );
		$this->assertSame( '2026-11-06', get_option( WeeklySummary::OPTION ) );

		$this->move_clock( '2026-11-22 09:00' );
		$this->assertSame( 1, ( new WeeklySummary( $this->app ) )->run() );
		$this->assertStringContainsString( 'שבוע טוב מכל הצוות!', $this->mails[0]['message'] );
		$this->assertStringNotContainsString( 'שבת שלום', $this->mails[0]['message'] );
	}

	public function test_a_failed_send_is_tried_again_until_sunday(): void {
		[ $case ] = $this->family();
		$this->move_clock( '2026-11-18 15:00' );
		$this->update( $case, 'יציקת רצפת הגג' );
		$this->sent_up_to_the_week_before();
		add_filter( 'pre_wp_mail', '__return_false' );

		$this->move_clock( '2026-11-20 09:00' );
		$this->assertSame( 0, ( new WeeklySummary( $this->app ) )->run() );
		$this->assertSame( '2026-11-06', get_option( WeeklySummary::OPTION ), 'Friday failed: tried again.' );

		$this->move_clock( '2026-11-22 09:00' );
		$this->assertSame( 0, ( new WeeklySummary( $this->app ) )->run() );
		$this->assertSame( '2026-11-13', get_option( WeeklySummary::OPTION ), 'Sunday is the last try.' );
	}

	public function test_a_client_who_stopped_it_or_turned_email_off_gets_nothing(): void {
		[ $case, , $client ] = $this->family();
		$quiet               = $this->client();
		$second              = $this->client();
		$this->app->members->upsert( $case->id, $quiet, \Diromax\Portal\Domain\MemberRole::Owner, true, $this->clock->mysql() );
		$this->app->members->upsert( $case->id, $second, \Diromax\Portal\Domain\MemberRole::Owner, true, $this->clock->mysql() );
		$this->app->members->set_mode( $case->id, $quiet, NotifyMode::Off, $this->clock->mysql() );
		WeeklySummary::set_receives( $second, false );
		$this->assertFalse( WeeklySummary::receives( $second ) );
		$this->assertTrue( WeeklySummary::receives( $client ) );

		$this->move_clock( '2026-11-18 15:00' );
		$this->update( $case, 'יציקת רצפת הגג' );
		$this->sent_up_to_the_week_before();
		$this->mails = array();
		$this->move_clock( '2026-11-20 09:00' );

		$this->assertSame( 1, ( new WeeklySummary( $this->app ) )->run() );
		$this->assertSame( (string) get_userdata( $client )->user_email, $this->mails[0]['to'] );

		WeeklySummary::set_receives( $second, true );
		$this->assertTrue( WeeklySummary::receives( $second ) );
	}

	public function test_the_office_can_turn_it_off(): void {
		[ $case ] = $this->family();
		$this->move_clock( '2026-11-18 15:00' );
		$this->update( $case, 'יציקת רצפת הגג' );
		$this->sent_up_to_the_week_before();
		Settings::save( array( 'weekly_summary' => '0' ) );
		$this->mails = array();
		$this->move_clock( '2026-11-20 09:00' );

		$this->assertSame( 0, ( new WeeklySummary( $this->app ) )->run() );
		$this->assertSame( array(), $this->mails );
		$this->assertSame( '2026-11-13', get_option( WeeklySummary::OPTION ), 'The week is passed, not kept for later.' );
	}

	public function test_the_preview_is_for_the_case_staff_and_shows_the_week_so_far(): void {
		[ $case, $manager, $client ] = $this->family();
		$other                       = $this->manager();
		$weekly                      = new WeeklySummary( $this->app );
		$this->move_clock( '2026-11-24 10:00' );

		$this->assertSame( '', $weekly->preview( $case, $manager ), 'Nothing moved yet this week.' );

		$this->update( $case, 'פירוק הגג הישן' );
		$this->photo( $case, 'הגג אחרי הפירוק', true, 600, 900 );

		$html = $weekly->preview( $case, $manager );
		$this->assertIsString( $html );
		$this->assertStringContainsString( 'פירוק הגג הישן', $html );
		$this->assertStringContainsString( 'שבין 20.11 ל-24.11.2026', $html );
		$this->assertStringContainsString( esc_url( Router::photo_url( $this->app->photos->for_case( $case->id, true )[0]['public_id'], true ) ), $html, 'Staff see the photo from the portal.' );
		$this->assertStringNotContainsString( 'cid:', $html );
		$this->assertMatchesRegularExpression( '/width="355" height="532"/', $html, 'An upright photo is no taller than a square.' );
		$this->assertSame( array(), $this->mails, 'A preview sends nothing.' );

		foreach ( array( $client, $other ) as $outsider ) {
			$refused = $weekly->preview( $case, $outsider );
			$this->assertInstanceOf( WP_Error::class, $refused );
			$this->assertSame( 'dx_forbidden', $refused->get_error_code() );
		}
	}

	public function test_the_mailer_puts_the_photo_inside_the_message(): void {
		remove_filter( 'pre_wp_mail', array( $this, 'capture_mail' ), 10 );
		remove_filter( 'pre_wp_mail', array( $this, 'capture_inline' ), 5 );
		$file           = (string) tempnam( sys_get_temp_dir(), 'dxp' );
		$this->images[] = $file;
		file_put_contents( $file, 'jpeg-bytes' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Test fixture.

		$image = array(
			'cid'  => 'dx-week-photo',
			'path' => $file,
			'name' => 'photo.jpg',
			'type' => 'image/jpeg',
		);
		$sent  = Mailer::send( 'client@example.org', new MailMessage( 'נושא', '<p><img src="cid:dx-week-photo" alt=""></p>', 'טקסט' ), null, array( 'inline' => array( $image ) ) );

		$this->assertTrue( $sent );
		$attachment = tests_retrieve_phpmailer_instance()->getAttachments()[0] ?? array();
		$this->assertSame( 'inline', $attachment[6] ?? '' );
		$this->assertSame( 'dx-week-photo', $attachment[7] ?? '' );
		$this->assertSame( 'image/jpeg', $attachment[4] ?? '' );
		$this->assertSame( array(), MailTrace::$inline, 'Cleared after the send.' );
	}
}
