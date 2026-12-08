<?php
/**
 * Accessibility: the statement page and its URL.
 *
 * The site targets WCAG 2.2 AA and Israeli Standard 5568 in its own markup
 * (semantic HTML, keyboard, focus, contrast, reduced motion), so there is no
 * overlay toolbar. The statement says what was done and how to report a
 * barrier.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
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
