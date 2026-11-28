<?php
namespace Tekto_Core\Widgets\Offer_Timer;

use Tekto_Core\Products\Product_Resolver;
use Tekto_Core\Products\Sale_Deadline;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «تایمر آفر».
 *
 *   تنظیمات → Config → Schedule (+ Sale_Deadline) → Renderer → offer-timer.js
 */
class Offer_Timer extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-offer-timer';
	}

	public function get_title(): string {
		return esc_html__( 'تایمر آفر', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-countdown';
	}

	public function get_keywords(): array {
		return [ 'timer', 'countdown', 'offer', 'sale', 'discount', 'تایمر', 'شمارش', 'آفر', 'تخفیف', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-offer-timer' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-offer-timer' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$this->render_timer();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core offer timer: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش تایمر؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	private function render_timer(): void {
		$config   = Config::from_settings( $this->get_settings_for_display() );
		$now      = time();
		$preview  = $this->is_edit_mode();
		$schedule = Schedule::resolve( $config, $now, $this->sale_lookup( $config, $now ), self::default_anchor() );

		if ( $preview && '' !== $schedule->problem ) {
			$this->editor_notice( $schedule->problem . ' ' . __( 'برای استایل‌دادن، نمونه نمایش داده می‌شود.', 'tekto-core' ) );
			$schedule->end         = $now + 2 * DAY_IN_SECONDS + 12 * HOUR_IN_SECONDS + 56 * MINUTE_IN_SECONDS + 32;
			$schedule->not_started = false;
		}

		$original = $config->original_colors;
		$icons    = [
			'title' => Icons::wrap( Icons::inner( $config->title_icon_type, $config->title_icon, 'discount' ), 'tk-offer__title-icon', $original ),
			'timer' => Icons::wrap( Icons::inner( $config->timer_icon_type, $config->timer_icon, 'stopwatch' ), 'tk-offer__timer-icon', $original ),
			'link'  => Icons::wrap( Icons::inner( $config->link_icon_type, $config->link_icon, 'chevron-left' ), 'tk-offer__link-icon', $original ),
		];

		$links = [
			'title' => $this->link_attributes( 'tk_title_link', $config->title_link ),
			'link'  => $this->link_attributes( 'tk_link', $config->link ),
		];

		echo ( new Renderer( $config ) )->render( $schedule, $now, $this->get_id(), $icons, $links, $preview ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; icons are static SVG or Elementor output.
	}

	/** @return callable|null */
	private function sale_lookup( Config $config, int $now ) {
		if ( Config::SOURCE_SALE !== $config->source || ! function_exists( 'wc_get_product' ) ) {
			return null;
		}

		return static function () use ( $config, $now ) {
			if ( Config::SCOPE_CURRENT === $config->scope ) {
				$product = Product_Resolver::resolve();
				return $product ? Sale_Deadline::for_product( $product, $config->pick, $now ) : null;
			}

			return Sale_Deadline::find( [
				'categories' => Config::SCOPE_CATEGORIES === $config->scope ? $config->categories : [],
				'products'   => Config::SCOPE_PRODUCTS === $config->scope ? $config->products : [],
				'pick'       => $config->pick,
			], $now );
		};
	}

	/** چرخه‌های «برای همه» بدون زمان شروع، از نیمه‌شب به وقت سایت */
	private static function default_anchor(): int {
		$tz = function_exists( 'wp_timezone' ) ? wp_timezone() : new \DateTimeZone( 'UTC' );

		return ( new \DateTimeImmutable( '2024-01-01 00:00:00', $tz ) )->getTimestamp();
	}

	/** @return array<string,string> */
	private function link_attributes( string $key, array $link ): array {
		if ( ! $link ) {
			return [];
		}

		$this->add_link_attributes( $key, $link );

		$attrs = [];
		foreach ( (array) $this->get_render_attributes( $key ) as $name => $values ) {
			$attrs[ $name ] = implode( ' ', (array) $values );
		}

		return $attrs;
	}
}
