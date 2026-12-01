<?php
use Tekto_Core\Suggest\Box;
use Tekto_Core\Suggest\Finder;
use Tekto_Core\Suggest\Matcher;
use Tekto_Core\Widgets\Suggest\Suggest;

/** فروشگاه: دسته‌های مولتی‌متر (۵۰) › زیردستهٔ مولتی‌متر یونیتی (۵۱)، کلمپ‌متر (۵۲)؛ محصولات ۶۰۱..۶۰۵ */
function sg_fixture(): void {
	$GLOBALS['wp_object_taxonomies'] = [];
	$GLOBALS['wp_taxonomies_exist']  = true;
	test_term( 50, 'مولتي‌متر', 3, 0, rawurlencode( 'مولتی-متر' ) );
	test_term( 51, 'مولتی متر یونیتی', 1, 50, 'uni-t-multimeter' );
	test_term( 52, 'کلمپ متر', 1, 0, 'clamp-meter' );
	foreach ( [
		601 => [ 'مولتی‌متر دیجیتال حرفه‌ای UNI-T UT139C', [ 50, 51 ], true ],
		602 => [ 'مولتي متر فلوک ۱۱۷', [ 50 ], true ],
		603 => [ 'کلمپ‌متر یونیتی UT210E', [ 52 ], true ],
		604 => [ 'مولتی‌متر ارزان ناموجود', [ 50 ], false ],
		605 => [ 'هویه حرارتی', [], true ],
	] as $id => [ $title, $cats, $stock ] ) {
		new WP_Post( $id, 'product', [ 'post_title' => $title ] );
		new WC_Product( $id, [ 'in_stock' => $stock, 'status' => 'publish' ] );
		$GLOBALS['wp_post_terms'][ $id ]['product_cat'] = $cats;
	}
}

function sg_listing(): int {
	new WP_Post( 900, 'jet-engine', [ 'post_title' => 'کارت پیشنهادی' ] );
	return 900;
}

test( 'suggest matcher: Persian normalisation, stop words, glued pairs', function () {
	T::eq( 'مولتیمتر دیجیتال unit 117', Matcher::normalize( 'مولتي‌متر  دیجیتال UNI-T ۱۱۷!' ) );
	T::eq( [ 'مولتی', 'متر', 'فلوک', 'مولتیمتر', 'مترفلوک' ], Matcher::tokens( 'راهنمای خرید بهترین مولتی متر فلوک' ) );
	T::eq( [], Matcher::tokens( 'راهنمای خرید و مقایسه' ) );
	T::eq( Matcher::signature( 'مولتی متر فلوک' ), Matcher::signature( 'مولتي متر  فلوک!' ), 'same words → same signature' );
} );

test( 'suggest matcher: categories whose whole name is in the title, most specific first', function () {
	sg_fixture();
	T::eq( [ 51, 50 ], Matcher::match_categories( Matcher::tokens( 'بررسی مولتی متر یونیتی' ) ) );
	T::eq( [ 50 ], Matcher::match_categories( Matcher::tokens( 'مولتی‌متر چیست؟' ) ), 'ZWNJ vs space' );
	T::eq( [ 52 ], Matcher::match_categories( Matcher::tokens( 'Clamp Meter یا کلمپ متر' ) ) );
	T::eq( [], Matcher::match_categories( Matcher::tokens( 'متر لیزری' ) ), 'one shared word is not enough' );
	// کش: کوئری دوم نمی‌زند
	$GLOBALS['wp_term_data'] = [];
	T::eq( [ 50 ], Matcher::match_categories( Matcher::tokens( 'مولتیمتر' ) ), 'cached category list' );
} );

test( 'suggest matcher: product titles via the light index, pairs count as two words', function () {
	sg_fixture();
	T::eq( [ 601 ], Matcher::match_products( Matcher::tokens( 'معرفی UNI-T UT139C' ) ) );
	$ids = Matcher::match_products( Matcher::tokens( 'راهنمای خرید مولتی متر' ) );
	sort( $ids );
	T::eq( [ 601, 602, 604 ], $ids, 'مولتی متر = مولتی‌متر = مولتي متر' );
	T::eq( [ 601 ], Matcher::match_products( Matcher::tokens( 'دیجیتال' ) ), 'one-word title: that word is enough' );
	T::eq( [], Matcher::match_products( Matcher::tokens( 'فلوک دیجیتال' ) ), 'two words: both must match' );

	// فهرست یک بار ساخته می‌شود و با ذخیرهٔ محصول به‌روز می‌شود
	$q = $GLOBALS['wpdb']->queries;
	Matcher::match_products( Matcher::tokens( 'فلوک ۱۱۷' ) );
	T::eq( $q, $GLOBALS['wpdb']->queries, 'index reused' );
	new WP_Post( 606, 'product', [ 'post_title' => 'فلوک ۱۱۷ نسخهٔ جدید' ] );
	Matcher::index_product( 606 );
	T::true( in_array( 606, Matcher::match_products( Matcher::tokens( 'فلوک ۱۱۷' ) ), true ) );
	$GLOBALS['wp_posts'][606]->post_status = 'draft';
	Matcher::index_product( 606 );
	T::false( in_array( 606, Matcher::match_products( Matcher::tokens( 'فلوک ۱۱۷' ) ), true ), 'unpublished removed' );
} );

test( 'suggest finder: manual → auto (stored once) → random, only in-stock', function () {
	sg_fixture();
	$post = new WP_Post( 700, 'post', [ 'post_title' => 'کدام مولتی متر یونیتی بخریم؟' ] );

	update_post_meta( 700, Finder::META_MANUAL, [ 604, 603 ] );
	T::eq( [ 'id' => 603, 'step' => 'manual' ], Finder::pick( $post ), 'out-of-stock manual skipped' );

	update_post_meta( 700, Finder::META_MANUAL, [ 604 ] );
	$pick = Finder::pick( $post );
	T::eq( 'auto', $pick['step'] );
	T::true( in_array( $pick['id'], [ 601, 602 ], true ), 'from matched category/titles, in stock' );
	$auto = get_post_meta( 700, Finder::META_AUTO, true );
	T::eq( [ 51, 50 ], $auto['cats'] );
	T::false( in_array( 604, [ $pick['id'] ], true ) );

	// ذخیره‌شده: محاسبهٔ دوباره نمی‌شود
	$GLOBALS['wp_meta'][700][ Finder::META_AUTO ]['pool'] = [ 602 ];
	T::eq( 602, Finder::pick( $post, [ 'auto' ] )['id'] );

	// عنوان عوض شد: نتیجهٔ قبلی + محاسبه در پس‌زمینه
	$post->post_title = 'هویه';
	T::eq( 602, Finder::pick( $post, [ 'auto' ] )['id'] );
	T::true( (bool) wp_next_scheduled( 'tekto_suggest_refresh', [ 700 ] ), 'refresh scheduled, page not blocked' );
	Finder::refresh( 700 );
	T::eq( [], get_post_meta( 700, Finder::META_AUTO, true )['cats'] );

	// هیچ‌کدام → تصادفی موجود
	$pick = Finder::pick( new WP_Post( 701, 'post', [ 'post_title' => 'سلام دنیا' ] ) );
	T::eq( 'random', $pick['step'] );
	T::true( in_array( $pick['id'], [ 601, 602, 603, 605 ], true ) );
	T::eq( [ 'id' => 0, 'step' => '' ], Finder::pick( new WP_Post( 702, 'post', [ 'post_title' => 'سلام' ] ), [ 'manual', 'auto' ] ) );

	// موجودی تمام شد → کش «هر محصول» پاک
	$any = Finder::any();
	$GLOBALS['wc_products'][605]->in_stock = false;
	Finder::flush_any();
	T::false( in_array( 605, Finder::any(), true ) );
	T::true( in_array( 605, $any, true ) );
} );

test( 'suggest finder: random step is spread over candidates', function () {
	sg_fixture();
	$seen = [];
	for ( $i = 0; $i < 60; $i++ ) {
		$seen[ Finder::one( [ 601, 602, 603 ] ) ] = true;
	}
	ksort( $seen );
	T::eq( [ 601, 602, 603 ], array_keys( $seen ) );
	T::eq( 0, Finder::one( [ 604 ] ) );
} );

test( 'suggest box: insert between top-level paragraphs only', function () {
	$html = '<p>1</p><h2>t</h2><p>2</p><table><tr><td><p>x</p></td></tr></table><p>3</p><blockquote><p>q</p></blockquote><p>4</p><ul><li><p>l</p></li></ul><p>5</p>';
	T::eq( 5, count( Box::paragraph_ends( $html ) ) );
	T::contains( '<p>2</p>[B]<table>', Box::insert( $html, '[B]', [ 'mode' => 'paragraph', 'n' => 2 ] ) );
	T::contains( '<p>2</p>[B]', Box::insert( $html, '[B]', [ 'mode' => 'percent', 'pct' => 40 ] ), '5 × 40% = after 2' );
	T::eq( $html . '[B]', Box::insert( $html, '[B]', [ 'mode' => 'paragraph', 'n' => 9 ] ), 'past the end → end' );
	T::eq( '<p>a</p><p>b</p>[B]', Box::insert( '<p>a</p><p>b</p>', '[B]', [ 'min' => 4 ] ), 'short → end' );
	T::eq( '<p>a</p><p>b</p>', Box::insert( '<p>a</p><p>b</p>', '[B]', [ 'min' => 4, 'short' => 'none' ] ), 'short → hidden' );
	T::eq( '<p>a</p>', Box::insert( '<p>a</p>', '', [] ) );
} );

test( 'suggest widget: frame, title, JetEngine item, mobile listing, editor notice', function () {
	sg_fixture();
	$listing = sg_listing();
	new WP_Post( 902, 'jet-engine', [ 'post_title' => 'موبایل' ] );
	$GLOBALS['wp_the_id'] = 710;
	new WP_Post( 710, 'post', [ 'post_title' => 'بررسی فلوک ۱۱۷' ] );

	$w = new Suggest();
	$w->settings = widget_defaults( new Suggest(), [ 'listing_id' => $listing, 'step_random' => '' ] );
	ob_start(); $w->render_public(); $html = ob_get_clean();
	T::contains( '<aside class="tk-sg" data-step="auto" aria-label="محصولات پیشنهادی">', $html );
	T::contains( '<div class="tk-sg__title"><span>محصولات پیشنهادی</span></div>', $html );
	T::contains( '<div class="tk-sg__item"><div class="elementor elementor-900">card 602</div></div>', $html );

	$w->settings = widget_defaults( new Suggest(), [ 'listing_id' => $listing, 'listing_mobile' => 902, 'show_title' => '' ] );
	ob_start(); $w->render_public(); $html = ob_get_clean();
	T::contains( 'tk-sg__item tk-sg__item--desktop', $html );
	T::contains( '<div class="tk-sg__item tk-sg__item--mobile"><div class="elementor elementor-902">', $html );
	T::not_contains( 'tk-sg__title', $html );

	\Elementor\Plugin::$instance->editor->edit = true;
	$w->settings = widget_defaults( new Suggest(), [] );
	ob_start(); $w->render_public(); $html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	T::contains( 'قالب محصول', $html );
} );

test( 'suggest controls: balanced, unique, match fixture', function () {
	check_controls( new Suggest(), 'suggest-controls.txt', [] );
} );

test( 'suggest in content: auto insert after the right paragraph; shortcode wins', function () {
	sg_fixture();
	$listing = sg_listing();
	$GLOBALS['wp_the_id'] = 720;
	$body = '';
	for ( $i = 1; $i <= 10; $i++ ) {
		$body .= "<p>پاراگراف {$i}</p>\n\n";
	}
	new WP_Post( 720, 'post', [ 'post_title' => 'مولتی متر فلوک', 'post_content' => $body ] );
	$render = function ( array $s ) {
		$w = new \Tekto_Core\Widgets\Content\Content();
		$w->settings = widget_defaults( new \Tekto_Core\Widgets\Content\Content(), $s );
		ob_start(); $w->render_public(); return ob_get_clean();
	};
	$on = [ 'suggest_on' => 'yes', 'suggest_listing_id' => $listing ];

	$html = $render( $on );
	T::eq( 1, substr_count( $html, 'class="tk-sg"' ) );
	T::true( strpos( $html, 'پاراگراف 4</p>' ) < strpos( $html, 'tk-sg' ) && strpos( $html, 'tk-sg' ) < strpos( $html, 'پاراگراف 5' ), '40% of 10 → after paragraph 4' );

	$html = $render( $on + [ 'suggest_mode' => 'paragraph', 'suggest_n' => 2 ] );
	T::true( strpos( $html, 'tk-sg' ) < strpos( $html, 'پاراگراف 3' ) );
	T::not_contains( 'tk-sg', $render( [ 'suggest_listing_id' => $listing ] ), 'off by default' );

	// شورت‌کد در متن: همان‌جا، بدون درج دوم
	add_shortcode( Box::SHORTCODE, [ Box::class, 'shortcode' ] );
	$GLOBALS['wp_posts'][720]->post_content = "<p>الف</p>\n\n[tekto_suggest]\n\n<p>ب</p>\n\n<p>پ</p>\n\n<p>ت</p>\n\n<p>ث</p>";
	$html = $render( $on );
	T::eq( 1, substr_count( $html, 'class="tk-sg"' ) );
	T::true( strpos( $html, 'tk-sg' ) < strpos( $html, '<p>ب</p>' ) );
	T::not_contains( '<!--tk-sg', $html );

	// بیرون از ویجت محتوا و the_content: شورت‌کد چیزی نمی‌سازد (مثلاً شمارش تیترها)
	T::eq( '', Box::shortcode( [ 'listing' => $listing ] ) );
	$GLOBALS['wp_doing_filters'] = [ 'the_content' ];
	T::contains( 'class="tk-sg"', Box::shortcode( [ 'listing' => $listing ] ) );
} );
