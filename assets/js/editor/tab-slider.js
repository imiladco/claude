/**
 * ویرایشگر المنتور — ثبت «اسلایدر تب‌دار» و «تب‌های متنی» به‌عنوان عنصر تودرتو.
 *
 * المنتور برای هر ویجت تودرتو یک نوع عنصر در ویرایشگر می‌خواهد تا
 * کانتینرهای فرزند (اسلایدها) را بسازد، جابه‌جا کند و داخل
 * .tk-ts__slide هم‌شماره بگذارد. نمای پیش‌فرض nested-elements کافی است.
 */
( function () {
	'use strict';

	var done = false;

	function register() {
		var el = window.elementor;
		var Base = el && el.modules && el.modules.elements && el.modules.elements.types && el.modules.elements.types.NestedElementBase;
		// تا پیش از آماده شدن، NestedElementBase یک Promise است
		if ( done || typeof Base !== 'function' || ! el.elementsManager ) {
			return;
		}
		done = true;

		var NestedView = window.$e && $e.components.get( 'nested-elements' ) && $e.components.get( 'nested-elements' ).exports.NestedView;

		/*
		 * رندر اولیه: Marionette فرزندان را یک‌جا (buffer) به ‎.tk-ts__track
		 * می‌چسباند و المنتور فقط برای ویجت‌های «تکرارشوندهٔ اتمی» آن‌ها را در
		 * قاب خودشان می‌گذارد. اینجا هر کانتینر به ترتیب داخل .tk-ts__slide
		 * هم‌شماره‌اش می‌رود. افزودن تکی بعدی را خود المنتور با nth-child درست
		 * انجام می‌دهد.
		 */
		var View = NestedView ? class extends NestedView {
			attachBuffer( compositeView, buffer ) {
				var $track = this.getChildViewContainer( compositeView );
				var slides = $track.children( '.tk-ts__slide' ).get();
				slides.forEach( function ( slide ) {
					if ( buffer.firstChild ) {
						slide.appendChild( buffer.firstChild );
					}
				} );
				$track.append( buffer );
			}
		} : null;

		// اسلایدر تب‌دار و تب‌های متنی: یک ساختار، دو نوع
		[ 'tekto-tab-slider', 'tekto-text-tabs' ].forEach( function ( type ) {
			var Type = class extends Base {
				getType() {
					return type;
				}

				getView() {
					return View || super.getView();
				}
			};
			el.elementsManager.registerElementType( new Type() );
		} );
	}

	if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/nested-element-type-loaded', register );
	}
	register();
}() );
