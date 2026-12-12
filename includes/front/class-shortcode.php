<?php
namespace Darvazeh\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [darvazeh] — فرم ورود در هر جای سایت، بدون المنتور.
 *
 *   [darvazeh title="ورود به باشگاه" image="none" redirect="/my-account/"]
 *
 * ویژگی‌ها: title، subtitle، button، placeholder، image (end|start|none)،
 * mobile_image (hide|top)، logo (yes|no)، redirect. هر ویژگی ننوشته از
 * تنظیمات افزونه می‌آید.
 */
final class Shortcode {

	public const TAG = 'darvazeh';

	public static function hook(): void {
		add_shortcode( self::TAG, [ self::class, 'render' ] );
	}

	/** @param array|string $atts */
	public static function render( $atts = [] ): string {
		$atts = shortcode_atts(
			[
				'title'        => '',
				'subtitle'     => '',
				'button'       => '',
				'placeholder'  => '',
				'image'        => '',
				'mobile_image' => '',
				'logo'         => 'yes',
				'redirect'     => '',
			],
			(array) $atts,
			self::TAG
		);

		$args = [
			'title'       => $atts['title'],
			'placeholder' => $atts['placeholder'],
			'button'      => $atts['button'],
			'show_logo'   => 'no' !== $atts['logo'],
			'redirect'    => $atts['redirect'],
		];
		if ( '' !== $atts['subtitle'] ) {
			$args['subtitle'] = $atts['subtitle'];
		}
		if ( '' !== $atts['image'] ) {
			$args['image_side'] = $atts['image'];
		}
		if ( in_array( $atts['mobile_image'], [ 'hide', 'top' ], true ) ) {
			$args['image_mobile'] = $atts['mobile_image'];
		}
		return Form::render( $args );
	}
}
