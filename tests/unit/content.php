<?php
use Tekto_Core\Widgets\Content\Config;
use Tekto_Core\Widgets\Content\Content;
use Tekto_Core\Widgets\Content\Enhancer;
use Tekto_Core\Widgets\Content\Source;

function ct_render( array $settings = [], bool $editor = false ): string {
	$w = new Content();
	$w->settings = widget_defaults( new Content(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

function ct_post( string $content, string $type = 'post', array $props = [] ): WP_Post {
	$GLOBALS['wp_the_id'] = 300;
	return new WP_Post( 300, $type, $props + [ 'post_content' => $content ] );
}

const CT_ARTICLE = "<!-- wp:heading -->\n<h2>مقدمه</h2>\n<!-- /wp:heading -->\n<p>انتخاب ابزار اندازه‌گیری مناسب… [year]</p>\n<h2>مقدمه</h2>\n<table><thead><tr><th>ویژگی</th><th>فلوک ۱۱۷</th></tr></thead><tbody><tr><td>True RMS</td><td>دارد</td></tr></tbody></table>\n<p><a href=\"https://fluke.com/x\">فلوک</a> و <a href=\"https://shop.test/y\">داخلی</a></p><img src=\"https://shop.test/a.jpg\" alt=\"\">";

test( 'content controls: balanced, unique, match fixture', function () {
	check_controls( new Content(), 'content-controls.txt', [ 'includes/widgets/content/class-config.php' => [] ] );
} );

test( 'content: renders the article with blocks, shortcodes and enhancements', function () {
	ct_post( CT_ARTICLE );
	$html = ct_render();
	T::contains( '<div class="tk-ct"><div class="tk-ct__body" id="tk-ct-w123">', $html );
	T::not_contains( '<!-- wp:', $html, 'blocks rendered' );
	T::contains( 'مناسب… 2026', $html, 'shortcodes run' );
	T::contains( '<h2 id="مقدمه">مقدمه</h2>', $html );
	T::contains( '<h2 id="مقدمه-2">مقدمه</h2>', $html, 'unique ids' );
	T::contains( '<div class="tk-ct__table" tabindex="0"><table>', $html );
	T::contains( '<a href="https://fluke.com/x" target="_blank" rel="noopener noreferrer">', $html, 'external link' );
	T::contains( '<a href="https://shop.test/y">', $html, 'internal link untouched' );
	T::contains( '<img loading="lazy" src=', $html );
} );

test( 'content: output options can be turned off; words limit gives plain text', function () {
	ct_post( CT_ARTICLE );
	$html = ct_render( [ 'table_scroll' => '', 'heading_ids' => '', 'external_new_tab' => '', 'lazy_images' => '' ] );
	T::not_contains( 'tk-ct__table', $html );
	T::contains( '<h2>مقدمه</h2>', $html );
	T::not_contains( 'target="_blank"', $html );
	T::not_contains( 'loading="lazy"', $html );

	$html = ct_render( [ 'words_limit' => 3 ] );
	T::contains( '<p>مقدمه انتخاب ابزار…</p>', $html );
} );

test( 'content: sources — product short description, excerpt, custom, empty', function () {
	ct_post( 'متن کامل', 'product', [ 'post_excerpt' => 'توضیح <b>کوتاه</b>' ] );
	T::contains( 'توضیح <b>کوتاه</b>', ct_render( [ 'source' => 'short' ] ) );
	T::contains( '<p>توضیح کوتاه</p>', ct_render( [ 'source' => 'excerpt' ] ) );
	T::contains( '<h3 id="مقدمه">مقدمه</h3>', ct_render( [ 'source' => 'custom' ] ) );

	ct_post( '' );
	T::eq( '', ct_render() );
	T::contains( '<p>چیزی نیست</p>', ct_render( [ 'empty_text' => 'چیزی نیست' ] ) );
	T::contains( 'tk-editor-notice', ct_render( [], true ) );
} );

test( 'content: collapse markup — clip window, toggle row, armed from the first paint', function () {
	ct_post( CT_ARTICLE );
	$html = ct_render( [ 'collapse' => 'yes', 'more_text' => 'ادامه', 'less_text' => 'کمتر' ] );
	T::contains( '<div class="tk-ct is-collapsible is-clamped tk-ct--toggle-link" data-tk-ct="{&quot;more&quot;:&quot;ادامه&quot;,&quot;less&quot;:&quot;کمتر&quot;,&quot;showLess&quot;:true}"><div class="tk-ct__clip"><div class="tk-ct__body" id="tk-ct-w123">', $html );
	T::contains( '</div></div><div class="tk-ct__more"><button type="button" class="tk-ct__toggle" aria-expanded="false" aria-controls="tk-ct-w123"><span class="tk-ct__toggle-text">ادامه</span><span class="tk-icon tk-ct__toggle-icon" aria-hidden="true"><svg', $html );
	T::false( strpos( $html, 'tk-ct__fade' ) !== false, 'fade is a mask on the clip, no overlay element' );
	T::false( strpos( $html, ' hidden>' ) !== false, 'button visible before JS (long text is the common case); JS hides it for short text' );

	T::contains( 'tk-ct--toggle-bar', ct_render( [ 'collapse' => 'yes', 'toggle_style' => 'bar' ] ) );
	T::contains( 'tk-ct--toggle-link', ct_render( [ 'collapse' => 'yes', 'toggle_style' => 'evil' ] ) );

	$plain = ct_render();
	T::contains( '<div class="tk-ct"><div class="tk-ct__body" id="tk-ct-w123">', $plain );
	T::false( strpos( $plain, 'tk-ct__clip' ) !== false || strpos( $plain, 'data-tk-ct' ) !== false, 'no collapse → no window, no script hook' );

	ob_start();
	\Tekto_Core\Assets::noscript();
	T::contains( '.tk-ct.is-clamped .tk-ct__clip{max-height:none!important', ob_get_clean(), 'full text without JavaScript' );
} );

test( 'content: slugs, nested-safe tables, no recursion', function () {
	T::eq( 'آشنایی-با-برند-فلوک-fluke', Enhancer::slug( 'آشنایی با برند فلوک (Fluke)' ) );
	T::eq( '1-آشنایی-با-برند', Enhancer::slug( '۱. آشنایی با برند' ) );
	T::contains( 'id="existing"', Enhancer::heading_ids( '<h2 id="existing">x</h2>' ) );

	// محافظ حلقه: محتوایی که خودش این ویجت را رندر کند
	$post = ct_post( 'x' );
	add_filter( 'the_content', function ( $c ) use ( $post ) {
		return $c . '|' . Source::html( Config::from_settings( [] ), $post );
	} );
	$c = Config::from_settings( [ 'the_content_filters' => 'yes' ] );
	T::eq( 'x|', Source::html( $c, $post ), 'inner call returns nothing instead of looping' );
} );

test( 'content: mobile table as column cards; complex tables keep scrolling', function () {
	$html = Enhancer::tables( '<table><thead><tr><th>ویژگی</th><th>فلوک ۱۱۷</th></tr></thead><tbody><tr><td>True RMS</td><td>دارد</td></tr><tr><td>DC</td><td>۶۰۰ ولت</td></tr></tbody></table>' );
	T::contains( '<div class="tk-ct__tbl has-cards"><div class="tk-ct__table" tabindex="0"><table>', $html );
	T::contains( '<div class="tk-ct__cards" style="--tk-ct-rows:3" tabindex="0"><div class="tk-ct__card"><div class="tk-ct__card-head">ویژگی</div><div class="tk-ct__card-cell">True RMS</div><div class="tk-ct__card-cell">DC</div></div><div class="tk-ct__card"><div class="tk-ct__card-head">فلوک ۱۱۷</div><div class="tk-ct__card-cell">دارد</div><div class="tk-ct__card-cell">۶۰۰ ولت</div></div></div><div class="tk-ct__dots" aria-hidden="true"></div>', $html );

	T::eq( '', Enhancer::cards( '<table><tr><td colspan="2">x</td></tr><tr><td>a</td><td>b</td></tr></table>' ), 'colspan: no cards' );
	T::eq( '', Enhancer::cards( '<table><tr><td>a</td><td>b</td></tr><tr><td>c</td></tr></table>' ), 'uneven rows: no cards' );
	T::contains( '--tk-ct-rows:2', Enhancer::cards( '<table><tr><td>a</td><td>b</td></tr><tr><td>c</td><td>d</td></tr></table>' ), 'no header row: cells only' );
	T::not_contains( 'tk-ct__cards', Enhancer::tables( '<table><tr><th>a</th></tr><tr><td>b</td></tr></table>', false ) );

	$css = file_get_contents( TEKTO_CORE_PATH . 'assets/css/widgets/content.css' );
	T::contains( '.tk-ct.tk-ct .tk-ct__body.tk-ct__body tr:where(:not(.tk-sg *)) {' . "\n\t" . 'background: transparent;', $css, 'theme/block stripes neutralised' );
	T::contains( "grid-template-rows: subgrid;", $css );
} );

test( 'content: featured image removed from the content', function () {
	$GLOBALS['wp_files'][55] = '/uploads/2026/11/cable.jpg';
	$html = '<figure class="wp-block-image"><img src="https://shop.test/uploads/2026/11/cable-1024x600.jpg" class="wp-image-55"></figure><p>متن</p><p><img src="https://shop.test/uploads/2026/11/other.jpg"></p><p><a href="#"><img src="https://shop.test/uploads/2026/11/cable.jpg"></a></p>';
	$out  = Enhancer::without_image( $html, 55 );
	T::eq( '<p>متن</p><p><img src="https://shop.test/uploads/2026/11/other.jpg"></p>', $out );

	ct_post( '<figure class="wp-block-image"><img src="x.jpg" class="wp-image-55"></figure><p>متن</p>' );
	$GLOBALS['wp_meta'][300]['_thumbnail_id'] = 55;
	T::not_contains( 'wp-image-55', ct_render() );
	T::contains( 'wp-image-55', ct_render( [ 'skip_featured' => '' ] ) );
} );
