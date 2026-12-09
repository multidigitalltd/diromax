<?php
/**
 * Landing page: The check form sheet: three steps and the "sent" panel (docs: handoff-landing/docs/FORM.md).
 *
 * Markup copied from the approved landing page (handoff-landing/reference/site/landing.html).
 * Only file paths and contact details come from the theme. Added (inc/landing.php):
 * the step and the thank-you state a submission without JavaScript came back
 * to, the form's action, hidden fields (nonce, honeypot, source, campaign),
 * the consent checkbox (standard 5.2.2), Turnstile and the error line, and
 * the privacy policy link in the note.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
	<!-- ===== גיליון הבדיקה ===== -->
	<div class="l2-sheet" id="check" role="dialog" aria-modal="true" aria-label="בדיקת פוטנציאל השבחה">
		<div class="l2-back" data-lp-close></div>
		<div class="l2-panel" data-step="<?php echo esc_attr( dx_landing_step() ); ?>"<?php dx_landing_done_attr(); ?>>
			<button type="button" class="l2-x" data-lp-close aria-label="סגירה">×</button>
			<div class="l2-side dk">
				<div class="l2-side-t">בדיקת פוטנציאל השבחה<span>חינם · בלי התחייבות</span></div>
				<svg class="l2-bld" viewBox="0 0 240 262" aria-hidden="true">
					<path class="gh" d="M45 180 H195 V236 M45 236 V180 M45 124 H195 V180 M45 180 V124 M45 68 H195 V124 M45 124 V68 M45 12 H195 V68 M45 68 V12"></path>
					<g class="fl f1"><rect x="45" y="180" width="150" height="56"></rect><path class="fw" d="M66 196 h26 v22 h-26 Z M148 196 h26 v22 h-26 Z M108 236 v-30 h24 v30"></path></g>
					<g class="fl f2"><rect x="45" y="124" width="150" height="56"></rect><path class="fw" d="M66 140 h26 v22 h-26 Z M148 140 h26 v22 h-26 Z M108 140 h24 v22 h-24 Z"></path></g>
					<g class="fl f3"><rect x="45" y="68" width="150" height="56"></rect><path class="fw" d="M66 84 h26 v22 h-26 Z M148 84 h26 v22 h-26 Z M108 84 h24 v22 h-24 Z"></path></g>
					<g class="fl ft"><rect x="45" y="12" width="150" height="56" rx="3"></rect><path class="fw" d="M92 40 l18 16 l34 -30" style="stroke-width:5"></path></g>
					<path class="gd" d="M18 236 H222"></path>
				</svg>
				<div class="l2-cap">
					<b class="c1">הכתובת</b><b class="c2">פרטי הדירה</b><b class="c3">לאן לשלוח</b><b class="c4">נשלח. מתחילים לבדוק.</b>
					<span class="c1">שלב 1 מתוך 3</span><span class="c2">שלב 2 מתוך 3</span><span class="c3">שלב 3 מתוך 3</span>
				</div>
			</div>
			<div class="l2-main">
						<form class="lp-form" data-step="<?php echo esc_attr( dx_landing_step() ); ?>" novalidate data-lp-form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php dx_landing_form_part( 'hidden' ); ?>
							<fieldset class="fs" data-s="1">
								<legend>איפה הדירה?</legend>
								<label><span class="lab">עיר</span><input class="fld" type="text" name="city" autocomplete="address-level2" required></label>
								<label><span class="lab">רחוב ומספר בית</span><input class="fld" type="text" name="street" autocomplete="address-line1" required></label>
							</fieldset>

							<fieldset class="fs" data-s="2">
								<legend>ספרו לנו על הדירה</legend>
								<div>
									<span class="lab">סוג הנכס</span>
									<div class="lp-chips">
										<label class="lp-chip"><input type="radio" name="ptype" value="apartment" checked><span>דירה בבניין</span></label>
										<label class="lp-chip"><input type="radio" name="ptype" value="roof"><span>דירת גג</span></label>
										<label class="lp-chip"><input type="radio" name="ptype" value="garden"><span>דירת גן</span></label>
										<label class="lp-chip"><input type="radio" name="ptype" value="house"><span>בית פרטי</span></label>
										<label class="lp-chip"><input type="radio" name="ptype" value="other"><span>אחר</span></label>
									</div>
								</div>
								<div class="lp-row4">
									<label><span class="lab">קומה</span><input class="fld" type="text" name="floor" inputmode="numeric"></label>
									<label><span class="lab">מתוך</span><input class="fld" type="text" name="floors" inputmode="numeric" placeholder="קומות"></label>
									<label><span class="lab">חדרים</span><input class="fld" type="text" name="rooms" inputmode="decimal"></label>
									<label><span class="lab">מ״ר <i>(בערך)</i></span><input class="fld" type="text" name="area" inputmode="numeric"></label>
								</div>
								<div>
									<span class="lab">מה צמוד לדירה? <i>(אפשר לסמן כמה)</i></span>
									<div class="lp-chips">
										<label class="lp-chip"><input type="checkbox" name="has" value="balcony"><span>מרפסת</span></label>
										<label class="lp-chip"><input type="checkbox" name="has" value="roof"><span>גג</span></label>
										<label class="lp-chip"><input type="checkbox" name="has" value="yard"><span>חצר</span></label>
										<label class="lp-chip"><input type="checkbox" name="has" value="storage"><span>מחסן</span></label>
										<label class="lp-chip"><input type="checkbox" name="has" value="parking"><span>חניה</span></label>
									</div>
								</div>
								<label><span class="lab">מה ידוע לכם על אפשרות ההרחבה?</span>
									<select class="fld" name="option">
										<option>לא יודעים. בשביל זה הבדיקה</option>
										<option>שכנים בבניין כבר הרחיבו</option>
										<option>יש היתר או תוכנית מאושרת</option>
										<option>אמרו לנו שאפשר, לא בדקנו</option>
									</select>
								</label>
							</fieldset>

							<fieldset class="fs" data-s="3">
								<legend>לאן לשלוח את הדוח?</legend>
								<div class="lp-row">
									<label><span class="lab">שם מלא</span><input class="fld" type="text" name="name" autocomplete="name" required></label>
									<label><span class="lab">טלפון</span><input class="fld" type="tel" name="phone" autocomplete="tel" inputmode="tel" required></label>
								</div>
								<label><span class="lab">מייל</span><input class="fld" type="email" name="email" autocomplete="email" required style="direction:ltr;text-align:right"></label>
								<label><span class="lab">מתי אתם מתכננים למכור?</span>
									<select class="fld" name="when">
										<option>הדירה כבר מפורסמת למכירה</option>
										<option>בחודשים הקרובים</option>
										<option>בשנה הקרובה</option>
										<option>עוד לא החלטנו</option>
									</select>
								</label>
								<label><span class="lab">משהו שחשוב שנדע? <i>(לא חובה)</i></span><textarea class="fld" name="notes" rows="2" style="resize:vertical"></textarea></label>
								<label class="lp-consent"><input type="checkbox" name="consent" value="1" required><span><?php echo esc_html( dx_landing_consent_text() ); ?></span></label>
							</fieldset>

							<?php dx_landing_form_part( 'footer' ); ?>
							<div class="lp-nav">
								<button type="button" class="lp-back" data-lp-back>חזרה</button>
								<button type="button" class="btn btn-o lp-next" data-lp-next>המשך</button>
								<button type="submit" class="btn btn-o lp-send">שלחו לי את הבדיקה</button>
							</div>
							<p class="lp-note">הבדיקה חינם. הפרטים נשמרים אצלנו בלבד ומשמשים לבדיקה וליצירת קשר בנוגע לנכס.<?php dx_landing_privacy_link(); ?></p>
						</form>
				<div class="lp-done" aria-live="polite">
					<div class="lp-done-i"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4.5 10.5 l3.6 3.6 L15.5 6.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path></svg></div>
					<h3>קיבלנו. מתחילים לבדוק.</h3>
					<p>נבדוק את פוטנציאל ההשבחה של הדירה ונשלח אליכם את הדוח.</p>
					<a class="ct-wa" href="<?php echo esc_url( dx_wa_url() ); ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 3.2c-5.1 0-9.2 3.6-9.2 8 0 2.3 1.1 4.4 2.9 5.8-.1 1.3-.6 2.5-1.5 3.6 2-.1 3.7-.8 5-1.8.9.25 1.8.4 2.8.4 5.1 0 9.2-3.6 9.2-8s-4.1-8-9.2-8z"></path><circle cx="8" cy="11.3" r="1.2"></circle><circle cx="12" cy="11.3" r="1.2"></circle><circle cx="16" cy="11.3" r="1.2"></circle></svg><span>יש שאלה בינתיים? דברו איתנו</span></a>
				</div>
			</div>
		</div>
	</div>
