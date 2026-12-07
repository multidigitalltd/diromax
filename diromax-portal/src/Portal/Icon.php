<?php
/**
 * Line icons for the portal.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Portal;

defined( 'ABSPATH' ) || exit;

/**
 * Small line icons drawn in the text colour. They are decoration only:
 * hidden from screen readers, the text next to them says what they mean.
 */
final class Icon {

	/** Path data per icon, on a 24 by 24 grid. */
	private const PATHS = array(
		'phone'    => '<path d="M5 4h3.5l1.8 4.6-2.3 1.5a11 11 0 0 0 5.9 5.9l1.5-2.3 4.6 1.8V19a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
		'whatsapp' => '<path d="M3.5 20.5l1.3-4A8.5 8.5 0 1 1 8 19.6z"/><path d="M9 9.2c.2 2.6 3.2 5.6 5.8 5.8l1-1.6-1.9-1-.9.9a4.6 4.6 0 0 1-2.3-2.3l.9-.9-1-1.9z"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/>',
		'chat'     => '<path d="M20.5 11.5a8 8 0 0 1-11.6 7.2L4 20l1.3-4.4A8 8 0 1 1 20.5 11.5z"/><path d="M8.5 11.5h.01M12.5 11.5h.01M16.5 11.5h.01"/>',
		'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="3"/><path d="M8 3v4M16 3v4M3.5 10.5h17"/>',
		'pay'      => '<rect x="2.5" y="5.5" width="19" height="13" rx="3"/><path d="M2.5 10h19M6.5 14.5h4"/>',
		'sign'     => '<path d="M4 20h16"/><path d="M15.5 4.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4z"/>',
		'upload'   => '<path d="M12 15V4M7.5 8.5 12 4l4.5 4.5"/><path d="M4 15v3a2.5 2.5 0 0 0 2.5 2.5h11A2.5 2.5 0 0 0 20 18v-3"/>',
		'decide'   => '<path d="M8.5 11.5l3 3 8-8"/><path d="M20 12.5V18a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 18V6.5A2.5 2.5 0 0 1 6.5 4H15"/>',
		'compare'  => '<path d="M12 4v16M8 20h8M5 8h14"/><path d="M5 8l-2.5 6a2.5 2.5 0 0 0 5 0zM19 8l-2.5 6a2.5 2.5 0 0 0 5 0z"/>',
		'go'       => '<path d="M14.5 6l-6 6 6 6"/>',
	);

	/**
	 * The icon's SVG markup; empty for an unknown name. The markup is fixed
	 * in this class, so it needs no escaping.
	 *
	 * @param string $name Icon name.
	 * @param int    $size Width and height in pixels.
	 * @return string
	 */
	public static function svg( string $name, int $size = 22 ): string {
		if ( ! isset( self::PATHS[ $name ] ) ) {
			return '';
		}

		return '<svg class="dxp-ico dxp-ico--' . $name . '" viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">' . self::PATHS[ $name ] . '</svg>';
	}
}
