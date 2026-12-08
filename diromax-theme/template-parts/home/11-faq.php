<?php
/**
 * Home page, section 11-faq.
 *
 * Markup copied from the approved design (Diromax v4, index.html). Only links,
 * contact details, asset paths and the form plumbing are PHP.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
		<section class="sec" style="padding-top:0">
			<div class="wrap">
				<div class="dx-grid" style="gap:clamp(28px,3vw,48px) clamp(20px,3.4vw,56px)">
					<div class="s5 dx-sticky">
						<h2 class="rv" style="font-size:clamp(30px,3.8vw,54px);font-weight:800;line-height:1.06;letter-spacing:-0.02em;margin-bottom:28px">מה שבעלי נכסים שואלים אותנו קודם.</h2>
						<a href="<?php echo esc_url( dx_view_url( 'faq' ) ); ?>" class="btn btn-g">לכל השאלות והתשובות</a>
					</div>
					<div class="s7" style="border-top:1px solid var(--line)">
						<details class="qa rv">
							<summary>כמה זמן לוקח תהליך השבחה?<span class="plus">+</span></summary>
							<p>תלוי במסלול ובוועדה המקומית. בסוף שלב הבדיקה תקבל לוח זמנים מוערך לפי הנכס שלך — ולא הבטחה כללית.</p>
						</details>
						<details class="qa rv">
							<summary>הבדיקה הראשונית עולה כסף?<span class="plus">+</span></summary>
							<p>לא. השיחה הראשונה ובדיקת הפוטנציאל הראשונית הן ללא עלות וללא התחייבות.</p>
						</details>
						<details class="qa rv">
							<summary>אני חייב למכור בסוף?<span class="plus">+</span></summary>
							<p>לא. אפשר להשביח כדי למכור, להשכיר או להשאיר לילדים — התוכנית נבנית לפי המטרה שלך.</p>
						</details>
						<details class="qa rv">
							<summary>מה אם השכנים מתנגדים?<span class="plus">+</span></summary>
							<p>זה חלק מהעבודה שלנו ולא הבעיה שלך. אנחנו יושבים עם השכנים ומנהלים את ההחתמה.</p>
						</details>
					</div>
				</div>
			</div>
		</section>
