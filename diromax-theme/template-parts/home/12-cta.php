<?php
/**
 * Home page, section 12-cta.
 *
 * Markup copied from the approved design (Diromax v4, index.html). The texts come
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
		<section class="sec" style="padding-top:0;padding-bottom:0">
			<div class="wrap sc">
				<div class="cta dk cta-in">
					<div class="dx-grid" style="gap:clamp(32px,4vw,56px) clamp(24px,4vw,64px);align-items:center">
						<div class="s6">
							<h2 class="rv" style="font-size:clamp(30px,3.3vw,48px);font-weight:800;line-height:1.08;letter-spacing:-0.025em;margin-bottom:24px">
								<?php dx_text( 'home.form_1' ); ?><br><?php dx_text( 'home.form_2' ); ?>
							</h2>
							<p class="lead rv d1" style="color:var(--tx2);max-width:42ch;margin-bottom:clamp(28px,3.4vw,44px)"><?php dx_text( 'home.form_3' ); ?></p>
							<div class="rv d2 cta-ct">
								<div>
									<div style="font-size:13.5px;font-weight:700;letter-spacing:0.06em;color:var(--tx2);margin-bottom:6px"><?php dx_text( 'home.form_4' ); ?></div>
									<a href="<?php echo esc_url( 'tel:' . dx_phone_tel() ); ?>" style="font-family:'Archivo',sans-serif;font-size:clamp(24px,2.6vw,34px);font-weight:800;color:var(--hi);direction:ltr;display:block"><?php echo esc_html( dx_phone() ); ?></a>
								</div>
								<div>
									<div style="font-size:13.5px;font-weight:700;letter-spacing:0.06em;color:var(--tx2);margin-bottom:6px"><?php dx_text( 'home.form_5' ); ?></div>
									<a class="ct-wa" href="<?php echo esc_url( dx_wa_url() ); ?>" target="_blank" rel="noopener"><?php dx_wa_icon(); ?><span><?php dx_text( 'home.form_6' ); ?></span></a>
								</div>
								<div class="ct-em">
									<div style="font-size:13.5px;font-weight:700;letter-spacing:0.06em;color:var(--tx2);margin-bottom:6px"><?php dx_text( 'home.form_7' ); ?></div>
									<a href="<?php echo esc_url( 'mailto:' . dx_email() ); ?>" class="ct-mail"><?php echo esc_html( dx_email() ); ?></a>
								</div>
							</div>
						</div>
						<div class="s6 formc rv rv-zoom">
							
							<form data-dx-form="lead" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="dx-form-lead"<?php dx_form_state_attr( 'lead', 'form' ); ?>><?php dx_form_hidden( 'lead' ); ?>
								<h3 style="font-size:26px;font-weight:800;margin-bottom:22px"><?php dx_text( 'home.form_8' ); ?></h3>
								<div style="display:grid;gap:16px">
									<label style="display:block">
										<span class="lab"><?php dx_text( 'home.form_9' ); ?></span>
										<input type="text" name="name" autocomplete="name" required class="fld">
									</label>
									<label style="display:block">
										<span class="lab"><?php dx_text( 'home.form_10' ); ?></span>
										<input type="tel" name="phone" autocomplete="tel" inputmode="tel" required class="fld">
									</label>
									<label style="display:block">
										<span class="lab"><?php dx_text( 'home.form_11' ); ?></span>
										<input type="text" name="address" autocomplete="street-address" placeholder="<?php dx_attr( 'home.form_12' ); ?>" class="fld">
									</label>
									<label style="display:block">
										<span class="lab"><?php dx_text( 'home.form_13' ); ?></span>
										<select name="property_type" class="fld">
											<?php foreach ( dx_property_types() as $dx_option ) : ?>
											<option><?php echo esc_html( $dx_option ); ?></option>
											<?php endforeach; ?>
										</select>
									</label>
									<?php dx_form_footer( 'lead' ); ?>
									<button type="submit" class="btn btn-o btn-w"><?php dx_text( 'home.form_14' ); ?></button>
									<p style="font-size:13px;line-height:1.5;color:var(--mut)"><?php dx_text( 'home.form_15' ); ?></p>
								</div>
							</form>

							<div id="dx-sent-lead" data-dx-success<?php dx_form_state_attr( 'lead', 'success' ); ?> style="padding:16px 0">
								<div class="tick" aria-hidden="true" style="width:56px"></div>
								<h3 style="font-size:28px;font-weight:800;margin-bottom:12px"><?php dx_text( 'home.form_16' ); ?></h3>
								<p class="body" style="font-size:17px"><?php dx_text( 'home.form_17' ); ?></p>
							</div>
							
						</div>
					</div>
				</div>
			</div>
		</section>
