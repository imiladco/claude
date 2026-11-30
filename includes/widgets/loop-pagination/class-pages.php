<?php
namespace Tekto_Core\Widgets\Loop_Pagination;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کدام شماره‌ها نمایش داده شوند (مثل paginate_links وردپرس):
 * end_size صفحه از دو سر، mid_size صفحه دو طرف صفحهٔ فعلی، بقیه «…».
 * طرح (صفحهٔ ۱ از ۱۲، هر دو ۱): ۱ ۲ … ۱۲
 */
final class Pages {

	/** @return array<int,int|string> شماره‌ها و 'dots' */
	public static function build( int $current, int $total, int $end, int $mid ): array {
		$total   = max( 1, $total );
		$current = max( 1, min( $total, $current ) );
		$end     = max( 1, $end );
		$show    = [];

		for ( $n = 1; $n <= $total; $n++ ) {
			if ( $n <= $end || $n > $total - $end || abs( $n - $current ) <= $mid ) {
				$show[] = $n;
			}
		}

		$out  = [];
		$last = 0;
		foreach ( $show as $n ) {
			if ( $n - $last === 2 ) {
				$out[] = $n - 1; // یک شمارهٔ تنها بهتر از «…»
			} elseif ( $n - $last > 2 ) {
				$out[] = 'dots';
			}
			$out[] = $n;
			$last  = $n;
		}

		return $out;
	}
}
