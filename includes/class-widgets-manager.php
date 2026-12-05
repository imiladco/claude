<?php
namespace Tekto_Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فهرست ویجت‌ها و وابستگی هرکدام.
 *
 * افزودن ویجت تازه = یک سطر در WIDGETS. ویجتی که وابستگی‌اش نیست ثبت
 * نمی‌شود و مدیر یک بار در پیشخوان می‌بیند چرا.
 */
final class Widgets_Manager {

	public const CATEGORY = 'tekto';

	/** کلاس ویجت => وابستگی‌های اختیاری لازم */
	private const WIDGETS = [
		Widgets\Product_Price\Product_Price::class => [ 'woocommerce' ],
		Widgets\Button\Button::class               => [],
		Widgets\Offer_Timer\Offer_Timer::class     => [],
		Widgets\Product_Slider\Product_Slider::class => [ 'woocommerce', 'jet-engine' ],
		Widgets\Section_Header\Section_Header::class => [ 'woocommerce' ],
		Widgets\Sort_Header\Sort_Header::class       => [ 'woocommerce' ],
		Widgets\Brands\Brands::class                 => [ 'woocommerce' ],
		Widgets\Category_Showcase\Category_Showcase::class => [ 'woocommerce' ],
		Widgets\Product_List\Product_List::class     => [ 'woocommerce', 'jet-engine' ],
		Widgets\Icon_Header\Icon_Header::class       => [],
		Widgets\Icon_Box\Icon_Box::class             => [],
		Widgets\Icon_Boxes\Icon_Boxes::class         => [],
		Widgets\Tab_Slider\Tab_Slider::class         => [ 'nested-elements' ],
		Widgets\Text_Tabs\Text_Tabs::class           => [ 'nested-elements' ],
		Widgets\Breadcrumb\Breadcrumb::class         => [],
		Widgets\Social\Social::class                 => [],
		Widgets\Post_Showcase\Post_Showcase::class   => [ 'jet-engine' ],
		Widgets\Post_Meta\Post_Meta::class           => [],
		Widgets\Blog_Header\Blog_Header::class       => [],
		Widgets\Loop_Pagination\Loop_Pagination::class => [],
		Widgets\Content\Content::class               => [],
		Widgets\Toc\Toc::class                       => [],
		Widgets\Reviews\Reviews::class               => [],
		Widgets\Reviews_Summary\Reviews_Summary::class => [],
		Widgets\Suggest\Suggest::class               => [],
		Widgets\Product_Search\Product_Search::class => [],
		Widgets\Product_Filter\Product_Filter::class => [],
		Widgets\Price_Filter\Price_Filter::class     => [],
		Widgets\List_Toggles\List_Toggles::class     => [],
		Widgets\List_Sort\List_Sort::class           => [],
		Widgets\List_Mobile_Bar\List_Mobile_Bar::class => [],
		Widgets\Product_Gallery\Product_Gallery::class => [ 'woocommerce' ],
		Widgets\Product_Variations\Product_Variations::class => [ 'woocommerce' ],
		Widgets\Product_Cart\Product_Cart::class => [ 'woocommerce' ],
		Widgets\Product_Faq\Product_Faq::class => [],
		Widgets\Section_Nav\Section_Nav::class => [],
		Widgets\Product_Rating\Product_Rating::class => [],
		Widgets\Product_Spec_Cards\Product_Spec_Cards::class => [ 'woocommerce' ],
		Widgets\Cart_Page\Cart_Page::class => [ 'woocommerce' ],
		Widgets\Checkout\Checkout::class => [ 'woocommerce' ],
		Widgets\Order_Result\Order_Result::class => [ 'woocommerce' ],
		Widgets\Site_Header\Site_Header::class => [ 'woocommerce' ],
		Widgets\Product_Timer\Product_Timer::class => [ 'woocommerce' ],
		Widgets\Product_Specs\Product_Specs::class => [ 'woocommerce' ],
		Widgets\Product_Brand\Product_Brand::class => [ 'woocommerce' ],
	];

	public function hook(): void {
		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
		add_action( 'admin_notices', [ $this, 'render_skipped_notice' ] );
	}

	public function register_category( $elements_manager ): void {
		$elements_manager->add_category(
			self::CATEGORY,
			[
				'title' => esc_html__( 'تکتو', 'tekto-core' ),
				'icon'  => 'eicon-apps',
			]
		);
	}

	public function register_widgets( $widgets_manager ): void {
		foreach ( self::WIDGETS as $class => $dependencies ) {
			$missing = array_values( array_filter( $dependencies, static function ( $dependency ) {
				return ! Requirements::has( $dependency );
			} ) );

			if ( ! $missing ) {
				$widgets_manager->register( new $class() );
			}
		}
	}

	public function render_skipped_notice(): void {
		// فقط صفحهٔ افزونه‌ها، تا روی هر صفحهٔ پیشخوان مزاحم نشود
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$missing = [];
		foreach ( self::WIDGETS as $dependencies ) {
			foreach ( $dependencies as $dependency ) {
				if ( ! Requirements::has( $dependency ) ) {
					$missing[ $dependency ] = Requirements::label( $dependency );
				}
			}
		}

		if ( $missing ) {
			printf(
				'<div class="notice notice-info"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %s: list of plugins */
						__( 'برخی ویجت‌های Tekto Core غیرفعال‌اند چون این افزونه‌ها نصب یا به‌روز نیستند: %s', 'tekto-core' ),
						implode( '، ', $missing )
					)
				)
			);
		}
	}
}
