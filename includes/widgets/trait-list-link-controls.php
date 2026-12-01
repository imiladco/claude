<?php
namespace Tekto_Core\Widgets;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * «اتصال به فهرست» — مشترک ویجت‌های فروشگاه/بلاگ که با یک فهرست همگام‌اند
 * (جست‌وجو، و بعداً تعداد، مرتب‌سازی، فیلترها). همان شناسه‌های کنترل
 * صفحه‌بندی: source، query_id، jet_query، target.
 */
trait List_Link_Controls {

	private function list_link_controls( string $default_source = 'archive' ): void {
		$this->add_control( 'source', [
			'label'       => esc_html__( 'فهرست با', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => $default_source,
			'label_block' => true,
			'options'     => [
				'archive' => esc_html__( 'صفحهٔ آرشیو: فروشگاه، دستهٔ محصول (Listing Grid جت‌انجین / قالب آرشیو)', 'tekto-core' ),
				'loop'    => esc_html__( 'Loop Grid المنتور (Query ID)', 'tekto-core' ),
				'jet'     => esc_html__( 'کوئری Query Builder جت‌انجین', 'tekto-core' ),
			],
			'description' => esc_html__( 'همان که در ویجت «صفحه‌بندی» انتخاب کرده‌اید؛ این‌طوری فهرست، صفحه‌بندی و این ویجت با هم به‌روز می‌شوند.', 'tekto-core' ),
		] );

		$this->add_control( 'query_id', [
			'label'     => esc_html__( 'Query ID', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => 'tekto_blog',
			'condition' => [ 'source' => 'loop' ],
		] );

		$this->add_control( 'jet_query', [
			'label'       => esc_html__( 'شناسهٔ کوئری (Query Builder)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'description' => esc_html__( 'عدد آخر نشانی صفحهٔ ویرایش کوئری (…&id=12).', 'tekto-core' ),
			'condition'   => [ 'source' => 'jet' ],
		] );

		$this->add_control( 'target', [
			'label'       => esc_html__( 'کدام فهرست (اختیاری)', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => '#products-grid',
			'description' => esc_html__( 'CSS ID همان Listing Grid / Loop Grid. خالی = نزدیک‌ترین فهرست.', 'tekto-core' ),
		] );
	}
}
