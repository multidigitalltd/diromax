<?php
/**
 * Contact page.
 *
 * Markup copied from the approved design (Diromax v4, contact.html). The texts come
 * from the content registry (inc/content-schema.php, editable under
 * "תוכן האתר"); links, contact details, asset paths and the form plumbing
 * are PHP too.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
		<section class="sec" style="padding-top:clamp(48px,6.4vw,104px)">
			<div class="dots" aria-hidden="true"></div>
			<div class="wrap">
				<div class="dx-grid" style="gap:clamp(32px,4vw,56px) clamp(24px,4vw,64px);align-items:start">
					<div class="s6">
						<h1 class="rv" style="font-size:clamp(36px,5.2vw,78px);font-weight:800;line-height:1.03;letter-spacing:-0.025em;margin-bottom:24px">
							<?php dx_text( 'contact.s1_1' ); ?>
						</h1>
						<p class="lead rv d1" style="max-width:44ch;margin-bottom:clamp(32px,4vw,52px)">
							<?php dx_text( 'contact.s1_2' ); ?>
						</p>
						<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(230px,100%),1fr));gap:12px">
							<div class="card rv" style="border-radius:22px;padding:20px 22px;display:flex;flex-direction:column;gap:8px;align-items:flex-start">
								<span style="font-size:13.5px;font-weight:700;letter-spacing:0.05em;color:var(--mut)"><?php dx_text( 'contact.s1_3' ); ?></span>
								<a href="<?php echo esc_url( 'tel:' . dx_phone_tel() ); ?>" style="font-family:'Archivo',sans-serif;font-size:22px;font-weight:800;color:var(--hi);direction:ltr"><?php echo esc_html( dx_phone() ); ?></a>
							</div>
							<div class="card rv" style="border-radius:22px;padding:20px 22px;display:flex;flex-direction:column;gap:8px;align-items:flex-start">
								<span style="font-size:13.5px;font-weight:700;letter-spacing:0.05em;color:var(--mut)"><?php dx_text( 'contact.s1_4' ); ?></span>
								<a class="ct-wa" href="<?php echo esc_url( dx_wa_url() ); ?>" target="_blank" rel="noopener"><?php dx_wa_icon(); ?><span><?php dx_text( 'contact.s1_5' ); ?></span></a>
							</div>
							<div class="card rv" style="border-radius:22px;padding:20px 22px;display:flex;flex-direction:column;gap:8px;align-items:flex-start">
								<span style="font-size:13.5px;font-weight:700;letter-spacing:0.05em;color:var(--mut)"><?php dx_text( 'contact.s1_6' ); ?></span>
								<a href="<?php echo esc_url( 'mailto:' . dx_email() ); ?>" style="font-family:'Archivo',sans-serif;font-size:18px;font-weight:800;color:var(--hi);direction:ltr;overflow-wrap:anywhere"><?php echo esc_html( dx_email() ); ?></a>
							</div>
							<?php if ( '' !== dx_area() ) : ?>
							<div class="card rv" style="border-radius:22px;padding:20px 22px;display:flex;flex-direction:column;gap:8px;align-items:flex-start">
								<span style="font-size:13.5px;font-weight:700;letter-spacing:0.05em;color:var(--mut)"><?php dx_text( 'contact.s1_7' ); ?></span>
								<span style="font-size:19px;font-weight:700"><?php echo esc_html( dx_area() ); ?></span>
							</div>
							<?php endif; ?>
						</div>
						<div class="panel rv" style="margin-top:12px;border-radius:28px;padding:clamp(24px,3vw,36px)">
							<h3 style="font-size:22px;font-weight:800;margin-bottom:22px"><?php dx_text( 'contact.s1_8' ); ?></h3>
							<div style="display:grid;gap:16px">
								<div style="display:flex;gap:16px;align-items:center">
									<span class="ico ico-sm" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><path d="M4 5.5 A1.5 1.5 0 0 1 5.5 4 h13 A1.5 1.5 0 0 1 20 5.5 v9 a1.5 1.5 0 0 1 -1.5 1.5 H10 l-4.5 4 v-4 A1.5 1.5 0 0 1 4 14.5 Z"></path></svg></span>
									<span class="body"><?php dx_text( 'contact.s1_9' ); ?></span>
								</div>
								<div style="display:flex;gap:16px;align-items:center">
									<span class="ico ico-sm" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="M16 16 L20.5 20.5"></path></svg></span>
									<span class="body"><?php dx_text( 'contact.s1_10' ); ?></span>
								</div>
								<div style="display:flex;gap:16px;align-items:center">
									<span class="ico ico-sm ico-o" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="17" rx="2"></rect><path d="M9 9 h6 M9 13 h6 M9 17 h3.5"></path></svg></span>
									<span class="body" style="color:var(--hi)"><?php dx_text( 'contact.s1_11' ); ?></span>
								</div>
							</div>
						</div>
					</div>
					<div class="s6 cta dk rv rv-zoom" style="padding:clamp(24px,3.4vw,48px)">
						
						<form data-dx-form="contact" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="dx-form-contact"<?php dx_form_state_attr( 'contact', 'form' ); ?>><?php dx_form_hidden( 'contact' ); ?>
							<h2 style="font-size:clamp(26px,2.6vw,34px);font-weight:800;margin-bottom:24px"><?php dx_text( 'contact.s1_12' ); ?></h2>
							<div style="display:grid;gap:16px">
								<label style="display:block">
									<span class="lab"><?php dx_text( 'contact.s1_13' ); ?></span>
									<input type="text" name="name" autocomplete="name" required class="fld">
								</label>
								<label style="display:block">
									<span class="lab"><?php dx_text( 'contact.s1_14' ); ?></span>
									<input type="tel" name="phone" autocomplete="tel" inputmode="tel" required class="fld">
								</label>
								<label style="display:block">
									<span class="lab"><?php dx_text( 'contact.s1_15' ); ?></span>
									<input type="text" name="address" autocomplete="street-address" placeholder="<?php dx_attr( 'contact.s1_16' ); ?>" class="fld">
								</label>
								<label style="display:block">
									<span class="lab"><?php dx_text( 'contact.s1_17' ); ?></span>
									<select name="topic" class="fld">
										<?php foreach ( dx_contact_subjects() as $dx_option ) : ?>
										<option><?php echo esc_html( $dx_option ); ?></option>
										<?php endforeach; ?>
									</select>
								</label>
								<label style="display:block">
									<span class="lab"><?php dx_text( 'contact.s1_18' ); ?> <span style="font-weight:500;opacity:0.85"><?php dx_text( 'contact.s1_19' ); ?></span></span>
									<textarea name="message" rows="3" class="fld" style="resize:vertical"></textarea>
								</label>
								<?php dx_form_footer( 'contact' ); ?>
								<button type="submit" class="btn btn-o btn-w"><?php dx_text( 'contact.s1_20' ); ?></button>
							</div>
						</form>

						<div id="dx-sent-contact" data-dx-success<?php dx_form_state_attr( 'contact', 'success' ); ?> style="padding:20px 0">
							<div class="tick" aria-hidden="true" style="width:56px"></div>
							<h2 style="font-size:30px;font-weight:800;margin-bottom:14px"><?php dx_text( 'contact.s1_21' ); ?></h2>
							<p class="body" style="font-size:17px;color:var(--tx2)"><?php dx_text( 'contact.s1_22' ); ?></p>
						</div>
						
					</div>
				</div>
			</div>
		</section>
