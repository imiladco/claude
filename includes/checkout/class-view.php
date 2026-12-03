<?php
namespace Tekto_Core\Checkout;

use Tekto_Core\Products\Cart_View;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * سبد و تسویهٔ ووکامرس ← دادهٔ نمایش صفحهٔ پرداخت: کالاها و جمع‌ها (همان
 * Cart_View صفحهٔ سبد)، بسته‌ها و نرخ‌های ارسال (با زمان تحویل و برچسب)،
 * کدهای تخفیف، کارمزدها، مالیات و درگاه‌های پرداخت در دسترس.
 */
final class View {

	public static function build(): array {
		$wc   = function_exists( 'WC' ) ? WC() : null;
		$cart = $wc && isset( $wc->cart ) ? $wc->cart : null;
		$base = Cart_View::build( $cart );
		$incl = function_exists( 'wc_tax_enabled' ) && wc_tax_enabled() && 'incl' === get_option( 'woocommerce_tax_display_cart' );

		$view = $base + [
			'packages'       => [],
			'needs_shipping' => false,
			'ship_wait'      => false,
			'coupons'        => [],
			'fees'           => [],
			'taxes'          => [],
			'gateways'       => [],
			'needs_payment'  => true,
		];
		if ( ! $cart ) {
			return $view;
		}

		// ---------- ارسال
		$needs = method_exists( $cart, 'needs_shipping' ) && $cart->needs_shipping();
		$view['needs_shipping'] = $needs && ( ! method_exists( $cart, 'show_shipping' ) || $cart->show_shipping() );
		// «نمایش هزینهٔ ارسال پس از ورود نشانی» در ووکامرس: تا نشانی کامل نشده پیام راهنما
		$view['ship_wait'] = $needs && ! $view['needs_shipping'];
		if ( $view['needs_shipping'] && method_exists( $wc, 'shipping' ) ) {
			$chosen = isset( $wc->session ) ? (array) $wc->session->get( 'chosen_shipping_methods', [] ) : [];
			foreach ( (array) $wc->shipping()->get_packages() as $i => $pkg ) {
				$rates = [];
				$pick  = $chosen[ $i ] ?? '';
				if ( '' === $pick && ! empty( $pkg['rates'] ) ) {
					$pick = (string) array_key_first( (array) $pkg['rates'] );
				}
				foreach ( (array) ( $pkg['rates'] ?? [] ) as $rid => $rate ) {
					$cost = (float) $rate->get_cost() + ( $incl ? array_sum( (array) $rate->get_taxes() ) : 0 );
					$rates[] = [
						'id'     => (string) $rid,
						'label'  => (string) $rate->get_label(),
						'cost'   => $cost,
						'free'   => $cost <= 0,
						'chosen' => (string) $rid === (string) $pick,
					] + Shipping_Meta::info( $rate );
				}
				$view['packages'][] = [
					'index' => (int) $i,
					'name'  => count( (array) $wc->shipping()->get_packages() ) > 1 ? (string) apply_filters( 'woocommerce_shipping_package_name', sprintf( /* translators: %d package number */ __( 'مرسولهٔ %d', 'tekto-core' ), $i + 1 ), $i, $pkg ) : '',
					'rates' => $rates,
				];
			}
		}

		// ---------- کدهای تخفیف، کارمزد، مالیات
		foreach ( (array) $cart->get_coupons() as $code => $coupon ) {
			$amount = (float) $cart->get_coupon_discount_amount( (string) $code, ! $incl );
			$view['coupons'][] = [ 'code' => (string) $code, 'amount' => $amount ];
		}
		foreach ( (array) $cart->get_fees() as $fee ) {
			$view['fees'][] = [ 'name' => (string) $fee->name, 'amount' => (float) $fee->total + ( $incl ? (float) $fee->tax : 0 ) ];
		}
		if ( function_exists( 'wc_tax_enabled' ) && wc_tax_enabled() && ! $incl ) {
			foreach ( (array) $cart->get_tax_totals() as $tax ) {
				$view['taxes'][] = [ 'name' => (string) $tax->label, 'amount' => (float) $tax->amount ];
			}
		}

		// ---------- پرداخت
		$view['needs_payment'] = method_exists( $cart, 'needs_payment' ) ? (bool) $cart->needs_payment() : true;
		if ( $view['needs_payment'] && method_exists( $wc, 'payment_gateways' ) ) {
			$available = (array) $wc->payment_gateways()->get_available_payment_gateways();
			if ( $available ) {
				$wc->payment_gateways()->set_current_gateway( $available );
			}
			foreach ( $available as $gw ) {
				$fields = '';
				if ( $gw->has_fields() ) {
					ob_start();
					$gw->payment_fields();
					$fields = (string) ob_get_clean();
				}
				$view['gateways'][] = [
					'id'     => (string) $gw->id,
					'title'  => (string) $gw->get_title(),
					'desc'   => trim( wp_strip_all_tags( (string) $gw->get_description() ) ),
					'icon'   => (string) $gw->get_icon(),
					'fields' => $fields,
					'chosen' => ! empty( $gw->chosen ),
					'button' => (string) ( $gw->order_button_text ?? '' ),
				];
			}
		}

		return $view;
	}

	/** نمونهٔ ویرایشگر (از طرح) */
	public static function sample(): array {
		$base = Cart_View::sample();

		return $base + [
			'packages'       => [
				[
					'index' => 0,
					'name'  => '',
					'rates' => [
						[ 'id' => 'flat_rate:1', 'label' => __( 'تیپاکس', 'tekto-core' ), 'cost' => 120000.0, 'free' => false, 'chosen' => true, 'eta' => __( 'بین ۴ تا ۵  روز کاری', 'tekto-core' ), 'badge' => __( 'تحویل دو ساعته', 'tekto-core' ), 'tone' => 'orange' ],
						[ 'id' => 'free_shipping:2', 'label' => __( 'اسنپ اکسپرس', 'tekto-core' ), 'cost' => 0.0, 'free' => true, 'chosen' => false, 'eta' => __( 'بین ۲ تا ۳ روز کاری', 'tekto-core' ), 'badge' => '', 'tone' => 'green' ],
					],
				],
			],
			'needs_shipping' => true,
			'coupons'        => [],
			'fees'           => [],
			'taxes'          => [],
			'gateways'       => [
				[ 'id' => 'tekto_online', 'title' => __( 'پرداخت اینترنتی', 'tekto-core' ), 'desc' => __( 'پرداخت آنلاین با تمامی کارت‌های بانکی', 'tekto-core' ), 'icon' => '', 'fields' => '', 'chosen' => true, 'button' => '' ],
				[ 'id' => 'tekto_snapp', 'title' => __( 'اسنپ پی', 'tekto-core' ), 'desc' => __( 'خرید ۴ قسطه با اسنپ پی', 'tekto-core' ), 'icon' => '', 'fields' => '', 'chosen' => false, 'button' => '' ],
				[ 'id' => 'tekto_torob', 'title' => __( 'ترب پی', 'tekto-core' ), 'desc' => __( 'خرید ۴ قسطه با ترب پی', 'tekto-core' ), 'icon' => '', 'fields' => '', 'chosen' => false, 'button' => '' ],
			],
			'needs_payment'  => true,
		];
	}
}
