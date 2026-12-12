<?php
namespace Darvazeh\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * بلوک «فرم ورود دروازه» برای ویرایشگر وردپرس. پویا است: HTML همیشه از
 * Form ساخته می‌شود تا با تغییر تنظیمات، همهٔ برگه‌ها به‌روز باشند.
 */
final class Block {

	public const NAME = 'darvazeh/login';

	public static function hook(): void {
		add_action( 'init', [ self::class, 'register' ] );
	}

	public static function register(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		Assets::register();
		wp_register_script(
			'darvazeh-block',
			DARVAZEH_URL . 'assets/block/index.js',
			[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ],
			DARVAZEH_VERSION,
			true
		);
		register_block_type(
			self::NAME,
			[
				'api_version'     => 3,
				'title'           => __( 'فرم ورود دروازه', 'darvazeh' ),
				'category'        => 'widgets',
				'icon'            => 'lock',
				'editor_script'   => 'darvazeh-block',
				'style_handles'   => [ Assets::HANDLE ],
				'supports'        => [ 'html' => false, 'align' => [ 'wide', 'full' ] ],
				'attributes'      => [
					'title'       => [ 'type' => 'string', 'default' => '' ],
					'subtitle'    => [ 'type' => 'string', 'default' => '' ],
					'button'      => [ 'type' => 'string', 'default' => '' ],
					'imageSide'   => [ 'type' => 'string', 'default' => '' ],
					'imageMobile' => [ 'type' => 'string', 'default' => '' ],
					'showLogo'    => [ 'type' => 'boolean', 'default' => true ],
					'redirect'    => [ 'type' => 'string', 'default' => '' ],
					'align'       => [ 'type' => 'string', 'default' => '' ],
				],
				'render_callback' => [ self::class, 'render' ],
			]
		);
	}

	public static function render( array $attr ): string {
		$args = [
			'title'     => (string) ( $attr['title'] ?? '' ),
			'button'    => (string) ( $attr['button'] ?? '' ),
			'show_logo' => ! empty( $attr['showLogo'] ),
			'redirect'  => (string) ( $attr['redirect'] ?? '' ),
			// پیش‌نمایش ویرایشگر: مدیرِ واردشده هم خود فرم را ببیند
			'preview'   => self::editing(),
		];
		foreach ( [ 'subtitle' => 'subtitle', 'imageSide' => 'image_side', 'imageMobile' => 'image_mobile' ] as $from => $to ) {
			if ( '' !== (string) ( $attr[ $from ] ?? '' ) ) {
				$args[ $to ] = (string) $attr[ $from ];
			}
		}
		$html = Form::render( $args );
		return function_exists( 'get_block_wrapper_attributes' ) && ! self::editing()
			? '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>'
			: $html;
	}

	private static function editing(): bool {
		return defined( 'REST_REQUEST' ) && REST_REQUEST && isset( $_GET['context'] ) && 'edit' === $_GET['context']; // phpcs:ignore WordPress.Security.NonceVerification
	}
}
