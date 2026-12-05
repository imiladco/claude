<?php
namespace Tekto_Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نیازمندی‌های افزونه در دو سطح:
 *
 *  - سراسری (PHP، وردپرس، المنتور): بدون این‌ها هیچ‌چیز ثبت نمی‌شود.
 *  - به‌ازای هر ویجت (ووکامرس، جت‌انجین): نبودشان فقط همان ویجت را
 *    غیرفعال می‌کند، نه کل افزونه.
 */
final class Requirements {

	public const MIN_PHP       = '7.4';
	public const MIN_WP        = '6.0';
	public const MIN_ELEMENTOR = '3.13.0';
	public const MIN_WC        = '7.0.0';
	public const MIN_JET       = '3.0.0';

	/**
	 * خطاهای سراسری. آرایهٔ خالی یعنی افزونه می‌تواند بالا بیاید.
	 *
	 * @return string[]
	 */
	public static function core_errors(): array {
		$errors = [];

		if ( version_compare( PHP_VERSION, self::MIN_PHP, '<' ) ) {
			/* translators: %s: PHP version */
			$errors[] = sprintf( __( 'Tekto Core به PHP نسخهٔ %s یا بالاتر نیاز دارد.', 'tekto-core' ), self::MIN_PHP );
		}

		if ( version_compare( (string) get_bloginfo( 'version' ), self::MIN_WP, '<' ) ) {
			/* translators: %s: WordPress version */
			$errors[] = sprintf( __( 'Tekto Core به وردپرس نسخهٔ %s یا بالاتر نیاز دارد.', 'tekto-core' ), self::MIN_WP );
		}

		if ( ! did_action( 'elementor/loaded' ) ) {
			$errors[] = __( 'Tekto Core به افزونهٔ المنتور نیاز دارد. لطفاً المنتور را نصب و فعال کنید.', 'tekto-core' );
		} elseif ( defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, self::MIN_ELEMENTOR, '<' ) ) {
			/* translators: %s: Elementor version */
			$errors[] = sprintf( __( 'Tekto Core به المنتور نسخهٔ %s یا بالاتر نیاز دارد.', 'tekto-core' ), self::MIN_ELEMENTOR );
		}

		return $errors;
	}

	/** آیا وابستگی اختیاری با حداقل نسخه حاضر است؟ */
	public static function has( string $dependency ): bool {
		switch ( $dependency ) {
			case 'woocommerce':
				return class_exists( 'WooCommerce' )
					&& defined( 'WC_VERSION' )
					&& version_compare( WC_VERSION, self::MIN_WC, '>=' );

			case 'jet-engine':
				if ( ! Integrations\Jet_Engine::is_active() ) {
					return false;
				}
				// نسخهٔ نامعلوم = بپذیر؛ ردِ اشتباهِ یک جت‌انجین سالم بدتر از
				// پذیرفتن نسخه‌ای است که به‌هرحال API آن با try و method_exists محافظت شده
				$version = Integrations\Jet_Engine::version();
				return '' === $version || version_compare( $version, self::MIN_JET, '>=' );

			case 'nested-elements':
				// ویجت‌های تودرتو (هر اسلاید یک کانتینر المنتور): المنتور ۳.۱۰+ با «کانتینر» فعال
				if ( ! class_exists( '\\Elementor\\Modules\\NestedElements\\Base\\Widget_Nested_Base' ) ) {
					return false;
				}
				$experiments = \Elementor\Plugin::$instance->experiments ?? null;
				return ! $experiments || ! method_exists( $experiments, 'is_feature_active' ) || $experiments->is_feature_active( 'container' );
		}

		return false;
	}

	/** نام خوانای یک وابستگی برای پیام‌ها */
	public static function label( string $dependency ): string {
		$labels = [
			/* translators: %s: minimum version */
			'woocommerce' => sprintf( __( 'ووکامرس %s+', 'tekto-core' ), self::MIN_WC ),
			/* translators: %s: minimum version */
			'jet-engine'  => sprintf( __( 'جت‌انجین %s+', 'tekto-core' ), self::MIN_JET ),
			'nested-elements' => __( 'المنتور با «کانتینر» فعال (برای اسلایدر تب‌دار)', 'tekto-core' ),
		];

		return $labels[ $dependency ] ?? $dependency;
	}
}
