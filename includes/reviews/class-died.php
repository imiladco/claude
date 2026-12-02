<?php
namespace Tekto_Core\Reviews;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** wp_die یک افزونه وسط ثبت نظر (تبدیل به خطای قابل نمایش) */
final class Died extends \RuntimeException {}
