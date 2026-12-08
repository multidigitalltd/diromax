<?php
/**
 * The home page of the design (index.html): twelve sections in order.
 *
 * Used by the front page and by any page on the improvement template.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( array( '01-hero', '02-floor', '03-potential', '04-tools', '05-headache', '06-process', '07-alone-or-with-us', '08-cost', '09-blue-stage', '10-who', '11-faq', '12-cta' ) as $dx_section ) {
	get_template_part( 'template-parts/home/' . $dx_section );
}
