<?php
/**
 * The theme's campaign landing page (theme 3.1.0): the check form on the
 * server (nonce, honeypot, rate limit, allowlists, required fields, storage
 * and the lean email), the result of a submission without JavaScript, search
 * engines, the swap of the site's files for the page's own, and the form's
 * choices against the server's allowlists.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Integration;

final class ThemeLandingTest extends PortalTestCase {

	public function set_up(): void {
		parent::set_up();
		$this->assertTrue( function_exists( 'dx_process_landing_lead' ), 'The theme is loaded in the tests.' );
		$_POST = array();
		$_GET  = array();
	}

	public function tear_down(): void {
		$_POST = array();
		$_GET  = array();
		delete_transient( dx_lead_rate_key() );
		delete_transient( 'dx_landing_ids' );
		wp_dequeue_style( 'dx-landing' );
		wp_dequeue_style( 'dx-landing-extra' );
		wp_dequeue_script( 'dx-landing' );
		wp_dequeue_script( 'dx-landing-form' );
		parent::tear_down();
	}

	public function test_a_full_submission_keeps_every_field_and_sends_a_lean_email(): void {
		$_POST = $this->submission();

		$this->assertTrue( dx_process_landing_lead() );

		$leads = $this->leads();
		$this->assertCount( 1, $leads );
		$lead = $leads[0];

		$this->assertSame( 'אבי כהן — 054-1234567', $lead->post_title );
		$this->assertSame(
			implode(
				"\n",
				array(
					'טופס: דף נחיתה · בדיקת פוטנציאל',
					'עיר: רמת גן',
					'רחוב ומספר בית: ביאליק 40',
					'סוג הנכס: דירת גג',
					'קומה: 4',
					'מתוך (קומות): 5',
					'חדרים: 3.5',
					'מ״ר (בערך): 90',
					'מה צמוד לדירה: מרפסת, מחסן',
					'מה ידוע על אפשרות ההרחבה: שכנים בבניין כבר הרחיבו',
					'שם מלא: אבי כהן',
					'טלפון: 054-1234567',
					'מייל: avi@example.org',
					'מתי מתכננים למכור: בחודשים הקרובים',
					'משהו שחשוב שנדע: יש כבר היתר לחדר על הגג',
				)
			),
			$lead->post_content,
			'All 14 fields, in the form\'s order.'
		);

		$meta = static fn( string $key ): string => (string) get_post_meta( $lead->ID, 'dx_' . $key, true );
		$this->assertSame( 'אבי כהן', $meta( 'name' ) );
		$this->assertSame( '054-1234567', $meta( 'phone' ) );
		$this->assertSame( 'avi@example.org', $meta( 'email' ) );
		$this->assertSame( 'ביאליק 40, רמת גן', $meta( 'address' ) );
		$this->assertSame( 'דירת גג', $meta( 'type' ) );
		$this->assertSame( 'יש כבר היתר לחדר על הגג', $meta( 'message' ) );
		$this->assertSame( DX_LANDING_FORM_NAME, $meta( 'form' ) );
		$this->assertSame( home_url( '/bdika/' ), $meta( 'source' ) );
		$this->assertSame( 'www.facebook.com', $meta( 'ref' ) );
		$this->assertSame( 'facebook / paid / bdika', $meta( 'utm' ) );
		$this->assertSame( 'new', $meta( 'status' ) );

		$consent = json_decode( $meta( 'consent' ), true );
		$this->assertSame( 'consent', $consent['basis'], 'The visitor ticked the box (standard 5.2.2).' );
		$this->assertSame( 'form_checkbox', $consent['notice'] );
		$this->assertSame( dx_landing_consent_text(), $consent['wording'], 'The record keeps the exact wording ticked.' );
		$this->assertSame( dx_privacy_version(), $consent['policy'] );
		$this->assertNotFalse( strtotime( $consent['at'] ) );

		$this->assertCount( 1, $this->mails );
		$mail = $this->mails[0];
		$this->assertSame( 'ליד חדש מדף הנחיתה — אבי כהן', $mail['subject'] );
		foreach ( array( 'שם: אבי כהן', 'טלפון: 054-1234567', 'טופס: דף נחיתה · בדיקת פוטנציאל', 'סוג הנכס: דירת גג', 'post=' . $lead->ID ) as $line ) {
			$this->assertStringContainsString( $line, $mail['message'] );
		}
		foreach ( array( 'ביאליק', 'avi@example.org', 'היתר', 'נושא:' ) as $detail ) {
			$this->assertStringNotContainsString( $detail, $mail['message'], 'Details stay in the dashboard (standard 15.2.6), and the form is named once.' );
		}
	}

	public function test_choices_come_only_from_the_form(): void {
		$_POST = array_merge(
			$this->submission(),
			array(
				'ptype'  => 'castle',
				'has'    => array( 'pool', 'storage', 'storage', '<b>roof</b>', array( 'balcony' ) ),
				'option' => 'יש לנו היתר<script>',
				'when'   => 'מחר',
			)
		);

		$this->assertTrue( dx_process_landing_lead() );

		$content = $this->leads()[0]->post_content;
		$this->assertStringContainsString( 'מה צמוד לדירה: מחסן', $content, 'Only listed attachments, each once.' );
		$this->assertStringNotContainsString( 'סוג הנכס', $content );
		$this->assertStringNotContainsString( 'מה ידוע', $content );
		$this->assertStringNotContainsString( 'מתי מתכננים', $content );
		$this->assertStringNotContainsString( 'castle', $content );
	}

	public function test_the_nonce_is_required(): void {
		$_POST          = $this->submission();
		$_POST['nonce'] = 'forged';

		$result = dx_process_landing_lead();

		$this->assertWPError( $result );
		$this->assertSame( 'dx_nonce', $result->get_error_code() );
		$this->assertSame( 400, $result->get_error_data()['status'] );
		$this->assertCount( 0, $this->leads() );
		$this->assertCount( 0, $this->mails );
	}

	public function test_a_filled_honeypot_looks_sent_but_keeps_nothing(): void {
		$_POST          = $this->submission();
		$_POST['dx_hp'] = 'http://spam.example';

		$this->assertTrue( dx_process_landing_lead() );
		$this->assertCount( 0, $this->leads() );
		$this->assertCount( 0, $this->mails );
	}

	public function test_the_site_lead_rate_limit_applies(): void {
		set_transient( dx_lead_rate_key(), DX_LEAD_MAX_PER_WINDOW, DX_LEAD_WINDOW );
		$_POST = $this->submission();

		$result = dx_process_landing_lead();

		$this->assertWPError( $result );
		$this->assertSame( 'dx_rate', $result->get_error_code() );
		$this->assertSame( 429, $result->get_error_data()['status'] );
		$this->assertCount( 0, $this->leads() );
	}

	public function test_a_stored_lead_counts_against_the_rate_limit(): void {
		$_POST = $this->submission();
		dx_process_landing_lead();

		$this->assertSame( 1, (int) get_transient( dx_lead_rate_key() ) );
	}

	/**
	 * @dataProvider refused_fields
	 *
	 * @param array<string,string|null> $change Fields to change; null leaves the field out.
	 * @param string                    $code   Expected error.
	 */
	public function test_required_and_checked_fields( array $change, string $code ): void {
		$_POST = array_filter( array_merge( $this->submission(), $change ), static fn( $value ): bool => null !== $value );

		$result = dx_process_landing_lead();

		$this->assertWPError( $result );
		$this->assertSame( $code, $result->get_error_code() );
		$this->assertSame( 422, $result->get_error_data()['status'] );
		$this->assertNotSame( '', $result->get_error_message() );
		$this->assertCount( 0, $this->leads() );
	}

	/**
	 * @return array<string, array{0: array<string,string|null>, 1: string}>
	 */
	public static function refused_fields(): array {
		return array(
			'no city'       => array( array( 'city' => '' ), 'dx_required' ),
			'no street'     => array( array( 'street' => '   ' ), 'dx_required' ),
			'no name'       => array( array( 'name' => '' ), 'dx_required' ),
			'no phone'      => array( array( 'phone' => '' ), 'dx_required' ),
			'no email'      => array( array( 'email' => '' ), 'dx_required' ),
			'bad email'     => array( array( 'email' => 'avi@' ), 'dx_email' ),
			'short phone'   => array( array( 'phone' => '054-12' ), 'dx_phone' ),
			'letters phone' => array( array( 'phone' => 'אין לי' ), 'dx_phone' ),
			'no consent'    => array( array( 'consent' => null ), 'dx_consent' ),
			'empty consent' => array( array( 'consent' => '' ), 'dx_consent' ),
			'other consent' => array( array( 'consent' => 'on' ), 'dx_consent' ),
		);
	}

	public function test_long_values_are_cut_and_markup_is_dropped(): void {
		$_POST = array_merge(
			$this->submission(),
			array(
				'city'  => str_repeat( 'א', 300 ),
				'name'  => '<img src=x onerror=alert(1)>אבי',
				'notes' => str_repeat( 'ב', 3000 ),
			)
		);

		$this->assertTrue( dx_process_landing_lead() );

		$lead = $this->leads()[0];
		$this->assertSame( 'אבי', get_post_meta( $lead->ID, 'dx_name', true ) );
		$this->assertSame( 2000, mb_strlen( (string) get_post_meta( $lead->ID, 'dx_message', true ) ) );
		$this->assertStringContainsString( 'עיר: ' . str_repeat( 'א', 100 ) . "\n", $lead->post_content );
	}

	public function test_the_referrer_is_a_host_name_from_elsewhere_or_nothing(): void {
		$home = (string) wp_parse_url( home_url(), PHP_URL_HOST );

		$this->assertSame( 'www.google.com', dx_landing_referrer( 'WWW.Google.com' ) );
		$this->assertSame( '', dx_landing_referrer( $home ) );
		$this->assertSame( '', dx_landing_referrer( 'https://evil.example/path?q=1' ) );
		$this->assertSame( '', dx_landing_referrer( 'a b.com' ) );
		$this->assertSame( '', dx_landing_referrer( array( 'x.com' ) ) );
	}

	public function test_a_submission_without_javascript_comes_back_to_its_result(): void {
		$this->assertSame( '', dx_landing_result() );
		$this->assertSame( '1', dx_landing_step() );

		$_GET = array(
			'dx_lead' => 'sent',
			'dx_form' => 'landing',
		);
		$this->assertSame( 'sent', dx_landing_result() );
		$this->assertSame( ' class="lp-open"', $this->output( 'dx_landing_html_class' ) );
		$this->assertSame( ' data-done="1"', $this->output( 'dx_landing_done_attr' ) );
		$this->assertSame( '1', dx_landing_step() );

		$_GET['dx_lead'] = 'dx_rate';
		$this->assertSame( '3', dx_landing_step() );
		$this->assertSame( '', $this->output( 'dx_landing_done_attr' ) );
		$footer = $this->output( 'dx_landing_form_part', 'footer' );
		$this->assertStringContainsString( 'role="alert" data-dx-form-error>נשלחו כבר כמה פניות', $footer );
		$this->assertStringContainsString( 'href="tel:', $footer, 'A message that says "call us" ends with the phone.' );

		$_GET['dx_lead'] = 'dx_phone';
		$footer          = $this->output( 'dx_landing_form_part', 'footer' );
		$this->assertStringContainsString( 'מספר הטלפון לא נראה תקין', $footer );
		$this->assertStringNotContainsString( 'href="tel:', $footer );

		$_GET['dx_lead'] = 'dx_consent';
		$this->assertSame( '3', dx_landing_step(), 'The box is on step 3.' );
		$this->assertStringContainsString( 'צריך לסמן את תיבת האישור', $this->output( 'dx_landing_form_part', 'footer' ) );

		$_GET['dx_lead'] = '<b>x</b>';
		$this->assertSame( '', dx_landing_result(), 'Unknown codes are ignored.' );
		$this->assertStringContainsString( 'data-dx-form-error hidden></p>', $this->output( 'dx_landing_form_part', 'footer' ) );

		$_GET = array( 'dx_lead' => 'sent' );
		$this->assertSame( '', dx_landing_result(), 'Only the landing form\'s own result opens the sheet.' );
	}

	public function test_the_consent_box_starts_unchecked_and_shows_the_recorded_wording(): void {
		$html = (string) file_get_contents( get_template_directory() . '/template-parts/landing/10-check-form.php' );

		$this->assertSame( 1, preg_match_all( '/<input type="checkbox" name="consent"([^>]*)>/', $html, $boxes ), 'One consent box.' );
		$this->assertStringContainsString( 'value="1"', $boxes[1][0] );
		$this->assertStringContainsString( 'required', $boxes[1][0], 'The page script will not send step 3 without it.' );
		$this->assertStringNotContainsString( 'checked', $boxes[1][0], 'Never ticked in advance (standard 5.2.2).' );
		$this->assertStringContainsString( 'name="consent" value="1" required><span><?php echo esc_html( dx_landing_consent_text() ); ?></span>', $html, 'The visitor reads the wording the record keeps.' );
		$this->assertNotSame( '', dx_landing_consent_text() );
	}

	public function test_the_lead_box_shows_the_wording_the_visitor_ticked(): void {
		$_POST = $this->submission();
		$this->assertTrue( dx_process_landing_lead() );
		$box = $this->output( 'dx_lead_crm_box', $this->leads()[0] );
		$this->assertStringContainsString( 'אישור בתיבת סימון: „' . esc_html( dx_landing_consent_text() ) . '”', $box );

		$site = self::factory()->post->create( array( 'post_type' => 'dx_lead' ) );
		dx_lead_store_crm( $site, '' );
		$box = $this->output( 'dx_lead_crm_box', get_post( $site ) );
		$this->assertStringContainsString( 'הודעת הפרטיות הוצגה בטופס', $box, 'The site\'s own forms keep their record.' );
		$this->assertStringNotContainsString( 'אישור בתיבת סימון', $box );
	}

	public function test_the_form_carries_its_nonce_honeypot_and_source(): void {
		$this->go_to( get_permalink( $this->landing_page() ) );
		$hidden = $this->output( 'dx_landing_form_part', 'hidden' );

		$this->assertStringContainsString( 'name="action" value="dx_landing_lead"', $hidden );
		$this->assertStringContainsString( 'name="nonce"', $hidden );
		$this->assertStringContainsString( 'name="dx_hp"', $hidden );
		$this->assertStringContainsString( 'data-dx-utm', $hidden );
		$this->assertStringContainsString( 'data-dx-ref', $hidden );
		$this->assertStringContainsString( 'name="dx_source" value="' . esc_url( home_url( '/bdika/' ) ) . '"', $hidden );
	}

	public function test_the_landing_page_stays_out_of_search(): void {
		$page  = $this->landing_page();
		$other = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'אודות',
			)
		);

		$this->go_to( get_permalink( $page ) );
		$this->assertTrue( dx_is_landing() );
		$robots = apply_filters( 'wp_robots', array( 'max-image-preview' => 'large' ) );
		$this->assertTrue( $robots['noindex'] );
		$this->assertTrue( $robots['follow'] );
		$this->assertArrayNotHasKey( 'max-image-preview', $robots );
		$this->assertSame( dx_landing_description(), dx_meta_description() );

		$args = apply_filters( 'wp_sitemaps_posts_query_args', array(), 'page' );
		$this->assertContains( $page, $args['post__not_in'] );
		$this->assertNotContains( $other, $args['post__not_in'] );
		$this->assertSame( array(), apply_filters( 'wp_sitemaps_posts_query_args', array(), 'post' ) );

		$this->go_to( get_permalink( $other ) );
		$this->assertFalse( dx_is_landing() );
		$this->assertArrayNotHasKey( 'noindex', apply_filters( 'wp_robots', array() ) );
	}

	public function test_the_landing_page_loads_its_own_files_instead_of_the_sites(): void {
		$this->go_to( get_permalink( $this->landing_page() ) );
		dx_enqueue_assets();

		$this->assertTrue( wp_style_is( 'dx-landing', 'enqueued' ) );
		$this->assertTrue( wp_style_is( 'dx-landing-extra', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'dx-landing', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'dx-landing-form', 'enqueued' ) );
		$this->assertFalse( wp_style_is( 'dx-design', 'enqueued' ) );
		$this->assertFalse( wp_style_is( 'dx-style', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'dx-design', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'dx-forms', 'enqueued' ) );
		$this->assertStringEndsWith( '/assets/css/diromax-landing.css', wp_styles()->registered['dx-landing']->src, 'Served as delivered.' );
		$this->assertStringEndsWith( '/assets/js/diromax-landing.js', wp_scripts()->registered['dx-landing']->src, 'Served as delivered.' );
		$config = implode( '', (array) wp_scripts()->get_data( 'dx-landing-form', 'before' ) );
		$this->assertStringContainsString( wp_json_encode( esc_url_raw( dx_lead_nonce_url() ) ), $config, 'The nonce is fetched when the form is sent, for whoever sends it.' );
		$this->assertStringNotContainsString( wp_create_nonce( 'dx_lead' ), $config, 'No nonce in a page a full-page cache keeps.' );
	}

	/**
	 * The template's radio, checkbox and select values are the ones the
	 * server accepts, so a change to one shows up here.
	 */
	public function test_the_forms_choices_match_the_server_allowlists(): void {
		$html = (string) file_get_contents( get_template_directory() . '/template-parts/landing/10-check-form.php' );

		preg_match_all( '/name="ptype" value="([^"]+)"/', $html, $types );
		preg_match_all( '/name="has" value="([^"]+)"/', $html, $has );
		preg_match_all( '/<select class="fld" name="(\w+)">(.*?)<\/select>/s', $html, $selects, PREG_SET_ORDER );
		$options = array();
		foreach ( $selects as $select ) {
			preg_match_all( '/<option>([^<]+)<\/option>/', $select[2], $texts );
			$options[ $select[1] ] = $texts[1];
		}

		$this->assertSame( array_keys( dx_landing_property_types() ), $types[1] );
		$this->assertSame( array_keys( dx_landing_attachments() ), $has[1] );
		$this->assertSame( dx_landing_option_answers(), $options['option'] );
		$this->assertSame( dx_landing_when_answers(), $options['when'] );

		preg_match_all( '/name="(ptype|has)" value="(\w+)"[^>]*><span>([^<]+)<\/span>/', $html, $chips, PREG_SET_ORDER );
		$words = array();
		foreach ( $chips as $chip ) {
			$words[ $chip[1] ][ $chip[2] ] = $chip[3];
		}
		$this->assertSame( dx_landing_property_types(), $words['ptype'], 'The stored labels are the chips\' own words.' );
		$this->assertSame( dx_landing_attachments(), $words['has'], 'The stored labels are the chips\' own words.' );
	}

	/**
	 * A complete, valid submission.
	 *
	 * @return array<string,mixed>
	 */
	private function submission(): array {
		return array(
			'nonce'     => wp_create_nonce( 'dx_lead' ),
			'city'      => 'רמת גן',
			'street'    => 'ביאליק 40',
			'ptype'     => 'roof',
			'floor'     => '4',
			'floors'    => '5',
			'rooms'     => '3.5',
			'area'      => '90',
			'has'       => array( 'balcony', 'storage' ),
			'option'    => 'שכנים בבניין כבר הרחיבו',
			'name'      => 'אבי כהן',
			'phone'     => '054-1234567',
			'email'     => 'avi@example.org',
			'when'      => 'בחודשים הקרובים',
			'notes'     => 'יש כבר היתר לחדר על הגג',
			'consent'   => '1',
			'dx_source' => home_url( '/bdika/' ),
			'dx_utm'    => 'facebook / paid / bdika',
			'dx_ref'    => 'www.facebook.com',
		);
	}

	/**
	 * Stored leads, newest first.
	 *
	 * @return \WP_Post[]
	 */
	private function leads(): array {
		return get_posts(
			array(
				'post_type'   => 'dx_lead',
				'post_status' => 'any',
				'numberposts' => -1,
			)
		);
	}

	/**
	 * A published page on the landing template, at /bdika/.
	 *
	 * @return int
	 */
	private function landing_page(): int {
		$this->set_permalink_structure( '/%postname%/' );
		$id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'בדיקת פוטנציאל',
				'post_name'   => 'bdika',
			)
		);
		update_post_meta( $id, '_wp_page_template', DX_LANDING_TEMPLATE );
		delete_transient( 'dx_landing_ids' );

		return $id;
	}

	/**
	 * What a printing function prints.
	 *
	 * @param callable $printer Function.
	 * @param mixed    ...$args Its arguments.
	 * @return string
	 */
	private function output( callable $printer, ...$args ): string {
		ob_start();
		$printer( ...$args );

		return (string) ob_get_clean();
	}
}
