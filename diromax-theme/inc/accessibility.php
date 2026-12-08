<?php
/**
 * Accessibility: the toolbar, the statement page and its URL.
 *
 * The site targets WCAG 2.2 AA and Israeli Standard 5568 in its own markup
 * (semantic HTML, keyboard, focus, contrast, reduced motion). On top of that,
 * the accessibility toolbar is a Multi Digital default (standard 8.9.2-3):
 * text size, colour modes, readable font, links, headings, motion, reading
 * guide and keyboard focus, remembered in this browser and applied on every
 * page. It is a progressive enhancement: without JavaScript the launcher is
 * not shown and the page is complete. The statement says what was done and
 * how to report a barrier.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is the toolbar on? On by default; the Customizer can switch it off, which
 * needs an approved exception (standard 8.9.2).
 *
 * @return bool
 */
function dx_a11y_enabled() {
	return (bool) get_theme_mod( 'dx_a11y_toolbar', true );
}

/**
 * Toolbar toggles. The key becomes the class dx-a11y-{key} on <html>.
 *
 * @return array<string, array{label: string, group: string}>
 */
function dx_a11y_toggles() {
	return array(
		'contrast'  => array(
			'label' => __( 'ניגודיות גבוהה', 'diromax' ),
			'group' => 'view',
		),
		'invert'    => array(
			'label' => __( 'היפוך צבעים', 'diromax' ),
			'group' => 'view',
		),
		'grayscale' => array(
			'label' => __( 'גווני אפור', 'diromax' ),
			'group' => 'view',
		),
		'readable'  => array(
			'label' => __( 'גופן קריא', 'diromax' ),
			'group' => 'text',
		),
		'spacing'   => array(
			'label' => __( 'ריווח טקסט', 'diromax' ),
			'group' => 'text',
		),
		'links'     => array(
			'label' => __( 'הדגשת קישורים', 'diromax' ),
			'group' => 'text',
		),
		'underline' => array(
			'label' => __( 'קו תחתון לקישורים', 'diromax' ),
			'group' => 'text',
		),
		'headings'  => array(
			'label' => __( 'הדגשת כותרות', 'diromax' ),
			'group' => 'text',
		),
		'nomotion'  => array(
			'label' => __( 'עצירת אנימציות', 'diromax' ),
			'group' => 'nav',
		),
		'guide'     => array(
			'label' => __( 'סרגל קריאה', 'diromax' ),
			'group' => 'nav',
		),
		'kbd'       => array(
			'label' => __( 'סימון מוגבר למקלדת', 'diromax' ),
			'group' => 'nav',
		),
	);
}

/**
 * Group headings for the panel.
 *
 * @return array<string, string>
 */
function dx_a11y_groups() {
	return array(
		'view' => __( 'תצוגה וצבע', 'diromax' ),
		'text' => __( 'טקסט וקישורים', 'diromax' ),
		'nav'  => __( 'תנועה וניווט', 'diromax' ),
	);
}

/**
 * Apply the saved preferences before first paint, so nothing changes under
 * the visitor. Small enough to stay inline: no request, no blocking file.
 * Only known keys and a bounded scale are applied, and the scale never takes
 * the layout below 320 CSS pixels (as in a11y.js).
 *
 * @return void
 */
function dx_a11y_boot_script() {
	if ( ! dx_a11y_enabled() ) {
		return;
	}

	$keys = wp_json_encode( array_keys( dx_a11y_toggles() ) );
	$js   = '(function(){try{var s=localStorage.getItem("dxA11y");if(!s){return;}'
		. 'var p=JSON.parse(s),r=document.documentElement,k=' . $keys . ',n=parseFloat(p.scale);'
		. 'n=Math.min(n,Math.floor(window.innerWidth/32)/10);'
		. 'if(n>1&&n<=1.6){r.style.setProperty("--dx-a11y-scale",String(n));}'
		. 'if(p.flags&&p.flags.forEach){p.flags.forEach(function(f){if(k.indexOf(f)>-1){r.classList.add("dx-a11y-"+f);}});}'
		. '}catch(e){}})();';

	wp_print_inline_script_tag( $js, array( 'id' => 'dx-a11y-boot' ) );
}
add_action( 'wp_head', 'dx_a11y_boot_script', 2 );

/**
 * The toolbar script, deferred, on every front-end page while the toolbar is on.
 *
 * @return void
 */
function dx_a11y_script() {
	if ( ! dx_a11y_enabled() ) {
		return;
	}

	wp_enqueue_script(
		'dx-a11y',
		dx_asset_url( 'assets/js/a11y.min.js', 'assets/js/a11y.js' ),
		array(),
		dx_asset_version( 'assets/js/a11y.min.js', 'assets/js/a11y.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'dx_a11y_script' );

/**
 * Render the toolbar. Called from footer.php. The launcher stays hidden until
 * the script runs, so a page without JavaScript shows no dead button.
 *
 * @return void
 */
function dx_a11y_toolbar() {
	if ( ! dx_a11y_enabled() ) {
		return;
	}

	$groups    = dx_a11y_groups();
	$statement = dx_a11y_url();
	$by_group  = array_fill_keys( array_keys( $groups ), array() );

	foreach ( dx_a11y_toggles() as $key => $toggle ) {
		$by_group[ $toggle['group'] ][ $key ] = $toggle['label'];
	}
	?>
	<div class="dx-a11y" data-dx-a11y-root>
		<button type="button" class="dx-a11y__launch" aria-expanded="false" aria-controls="dx-a11y-panel" data-dx-a11y-launch hidden>
			<svg class="dx-a11y__icon" viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" focusable="false"><circle cx="12" cy="4.2" r="2.1" fill="currentColor"/><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M3.6 8.2h16.8M12 8.2v6.1M12 14.3l-3.4 6.5M12 14.3l3.4 6.5"/></svg>
			<span class="dx-sr-only"><?php esc_html_e( 'כלי נגישות', 'diromax' ); ?></span>
		</button>

		<div class="dx-a11y__panel" id="dx-a11y-panel" role="dialog" aria-modal="true" aria-labelledby="dx-a11y-title" hidden>
			<div class="dx-a11y__head">
				<h2 class="dx-a11y__title" id="dx-a11y-title"><?php esc_html_e( 'כלי נגישות', 'diromax' ); ?></h2>
				<button type="button" class="dx-a11y__close" data-dx-a11y-close>
					<span aria-hidden="true">✕</span>
					<span class="dx-sr-only"><?php esc_html_e( 'סגירת כלי הנגישות', 'diromax' ); ?></span>
				</button>
			</div>

			<div class="dx-a11y__group" role="group" aria-labelledby="dx-a11y-size">
				<h3 class="dx-a11y__gh" id="dx-a11y-size"><?php esc_html_e( 'גודל טקסט', 'diromax' ); ?></h3>
				<div class="dx-a11y__size">
					<button type="button" class="dx-a11y__step" data-dx-a11y-step="-1">
						<span aria-hidden="true">א−</span>
						<span class="dx-sr-only"><?php esc_html_e( 'הקטנת הטקסט', 'diromax' ); ?></span>
					</button>
					<output class="dx-a11y__val" data-dx-a11y-value aria-live="polite">100%</output>
					<button type="button" class="dx-a11y__step" data-dx-a11y-step="1">
						<span aria-hidden="true">א+</span>
						<span class="dx-sr-only"><?php esc_html_e( 'הגדלת הטקסט', 'diromax' ); ?></span>
					</button>
				</div>
			</div>

			<?php foreach ( $groups as $group_key => $group_label ) : ?>
				<div class="dx-a11y__group" role="group" aria-labelledby="dx-a11y-g-<?php echo esc_attr( $group_key ); ?>">
					<h3 class="dx-a11y__gh" id="dx-a11y-g-<?php echo esc_attr( $group_key ); ?>"><?php echo esc_html( $group_label ); ?></h3>
					<div class="dx-a11y__toggles">
						<?php foreach ( $by_group[ $group_key ] as $key => $label ) : ?>
							<button type="button" class="dx-a11y__toggle" aria-pressed="false" data-dx-a11y-toggle="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>

			<div class="dx-a11y__foot">
				<button type="button" class="dx-a11y__reset" data-dx-a11y-reset><?php esc_html_e( 'איפוס ההגדרות', 'diromax' ); ?></button>
				<?php if ( '' !== $statement ) : ?>
					<a class="dx-a11y__link" href="<?php echo esc_url( $statement ); ?>"><?php esc_html_e( 'הצהרת נגישות', 'diromax' ); ?></a>
				<?php endif; ?>
			</div>
		</div>

		<div class="dx-a11y__guide" data-dx-a11y-guide aria-hidden="true"></div>
	</div>
	<?php
}

/**
 * Permalink of the accessibility statement page, if one exists.
 *
 * @return string
 */
function dx_a11y_url() {
	$url = get_transient( 'dx_a11y_url' );

	if ( is_string( $url ) ) {
		return $url;
	}

	$pages = get_posts(
		array(
			'post_type'              => 'page',
			'posts_per_page'         => 1,
			'post_status'            => 'publish',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'meta_key'               => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'             => 'page-templates/template-accessibility.php', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);

	$url = $pages ? (string) get_permalink( $pages[0] ) : '';
	set_transient( 'dx_a11y_url', $url, DAY_IN_SECONDS );

	return $url;
}

/**
 * Statement page moves or appears — drop the cached URL.
 *
 * @return void
 */
function dx_flush_a11y_url() {
	delete_transient( 'dx_a11y_url' );
}
add_action( 'save_post_page', 'dx_flush_a11y_url' );
add_action( 'deleted_post', 'dx_flush_a11y_url' );

/**
 * Accessibility statement, in the structure Israeli regulation expects:
 * commitment, standard applied, what was done, known limits, and a named
 * contact route for reporting a barrier.
 *
 * Contact details are injected at render time from the Customizer, so the
 * statement can never drift from the real ones.
 *
 * @return array<int,array{h:string,p?:string[],l?:string[]}>
 */
function dx_a11y_statement() {
	return apply_filters(
		'dx_a11y_statement',
		array(
			array(
				'h' => 'המחויבות שלנו',
				'p' => array(
					'דירומקס רואה בנגישות האתר חלק מהשירות עצמו, ולא תוספת. אנחנו פועלים כדי שכל אדם — לרבות אנשים עם מוגבלות — יוכל לקרוא את התוכן, להבין מה אנחנו מציעים וליצור איתנו קשר, באופן עצמאי ובנוחות.',
					'האתר נבנה כך שהנגישות מוטמעת בקוד מהיסוד: מבנה סמנטי, ניווט מלא במקלדת ותמיכה בקוראי מסך — ולא שכבה שהולבשה בדיעבד.',
				),
			),
			array(
				'h' => 'התקן שלפיו הונגש האתר',
				'p' => array(
					'האתר הונגש בהתאם לתקן הישראלי ת"י 5568 ולהנחיות הבינלאומיות WCAG 2.2 ברמה AA, בהתאם לתקנות שוויון זכויות לאנשים עם מוגבלות (התאמות נגישות לשירות), התשע"ג-2013.',
				),
			),
			array(
				'h' => 'מה הונגש באתר',
				'l' => array(
					'מבנה HTML סמנטי עם היררכיית כותרות תקינה וכותרת ראשית אחת בכל עמוד.',
					'ניווט מלא באמצעות מקלדת בכל רכיבי האתר, כולל קישור "דלג לתוכן" בתחילת כל עמוד.',
					'סימון ברור וגלוי של מוקד המיקוד (Focus) בכל אלמנט אינטראקטיבי.',
					'תמיכה בקוראי מסך נפוצים: NVDA, JAWS, VoiceOver ו-TalkBack.',
					'טקסט חלופי לכל תמונה בעלת משמעות; תמונות דקורטיביות מוסתרות מקוראי מסך.',
					'תווית לכל שדה טופס, והכרזה לקוראי מסך על הודעות שגיאה ועל אישור השליחה.',
					'יחסי ניגודיות העומדים בדרישות התקן: 4.5:1 לטקסט רגיל ו-3:1 לטקסט גדול.',
					'טקסט הניתן להגדלה בכלי הדפדפן עד 200% בלי שהתוכן ייחתך או שהפריסה תישבר.',
					'סרגל נגישות בכל עמוד: הגדלת טקסט, ניגודיות גבוהה, היפוך צבעים, גווני אפור, גופן קריא, ריווח טקסט, הדגשת קישורים וכותרות, קו תחתון לקישורים, עצירת אנימציות, סרגל קריאה וסימון מוגבר לניווט במקלדת. ההגדרות נשמרות בדפדפן ומוחלות בכל עמוד.',
					'כיבוד העדפת המערכת להפחתת תנועה (prefers-reduced-motion): כשהיא מופעלת, האנימציות כבויות והעמוד מוצג סטטי. אין באתר תוכן מהבהב.',
					'תמיכה מלאה בכיווניות ימין־לשמאל (RTL) ובהתאמה למסכי מחשב, טאבלט ונייד.',
				),
			),
			array(
				'h' => 'מגבלות ידועות',
				'p' => array(
					'ייתכן שיימצאו באתר עמודים או רכיבים שטרם הונגשו במלואם, בעיקר בתכנים חדשים שנוספו לאחרונה או בתוכן צד שלישי שאינו בשליטתנו. אנחנו ממשיכים לבדוק ולתקן באופן שוטף.',
					'אם נתקלת ברכיב שאינו נגיש — נשמח שתדווח לנו. כל פנייה נבדקת, ואנחנו מטפלים בליקוי בהקדם האפשרי.',
				),
			),
			array(
				'h' => 'הסדרי נגישות בשירות עצמו',
				'p' => array(
					'מעבר לאתר, אנחנו זמינים בטלפון, בוואטסאפ ובדוא״ל. אם נוח לך לקבל את המידע בערוץ אחר — בשיחה, בכתב או בפגישה — אפשר לבקש ואנחנו נתאים את עצמנו.',
				),
			),
		)
	);
}
