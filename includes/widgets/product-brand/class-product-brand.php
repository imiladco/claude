<?php
namespace Tekto_Core\Widgets\Product_Brand;

use Elementor\Controls_Manager;
use Tekto_Core\Products\Product_Resolver;
use Tekto_Core\Products\Query_Options;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Brands\Brands_Source;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «برند محصول»: [لوگو] برند اشنایدر الکتریک ‹ سیم افشان
 * لوگو و نام → صفحهٔ برند (یا بی‌لینک)؛ دستهٔ نهایی محصول → صفحهٔ دسته.
 */
class Product_Brand extends Widget_Base {

	use Style_Kit;

	public function get_name(): string {
		return 'tekto-product-brand';
	}

	public function get_title(): string {
		return esc_html__( 'برند محصول', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-product-meta';
	}

	public function get_keywords(): array {
		return [ 'brand', 'logo', 'category', 'product', 'برند', 'لوگو', 'دسته', 'محصول', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-brand', 'tekto-blog-header' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_brand', [ 'label' => esc_html__( 'برند محصول', 'tekto-core' ) ] );
		$this->add_control( 'product_source', [ 'label' => esc_html__( 'محصول', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'auto', 'options' => [ 'auto' => esc_html__( 'خودکار (محصول صفحه)', 'tekto-core' ), 'manual' => esc_html__( 'شناسهٔ دستی', 'tekto-core' ) ] ] );
		$this->add_control( 'product_id', [ 'label' => esc_html__( 'شناسهٔ محصول', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'dynamic' => [ 'active' => true ], 'condition' => [ 'product_source' => 'manual' ] ] );

		$this->add_responsive_control( 'show_logo', [
			'label'                => esc_html__( 'لوگوی برند', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'yes',
			'tablet_default'       => 'yes',
			'mobile_default'       => 'no',
			'options'              => [ 'yes' => esc_html__( 'نمایش', 'tekto-core' ), 'no' => esc_html__( 'پنهان', 'tekto-core' ) ],
			'selectors_dictionary' => [ 'yes' => 'display: inline-flex;', 'no' => 'display: none;' ],
			'selectors'            => [ '{{WRAPPER}} .tk-pb__logo' => '{{VALUE}}' ],
			'separator'            => 'before',
			'description'          => esc_html__( 'طرح: در موبایل لوگو نیست.', 'tekto-core' ),
		] );
		$this->add_control( 'logo_size', [
			'label'   => esc_html__( 'اندازهٔ تصویر لوگو', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'medium',
			'options' => [ 'thumbnail' => esc_html__( 'بندانگشتی', 'tekto-core' ), 'medium' => esc_html__( 'متوسط', 'tekto-core' ), 'full' => esc_html__( 'اصلی', 'tekto-core' ) ],
		] );
		$this->add_control( 'prefix', [ 'label' => esc_html__( 'پیش از نام برند', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'برند', 'tekto-core' ) ] );
		$this->add_control( 'brand_link', [
			'label'       => esc_html__( 'کلیک روی برند', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'archive',
			'options'     => [ 'archive' => esc_html__( 'صفحهٔ برند', 'tekto-core' ), 'none' => esc_html__( 'هیچ (بدون لینک)', 'tekto-core' ) ],
			'description' => esc_html__( 'برای لوگو و نام برند.', 'tekto-core' ),
		] );

		$this->add_control( 'show_category', [ 'label' => esc_html__( 'دستهٔ محصول', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'category_mode', [
			'label'     => esc_html__( 'کدام دسته', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'deepest',
			'options'   => [ 'deepest' => esc_html__( 'دستهٔ نهایی (دقیق‌ترین)', 'tekto-core' ), 'parent' => esc_html__( 'یک دسته بالاتر', 'tekto-core' ) ],
			'condition' => [ 'show_category' => 'yes' ],
		] );
		$this->add_control( 'category_link', [ 'label' => esc_html__( 'لینک به صفحهٔ دسته', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_category' => 'yes' ] ] );
		$this->add_control( 'sep_icon_type', [ 'label' => esc_html__( 'جداکننده', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => Icons::DESIGN, 'options' => [ Icons::DESIGN => esc_html__( 'طرح تکتو (‹)', 'tekto-core' ), Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ), Icons::NONE => esc_html__( 'بدون', 'tekto-core' ) ], 'condition' => [ 'show_category' => 'yes' ] ] );
		$this->add_control( 'sep_icon', [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => [ 'show_category' => 'yes', 'sep_icon_type' => Icons::CUSTOM ] ] );
		$this->add_control( 'no_brand', [
			'label'     => esc_html__( 'محصول بدون برند', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'category',
			'options'   => [ 'category' => esc_html__( 'فقط دسته', 'tekto-core' ), 'hide' => esc_html__( 'پنهان شود', 'tekto-core' ) ],
			'separator' => 'before',
		] );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w = '{{WRAPPER}} .tk-pb';
		$l = $w . ' .tk-pb__logo';

		$this->kit_section( 'st_layout', esc_html__( 'چیدمان', 'tekto-core' ) );
		$this->kit_align( 'st_align', esc_html__( 'جا', 'tekto-core' ), $w, 'justify-content: {{VALUE}};' );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصلهٔ لوگو و متن', 'tekto-core' ), $w, 'column-gap', 0, 80 );
		$this->kit_box( 'st_box', $w );
		$this->end_controls_section();

		$this->kit_section( 'st_logo', esc_html__( 'لوگو', 'tekto-core' ) );
		$this->kit_slider( 'st_logo_w', esc_html__( 'عرض', 'tekto-core' ), $l, 'width', 40, 300 );
		$this->kit_slider( 'st_logo_h', esc_html__( 'ارتفاع', 'tekto-core' ), $l, 'height', 30, 200 );
		$this->add_control( 'st_logo_fit', [ 'label' => esc_html__( 'قرار گرفتن تصویر', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'contain', 'options' => [ 'contain' => esc_html__( 'کامل دیده شود', 'tekto-core' ), 'cover' => esc_html__( 'قاب را پر کند', 'tekto-core' ) ], 'selectors' => [ $l . ' img' => 'object-fit: {{VALUE}};' ] ] );
		$this->kit_box( 'st_logo', $l );
		$this->kit_color( 'st_logo_border_h', esc_html__( 'رنگ حاشیه (هاور)', 'tekto-core' ), $l . ':hover', 'border-color' );
		$this->add_control( 'st_logo_gray', [ 'label' => esc_html__( 'خاکستری، رنگی با هاور', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'prefix_class' => 'tk-pb-gray-' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_text', esc_html__( 'متن', 'tekto-core' ) );
		$this->kit_typo( 'st_text_typo', $w . ' .tk-pb__trail' );
		$this->kit_typo( 'st_name_typo', $w . ' .tk-pb__name', esc_html__( 'نام برند (جدا)', 'tekto-core' ) );
		$this->kit_states( 'st_link', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $w . ' .tk-pb__brand, ' . $w . ' .tk-pb__cat' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $w . ' a.tk-pb__brand:hover, ' . $w . ' a.tk-pb__cat:hover' ],
		], [ 'color' ] );
		$this->kit_color( 'st_prefix_c', esc_html__( 'رنگ «برند»', 'tekto-core' ), $w . ' .tk-pb__prefix' );
		$this->add_control( 'st_underline', [ 'label' => esc_html__( 'خط زیر لینک با هاور', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'tk-pb-underline-' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_sep', esc_html__( 'جداکننده', 'tekto-core' ), [ 'show_category' => 'yes', 'sep_icon_type!' => Icons::NONE ] );
		$this->kit_slider( 'st_sep_size', esc_html__( 'اندازه', 'tekto-core' ), $w . ' .tk-pb__sep', 'font-size', 8, 40 );
		$this->kit_color( 'st_sep_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-pb__sep' );
		$this->kit_slider( 'st_sep_gap', esc_html__( 'فاصلهٔ دو طرف', 'tekto-core' ), $w . ' .tk-pb__trail', 'column-gap', 0, 40 );
		$this->end_controls_section();
	}

	/** برند محصول (اولین ترم طبقه‌بندی برند) یا null */
	private static function brand( int $product_id ) {
		$tax = Brands_Source::taxonomy();
		if ( '' === $tax ) {
			return null;
		}
		$terms = get_the_terms( $product_id, $tax );

		return is_array( $terms ) && $terms ? $terms[0] : null;
	}

	protected function render(): void {
		try {
			$s       = $this->get_settings_for_display();
			$manual  = 'manual' === ( $s['product_source'] ?? 'auto' ) ? absint( $s['product_id'] ?? 0 ) : 0;
			$product = Product_Resolver::resolve( $manual );
			$editing = $this->is_edit_mode();
			$brand   = $product ? self::brand( (int) $product->get_id() ) : null;
			$cat     = null;
			if ( $product && 'yes' === ( $s['show_category'] ?? 'yes' ) ) {
				$ids = Query_Options::context_terms( (int) $product->get_id(), 'parent' === ( $s['category_mode'] ?? '' ) ? 'parent' : 'deepest' );
				$cat = $ids ? get_term( $ids[0], 'product_cat' ) : null;
				$cat = $cat && ! is_wp_error( $cat ) ? $cat : null;
			}
			if ( ! $brand && ( 'hide' === ( $s['no_brand'] ?? 'category' ) || ! $cat ) ) {
				if ( ! $editing ) {
					return;
				}
				$this->editor_notice( $product ? __( 'این محصول برند ندارد؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) : __( 'محصولی پیدا نشد؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) );
				$brand = (object) [ 'term_id' => 0, 'name' => __( 'اشنایدر الکتریک', 'tekto-core' ), 'taxonomy' => '' ];
				$cat   = $cat ?: (object) [ 'term_id' => 0, 'name' => __( 'سیم افشان', 'tekto-core' ), 'taxonomy' => 'product_cat' ];
			}

			$link = static function ( $term, bool $on ): string {
				if ( ! $on || ! $term || empty( $term->term_id ) ) {
					return '';
				}
				$url = get_term_link( $term );
				return is_string( $url ) ? $url : '';
			};
			$brand_url = $brand ? $link( $brand, 'none' !== ( $s['brand_link'] ?? 'archive' ) ) : '';
			$cat_url   = $cat ? $link( $cat, 'yes' === ( $s['category_link'] ?? 'yes' ) ) : '';
			$tag       = static function ( string $url, string $class, string $inner, string $label = '' ): string {
				return '' !== $url
					? '<a class="' . $class . '" href="' . esc_url( $url ) . '"' . ( '' !== $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '>' . $inner . '</a>'
					: '<span class="' . $class . '">' . $inner . '</span>';
			};

			$html = '<div class="tk-pb">';
			if ( $brand ) {
				$img_id = ! empty( $brand->term_id ) && ! empty( $brand->taxonomy ) ? Brands_Source::image_id( (string) $brand->taxonomy, (int) $brand->term_id ) : 0;
				$size   = in_array( $s['logo_size'] ?? '', [ 'thumbnail', 'medium', 'full' ], true ) ? $s['logo_size'] : 'medium';
				$img    = $img_id ? wp_get_attachment_image( $img_id, $size, false, [ 'class' => 'tk-pb__img', 'alt' => $brand->name, 'loading' => 'lazy', 'decoding' => 'async' ] ) : '';
				if ( '' === $img && $editing ) {
					$img = '<span class="tk-pb__sample">' . esc_html__( 'لوگو', 'tekto-core' ) . '</span>'; // ویرایشگر: جای لوگو برای استایل‌دادن
				}
				if ( '' !== $img ) {
					// لینک لوگو برای صفحه‌خوان تکراری است (نام برند هم لینک است)
					$html .= '' !== $brand_url
						? '<a class="tk-pb__logo" href="' . esc_url( $brand_url ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>'
						: '<span class="tk-pb__logo">' . $img . '</span>';
				}
			}
			$html .= '<div class="tk-pb__trail">';
			if ( $brand ) {
				$prefix = isset( $s['prefix'] ) && is_scalar( $s['prefix'] ) ? trim( (string) $s['prefix'] ) : __( 'برند', 'tekto-core' );
				$html  .= $tag( $brand_url, 'tk-pb__brand', ( '' !== $prefix ? '<span class="tk-pb__prefix">' . esc_html( $prefix ) . '</span> ' : '' ) . '<span class="tk-pb__name">' . esc_html( $brand->name ) . '</span>' );
			}
			if ( $cat ) {
				if ( $brand ) {
					$type  = Icons::type( $s['sep_icon_type'] ?? Icons::DESIGN );
					$sep   = Icons::inner( $type, is_array( $s['sep_icon'] ?? null ) ? $s['sep_icon'] : [], 'chevron-left' );
					$html .= '' !== $sep ? '<span class="tk-pb__sep" aria-hidden="true">' . $sep . '</span>' : '';
				}
				$html .= $tag( $cat_url, 'tk-pb__cat', esc_html( $cat->name ) );
			}
			$html .= '</div></div>';

			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped above.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product brand: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش برند؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
