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
		'doc'      => '<path d="M14 3.5H7.5A2.5 2.5 0 0 0 5 6v12a2.5 2.5 0 0 0 2.5 2.5h9A2.5 2.5 0 0 0 19 18V8.5z"/><path d="M14 3.5v5h5M9 13h6M9 16.5h4"/>',
		'bell'     => '<path d="M6 10a6 6 0 0 1 12 0c0 4.5 1.5 6.5 2 7H4c.5-.5 2-2.5 2-7z"/><path d="M10 20.5a2.2 2.2 0 0 0 4 0"/>',
		'camera'   => '<path d="M4 8.5A2.5 2.5 0 0 1 6.5 6h1.8L10 3.5h4L15.7 6h1.8A2.5 2.5 0 0 1 20 8.5v9a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5z"/><circle cx="12" cy="12.5" r="3.5"/>',
		'visit'    => '<rect x="5" y="4.5" width="14" height="16" rx="2.5"/><path d="M9 3h6v3H9zM8.5 13l2.5 2.5 4.5-4.5"/>',
		'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'prev'     => '<path d="M9.5 6l6 6-6 6"/>',
		'next'     => '<path d="M14.5 6l-6 6 6 6"/>',
		'pause'    => '<path d="M9 6v12M15 6v12"/>',
		'play'     => '<path d="M8.5 5.5v13l10-6.5z"/>',
		'flag'     => '<path d="M6 21V4"/><path d="M6 4.5h11l-2.5 4 2.5 4H6"/>',
		'spark'    => '<path d="M12 3l1.9 5.6L19.5 10.5l-5.6 1.9L12 18l-1.9-5.6L4.5 10.5l5.6-1.9z"/><path d="M18.5 16v4M16.5 18h4"/>',
		'rise'     => '<path d="M3.5 17.5l5.5-5.5 4 4 7.5-7.5"/><path d="M15 8.5h5.5V14"/>',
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
