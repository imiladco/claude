<?php
namespace Tekto_Core\Widgets\Tab_Slider;

use Elementor\Modules\NestedElements\Base\Widget_Nested_Base;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «اسلایدر تب‌دار»: هر اسلاید یک کانتینر المنتور است (مثل Carousel
 * تودرتوی المنتور) و بالای آن ردیف تب‌های دایره‌ای با تصویر، هم‌خانوادهٔ
 * نسخهٔ موبایل «نمایش دسته‌بندی‌ها».
 *
 *   تنظیمات → Config → Renderer (+ کانتینرهای فرزند) → tab-slider.js
 *   ویرایشگر: content_template() همان اسکلت را می‌سازد و المنتور هر
 *   کانتینر را داخل .tk-ts__slide هم‌شماره‌اش می‌گذارد.
 */
class Tab_Slider extends Widget_Nested_Base {

	use Style_Kit;
	use Content_Controls;
	use Style_Controls;

	/** تب‌های پیش‌فرض، مثل طرح */
	private const DEFAULT_TABS = [ 'ابزار اندازه‌گیری', 'لحیم‌کاری', 'ابزار دستی', 'کابل و سیم' ];

	/** تب‌های متنی با خط زیرین (ویجت فرزند «تب‌های متنی») به‌جای دایره‌های تصویری */
	protected function ts_text(): bool {
		return false;
	}

	/** عنوان تب‌های پیش‌فرض (تعداد = تعداد کانتینرهای پیش‌فرض) */
	protected function ts_tabs(): array {
		return self::DEFAULT_TABS;
	}

	public function get_name(): string {
		return 'tekto-tab-slider';
	}

	public function get_title(): string {
		return esc_html__( 'اسلایدر تب‌دار', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-slider-push';
	}

	public function get_categories(): array {
		return [ Widgets_Manager::CATEGORY ];
	}

	public function get_keywords(): array {
		return [ 'slider', 'carousel', 'tabs', 'banner', 'hero', 'nested', 'اسلایدر', 'اسلاید', 'بنر', 'تب', 'کروسل', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-tab-slider' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-tab-slider' ];
	}

	/* ---------------- تودرتو ---------------- */

	/** کانتینر پیش‌فرض هر اسلاید: خام، مثل کانتینر تازهٔ خودِ المنتور */
	private function slide_container( int $n ): array {
		return [
			'elType'   => 'container',
			'settings' => [
				/* translators: %d: slide number */
				'_title'        => sprintf( $this->ts_text() ? __( 'تب %d', 'tekto-core' ) : __( 'اسلاید %d', 'tekto-core' ), $n ),
				'content_width' => 'full',
			],
		];
	}

	protected function get_default_children_elements(): array {
		return array_map( [ $this, 'slide_container' ], range( 1, count( $this->ts_tabs() ) ) );
	}

	protected function get_default_repeater_title_setting_key(): string {
		return 'tab_title';
	}

	protected function get_default_children_title(): string {
		/* translators: %d: slide number */
		return $this->ts_text() ? esc_html__( 'تب %d', 'tekto-core' ) : esc_html__( 'اسلاید %d', 'tekto-core' );
	}

	protected function get_default_children_placeholder_selector(): string {
		return '.tk-ts__track';
	}

	protected function get_default_children_container_placeholder_selector(): string {
		return '.tk-ts__slide';
	}

	/* ---------------- کنترل‌ها ---------------- */

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	/* ---------------- رندر ---------------- */

	protected function is_edit_mode(): bool {
		$elementor = \Elementor\Plugin::$instance;

		return ( isset( $elementor->editor ) && $elementor->editor->is_edit_mode() )
			|| ( isset( $elementor->preview ) && $elementor->preview->is_preview_mode() );
	}

	protected function render(): void {
		try {
			$this->render_slider();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core tab slider: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			if ( $this->is_edit_mode() ) {
				printf( '<div class="tk-editor-notice">%s</div>', esc_html__( 'خطا در نمایش اسلایدر؛ جزئیات در debug.log.', 'tekto-core' ) );
			}
		}
	}

	private function render_slider(): void {
		$c          = Config::from_settings( $this->get_settings_for_display(), $this->ts_text() );
		$c->editing = $this->is_edit_mode();

		if ( ! $c->slides ) {
			if ( $c->editing ) {
				printf( '<div class="tk-editor-notice">%s</div>', esc_html__( 'اسلایدی تعریف نشده؛ از «اسلایدها» اضافه کنید.', 'tekto-core' ) );
			}
			return;
		}

		$children = [];
		$images   = [];
		foreach ( $c->slides as $i => $slide ) {
			ob_start();
			$this->print_child( $i );
			$children[ $i ] = (string) ob_get_clean();
			$images[ $i ]   = $c->text ? '' : $this->image( $c, $slide );
		}

		$o     = false;
		$icons = [
			'prev' => Icons::wrap( Icons::inner( $c->prev_icon_type, $c->prev_icon, 'chevron-right' ), 'tk-ts__arrow-icon', $o ),
			'next' => Icons::wrap( Icons::inner( $c->next_icon_type, $c->next_icon, 'chevron-left' ), 'tk-ts__arrow-icon', $o ),
		];

		echo Renderer::render( $c, $children, $images, $icons, (string) $this->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; children are Elementor elements.
	}

	private function image( Config $c, array $slide ): string {
		if ( $slide['image'] ) {
			$html = (string) wp_get_attachment_image( $slide['image'], $c->image_size, false, [
				'class'    => 'tk-ts__img',
				'alt'      => '',
				'loading'  => 'lazy',
				'decoding' => 'async',
			] );
			if ( '' !== $html ) {
				return $html;
			}
		}

		if ( '' !== $slide['image_url'] && false === strpos( $slide['image_url'], 'placeholder.png' ) ) {
			return '<img class="tk-ts__img" src="' . esc_url( $slide['image_url'] ) . '" alt="" loading="lazy" decoding="async">';
		}

		return '';
	}

	/**
	 * قالب ویرایشگر: همان اسکلت رندر سرور. المنتور کانتینرهای فرزند را در
	 * .tk-ts__slide هم‌شماره می‌گذارد؛ اسکریپت فرانت روی همین سوار می‌شود.
	 */
	protected function content_template(): void {
		?>
		<#
		var slides = settings.slides || [];
		if ( ! slides.length ) { #>
			<div class="tk-editor-notice"><?php echo esc_html__( 'اسلایدی تعریف نشده؛ از «اسلایدها» اضافه کنید.', 'tekto-core' ); ?></div>
		<# } else {
			var text = <?php echo $this->ts_text() ? 'true' : 'false'; ?>,
				uid = view.getIDInt().toString(),
				on = function ( v ) { return 'yes' === v; },
				pick = function ( v, list, d ) { return list.indexOf( v ) > -1 ? v : d; },
				num = function ( v, d, min, max ) { v = parseInt( v && v.size !== undefined ? v.size : v, 10 ); return isNaN( v ) ? d : Math.min( max, Math.max( min, v ) ); },
				effect = pick( settings.effect, [ 'slide', 'fade', 'curtain', 'zoom' ], text ? 'fade' : 'slide' ),
				motion = pick( settings.content_motion, [ 'rise', 'blur', 'zoom', 'none' ], 'rise' ),
				progress = text ? pick( settings.progress, [ 'ink', 'dots', 'none' ], 'ink' ) : pick( settings.progress, [ 'ring', 'dots', 'both', 'none' ], 'ring' ),
				ease = { smooth: 'cubic-bezier(0.22, 0.8, 0.24, 1)', snappy: 'cubic-bezier(0.65, 0, 0.35, 1)', spring: 'cubic-bezier(0.34, 1.4, 0.64, 1)', linear: 'linear' }[ settings.easing ] || 'cubic-bezier(0.22, 0.8, 0.24, 1)',
				speed = num( settings.speed, 700, 150, 3000 ),
				delay = num( settings.autoplay_delay, 6000, 1500, 30000 ),
				stagger = num( settings.content_stagger, 90, 0, 400 ),
				start = Math.min( slides.length - 1, Math.max( 0, num( settings.start_slide, 1, 1, 99 ) - 1 ) ),
				tabs = on( settings.show_tabs ),
				label = settings.aria_label || ( text ? '<?php echo esc_js( __( 'تب‌ها', 'tekto-core' ) ); ?>' : '<?php echo esc_js( __( 'اسلایدر', 'tekto-core' ) ); ?>' ),
				cfg = { effect: effect, speed: speed, autoplay: false, delay: delay, pause: true, loop: on( settings.loop ), swipe: on( settings.swipe ), mouse: false, start: start },
				classes = [ 'tk-ts', 'tk-ts--fx-' + effect, 'tk-ts--content-' + motion, 'tk-ts--progress-' + progress ];
			if ( on( settings.dots_dynamic ) ) { classes.push( 'tk-ts--dots-dynamic' ); }
			if ( ! tabs ) { classes.push( 'tk-ts--no-tabs' ); }
			if ( text ) { classes.push( 'tk-ts--text' ); }
			var arrow = function ( which, fallback ) {
				if ( 'custom' === settings[ which + '_type' ] && settings[ which ] && settings[ which ].value ) {
					var icon = elementor.helpers.renderIcon( view, settings[ which ], { 'aria-hidden': true }, 'i', 'object' );
					return icon && icon.rendered ? '<span class="tk-icon tk-ts__arrow-icon" aria-hidden="true">' + icon.value + '</span>' : '';
				}
				return '<span class="tk-icon tk-ts__arrow-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">' + fallback + '</svg></span>';
			};
		#>
		<div class="{{ classes.join( ' ' ) }}" role="region" aria-label="{{ label }}" data-tk-ts="{{ JSON.stringify( cfg ) }}" style="--tk-ts-speed:{{ speed }}ms;--tk-ts-ease:{{ ease }};--tk-ts-delay:{{ delay }}ms;--tk-ts-stagger:{{ stagger }}ms">
			<# if ( tabs ) { #>
			<div class="tk-ts__tabs-wrap"><div class="tk-ts__tabs" role="tablist" aria-label="{{ label }}">
				<# _.each( slides, function ( slide, i ) {
					var title = slide.tab_title || '', img = slide.tab_image && slide.tab_image.url && slide.tab_image.url.indexOf( 'placeholder.png' ) < 0 ? slide.tab_image.url : '';
				#>
				<button type="button" class="tk-ts__tab<# if ( i === start ) { #> is-active<# } #>" role="tab" id="tk-ts-{{ uid }}-t{{ i }}" aria-controls="tk-ts-{{ uid }}-p{{ i }}" aria-selected="{{ i === start ? 'true' : 'false' }}" tabindex="{{ i === start ? 0 : -1 }}" style="--i:{{ i }}">
					<# if ( ! text ) { #><span class="tk-ts__tile"><span class="tk-ts__media">
						<# if ( img ) { #><img class="tk-ts__img" src="{{ img }}" alt=""><# } else if ( 'yes' === settings.tab_placeholder ) { #><span class="tk-ts__ph" aria-hidden="true">{{ title.charAt( 0 ) }}</span><# } #>
					</span></span><# } #>
					<# if ( title ) { #><span class="tk-ts__name">{{ title }}</span><# } #>
				</button>
				<# } ); #>
				<# if ( text ) { #><span class="tk-ts__ink" aria-hidden="true"><span class="tk-ts__ink-fill"></span></span><# } #>
			</div></div>
			<# } #>
			<div class="tk-ts__stage">
				<div class="tk-ts__viewport"><div class="tk-ts__track"><# _.each( slides, function ( slide, i ) { #><div class="tk-ts__slide elementor-repeater-item-{{ slide._id }}<# if ( i === start ) { #> is-active<# } #>" id="tk-ts-{{ uid }}-p{{ i }}" role="tabpanel" aria-labelledby="tk-ts-{{ uid }}-t{{ i }}"></div><# } ); #></div></div>
				<# if ( on( settings.arrows ) && slides.length > 1 ) { #>
				<div class="tk-ts__arrows">
					<button type="button" class="tk-ts__arrow tk-ts__arrow--prev" aria-label="<?php echo esc_attr__( 'اسلاید قبلی', 'tekto-core' ); ?>">{{{ arrow( 'prev_icon', '<path d="M9 6l6 6l-6 6"/>' ) }}}</button>
					<button type="button" class="tk-ts__arrow tk-ts__arrow--next" aria-label="<?php echo esc_attr__( 'اسلاید بعدی', 'tekto-core' ); ?>">{{{ arrow( 'next_icon', '<path d="M15 6l-6 6l6 6"/>' ) }}}</button>
				</div>
				<# } #>
			</div>
			<# if ( on( settings.dots ) && slides.length > 1 ) { #>
			<div class="tk-ts__dots"><# _.each( slides, function ( slide, i ) { #><button type="button" class="tk-ts__dot<# if ( i === start ) { #> is-active<# } #>" aria-label="{{ slide.tab_title || i + 1 }}" style="--d:{{ Math.abs( i - start ) }}"><span class="tk-ts__dot-fill"></span></button><# } ); #></div>
			<# } #>
			<span class="tk-ts__clock" aria-hidden="true"></span>
		</div>
		<# } #>
		<?php
	}
}
