<?php
namespace Tekto_Core;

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
	private const COMMON = 'tekto-common';

	/** هندل => مسیر نسبی */
	private const STYLES = [
		'tekto-product-price' => 'assets/css/widgets/product-price.css',
		'tekto-button'        => 'assets/css/widgets/button.css',
		'tekto-offer-timer'   => 'assets/css/widgets/offer-timer.css',
		'tekto-product-slider' => 'assets/css/widgets/product-slider.css',
		'tekto-section-header' => 'assets/css/widgets/section-header.css',
		'tekto-brands'         => 'assets/css/widgets/brands.css',
		'tekto-category-showcase' => 'assets/css/widgets/category-showcase.css',
		'tekto-product-list'   => 'assets/css/widgets/product-list.css',
		'tekto-icon-box'       => 'assets/css/widgets/icon-box.css',
		'tekto-icon-boxes'     => 'assets/css/widgets/icon-boxes.css',
		'tekto-tab-slider'     => 'assets/css/widgets/tab-slider.css',
		'tekto-breadcrumb'     => 'assets/css/widgets/breadcrumb.css',
		'tekto-text-links'     => 'assets/css/widgets/text-links.css',
		'tekto-social'         => 'assets/css/widgets/social.css',
		'tekto-post-showcase'  => 'assets/css/widgets/post-showcase.css',
		'tekto-post-meta'      => 'assets/css/widgets/post-meta.css',
		'tekto-blog-header'    => 'assets/css/widgets/blog-header.css',
		'tekto-loop-pagination' => 'assets/css/widgets/loop-pagination.css',
		'tekto-content'        => 'assets/css/widgets/content.css',
		'tekto-toc'            => 'assets/css/widgets/toc.css',
		'tekto-reviews'        => 'assets/css/widgets/reviews.css',
		'tekto-suggest'        => 'assets/css/widgets/suggest.css',
		'tekto-product-search' => 'assets/css/widgets/product-search.css',
		'tekto-product-filter' => 'assets/css/widgets/product-filter.css',
		'tekto-price-filter'   => 'assets/css/widgets/price-filter.css',
		'tekto-list-toggles'   => 'assets/css/widgets/list-toggles.css',
		'tekto-list-sort'      => 'assets/css/widgets/list-sort.css',
		'tekto-list-mobile-bar' => 'assets/css/widgets/list-mobile-bar.css',
		'tekto-product-gallery' => 'assets/css/widgets/product-gallery.css',
		'tekto-product-variations' => 'assets/css/widgets/product-variations.css',
		'tekto-product-cart'   => 'assets/css/widgets/product-cart.css',
		'tekto-product-faq'    => 'assets/css/widgets/product-faq.css',
		'tekto-section-nav'    => 'assets/css/widgets/section-nav.css',
		'tekto-product-rating' => 'assets/css/widgets/product-rating.css',
		'tekto-product-spec-cards' => 'assets/css/widgets/product-spec-cards.css',
		'tekto-cart-page'      => 'assets/css/widgets/cart-page.css',
		'tekto-product-timer'  => 'assets/css/widgets/product-timer.css',
		'tekto-product-specs'  => 'assets/css/widgets/product-specs.css',
		'tekto-product-brand'  => 'assets/css/widgets/product-brand.css',
		'tekto-checkout'       => 'assets/css/widgets/checkout.css',
		'tekto-order-result'   => 'assets/css/widgets/order-result.css',
		'tekto-site-header'    => 'assets/css/widgets/site-header.css',
	];

	/** هندل => [مسیر نسبی, وابستگی‌ها] */
	private const SCRIPTS = [
		'tekto-product-price' => [ 'assets/js/widgets/product-price.js', [ 'jquery' ] ],
		'tekto-offer-timer'   => [ 'assets/js/widgets/offer-timer.js', [] ],
		'tekto-product-slider' => [ 'assets/js/widgets/product-slider.js', [] ],
		'tekto-section-header' => [ 'assets/js/widgets/section-header.js', [] ],
		'tekto-brands'         => [ 'assets/js/widgets/brands.js', [] ],
		'tekto-category-showcase' => [ 'assets/js/widgets/category-showcase.js', [] ],
		'tekto-tab-slider'     => [ 'assets/js/widgets/tab-slider.js', [] ],
		'tekto-product-list'   => [ 'assets/js/widgets/product-list.js', [] ],
		'tekto-breadcrumb'     => [ 'assets/js/widgets/breadcrumb.js', [] ],
		'tekto-icon-box'       => [ 'assets/js/widgets/icon-box.js', [] ],
		'tekto-wishlist'       => [ 'assets/js/wishlist.js', [] ],
		'tekto-social'         => [ 'assets/js/widgets/social.js', [ 'tekto-wishlist' ] ],
		'tekto-post-showcase'  => [ 'assets/js/widgets/post-showcase.js', [] ],
		'tekto-loop'           => [ 'assets/js/widgets/loop.js', [] ],
		'tekto-product-state'  => [ 'assets/js/product-state.js', [] ],
		'tekto-product-gallery' => [ 'assets/js/widgets/product-gallery.js', [ 'tekto-product-state' ] ],
		'tekto-product-variations' => [ 'assets/js/widgets/product-variations.js', [ 'tekto-product-state' ] ],
		'tekto-cart-store'     => [ 'assets/js/cart-store.js', [] ],
		'tekto-product-cart'   => [ 'assets/js/widgets/product-cart.js', [ 'tekto-product-state', 'tekto-cart-store' ] ],
		'tekto-product-faq'    => [ 'assets/js/widgets/product-faq.js', [] ],
		'tekto-section-nav'    => [ 'assets/js/widgets/section-nav.js', [] ],
		'tekto-jump'           => [ 'assets/js/jump.js', [] ],
		'tekto-cart-page'      => [ 'assets/js/widgets/cart-page.js', [ 'tekto-cart-store', 'tekto-wishlist' ] ],
		'tekto-product-timer'  => [ 'assets/js/widgets/product-timer.js', [ 'tekto-product-state' ] ],
		'tekto-product-specs'  => [ 'assets/js/widgets/product-specs.js', [ 'tekto-product-state' ] ],
		'tekto-content'        => [ 'assets/js/widgets/content.js', [] ],
		'tekto-toc'            => [ 'assets/js/widgets/toc.js', [] ],
		'tekto-reviews'        => [ 'assets/js/widgets/reviews.js', [] ],
		'tekto-product-search' => [ 'assets/js/widgets/product-search.js', [ 'tekto-loop' ] ],
		'tekto-product-filter' => [ 'assets/js/widgets/product-filter.js', [ 'tekto-loop' ] ],
		'tekto-price-filter'   => [ 'assets/js/widgets/price-filter.js', [ 'tekto-loop' ] ],
		'tekto-list-toggles'   => [ 'assets/js/widgets/list-toggles.js', [ 'tekto-loop' ] ],
		'tekto-list-sort'      => [ 'assets/js/widgets/list-sort.js', [ 'tekto-loop' ] ],
		'tekto-checkout'       => [ 'assets/js/widgets/checkout.js', [ 'jquery', 'tekto-cart-store' ] ],
		'tekto-order-result'   => [ 'assets/js/widgets/order-result.js', [] ],
		'tekto-site-header'    => [ 'assets/js/widgets/site-header.js', [ 'tekto-cart-store' ] ],
		'tekto-list-mobile-bar' => [ 'assets/js/widgets/list-mobile-bar.js', [ 'tekto-loop', 'tekto-product-filter', 'tekto-price-filter', 'tekto-list-sort' ] ],
	];

	public function hook(): void {
		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_styles' ] );
		add_action( 'elementor/frontend/after_register_scripts', [ $this, 'register_scripts' ] );
		add_action( 'wp_head', [ self::class, 'noscript' ], 99 );
		add_action( 'elementor/editor/before_enqueue_scripts', [ $this, 'editor_scripts' ], 20 );
	}

	/** ثبت عنصرهای تودرتو (اسلایدر تب‌دار) در ویرایشگر؛ بعد از nested-elements خود المنتور */
	public function editor_scripts(): void {
		// وابستگی در زمان چاپ حل می‌شود؛ المنتورِ بدون nested-elements این را چاپ نمی‌کند
		wp_enqueue_script( 'tekto-editor-tab-slider', TEKTO_CORE_URL . 'assets/js/editor/tab-slider.js', [ 'nested-elements', 'jquery' ], self::version( 'assets/js/editor/tab-slider.js' ), true );
	}

	/**
	 * دکمه‌های «اعمال» فیلتر فوری و سوییچ‌ها در CSS از اول پنهان‌اند تا
	 * پیش از اجرای اسکریپت لحظه‌ای دیده نشوند؛ فقط وقتی جاوااسکریپت خاموش
	 * است برمی‌گردند تا فرم بدون آن هم ارسال شود.
	 */
	public static function noscript(): void {
		if ( is_admin() ) {
			return;
		}
		echo '<noscript><style>.tk-pf.tk-pf--apply-instant .tk-pf__apply,.tk-lt .tk-lt__apply{display:inline-flex!important}.tk-cats.is-armed .tk-cats__item{opacity:1!important;transform:none!important;animation:none!important}.tk-ct.is-clamped .tk-ct__clip{max-height:none!important;-webkit-mask-image:none!important;mask-image:none!important}.tk-ct .tk-ct__more{display:none!important}.tk-ts .tk-ts__track{display:block!important}.tk-ts .tk-ts__slide{visibility:visible!important;margin-bottom:16px}.tk-ts .tk-ts__tabs-wrap,.tk-ts .tk-ts__arrows,.tk-ts .tk-ts__dots{display:none!important}</style></noscript>' . "\n";
	}

	public function register_styles(): void {
		wp_register_style( self::COMMON, TEKTO_CORE_URL . 'assets/css/common.css', [], self::version( 'assets/css/common.css' ) );

		foreach ( self::STYLES as $handle => $path ) {
			wp_register_style( $handle, TEKTO_CORE_URL . $path, [ self::COMMON ], self::version( $path ) );
		}
	}

	public function register_scripts(): void {
		foreach ( self::SCRIPTS as $handle => $script ) {
			wp_register_script(
				$handle,
				TEKTO_CORE_URL . $script[0],
				$script[1],
				self::version( $script[0] ),
				[ 'in_footer' => true, 'strategy' => 'defer' ]
			);
		}
	}

	/** در حالت دیباگ، زمان تغییر فایل؛ تا کش مرورگر کد کهنه نگه ندارد */
	private static function version( string $path ): string {
		if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
			$mtime = @filemtime( TEKTO_CORE_PATH . $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( $mtime ) {
				return (string) $mtime;
			}
		}

		return TEKTO_CORE_VERSION;
	}
}
