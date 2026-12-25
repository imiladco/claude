<?php
namespace Cnckaran_Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ثبت (نه صف‌کردن) دارایی‌ها. هر ویجت با get_style_depends و
 * get_script_depends اعلام می‌کند چه می‌خواهد و المنتور فقط در صفحه‌ای
 * که آن ویجت هست صفشان می‌کند.
 */
final class Assets {

	/** پایهٔ مشترک (آیکون، راهنمای ویرایشگر)؛ همهٔ استایل‌های ویجت به آن وابسته‌اند */
	private const COMMON = 'cnckaran-common';

	/** هندل => مسیر نسبی */
	private const STYLES = [
		'cnckaran-section-header' => 'assets/css/widgets/section-header.css',
		'cnckaran-product-slider' => 'assets/css/widgets/product-slider.css',
	];

	/** هندل => [مسیر نسبی, وابستگی‌ها] */
	private const SCRIPTS = [
		'cnckaran-section-header' => [ 'assets/js/widgets/section-header.js', [] ],
		'cnckaran-product-slider' => [ 'assets/js/widgets/product-slider.js', [] ],
	];

	public function hook(): void {
		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_styles' ] );
		add_action( 'elementor/frontend/after_register_scripts', [ $this, 'register_scripts' ] );
		add_action( 'wp_head', [ self::class, 'noscript' ], 99 );
	}

	/** بدون جاوااسکریپت هیچ‌چیز «آماده» نمی‌شود؛ اسکلتون نباید محتوا را بپوشاند */
	public static function noscript(): void {
		if ( is_admin() ) {
			return;
		}
		echo '<noscript><style>.ck-ps__skeleton{display:none!important}.ck-ps__viewport{opacity:1!important}.ck-sh--sk [class*="ck-sh__"]::after{display:none!important}</style></noscript>' . "\n";
	}

	public function register_styles(): void {
		wp_register_style( self::COMMON, CNCKARAN_CORE_URL . 'assets/css/common.css', [], self::version( 'assets/css/common.css' ) );

		foreach ( self::STYLES as $handle => $path ) {
			wp_register_style( $handle, CNCKARAN_CORE_URL . $path, [ self::COMMON ], self::version( $path ) );
		}
	}

	public function register_scripts(): void {
		foreach ( self::SCRIPTS as $handle => $script ) {
			wp_register_script(
				$handle,
				CNCKARAN_CORE_URL . $script[0],
				$script[1],
				self::version( $script[0] ),
				[ 'in_footer' => true, 'strategy' => 'defer' ]
			);
		}
	}

	/** در حالت دیباگ، زمان تغییر فایل؛ تا کش مرورگر کد کهنه نگه ندارد */
	private static function version( string $path ): string {
		if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
			$mtime = @filemtime( CNCKARAN_CORE_PATH . $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( $mtime ) {
				return (string) $mtime;
			}
		}

		return CNCKARAN_CORE_VERSION;
	}
}
