<?php
namespace Tekto_Core\Widgets\Icon_Header;

use Tekto_Core\Widgets\Header\Base_Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** پیکربندی سربرگ آیکون: فقط بخش مشترک سربرگ (بدون گزینه و همگام‌سازی). */
final class Config extends Base_Config {

	public static function from_settings( array $s ): self {
		$c = new self();
		self::fill_header( $c, $s );
		$c->sync_id = '';

		return $c;
	}
}
