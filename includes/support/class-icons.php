<?php
namespace Tekto_Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * آیکون‌های همهٔ ویجت‌ها از یک جا.
 *
 * هر جای آیکون در ویجت‌ها سه حالت دارد: بدون آیکون، آیکون طرح تکتو،
 * یا انتخاب از کتابخانهٔ المنتور / SVG آپلودی. خروجی همیشه داخل
 * span.tk-icon است تا قاعدهٔ رنگ مشترک (assets/css/common.css) روی SVGهایی
 * که رنگ را روی pathها ثابت کرده‌اند هم کار کند.
 *
 * آیکون‌های طرح بر پایهٔ Tabler Icons (MIT) هستند.
 */
final class Icons {

	public const NONE   = 'none';
	public const DESIGN = 'design';
	public const CUSTOM = 'custom';

	private const SVG_OPEN = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">';

	private const PATHS = [
		'store'        => '<path d="M3 21h18"/><path d="M3 7v1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7H3l2-4h14l2 4"/><path d="M5 21V10.85"/><path d="M19 21V10.85"/><path d="M9 21v-4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v4"/>',
		'discount'     => '<path d="M9 15l6-6"/><circle cx="9.5" cy="9.5" r=".5" fill="currentColor"/><circle cx="14.5" cy="14.5" r=".5" fill="currentColor"/><path d="M5 7.2A2.2 2.2 0 0 1 7.2 5h1a2.2 2.2 0 0 0 1.55-.64l.7-.7a2.2 2.2 0 0 1 3.12 0l.7.7c.412.41.97.64 1.55.64h1A2.2 2.2 0 0 1 19 7.2v1c0 .58.23 1.138.64 1.55l.7.7a2.2 2.2 0 0 1 0 3.12l-.7.7a2.2 2.2 0 0 0-.64 1.55v1a2.2 2.2 0 0 1-2.2 2.2h-1a2.2 2.2 0 0 0-1.55.64l-.7.7a2.2 2.2 0 0 1-3.12 0l-.7-.7a2.2 2.2 0 0 0-1.55-.64h-1A2.2 2.2 0 0 1 5 16.8v-1a2.2 2.2 0 0 0-.64-1.55l-.7-.7a2.2 2.2 0 0 1 0-3.12l.7-.7A2.2 2.2 0 0 0 5 8.2v-1"/>',
		'stopwatch'    => '<path d="M5 13a7 7 0 1 0 14 0a7 7 0 0 0-14 0z"/><path d="M14.5 10.5L12 13"/><path d="M17 8l1-1"/><path d="M14 3h-4"/>',
		'chevron-left' => '<path d="M15 6l-6 6l6 6"/>',
		'chevron-right' => '<path d="M9 6l6 6l-6 6"/>',
		'box'          => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3"/><path d="M12 12l8-4.5"/><path d="M12 12v9"/><path d="M12 12L4 7.5"/>',
		'award'        => '<path d="M6 9a6 6 0 1 0 12 0a6 6 0 1 0-12 0"/><path d="M12 15l3.4 5.89l1.598-3.233l3.598.232l-3.4-5.889"/><path d="M6.802 12l-3.4 5.89l3.598-.233l1.598 3.232l3.4-5.889"/>',
		'gauge'        => '<path d="M5.636 18.364a9 9 0 1 1 12.728 0"/><path d="M12 13l3-3"/>',
		'shield-check' => '<path d="M12 3a12 12 0 0 0 8.5 3a12 12 0 0 1-8.5 15a12 12 0 0 1-8.5-15a12 12 0 0 0 8.5-3"/><path class="tk-icon-accent" d="M9 12l2 2l4-4"/>',
		'truck'        => '<path d="M6.2 17.5H4a1 1 0 0 1-1-1V7.5a2 2 0 0 1 2-2h8.8a2 2 0 0 1 1.8 1.1l2.1 4.4l2.4.9a1.4 1.4 0 0 1 .9 1.3v3.3a1 1 0 0 1-1 1h-3.2M9.4 17.5H14"/><path d="M14 5.7V10a1 1 0 0 0 1 1h2.7"/><path class="tk-icon-accent" d="M6.2 17.9a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0M14 17.9a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0"/>',
		'headset'      => '<path d="M4 14v-2a8 8 0 1 1 16 0v2"/><path d="M5.5 12h.5a1.5 1.5 0 0 1 1.5 1.5v3a1.5 1.5 0 0 1-1.5 1.5h-.5A1.5 1.5 0 0 1 4 16.5v-3A1.5 1.5 0 0 1 5.5 12zM18 12h.5a1.5 1.5 0 0 1 1.5 1.5v3a1.5 1.5 0 0 1-1.5 1.5H18a1.5 1.5 0 0 1-1.5-1.5v-3A1.5 1.5 0 0 1 18 12z"/><path class="tk-icon-accent" d="M20 18a3 3 0 0 1-3 3h-3"/>',
		'credit-card'  => '<path d="M3 8a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3z"/><path d="M3 10h18"/><path class="tk-icon-accent" d="M7 15h.01"/><path class="tk-icon-accent" d="M11 15h2"/>',
		'return'       => '<path d="M5 12.5a7.5 7.5 0 1 0 3.2-6.15"/><path class="tk-icon-accent" d="M4.8 4.6v4.6h4.4"/>',
		'lock'         => '<path d="M5 13a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-6z"/><path class="tk-icon-accent" d="M11 16a1 1 0 1 0 2 0a1 1 0 0 0-2 0"/><path d="M8 11V7a4 4 0 1 1 8 0v4"/>',
		'home'         => '<path d="M5 12H3l9-9l9 9h-2"/><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/><path d="M9 21v-6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v6"/>',
		'folder'       => '<path d="M5 4h4l3 3h7a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2"/>',
		'calendar'     => '<path d="M4 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7z"/><path d="M16 3v4"/><path d="M8 3v4"/><path d="M4 11h16"/>',
		'user'         => '<path d="M8 7a4 4 0 1 0 8 0a4 4 0 0 0-8 0"/><path d="M6 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/>',
		'bookmark'     => '<path d="M18 7v14l-6-4l-6 4V7a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4z"/>',
		'list-heart'   => '<path d="M4 6h11"/><path d="M4 12h8"/><path d="M4 18h5"/><path d="M17.5 20.5l-2.9-2.8a1.9 1.9 0 0 1 2.9-2.4a1.9 1.9 0 0 1 2.9 2.4z"/>',
		'coin'         => '<path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0-18 0"/><path d="M14.8 9a2 2 0 0 0-1.8-1h-2a2 2 0 1 0 0 4h2a2 2 0 1 1 0 4h-2a2 2 0 0 1-1.8-1"/><path d="M12 7v10"/>',
		'cart'         => '<path d="M4 19a2 2 0 1 0 4 0a2 2 0 1 0-4 0"/><path d="M15 19a2 2 0 1 0 4 0a2 2 0 1 0-4 0"/><path d="M17 17H6V3H4"/><path d="M6 5l14 1l-1 7H6"/>',
		'messages'     => '<path d="M3 14l3-3h7a1 1 0 0 0 1-1V4a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v10"/><path d="M10 15v2a1 1 0 0 0 1 1h7l3 3V11a1 1 0 0 0-1-1h-2"/>',
		'message'      => '<path d="M8 9h8"/><path d="M8 13h6"/><path d="M18 4a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3h-5l-5 3v-3H6a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3h12z"/>',
		'info'         => '<path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0-18 0"/><path d="M12 9h.01"/><path d="M11 12h1v4h1"/>',
		'script'       => '<path d="M17 20H6a3 3 0 0 1 0-6h11a3 3 0 0 0 0 6h1a3 3 0 0 0 3-3V6a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v8"/>',
		'toc'          => '<path d="M4 6h.01"/><path d="M8 6h.01"/><path d="M4 12h.01"/><path d="M8 12h.01"/><path d="M4 18h.01"/><path d="M8 18h.01"/><path d="M12 6h8"/><path d="M12 12h8"/><path d="M12 18h8"/>',
		'chevron-down' => '<path d="M6 9l6 6l6-6"/>',
		'sort'         => '<g class="tk-sort-up"><path d="M8 20V4"/><path d="M4 8l4-4l4 4"/></g><g class="tk-sort-down"><path d="M16 4v16"/><path d="M12 16l4 4l4-4"/></g>',
		'star'         => '<path d="M12 17.75l-6.172 3.245l1.179-6.873l-5-4.867l6.9-1l3.086-6.253l3.086 6.253l6.9 1l-5 4.867l1.179 6.873z"/>',
		'reply'        => '<path d="M9 14l-4-4l4-4"/><path d="M5 10h11a4 4 0 1 1 0 8h-1"/>',
		'thumb-up'     => '<path d="M7 11v8a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-7a1 1 0 0 1 1-1h3a4 4 0 0 0 4-4V6a2 2 0 0 1 4 0v5h3a2 2 0 0 1 2 2l-1 5a2 3 0 0 1-2 2h-7a3 3 0 0 1-3-3"/>',
		'thumb-down'   => '<path d="M7 13V5a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v7a1 1 0 0 0 1 1h3a4 4 0 0 1 4 4v1a2 2 0 0 0 4 0v-5h3a2 2 0 0 0 2-2l-1-5a2 3 0 0 0-2-2h-7a3 3 0 0 0-3 3"/>',
		'plus'         => '<path d="M12 5v14"/><path d="M5 12h14"/>',
		'minus'        => '<path d="M5 12h14"/>',
		'trash'        => '<path d="M4 7h16"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12"/><path d="M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/>',
		'refresh'      => '<path d="M20 11a8.1 8.1 0 0 0-15.5-2m-.5-4v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4"/>',
		'check'        => '<path d="M5 12l5 5l10 -10"/>',
		'download'     => '<path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/><path d="M7 11l5 5l5-5"/><path d="M12 4v12"/>',
		'search'       => '<path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0 -14 0"/><path d="M21 21l-6 -6"/>',
		'arrow-right'  => '<path d="M5 12h14"/><path d="M13 18l6-6"/><path d="M13 6l6 6"/>',
		'x'            => '<path d="M18 6L6 18"/><path d="M6 6l12 12"/>',
		'file-text'    => '<path d="M14 3v4a1 1 0 0 0 1 1h4"/><path d="M17 21H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7l5 5v11a2 2 0 0 1-2 2z"/><path d="M9 9h1"/><path d="M9 13h6"/><path d="M9 17h6"/>',
		'flame'        => '<path d="M12 12c2-2.96 0-7-1-8 0 3.038-1.773 4.741-3 6-1.226 1.26-2 3.24-2 5a6 6 0 1 0 12 0c0-1.532-1.056-3.94-2-5-1.786 3-2.791 3-4 2z"/>',
		'grid'         => '<path d="M4 5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z"/><path d="M14 5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1z"/><path d="M4 15a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z"/><path d="M14 15a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1z"/>',
		'menu'         => '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
		'history'      => '<path d="M12 8v4l2 2"/><path d="M3.05 11a9 9 0 1 1 .5 4m-.5 5v-5h5"/>',
		'bag'          => '<path d="M6.331 8h11.339a2 2 0 0 1 1.977 2.304l-1.255 8.152a3 3 0 0 1-2.966 2.544H8.574a3 3 0 0 1-2.965-2.544l-1.255-8.152A2 2 0 0 1 6.331 8z"/><path d="M9 11V6a3 3 0 0 1 6 0v5"/>',
		'map-pin'      => '<path d="M9 11a3 3 0 1 0 6 0a3 3 0 0 0-6 0"/><path d="M17.657 16.657L13.414 20.9a2 2 0 0 1-2.827 0l-4.244-4.243a8 8 0 1 1 11.314 0z"/>',
		'logout'       => '<path d="M14 8V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2v-2"/><path d="M9 12h12l-3-3"/><path d="M18 15l3-3"/>',
		'apps'         => '<path d="M4 7a3 3 0 1 0 6 0a3 3 0 1 0-6 0"/><path d="M14 7a3 3 0 1 0 6 0a3 3 0 1 0-6 0"/><path d="M4 17a3 3 0 1 0 6 0a3 3 0 1 0-6 0"/><path d="M14 17a3 3 0 1 0 6 0a3 3 0 1 0-6 0"/>',
		'loader'       => '<path d="M12 6V3"/><path d="M16.25 7.75L18.4 5.6"/><path d="M18 12h3"/><path d="M16.25 16.25l2.15 2.15"/><path d="M12 18v3"/><path d="M7.75 16.25L5.6 18.4"/><path d="M6 12H3"/><path d="M7.75 7.75L5.6 5.6"/>',
		'heart'        => '<path d="M19.5 12.572L12 20l-7.5-7.428A5 5 0 1 1 12 6.006a5 5 0 1 1 7.5 6.572"/>',
	];

	/** آیکون‌های طرح با قاب ۲۰×۲۰ و ضخامت خط خودشان (طرح فروشگاه موبایل) */
	private const FULL = [
		'filters'    => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" focusable="false"><g class="tk-flt-row tk-flt-row--1"><path d="M8.33333 4.16699H2.5"/><path d="M17.4993 4.16699H11.666"/><path class="tk-flt-knob" d="M11.666 2.5V5.83333"/></g><g class="tk-flt-row tk-flt-row--2"><path d="M6.66667 10H2.5"/><path d="M17.5 10H10"/><path class="tk-flt-knob" d="M6.66602 8.33301V11.6663"/></g><g class="tk-flt-row tk-flt-row--3"><path d="M10 15.833H2.5"/><path d="M17.5007 15.833H13.334"/><path class="tk-flt-knob" d="M13.334 14.167V17.5003"/></g></svg>',
		'sort-lines' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" focusable="false"><g class="tk-sort-up"><path d="M2.5 6.66634L5.83333 3.33301L9.16667 6.66634"/><path d="M5.83398 3.33301V16.6663"/></g><g class="tk-sort-lines"><path d="M9.16602 10H17.4993"/><path d="M9.16602 13.333H14.9993"/><path d="M9.16602 16.667H12.4993"/></g></svg>',
		'rosette-check' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" focusable="false"><path fill="currentColor" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round" d="M5 7.2A2.2 2.2 0 0 1 7.2 5h1a2.2 2.2 0 0 0 1.55-.64l.7-.7a2.2 2.2 0 0 1 3.12 0l.7.7c.412.41.97.64 1.55.64h1A2.2 2.2 0 0 1 19 7.2v1c0 .58.23 1.138.64 1.55l.7.7a2.2 2.2 0 0 1 0 3.12l-.7.7a2.2 2.2 0 0 0-.64 1.55v1a2.2 2.2 0 0 1-2.2 2.2h-1a2.2 2.2 0 0 0-1.55.64l-.7.7a2.2 2.2 0 0 1-3.12 0l-.7-.7a2.2 2.2 0 0 0-1.55-.64h-1A2.2 2.2 0 0 1 5 16.8v-1a2.2 2.2 0 0 0-.64-1.55l-.7-.7a2.2 2.2 0 0 1 0-3.12l.7-.7A2.2 2.2 0 0 0 5 8.2v-1z"/><path class="tk-icon-mark" d="M9 12l2 2l4-4" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		'rosette-x'     => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" focusable="false"><path fill="currentColor" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round" d="M5 7.2A2.2 2.2 0 0 1 7.2 5h1a2.2 2.2 0 0 0 1.55-.64l.7-.7a2.2 2.2 0 0 1 3.12 0l.7.7c.412.41.97.64 1.55.64h1A2.2 2.2 0 0 1 19 7.2v1c0 .58.23 1.138.64 1.55l.7.7a2.2 2.2 0 0 1 0 3.12l-.7.7a2.2 2.2 0 0 0-.64 1.55v1a2.2 2.2 0 0 1-2.2 2.2h-1a2.2 2.2 0 0 0-1.55.64l-.7.7a2.2 2.2 0 0 1-3.12 0l-.7-.7a2.2 2.2 0 0 0-1.55-.64h-1A2.2 2.2 0 0 1 5 16.8v-1a2.2 2.2 0 0 0-.64-1.55l-.7-.7a2.2 2.2 0 0 1 0-3.12l.7-.7A2.2 2.2 0 0 0 5 8.2v-1z"/><path class="tk-icon-mark" d="M10 10l4 4m0-4l-4 4" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		'search-empty'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180" focusable="false"><path style="fill:var(--tk-hd-accent-2,#ff8a1a)" d="M58 52a12 12 0 0 1 12-12h28l10 10h50a12 12 0 0 1 12 12v40H58z"/><rect x="46" y="58" width="132" height="86" rx="16" fill="#fff" fill-opacity=".9" stroke="#e7e5e8" stroke-width="2"/><rect x="60" y="78" width="78" height="16" rx="8" fill="#efedf0"/><circle cx="70" cy="86" r="4" fill="none" stroke="#9b8f9d" stroke-width="2"/><path d="M80 86h44" stroke="#d9d5da" stroke-width="3" stroke-linecap="round"/><path d="M176 112l26 28" style="stroke:var(--tk-hd-accent-2,#ff8a1a)" stroke-width="16" stroke-linecap="round"/><circle cx="152" cy="86" r="36" fill="#f4f6fb" fill-opacity=".75" stroke="#d6d9e0" stroke-width="9"/><path d="M134 72a22 22 0 0 1 14-8" stroke="#fff" stroke-width="5" stroke-linecap="round"/><path d="M190 40l8-12M200 52l14-4M196 64l12 6" style="stroke:var(--tk-hd-accent-2,#ff8a1a)" stroke-width="5" stroke-linecap="round"/></svg>',
	];

	/** SVG خام یک آیکون طرح */
	public static function design( string $name ): string {
		if ( isset( self::FULL[ $name ] ) ) {
			return self::FULL[ $name ];
		}

		return isset( self::PATHS[ $name ] ) ? self::SVG_OPEN . self::PATHS[ $name ] . '</svg>' : '';
	}

	/** نام همهٔ آیکون‌های طرح */
	public static function names(): array {
		return array_merge( array_keys( self::PATHS ), array_keys( self::FULL ) );
	}

	/** نام‌های معتبر برای کنترل انتخاب نوع آیکون */
	public static function type( $value ): string {
		return in_array( $value, [ self::NONE, self::DESIGN, self::CUSTOM ], true ) ? $value : self::DESIGN;
	}

	/**
	 * HTML داخلی آیکون (بدون span) — رشتهٔ خالی یعنی بدون آیکون.
	 *
	 * @param array $custom مقدار کنترل ICONS المنتور
	 */
	public static function inner( string $type, array $custom, string $design ): string {
		if ( self::DESIGN === $type ) {
			return self::design( $design );
		}

		if ( self::CUSTOM !== $type || empty( $custom['value'] ) || ! class_exists( '\Elementor\Icons_Manager' ) ) {
			return '';
		}

		ob_start();
		\Elementor\Icons_Manager::render_icon( $custom, [ 'aria-hidden' => 'true' ] );

		return (string) ob_get_clean();
	}

	/** آیکون آمادهٔ چاپ داخل span.tk-icon؛ رشتهٔ خالی اگر آیکونی نیست */
	public static function wrap( string $inner, string $class, bool $original_colors = false ): string {
		if ( '' === $inner ) {
			return '';
		}

		$classes = trim( 'tk-icon ' . $class . ( $original_colors ? ' is-original-colors' : '' ) );

		return '<span class="' . esc_attr( $classes ) . '" aria-hidden="true">' . $inner . '</span>';
	}
}
