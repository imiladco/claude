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

test( 'content: collapse markup with accessible toggle', function () {
	ct_post( CT_ARTICLE );
	$html = ct_render( [ 'collapse' => 'yes', 'more_text' => 'ادامه', 'less_text' => 'کمتر' ] );
	T::contains( '<div class="tk-ct is-collapsible" data-tk-ct="{&quot;more&quot;:&quot;ادامه&quot;,&quot;less&quot;:&quot;کمتر&quot;,&quot;showLess&quot;:true}">', $html );
	T::contains( '<button type="button" class="tk-ct__toggle" aria-expanded="false" aria-controls="tk-ct-w123" hidden><span class="tk-ct__toggle-text">ادامه</span>', $html );
	T::contains( '<div class="tk-ct__fade" aria-hidden="true"></div>', $html );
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
