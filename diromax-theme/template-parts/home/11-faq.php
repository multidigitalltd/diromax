<?php
/**
 * Home page, section 11-faq.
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
		<section class="sec" style="padding-top:0">
			<div class="wrap">
				<div class="dx-grid" style="gap:clamp(28px,3vw,48px) clamp(20px,3.4vw,56px)">
					<div class="s5 dx-sticky">
						<h2 class="rv" style="font-size:clamp(30px,3.8vw,54px);font-weight:800;line-height:1.06;letter-spacing:-0.02em;margin-bottom:28px"><?php dx_text( 'home.faq_1' ); ?></h2>
						<a href="<?php echo esc_url( dx_view_url( 'faq' ) ); ?>" class="btn btn-g"><?php dx_text( 'home.faq_2' ); ?></a>
					</div>
					<div class="s7" style="border-top:1px solid var(--line)">
						<?php foreach ( dx_rows( 'home.faq_items' ) as $dx_qa ) : ?>
						<details class="qa rv">
							<summary><?php echo esc_html( $dx_qa['q'] ); ?><span class="plus">+</span></summary>
							<p><?php echo esc_html( $dx_qa['a'] ); ?></p>
						</details>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</section>
