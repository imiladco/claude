<?php
namespace Darvazeh\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * یکپارچگی المنتور: دستهٔ اختصاصی «دروازه» در پنل ویجت‌ها و ویجت فرم ورود.
 * کلاس ویجت فقط بعد از بارگذاری المنتور لمس می‌شود.
 */
final class Module {

	public const CATEGORY = 'darvazeh';

	public static function hook(): void {
		add_action( 'elementor/elements/categories_registered', [ self::class, 'category' ] );
		add_action( 'elementor/widgets/register', [ self::class, 'widgets' ] );
	}

	public static function category( $manager ): void {
		$manager->add_category(
			self::CATEGORY,
			[
				'title' => esc_html__( 'دروازه', 'darvazeh' ),
				'icon'  => 'eicon-lock-user',
			]
		);
	}

	public static function widgets( $manager ): void {
		$manager->register( new Login_Widget() );
	}

	/** ویرایشگر یا پیش‌نمایش المنتور: فرم بدون شبکه و برای مدیرِ واردشده هم دیده شود */
	public static function editing(): bool {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$elementor = \Elementor\Plugin::$instance;
		return ( isset( $elementor->editor ) && $elementor->editor->is_edit_mode() )
			|| ( isset( $elementor->preview ) && $elementor->preview->is_preview_mode() );
	}
}
