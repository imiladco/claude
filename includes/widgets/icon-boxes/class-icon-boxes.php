<?php
namespace Tekto_Core\Widgets\Icon_Boxes;

use Tekto_Core\Widgets\Icon_Box\Style_Controls as Item_Style_Controls;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «باکس‌های آیکون»: همان باکس آیکون، تکرارشونده با رپیتر؛ مثل ردیف
 * «ضمانت اصالت | ارسال | بازگشت | پشتیبانی» با جداکنندهٔ بین آیتم‌ها.
 *
 *   هر آیتم یک .tk-ib کامل است (همان Renderer و همان تب استایل باکس آیکون
 *   برای همهٔ آیتم‌ها)؛ چیدمان فهرست (ردیف پخش / گرید / اسکرول افقی، برای
 *   هر دستگاه) و جداکننده‌ها این‌جاست. ظاهر: assets/css/widgets/icon-boxes.css
 */
class Icon_Boxes extends Widget_Base {

	use Content_Controls;
	use List_Controls;
	use Item_Style_Controls;

	public function get_name(): string {
		return 'tekto-icon-boxes';
	}

	public function get_title(): string {
		return esc_html__( 'باکس‌های آیکون (تکرارشونده)', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-info-box';
	}

	public function get_keywords(): array {
		return [ 'icon', 'box', 'list', 'repeater', 'features', 'services', 'guarantee', 'باکس', 'آیکون', 'ویژگی', 'ویژگی‌ها', 'ضمانت', 'خدمات', 'تکرار', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-icon-box', 'tekto-icon-boxes' ];
	}

	/** شمارش عدد و وسط‌چینی اسکرول (فقط وقتی لازم است کاری می‌کند). */
	public function get_script_depends(): array {
		return [ 'tekto-icon-box' ];
	}

	/** تب استایل باکس آیکون، برای هر آیتم */
	protected function ib_list(): bool {
		return true;
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_list_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$c = Config::from_settings( $this->get_settings_for_display() );

			$links = [];
			foreach ( $c->items as $i => $item ) {
				$links[ $i ] = $item['box']->has_link() ? $this->link_attrs( 'tk_ibs_link_' . $i, $item['box']->link ) : [];
			}

			$html = Renderer::render( $c, $links );
			if ( '' === $html ) {
				$this->editor_notice( __( 'هنوز آیتمی با آیکون یا متن اضافه نشده است.', 'tekto-core' ) );
				return;
			}

			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core icon boxes: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش باکس‌های آیکون؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
