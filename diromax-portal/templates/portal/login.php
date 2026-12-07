<?php
/**
 * Portal: sign-in.
 *
 * States: form, sent, confirm, invalid, expired, captcha.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed> $view
 */

declare( strict_types = 1 );

use Diromax\Portal\Portal\Router;
use Diromax\Portal\Security\Turnstile;

defined( 'ABSPATH' ) || exit;

$state = (string) ( $view['state'] ?? 'form' );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display flag.
$signed_out = isset( $_GET['out'] );
?>
<section class="dxp-auth" aria-labelledby="dxp-auth-title">
	<div class="dxp-wrap dxp-auth__in">
		<p class="dxp-eyebrow"><span class="dxp-dot" aria-hidden="true"></span><?php esc_html_e( 'אזור אישי', 'diromax-portal' ); ?></p>

		<?php if ( 'sent' === $state ) : ?>
			<h1 id="dxp-auth-title"><?php esc_html_e( 'בדקו את תיבת הדואר', 'diromax-portal' ); ?></h1>
			<p class="dxp-lead" role="status"><?php esc_html_e( 'אם הכתובת רשומה אצלנו, נשלח אליה עכשיו קישור כניסה. הקישור תקף ל-15 דקות ולשימוש אחד.', 'diromax-portal' ); ?></p>
			<p class="dxp-note"><?php esc_html_e( 'לא הגיע מייל בתוך כמה דקות? כדאי לבדוק בתיקיית הספאם, או לפנות למנהל הפרויקט.', 'diromax-portal' ); ?></p>
			<p><a class="dxp-btn" href="<?php echo esc_url( Router::login_url() ); ?>"><?php esc_html_e( 'שליחה לכתובת אחרת', 'diromax-portal' ); ?></a></p>

		<?php elseif ( 'confirm' === $state ) : ?>
			<h1 id="dxp-auth-title"><?php esc_html_e( 'כניסה לאזור האישי', 'diromax-portal' ); ?></h1>
			<p class="dxp-lead"><?php esc_html_e( 'הקישור תקין. לחיצה על הכפתור מכניסה אותך לאזור האישי.', 'diromax-portal' ); ?></p>
			<form class="dxp-form" method="post" action="<?php echo esc_url( Router::login_url() ); ?>">
				<input type="hidden" name="dx_step" value="confirm">
				<input type="hidden" name="t" value="<?php echo esc_attr( (string) $view['token'] ); ?>">
				<?php wp_nonce_field( 'dx_portal_confirm', '_dx_nonce', false ); ?>
				<p class="dxp-check">
					<input type="checkbox" id="dxp-remember" name="remember" value="1">
					<label for="dxp-remember"><?php esc_html_e( 'להישאר מחובר במכשיר הזה ל-14 יום', 'diromax-portal' ); ?></label>
				</p>
				<button type="submit" class="dxp-btn dxp-btn--orange"><?php esc_html_e( 'כניסה', 'diromax-portal' ); ?></button>
			</form>

		<?php elseif ( 'code' === $state ) : ?>
			<h1 id="dxp-auth-title"><?php esc_html_e( 'קוד הכניסה מהמייל', 'diromax-portal' ); ?></h1>
			<?php if ( '' !== (string) ( $view['code_error'] ?? '' ) ) : ?>
				<p class="dxp-alert" role="alert" id="dxp-code-err"><?php echo esc_html( (string) $view['code_error'] ); ?></p>
			<?php else : ?>
				<p class="dxp-lead" role="status">
					<?php
					/* translators: %s: masked email address. */
					echo esc_html( sprintf( __( 'הסיסמה נכונה. לאבטחה, שלחנו קוד בן 6 ספרות אל %s. הוא תקף ל-10 דקות.', 'diromax-portal' ), (string) ( $view['masked'] ?? '' ) ) );
					?>
				</p>
			<?php endif; ?>
			<form class="dxp-form" method="post" action="<?php echo esc_url( Router::login_url() ); ?>">
				<input type="hidden" name="dx_step" value="code">
				<input type="hidden" name="dx_challenge" value="<?php echo esc_attr( (string) $view['challenge'] ); ?>">
				<?php wp_nonce_field( 'dx_portal_login_code', '_dx_nonce', false ); ?>
				<p class="dxp-field">
					<label for="dxp-code"><?php esc_html_e( 'הקוד', 'diromax-portal' ); ?></label>
					<input type="text" id="dxp-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" dir="ltr" required<?php echo '' !== (string) ( $view['code_error'] ?? '' ) ? ' aria-invalid="true" aria-describedby="dxp-code-err"' : ''; ?>>
				</p>
				<button type="submit" class="dxp-btn dxp-btn--orange"><?php esc_html_e( 'כניסה', 'diromax-portal' ); ?></button>
			</form>
			<form method="post" action="<?php echo esc_url( Router::login_url() ); ?>">
				<input type="hidden" name="dx_step" value="code_resend">
				<input type="hidden" name="dx_challenge" value="<?php echo esc_attr( (string) $view['challenge'] ); ?>">
				<?php wp_nonce_field( 'dx_portal_login_code', '_dx_nonce', false ); ?>
				<p class="dxp-note"><button type="submit" class="dxp-linkbtn"><?php esc_html_e( 'לא הגיע? שליחת קוד חדש', 'diromax-portal' ); ?></button></p>
			</form>

		<?php else : ?>
			<h1 id="dxp-auth-title"><?php esc_html_e( 'כניסה לאזור האישי', 'diromax-portal' ); ?></h1>

			<?php if ( 'password_failed' === $state ) : ?>
				<p class="dxp-alert" role="alert"><?php esc_html_e( 'כתובת המייל או הסיסמה לא נכונות. אפשר גם לבקש קישור כניסה למייל.', 'diromax-portal' ); ?></p>
			<?php elseif ( 'invalid' === $state ) : ?>
				<p class="dxp-alert" role="alert"><?php esc_html_e( 'הקישור פג תוקף או שכבר נעשה בו שימוש. אפשר לבקש קישור חדש כאן.', 'diromax-portal' ); ?></p>
			<?php elseif ( 'expired' === $state ) : ?>
				<p class="dxp-alert" role="alert"><?php esc_html_e( 'פג תוקף הטופס. אפשר לנסות שוב.', 'diromax-portal' ); ?></p>
			<?php elseif ( 'code_expired' === $state ) : ?>
				<p class="dxp-alert" role="alert"><?php esc_html_e( 'הקוד פג או שהוזן שגוי יותר מדי פעמים. נכנסים שוב, ונשלח קוד חדש.', 'diromax-portal' ); ?></p>
			<?php elseif ( 'captcha' === $state ) : ?>
				<p class="dxp-alert" role="alert"><?php esc_html_e( 'לא הצלחנו לאמת שהבקשה נשלחה מדפדפן. אפשר לנסות שוב.', 'diromax-portal' ); ?></p>
			<?php elseif ( $signed_out ) : ?>
				<p class="dxp-ok" role="status"><?php esc_html_e( 'יצאת מהאזור האישי.', 'diromax-portal' ); ?></p>
			<?php endif; ?>

			<p class="dxp-lead"><?php esc_html_e( 'בלי סיסמה: מזינים את כתובת הדוא״ל שרשומה בתיק, ומקבלים קישור כניסה חד-פעמי.', 'diromax-portal' ); ?></p>

			<form class="dxp-form" method="post" action="<?php echo esc_url( Router::login_url() ); ?>" novalidate>
				<input type="hidden" name="dx_step" value="request">
				<?php wp_nonce_field( 'dx_portal_login', '_dx_nonce', false ); ?>
				<p class="dxp-field">
					<label for="dxp-email"><?php esc_html_e( 'כתובת דוא״ל', 'diromax-portal' ); ?></label>
					<input type="email" id="dxp-email" name="email" required autocomplete="email" inputmode="email" dir="ltr" maxlength="190">
				</p>
				<p class="dxp-hp" aria-hidden="true">
					<label for="dxp-website"><?php esc_html_e( 'לא למילוי', 'diromax-portal' ); ?></label>
					<input type="text" id="dxp-website" name="dx_website" tabindex="-1" autocomplete="off">
				</p>
				<?php if ( Turnstile::enabled() ) : ?>
					<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( Turnstile::site_key() ); ?>" data-action="<?php echo esc_attr( Turnstile::ACTION ); ?>" data-language="he"></div>
				<?php endif; ?>
				<button type="submit" class="dxp-btn dxp-btn--orange"><?php esc_html_e( 'שלחו לי קישור כניסה', 'diromax-portal' ); ?></button>
			</form>
			<p class="dxp-note"><?php esc_html_e( 'הכתובת משמשת רק לכניסה ולעדכונים על התיק.', 'diromax-portal' ); ?></p>

			<details class="dxp-alt"<?php echo 'password_failed' === $state ? ' open' : ''; ?>>
				<summary><?php esc_html_e( 'כניסה עם סיסמה', 'diromax-portal' ); ?></summary>
				<p class="dxp-note"><?php esc_html_e( 'למי שקבע סיסמה בעמוד "החשבון שלי". שכחת? אפשר תמיד להיכנס עם קישור למייל.', 'diromax-portal' ); ?></p>
				<form class="dxp-form" method="post" action="<?php echo esc_url( Router::login_url() ); ?>">
					<input type="hidden" name="dx_step" value="password">
					<?php wp_nonce_field( 'dx_portal_password_login', '_dx_nonce', false ); ?>
					<p class="dxp-field">
						<label for="dxp-pw-email"><?php esc_html_e( 'כתובת דוא״ל', 'diromax-portal' ); ?></label>
						<input type="email" id="dxp-pw-email" name="email" required autocomplete="username" inputmode="email" dir="ltr" maxlength="190" value="<?php echo esc_attr( (string) ( $view['email'] ?? '' ) ); ?>">
					</p>
					<p class="dxp-field">
						<label for="dxp-pw"><?php esc_html_e( 'סיסמה', 'diromax-portal' ); ?></label>
						<input type="password" id="dxp-pw" name="password" required autocomplete="current-password" dir="ltr" maxlength="200">
						<button type="button" class="dxp-reveal" data-dxp-reveal="dxp-pw" data-dxp-show="<?php esc_attr_e( 'הצג סיסמה', 'diromax-portal' ); ?>" data-dxp-hide="<?php esc_attr_e( 'הסתר סיסמה', 'diromax-portal' ); ?>" aria-controls="dxp-pw" aria-pressed="false" hidden><?php esc_html_e( 'הצג סיסמה', 'diromax-portal' ); ?></button>
					</p>
					<p class="dxp-check">
						<input type="checkbox" id="dxp-pw-remember" name="remember" value="1">
						<label for="dxp-pw-remember"><?php esc_html_e( 'להישאר מחובר במכשיר הזה ל-14 יום', 'diromax-portal' ); ?></label>
					</p>
					<?php if ( Turnstile::enabled() ) : ?>
						<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( Turnstile::site_key() ); ?>" data-action="<?php echo esc_attr( Turnstile::ACTION ); ?>" data-language="he"></div>
					<?php endif; ?>
					<button type="submit" class="dxp-btn dxp-btn--ink"><?php esc_html_e( 'כניסה', 'diromax-portal' ); ?></button>
				</form>
			</details>

			<p class="dxp-staff">
				<?php esc_html_e( 'צוות דירומקס נכנס עם סיסמה וקוד, לא עם קישור:', 'diromax-portal' ); ?>
				<a href="<?php echo esc_url( wp_login_url( Router::manage_url() ) ); ?>"><?php esc_html_e( 'כניסת צוות', 'diromax-portal' ); ?></a>
			</p>
		<?php endif; ?>
	</div>
</section>
