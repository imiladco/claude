<?php
namespace Tekto_Core\Account;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پیشخوان حساب کاربری: خوشامد، سه کارت شمارنده (جاری، تحویل‌شده، همه)،
 * آخرین سفارش‌ها و میان‌برها. داده (data) از HTML (html) جداست تا تست‌پذیر بماند.
 */
final class Dashboard {

	/** وضعیت‌هایی که «جاری» حساب می‌شوند */
	public const ACTIVE = [ 'pending', 'on-hold', 'processing' ];

	/** @return array<string,mixed> */
	public static function data( \WP_User $user ): array {
		$count = static function ( array $status ) use ( $user ): int {
			$r = wc_get_orders( [ 'customer_id' => $user->ID, 'status' => $status, 'limit' => 1, 'paginate' => true, 'return' => 'ids' ] );

			return is_object( $r ) ? (int) $r->total : 0;
		};
		$recent = [];
		foreach ( wc_get_orders( [ 'customer_id' => $user->ID, 'limit' => 3, 'orderby' => 'date', 'order' => 'DESC' ] ) as $order ) {
			$date     = $order->get_date_created();
			$recent[] = [
				'number' => (string) $order->get_order_number(),
				'url'    => (string) $order->get_view_order_url(),
				'date'   => $date ? wc_format_datetime( $date ) : '',
				'status' => (string) $order->get_status(),
				'total'  => (string) $order->get_formatted_order_total(),
			];
		}
		$all    = array_keys( wc_get_order_statuses() );
		$url    = static fn( string $ep ): string => (string) wc_get_account_endpoint_url( $ep );
		$menu   = function_exists( 'wc_get_account_menu_items' ) ? (array) wc_get_account_menu_items() : [];
		$links  = [];
		foreach ( [ 'edit-address', 'edit-account', 'downloads', 'payment-methods' ] as $ep ) {
			if ( isset( $menu[ $ep ] ) ) {
				$links[] = [ 'key' => $ep, 'label' => (string) $menu[ $ep ], 'url' => $url( $ep ) ];
			}
		}

		return [
			'user'   => Skin::user_data( $user ),
			'stats'  => [
				[ 'key' => 'active', 'icon' => 'truck', 'label' => __( 'سفارش‌های جاری', 'tekto-core' ), 'value' => $count( self::ACTIVE ), 'url' => $url( 'orders' ) ],
				[ 'key' => 'done', 'icon' => 'rosette-check', 'label' => __( 'تحویل‌شده', 'tekto-core' ), 'value' => $count( [ 'completed' ] ), 'url' => $url( 'orders' ) ],
				[ 'key' => 'all', 'icon' => 'bag', 'label' => __( 'همهٔ سفارش‌ها', 'tekto-core' ), 'value' => $count( $all ), 'url' => $url( 'orders' ) ],
			],
			'recent' => $recent,
			'orders' => $url( 'orders' ),
			'shop'   => (string) wc_get_page_permalink( 'shop' ),
			'links'  => $links,
			'logout' => (string) wc_logout_url(),
		];
	}

	public static function html( array $d ): string {
		$h = '<div class="tk-acc-dash">';

		// خوشامد
		$h .= '<section class="tk-acc-card tk-acc-hello"><div class="tk-acc-hello__text">'
			/* translators: %s: نام کاربر */
			. '<h2 class="tk-acc-hello__title">' . esc_html( sprintf( __( 'سلام، %s', 'tekto-core' ), $d['user']['name'] ) ) . '</h2>'
			. '<p class="tk-acc-hello__lead">' . esc_html__( 'سفارش‌ها، آدرس‌ها و اطلاعات حسابت را از اینجا مدیریت کن.', 'tekto-core' ) . '</p></div>'
			. '<a class="tk-acc-btn tk-acc-btn--ghost" href="' . esc_url( $d['shop'] ) . '">' . esc_html__( 'ادامهٔ خرید', 'tekto-core' ) . self::icon( 'chevron-left' ) . '</a></section>';

		// شمارنده‌ها
		$h .= '<div class="tk-acc-stats">';
		foreach ( $d['stats'] as $s ) {
			$h .= '<a class="tk-acc-card tk-acc-stat is-' . esc_attr( $s['key'] ) . '" href="' . esc_url( $s['url'] ) . '">'
				. self::icon( $s['icon'], 'tk-acc-stat__icon' )
				. '<span class="tk-acc-stat__text"><strong class="tk-acc-stat__value">' . esc_html( Skin::fa( (string) (int) $s['value'] ) ) . '</strong>'
				. '<span class="tk-acc-stat__label">' . esc_html( $s['label'] ) . '</span></span></a>';
		}
		$h .= '</div>';

		// آخرین سفارش‌ها
		$h .= '<section class="tk-acc-card tk-acc-recent"><header class="tk-acc-card__head"><h3 class="tk-acc-card__title">' . esc_html__( 'آخرین سفارش‌ها', 'tekto-core' ) . '</h3>';
		if ( $d['recent'] ) {
			$h .= '<a class="tk-acc-more" href="' . esc_url( $d['orders'] ) . '">' . esc_html__( 'همه', 'tekto-core' ) . self::icon( 'chevron-left' ) . '</a>';
		}
		$h .= '</header>';
		if ( $d['recent'] ) {
			$h .= '<ul class="tk-acc-orders">';
			foreach ( $d['recent'] as $o ) {
				$h .= '<li class="tk-acc-order"><a class="tk-acc-order__link" href="' . esc_url( $o['url'] ) . '">'
					/* translators: %s: شمارهٔ سفارش */
					. '<span class="tk-acc-order__main"><strong class="tk-acc-order__num">' . sprintf( esc_html__( 'سفارش %s', 'tekto-core' ), '<bdi>' . esc_html( Skin::fa( '#' . $o['number'] ) ) . '</bdi>' ) . '</strong>'
					. '<span class="tk-acc-order__date">' . esc_html( $o['date'] ) . '</span></span>'
					. Skin::status_badge( $o['status'] )
					. '<span class="tk-acc-order__total">' . wp_kses_post( $o['total'] ) . '</span>'
					. self::icon( 'chevron-left', 'tk-acc-order__go' ) . '</a></li>';
			}
			$h .= '</ul>';
		} else {
			$h .= '<div class="tk-acc-empty">' . self::icon( 'bag', 'tk-acc-empty__icon' )
				. '<p>' . esc_html__( 'هنوز سفارشی ثبت نکرده‌ای.', 'tekto-core' ) . '</p>'
				. '<a class="tk-acc-btn" href="' . esc_url( $d['shop'] ) . '">' . esc_html__( 'شروع خرید', 'tekto-core' ) . '</a></div>';
		}
		$h .= '</section>';

		// میان‌برها
		if ( $d['links'] ) {
			$h .= '<nav class="tk-acc-links" aria-label="' . esc_attr__( 'میان‌برهای حساب', 'tekto-core' ) . '">';
			foreach ( $d['links'] as $l ) {
				$h .= '<a class="tk-acc-card tk-acc-link" href="' . esc_url( $l['url'] ) . '">' . self::icon( Skin::icon_for( $l['key'] ), 'tk-acc-link__icon' )
					. '<span>' . esc_html( $l['label'] ) . '</span>' . self::icon( 'chevron-left', 'tk-acc-link__go' ) . '</a>';
			}
			$h .= '</nav>';
		}

		return $h . '</div>';
	}

	private static function icon( string $name, string $class = '' ): string {
		return Icons::wrap( Icons::design( $name ), trim( 'tk-acc-ico ' . $class ) );
	}
}
