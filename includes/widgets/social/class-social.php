<?php
namespace Tekto_Core\Widgets\Social;

use Tekto_Core\Integrations\Jet_Engine;
use Tekto_Core\Products\Wishlist;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «شبکه‌های اجتماعی»: لینک پروفایل‌ها یا اشتراک‌گذاری صفحه.
 *
 *   تنظیمات → Config → Renderer (Networks لینک‌ها و آیکون‌ها را می‌سازد)
 */
class Social extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-social';
	}

	public function get_title(): string {
		return esc_html__( 'شبکه‌های اجتماعی', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-social-icons';
	}

	public function get_keywords(): array {
		return [ 'social', 'share', 'instagram', 'whatsapp', 'telegram', 'icons', 'شبکه', 'اجتماعی', 'اشتراک', 'اینستاگرام', 'واتساپ', 'تلگرام', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-social' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-social' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$c      = Config::from_settings( $this->get_settings_for_display() );
			$target = Config::MODE_SHARE === $c->mode ? $this->share_target( $c ) : [ 'url' => '', 'title' => '' ];
			if ( $c->has_save() ) {
				$target += $this->save_target();
				Wishlist::enqueue();
			}
			$html = Renderer::render( $c, $target );

			if ( '' === $html && $this->is_edit_mode() ) {
				$this->editor_notice( __( 'هیچ شبکه‌ای لینک ندارد؛ شناسه یا لینک هر شبکه را در تب محتوا وارد کنید.', 'tekto-core' ) );
			}

			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core social: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش شبکه‌های اجتماعی؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	/** محصولِ دکمهٔ «ذخیره»: محصول کارت لیستینگ، وگرنه محصول همین صفحه */
	private function save_target(): array {
		$id     = 0;
		$object = Jet_Engine::current_object();
		if ( $object instanceof \WP_Post && 'product' === $object->post_type ) {
			$id = (int) $object->ID;
		} elseif ( in_the_loop() && 'product' === get_post_type() ) {
			$id = (int) get_the_ID();
		} elseif ( is_singular( 'product' ) ) {
			$id = (int) get_queried_object_id();
		}
		$preview = $this->is_edit_mode();

		return [
			'product' => $id,
			'saved'   => $id > 0 && ! $preview && Wishlist::has( $id ),
			'preview' => $preview,
		];
	}

	/** نشانی و عنوانِ چیزی که به اشتراک گذاشته می‌شود */
	private function share_target( Config $c ): array {
		$post = null;

		if ( 'item' === $c->share_source ) {
			$object = Jet_Engine::current_object();
			$post   = $object instanceof \WP_Post ? $object : ( in_the_loop() ? get_post() : null );
		}

		if ( ! $post && is_singular() ) {
			$object = get_queried_object();
			$post   = $object instanceof \WP_Post ? $object : null;
		}

		if ( $post ) {
			$url   = (string) get_permalink( $post );
			$title = (string) get_the_title( $post );
		} else {
			global $wp;
			$url   = (string) home_url( isset( $wp->request ) ? user_trailingslashit( $wp->request ) : '/' );
			$title = (string) wp_get_document_title();
		}

		return [
			'url'   => $url,
			'title' => wp_strip_all_tags( '' !== $c->share_title ? $c->share_title : $title ),
		];
	}
}
