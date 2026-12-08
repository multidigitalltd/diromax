<?php
/**
 * The theme's site copy (standard 15.1): every text has the design's text as
 * its default, the client edits it under "תוכן האתר", only administrators
 * with a valid form may save, the input is cleaned by field type, and every
 * save is logged.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Tests\Integration;

final class ThemeContentTest extends PortalTestCase {

	public function set_up(): void {
		parent::set_up();
		require_once get_template_directory() . '/inc/content-admin.php';
		delete_option( DX_CONTENT_OPTION );
		delete_option( DX_CONTENT_LOG_OPTION );
		add_filter( 'wp_redirect', array( $this, 'stop_at_redirect' ) );
		$_POST    = array();
		$_REQUEST = array();
	}

	public function tear_down(): void {
		$_POST    = array();
		$_REQUEST = array();
		remove_filter( 'wp_redirect', array( $this, 'stop_at_redirect' ) );
		delete_option( DX_CONTENT_OPTION );
		delete_option( DX_CONTENT_LOG_OPTION );
		parent::tear_down();
	}

	/**
	 * The save handler ends with a redirect and exit; stop it there.
	 *
	 * @param string $location Redirect target.
	 * @throws \RuntimeException Always, with the target as its message.
	 */
	public function stop_at_redirect( $location ): never {
		throw new \RuntimeException( 'redirect:' . $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- a test signal, never printed.
	}

	public function test_every_text_a_template_prints_has_a_default_and_every_default_is_printed(): void {
		$used = array();
		$dir  = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( get_template_directory(), \FilesystemIterator::SKIP_DOTS ) );

		foreach ( $dir as $file ) {
			if ( 'php' !== $file->getExtension() || str_contains( $file->getPathname(), '/inc/content' ) ) {
				continue;
			}
			preg_match_all( "/dx_(?:text|attr|content|content_text|content_list|rows)\\(\\s*'([a-z0-9]+\\.[a-z0-9_]+)'/", (string) file_get_contents( $file->getPathname() ), $found ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local template.
			$used = array_merge( $used, $found[1] );
		}

		$defined = array();
		foreach ( dx_content_schema() as $group => $tab ) {
			foreach ( array_keys( dx_content_defaults( $group ) ) as $field ) {
				$defined[] = $group . '.' . $field;
			}
		}

		$this->assertGreaterThan( 200, count( array_unique( $used ) ) );
		$this->assertSame( array(), array_values( array_diff( array_unique( $used ), $defined ) ), 'Every key a template reads has a default.' );
		$this->assertSame( array( 'faq.items' ), array_values( array_diff( $defined, $used ) ), 'Every default reaches the site (faq.items through dx_faq_items()).' );
	}

	public function test_every_field_has_a_label_a_known_type_and_a_default_of_that_type(): void {
		foreach ( dx_content_schema() as $group => $tab ) {
			$this->assertNotSame( '', $tab['label'] );

			foreach ( $tab['sections'] as $section ) {
				$this->assertNotSame( '', $section['label'] );

				foreach ( $section['fields'] as $key => $field ) {
					$where = $group . '.' . $key;
					$this->assertIsString( $field[0], $where );
					$this->assertNotSame( '', $field[0], $where );

					switch ( $field[1] ) {
						case 'text':
						case 'textarea':
							$this->assertIsString( $field[2], $where );
							$this->assertNotSame( '', trim( $field[2] ), $where );
							$this->assertSame( $field[2], sanitize_textarea_field( $field[2] ), $where . ' is stored as the editor would clean it.' );
							break;
						case 'list':
							$this->assertNotEmpty( $field[2], $where );
							$this->assertContainsOnly( 'string', $field[2], true, $where );
							break;
						case 'rows':
							$this->assertNotEmpty( $field[2], $where );
							foreach ( $field[2] as $row ) {
								$this->assertSame( array_keys( $field[3] ), array_keys( $row ), $where );
							}
							break;
						default:
							$this->fail( $where . ' has an unknown type ' . $field[1] );
					}
				}
			}
		}
	}

	public function test_the_design_text_is_the_default_and_the_clients_text_is_escaped(): void {
		$this->assertSame( 'לנכס שלך יש זכויות', dx_content( 'home.hero_1' ) );
		$this->assertSame( '', dx_content( 'home.no_such_field' ) );
		$this->assertSame( '', dx_content( 'no-dot' ) );
		$this->assertCount( 11, dx_faq_items() );
		$this->assertSame( 'דירה בבניין', dx_property_types()[0] );

		update_option( DX_CONTENT_OPTION, array( 'home' => array( 'hero_1' => '<b>"גג" & חצר</b>' ) ) );

		ob_start();
		dx_text( 'home.hero_1' );
		dx_attr( 'home.hero_1' );
		$out = (string) ob_get_clean();

		$this->assertSame( '&lt;b&gt;&quot;גג&quot; &amp; חצר&lt;/b&gt;&lt;b&gt;&quot;גג&quot; &amp; חצר&lt;/b&gt;', $out );
		$this->assertSame( 'שאתה לא מנצל.', dx_content( 'home.hero_2' ), 'The other texts keep the design.' );
	}

	public function test_a_change_shows_in_the_same_request(): void {
		$this->assertSame( 'לנכס שלך יש זכויות', dx_content( 'home.hero_1' ) );

		update_option( DX_CONTENT_OPTION, array( 'home' => array( 'hero_1' => 'ראשון' ) ) );
		$this->assertSame( 'ראשון', dx_content( 'home.hero_1' ) );

		update_option( DX_CONTENT_OPTION, array( 'home' => array( 'hero_1' => 'שני' ) ) );
		$this->assertSame( 'שני', dx_content( 'home.hero_1' ) );

		delete_option( DX_CONTENT_OPTION );
		$this->assertSame( 'לנכס שלך יש זכויות', dx_content( 'home.hero_1' ) );
	}

	public function test_an_administrator_saves_only_what_changed_cleaned_by_type(): void {
		$admin = $this->admin();
		wp_set_current_user( $admin );
		$this->post(
			'home',
			array(
				'hero_1'      => '<b>לנכס שלך יש עוד קומה</b>',
				'hero_2'      => 'שאתה לא מנצל.',
				'hero_3'      => '   ',
				'form_types'  => "דירה בבניין\n\n<i>מבנה תעשייה</i>\r\nאחר\n",
				'faq_items'   => array(
					array(
						'q' => 'שאלה <script>alert(1)</script>?',
						'a' => "תשובה\nבשתי שורות",
					),
					array(
						'q' => '',
						'a' => '',
					),
				),
				'not_a_field' => 'x',
			)
		);

		$this->assertSame( 'redirect:' . admin_url( 'admin.php?page=dx-content&tab=home&dx_status=saved' ), $this->save() );
		$this->assertSame(
			array(
				'home' => array(
					'hero_1'     => 'לנכס שלך יש עוד קומה',
					'faq_items'  => array(
						array(
							'q' => 'שאלה ?',
							'a' => "תשובה\nבשתי שורות",
						),
					),
					'form_types' => array( 'דירה בבניין', 'מבנה תעשייה', 'אחר' ),
				),
			),
			get_option( DX_CONTENT_OPTION )
		);

		$log = get_option( DX_CONTENT_LOG_OPTION );
		$this->assertSame( $admin, $log[0]['user'] );
		$this->assertSame( 'save', $log[0]['action'] );
		$this->assertSame( array( 'hero_1', 'faq_items', 'form_types' ), $log[0]['fields'] );
	}

	public function test_the_form_accepts_exactly_the_options_the_client_set(): void {
		update_option( DX_CONTENT_OPTION, array( 'home' => array( 'form_types' => array( 'מבנה תעשייה', 'אחר' ) ) ) );

		$this->assertSame( 'מבנה תעשייה', dx_lead_choice( 'מבנה תעשייה', dx_property_types() ) );
		$this->assertSame( '', dx_lead_choice( 'דירה בבניין', dx_property_types() ), 'A removed option is refused.' );
		$this->assertSame( 'משהו אחר', dx_lead_choice( 'משהו אחר', dx_contact_subjects() ), 'The other list keeps the design.' );
	}

	public function test_an_empty_list_or_text_returns_to_the_design(): void {
		wp_set_current_user( $this->admin() );
		update_option(
			DX_CONTENT_OPTION,
			array(
				'contact' => array(
					's1_1'     => 'ישן',
					'subjects' => array( 'א' ),
				),
			)
		);

		$this->post(
			'contact',
			array(
				's1_1'     => '',
				'subjects' => "\n \n",
			)
		);
		$this->save();

		$this->assertFalse( get_option( DX_CONTENT_OPTION ) );
		$this->assertSame( 'נתחיל בשיחה על הנכס שלך.', dx_content( 'contact.s1_1' ) );
		$this->assertCount( 7, dx_contact_subjects() );
	}

	public function test_reset_returns_a_tab_to_the_design_and_is_logged(): void {
		wp_set_current_user( $this->admin() );
		update_option(
			DX_CONTENT_OPTION,
			array(
				'home' => array( 'hero_1' => 'שונה' ),
				'faq'  => array( 's1_1' => 'שונה' ),
			)
		);

		$this->post( 'home', array( 'hero_1' => 'נשלח עם האיפוס' ) );
		$_POST['dx_reset'] = '1';

		$this->assertStringContainsString( 'dx_status=reset', $this->save() );
		$this->assertSame( array( 'faq' => array( 's1_1' => 'שונה' ) ), get_option( DX_CONTENT_OPTION ) );
		$this->assertSame( 'reset', get_option( DX_CONTENT_LOG_OPTION )[0]['action'] );
	}

	public function test_without_the_capability_nothing_is_saved_or_shown(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->post( 'home', array( 'hero_1' => 'פריצה' ) );

		$this->assertDies( 'dx_content_save', 'אין לך הרשאה' );
		$this->assertDies( 'dx_content_screen', 'אין לך הרשאה' );

		wp_set_current_user( $this->manager() );
		$this->assertDies( 'dx_content_save', 'אין לך הרשאה' );

		$this->assertFalse( get_option( DX_CONTENT_OPTION ) );
		$this->assertFalse( get_option( DX_CONTENT_LOG_OPTION ) );
	}

	public function test_a_forged_nonce_or_an_unknown_tab_is_refused(): void {
		wp_set_current_user( $this->admin() );

		$this->post( 'home', array( 'hero_1' => 'זיוף' ) );
		$other                = wp_create_nonce( 'dx_content_faq' );
		$_POST['_wpnonce']    = $other;
		$_REQUEST['_wpnonce'] = $other;
		$this->assertDies( 'dx_content_save' );

		$this->post( 'nope', array() );
		$this->assertDies( 'dx_content_save', 'מקטע לא מוכר' );

		$this->assertFalse( get_option( DX_CONTENT_OPTION ) );
	}

	public function test_the_screen_shows_each_tab_with_a_nonce_and_the_design_text(): void {
		wp_set_current_user( $this->admin() );
		update_option( DX_CONTENT_OPTION, array( 'faq' => array( 's1_1' => 'כותרת חדשה' ) ) );
		$_GET['tab'] = 'faq';

		ob_start();
		dx_content_screen();
		$html = (string) ob_get_clean();
		unset( $_GET['tab'] );

		$this->assertSame( 6, substr_count( $html, '<a class="nav-tab' ) );
		$this->assertStringContainsString( 'name="dx_group" value="faq"', $html );
		$this->assertStringContainsString( 'name="_wpnonce" value="' . wp_create_nonce( 'dx_content_faq' ) . '"', $html );
		$this->assertStringContainsString( 'value="כותרת חדשה"', $html );
		$this->assertStringContainsString( 'הטקסט המקורי: כל מה שבעל נכס צריך לדעת לפני שמתחילים.', $html );
		$this->assertSame( 11, substr_count( $html, 'name="dx[items][' ) / 2 );
	}

	/**
	 * Fill the form of a tab, with its nonce.
	 *
	 * @param string               $group  Tab.
	 * @param array<string, mixed> $fields Field values.
	 */
	private function post( string $group, array $fields ): void {
		$form     = array(
			'action'           => 'dx_save_content',
			'dx_group'         => $group,
			'_wpnonce'         => wp_create_nonce( 'dx_content_' . $group ),
			'_wp_http_referer' => '/wp-admin/admin.php?page=dx-content',
			'dx'               => wp_slash( $fields ),
		);
		$_POST    = $form;
		$_REQUEST = $form;
	}

	/**
	 * Run the save handler up to its redirect.
	 *
	 * @return string The redirect, as "redirect:URL".
	 */
	private function save(): string {
		try {
			dx_content_save();
		} catch ( \RuntimeException $redirect ) {
			return $redirect->getMessage();
		}

		$this->fail( 'The handler ends with a redirect.' );
	}

	/**
	 * The callback must stop with wp_die().
	 *
	 * @param callable $callback Handler or screen.
	 * @param string   $message  Text the refusal contains.
	 */
	private function assertDies( callable $callback, string $message = '' ): void {
		ob_start();
		try {
			$callback();
			$this->fail( 'Expected a refusal.' );
		} catch ( \WPDieException $error ) {
			$this->assertStringContainsString( $message, $error->getMessage() );
		} finally {
			ob_end_clean();
		}
	}
}
