<?php
namespace Tekto_Core\Widgets\Post_Meta;

use Tekto_Core\Integrations\Jet_Engine;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «اطلاعات محصول»: دسته، تاریخ و ساعت (شمسی)، نویسنده با آواتار،
 * زمان مطالعه، دیدگاه و آیتم سفارشی؛ هر آیتم ساده یا داخل باکس.
 * داخل قالب Listing جت‌انجین اطلاعات همان کارت را نشان می‌دهد.
 */
class Post_Meta extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-post-meta';
	}

	public function get_title(): string {
		return esc_html__( 'اطلاعات محصول', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-post-info';
	}

	public function get_keywords(): array {
		return [ 'meta', 'info', 'author', 'date', 'category', 'reading time', 'اطلاعات', 'نویسنده', 'تاریخ', 'دسته', 'زمان مطالعه', 'مقاله', 'محصول', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-post-meta' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$c    = Config::from_settings( $this->get_settings_for_display() );
			$post = $this->post( $c );

			if ( ! $post ) {
				$this->editor_notice( __( 'نوشته‌ای برای نمایش اطلاعات پیدا نشد.', 'tekto-core' ) );
				return;
			}

			$items = new Items( $c );
			$rows  = [];
			foreach ( $c->items as $item ) {
				$rows[] = [ 'item' => $item, 'html' => $items->render( $item, $post ) ];
			}

			echo Renderer::render( $c, $rows ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer/Items escape.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core post meta: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش اطلاعات؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	/**
	 * کدام نوشته: آیتم لیستینگ جت‌انجین، وگرنه نوشتهٔ فعلی. در ویرایشگرِ
	 * قالب‌ها (که خودشان نوشته نیستند) آخرین نوشته برای پیش‌نمایش.
	 */
	private function post( Config $c ): ?\WP_Post {
		if ( 'auto' === $c->source ) {
			$object = Jet_Engine::current_object();
			if ( $object instanceof \WP_Post ) {
				return $object;
			}
		}

		$post = get_post( get_the_ID() );
		if ( $post instanceof \WP_Post && ! in_array( $post->post_type, [ 'elementor_library', 'jet-engine' ], true ) ) {
			return $post;
		}

		if ( $this->is_edit_mode() ) {
			$latest = get_posts( [ 'post_type' => 'post', 'posts_per_page' => 1, 'post_status' => 'publish' ] );
			return $latest && $latest[0] instanceof \WP_Post ? $latest[0] : null;
		}

		return null;
	}
}
