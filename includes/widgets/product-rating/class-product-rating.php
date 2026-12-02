<?php
namespace Tekto_Core\Widgets\Product_Rating;

use Elementor\Controls_Manager;
use Tekto_Core\Reviews\Store;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «امتیاز و تعداد نظرات»: «★ ۴.۵ از ۱۲۴ نظر» و «💬 ۱۲۴ نظر ‹» که با
 * کلیک نرم به بخش نظرات همان صفحه می‌رود. داده همان خلاصهٔ نظرات است
 * (امتیاز و تعداد نقد ووکامرس برای محصول، دیدگاه‌های امتیازدار برای نوشته).
 */
class Product_Rating extends Widget_Base {

	use Style_Kit;

	public const TARGET = '#reviews, .elementor-widget-tekto-reviews-summary, .elementor-widget-tekto-reviews, #comments';

	public function get_name(): string {
		return 'tekto-product-rating';
	}

	public function get_title(): string {
		return esc_html__( 'امتیاز و تعداد نظرات', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-rating';
	}

	public function get_keywords(): array {
		return [ 'rating', 'reviews', 'stars', 'comments', 'count', 'امتیاز', 'نظر', 'ستاره', 'تعداد', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-rating' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-product-rating' ];
	}

	private function icon_control( string $id, string $label, string $design_label ): void {
		$this->add_control( $id . '_type', [ 'label' => $label, 'type' => Controls_Manager::SELECT, 'default' => Icons::DESIGN, 'options' => [ Icons::DESIGN => $design_label, Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ), Icons::NONE => esc_html__( 'بدون آیکون', 'tekto-core' ) ] ] );
		$this->add_control( $id, [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => [ $id . '_type' => Icons::CUSTOM ] ] );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_rating', [ 'label' => esc_html__( 'امتیاز', 'tekto-core' ) ] );
		$this->add_control( 'show_rating', [ 'label' => esc_html__( 'نمایش امتیاز', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$r = [ 'show_rating' => 'yes' ];
		$this->add_control( 'of_text', [ 'label' => esc_html__( 'متن کنار امتیاز', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'از {n} نظر', 'tekto-core' ), 'description' => esc_html__( '{n} = تعداد نظرهای امتیازدار', 'tekto-core' ), 'condition' => $r ] );
		$this->add_control( 'decimal', [ 'label' => esc_html__( 'امتیاز با یک رقم اعشار (۴.۵)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => $r ] );
		$this->add_control( 'empty_rating', [ 'label' => esc_html__( 'بدون امتیاز', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'show', 'options' => [ 'show' => esc_html__( 'ستاره + متن «بدون امتیاز»', 'tekto-core' ), 'hide' => esc_html__( 'پنهان', 'tekto-core' ) ], 'condition' => $r ] );
		$this->add_control( 'empty_text', [ 'label' => esc_html__( 'متن بدون امتیاز', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'هنوز امتیازی ثبت نشده', 'tekto-core' ), 'condition' => $r + [ 'empty_rating' => 'show' ] ] );
		$this->icon_control( 'star_icon', esc_html__( 'آیکون ستاره', 'tekto-core' ), esc_html__( 'ستاره (طرح)', 'tekto-core' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_link', [ 'label' => esc_html__( 'تعداد نظرات', 'tekto-core' ) ] );
		$this->add_control( 'show_link', [ 'label' => esc_html__( 'نمایش تعداد نظرات', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$l = [ 'show_link' => 'yes' ];
		$this->add_control( 'count_source', [ 'label' => esc_html__( 'شمارش', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'reviews', 'options' => [ 'reviews' => esc_html__( 'نظرها (بدون پاسخ‌ها)', 'tekto-core' ), 'all' => esc_html__( 'همهٔ دیدگاه‌ها با پاسخ‌ها', 'tekto-core' ) ], 'condition' => $l ] );
		$this->add_control( 'count_text', [ 'label' => esc_html__( 'متن', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( '{n} نظر', 'tekto-core' ), 'condition' => $l ] );
		$this->add_control( 'first_text', [ 'label' => esc_html__( 'متن بدون نظر', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'ثبت اولین نظر', 'tekto-core' ), 'condition' => $l ] );
		$this->add_control( 'link', [ 'label' => esc_html__( 'با کلیک', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'section', 'options' => [ 'section' => esc_html__( 'پرش نرم به بخش نظرات همین صفحه', 'tekto-core' ), 'url' => esc_html__( 'لینک دلخواه', 'tekto-core' ), 'none' => esc_html__( 'بدون لینک', 'tekto-core' ) ], 'condition' => $l ] );
		$this->add_control( 'target', [ 'label' => esc_html__( 'بخش نظرات', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => self::TARGET, 'description' => esc_html__( 'شناسه یا انتخابگر CSS؛ چند مورد با ویرگول = اولین موردی که در صفحه هست. پیش‌فرض: ویجت‌های نظرات تکتو.', 'tekto-core' ), 'condition' => $l + [ 'link' => 'section' ] ] );
		$this->add_control( 'url', [ 'label' => esc_html__( 'لینک', 'tekto-core' ), 'type' => Controls_Manager::URL, 'dynamic' => [ 'active' => true ], 'condition' => $l + [ 'link' => 'url' ] ] );
		$this->icon_control( 'comments_icon', esc_html__( 'آیکون نظرات', 'tekto-core' ), esc_html__( 'گفتگو (طرح)', 'tekto-core' ) );
		$this->icon_control( 'arrow_icon', esc_html__( 'آیکون فلش', 'tekto-core' ), esc_html__( 'فلش (طرح)', 'tekto-core' ) );
		$this->add_control( 'persian_digits', [ 'label' => esc_html__( 'ارقام فارسی', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w = '{{WRAPPER}} .tk-pr';

		$this->kit_section( 'st_layout', esc_html__( 'چیدمان', 'tekto-core' ) );
		$this->add_responsive_control( 'st_justify', [
			'label'     => esc_html__( 'جای دو بخش', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [ '' => esc_html__( 'پیش‌فرض (دو طرف)', 'tekto-core' ), 'space-between' => esc_html__( 'دو طرف', 'tekto-core' ), 'flex-start' => esc_html__( 'راست', 'tekto-core' ), 'center' => esc_html__( 'وسط', 'tekto-core' ), 'flex-end' => esc_html__( 'چپ', 'tekto-core' ) ],
			'selectors' => [ $w => 'justify-content: {{VALUE}};' ],
		] );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصلهٔ دو بخش', 'tekto-core' ), $w, 'column-gap', 0, 120 );
		$this->kit_box( 'st_box', $w );
		$this->end_controls_section();

		$this->kit_section( 'st_rating', esc_html__( 'امتیاز', 'tekto-core' ), [ 'show_rating' => 'yes' ] );
		$this->kit_slider( 'st_star', esc_html__( 'اندازهٔ ستاره', 'tekto-core' ), $w, '--tk-pr-star: {{SIZE}}{{UNIT}};', 10, 60 );
		$this->kit_color( 'st_star_c', esc_html__( 'رنگ ستاره', 'tekto-core' ), $w, '--tk-pr-star-c' );
		$this->add_control( 'st_star_fill', [ 'label' => esc_html__( 'ستارهٔ توپُر', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'prefix_class' => 'tk-pr-fill-' ] );
		$this->kit_slider( 'st_rating_gap', esc_html__( 'فاصلهٔ اجزا', 'tekto-core' ), $w . ' .tk-pr__rating', 'gap', 0, 40 );
		$this->kit_typo( 'st_avg_typo', $w . ' .tk-pr__avg', esc_html__( 'امتیاز', 'tekto-core' ) );
		$this->kit_color( 'st_avg_c', esc_html__( 'رنگ امتیاز', 'tekto-core' ), $w . ' .tk-pr__avg' );
		$this->kit_typo( 'st_of_typo', $w . ' .tk-pr__of', esc_html__( 'متن کنار امتیاز', 'tekto-core' ) );
		$this->kit_color( 'st_of_c', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-pr__of' );
		$this->end_controls_section();

		$a = $w . ' .tk-pr__link';
		$this->kit_section( 'st_link', esc_html__( 'تعداد نظرات', 'tekto-core' ), [ 'show_link' => 'yes' ] );
		$this->kit_slider( 'st_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $w, '--tk-pr-icon: {{SIZE}}{{UNIT}};', 10, 60 );
		$this->kit_slider( 'st_arrow', esc_html__( 'اندازهٔ فلش', 'tekto-core' ), $w, '--tk-pr-arrow: {{SIZE}}{{UNIT}};', 8, 48 );
		$this->kit_slider( 'st_link_gap', esc_html__( 'فاصلهٔ آیکون و متن', 'tekto-core' ), $a, '--tk-pr-link-gap: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'st_arrow_gap', esc_html__( 'فاصلهٔ متن و فلش', 'tekto-core' ), $a, '--tk-pr-arrow-gap: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_typo( 'st_count_typo', $a . ' .tk-pr__count' );
		$this->kit_states( 'st_link', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $a ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $a . ':hover' ],
		], [ 'color', 'icon' ], '%s .tk-pr__icon, %s .tk-pr__arrow' );
		$this->end_controls_section();
	}

	private function icon( array $s, string $id, string $design ): string {
		return Icons::wrap( Icons::inner( Icons::type( $s[ $id . '_type' ] ?? Icons::DESIGN ), is_array( $s[ $id ] ?? null ) ? $s[ $id ] : [], $design ), 'tk-pr__svg' );
	}

	protected function render(): void {
		try {
			$s    = $this->get_settings_for_display();
			$post = \Tekto_Core\Widgets\Content\Source::post( 'auto' );
			$edit = $this->is_edit_mode();
			if ( $post && ! in_array( $post->post_type, [ 'elementor_library', 'jet-engine' ], true ) ) {
				$st   = Store::stats( $post );
				$data = [ 'average' => $st['average'], 'count' => $st['count'], 'comments' => 'all' === ( $s['count_source'] ?? 'reviews' ) ? (int) get_comments_number( $post ) : $st['count'] ];
			} elseif ( $edit ) {
				$this->editor_notice( __( 'نمونه نمایش داده می‌شود؛ در صفحهٔ محصول امتیاز واقعی می‌آید.', 'tekto-core' ) );
				$data = [ 'average' => 4.5, 'count' => 124, 'comments' => 124 ];
			} else {
				return;
			}

			$link   = in_array( $s['link'] ?? '', [ 'url', 'none' ], true ) ? $s['link'] : 'section';
			$target = trim( (string) ( $s['target'] ?? '' ) ) ?: self::TARGET;
			$href   = '';
			if ( 'url' === $link ) {
				$href = (string) ( ( (array) ( $s['url'] ?? [] ) )['url'] ?? '' );
			} elseif ( 'section' === $link ) {
				$first = trim( explode( ',', $target )[0] );
				$href  = preg_match( '/^#[A-Za-z][\w-]*$/', $first ) ? $first : '#reviews';
			}

			echo Renderer::render( $data, [ // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
				'show_rating'  => 'yes' === ( $s['show_rating'] ?? 'yes' ),
				'show_link'    => 'yes' === ( $s['show_link'] ?? 'yes' ),
				'decimal'      => 'yes' === ( $s['decimal'] ?? 'yes' ),
				'persian'      => 'yes' === ( $s['persian_digits'] ?? 'yes' ),
				'of_text'      => (string) ( $s['of_text'] ?? '' ),
				'count_text'   => (string) ( $s['count_text'] ?? '' ) ?: '{n}',
				'empty_text'   => (string) ( $s['empty_text'] ?? '' ),
				'first_text'   => (string) ( $s['first_text'] ?? '' ),
				'empty_rating' => (string) ( $s['empty_rating'] ?? 'show' ),
				'href'         => $href,
				'target'       => 'section' === $link ? $target : '',
				'icons'        => [
					'star'     => $this->icon( $s, 'star_icon', 'star' ),
					'comments' => $this->icon( $s, 'comments_icon', 'messages' ),
					'arrow'    => $this->icon( $s, 'arrow_icon', 'chevron-left' ),
				],
			] );
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product rating: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش امتیاز؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
