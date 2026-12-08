<?php
/**
 * Broker page (tivuch).
 *
 * Markup copied from the approved design (Diromax v4, tivuch.html). Only links,
 * contact details, asset paths and the form plumbing are PHP.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
		<section class="sec" style="padding-top:clamp(48px,6.4vw,104px);padding-bottom:clamp(44px,5.4vw,80px)">
			<div class="dots" aria-hidden="true"></div>
			<div class="wrap">
				<h1 class="h1 rv" style="max-width:16ch;margin-bottom:clamp(22px,3vw,36px)">
					מתווך שיודע מה הנכס יכול להיות שווה.
				</h1>
				<p class="lead rv d1" style="max-width:50ch">
					אנחנו מוכרים וקונים נכסים כל יום — ובודקים אותם בעין של יזם.
				</p>
			</div>
		</section>
		<section class="sec" style="padding-top:0">
			<div class="wrap">
				<div class="dx-grid">
					<div class="s4 card rv">
						<div class="ico" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><path d="M4 11 L12 4 l8 7"></path><path d="M6 10 V20 H18 V10"></path></svg></div>
						<h3 class="h3" style="font-size:24px">מכירת נכס</h3>
						<p class="body">תמחור לפי נתוני שוק אמיתיים, שיווק ממוקד וניהול המשא ומתן עד החתימה.</p>
					</div>
					<div class="s4 card rv">
						<div class="ico" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="M16 16 L20.5 20.5"></path></svg></div>
						<h3 class="h3" style="font-size:24px">איתור נכס לקנייה</h3>
						<p class="body">מחפשים לפי מה שאתה צריך — כולל נכסים עם פוטנציאל השבחה שאחרים מפספסים.</p>
					</div>
					<div class="s4 card rv">
						<div class="ico ico-o" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><path d="M3 17 l6 -6 l4 4 l8 -8"></path><path d="M15 7 h6 v6"></path></svg></div>
						<h3 class="h3" style="font-size:24px">השבחה לפני מכירה</h3>
						<p class="body">קודם משביחים את הנכס, ואז מוכרים אותו בשווי החדש.</p>
					</div>
				</div>
			</div>
		</section>
		<section class="sec" style="padding-top:0;padding-bottom:0">
			<div class="wrap sc">
				<div class="cta dk cta-in" style="display:flex;flex-wrap:wrap;gap:28px clamp(28px,4vw,64px);align-items:center;justify-content:space-between">
					<p class="rv" style="font-family:'Anomalia','Ploni Round',sans-serif;font-size:clamp(24px,3.2vw,46px);font-weight:800;line-height:1.15;letter-spacing:-0.015em;max-width:22ch">
						לפני שאתה מוכן למכור — תן לנו לבדוק אם כדאי קודם להשביח.
					</p>
					<a href="<?php echo esc_url( dx_view_url( 'improve' ) ); ?>" class="btn btn-o">לעמוד השבחת נכסים</a>
				</div>
			</div>
		</section>
