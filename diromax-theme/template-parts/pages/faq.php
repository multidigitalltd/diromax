<?php
/**
 * Questions and answers.
 *
 * Markup copied from the approved design (Diromax v4, faq.html). The texts come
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
				<div class="dx-grid" style="gap:clamp(28px,3vw,48px) clamp(20px,3.4vw,56px)">
					<div class="s5 dx-sticky">
						<h1 class="rv" style="font-size:clamp(34px,4.6vw,68px);font-weight:800;line-height:1.04;letter-spacing:-0.025em">
							<?php dx_text( 'faq.s1_1' ); ?>
						</h1>
					</div>
					<div class="s7">
						<div style="border-top:1px solid var(--line)">
							<?php foreach ( dx_faq_items() as $dx_qa ) : ?>
							<details class="qa rv">
								<summary><?php echo esc_html( $dx_qa['q'] ); ?><span class="plus">+</span></summary>
								<p><?php echo esc_html( $dx_qa['a'] ); ?></p>
							</details>
							<?php endforeach; ?>
						</div>
						<div style="padding-top:36px;display:flex">
							<a href="<?php echo esc_url( dx_view_url( 'contact' ) ); ?>" class="btn btn-o"><?php dx_text( 'faq.s1_2' ); ?></a>
						</div>
					</div>
				</div>
			</div>
		</section>
