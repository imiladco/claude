/**
 * ویجت قیمت محصول — به‌روزرسانی زنده با انتخاب گزینهٔ محصول متغیر.
 *
 * فقط متن و hidden را عوض می‌کند؛ مارکاپ را سرور ساخته (Renderer.php).
 * قالب‌بندی عدد و درصد دقیقاً همان Number_Formatter و Price_Data است.
 */
( function ( $ ) {
	'use strict';

	var FA = [ '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ];

	function digits( text, persian ) {
		return persian ? String( text ).replace( /[0-9]/g, function ( d ) {
			return FA[ d ];
		} ) : String( text );
	}

	function formatNumber( value, f ) {
		var num = Number( value );

		if ( value === '' || value === null || isNaN( num ) ) {
			return '';
		}

		var parts = Math.abs( num ).toFixed( f.decimals ).split( '.' );
		var whole = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, f.thousandSep );
		var out = ( num < 0 ? '-' : '' ) + whole + ( parts[ 1 ] ? f.decimalSep + parts[ 1 ] : '' );

		return digits( out, f.persian );
	}

	function setHidden( $el, hidden ) {
		$el.prop( 'hidden', !! hidden );
	}

	function Widget( el, config ) {
		this.$el = $( el );
		this.config = config;
		this.initial = el.innerHTML;
		this.initialClass = el.className;
	}

	Widget.prototype.reset = function () {
		this.$el.html( this.initial );
		this.$el.attr( 'class', this.initialClass );
	};

	Widget.prototype.show = function ( variation ) {
		var c = this.config;
		var current = Number( variation.display_price );
		var regular = Number( variation.display_regular_price );

		if ( isNaN( current ) ) {
			this.reset();
			return;
		}

		var onSale = ! isNaN( regular ) && regular > current;
		var percent = onSale ? Math.round( ( regular - current ) / regular * 100 ) : 0;
		var free = current === 0 && c.freeText !== '';
		var outOfStock = variation.is_in_stock === false;
		var hidePrice = outOfStock && c.stockMode === 'text';
		var showMsg = outOfStock && ( c.stockMode === 'text' || c.stockMode === 'both' ) && c.stockText !== '';

		if ( outOfStock && c.stockMode === 'hide' ) {
			this.reset();
			this.$el.children().prop( 'hidden', true );
			return;
		}

		var $el = this.$el;
		var $old = $el.find( '.tk-price__old' );
		var $badge = $el.find( '.tk-price__badge' );
		var $current = $el.find( '.tk-price__current' );
		var badgeOn = c.showBadge && percent >= c.badgeMin;
		var oldOn = c.showOld && onSale;

		$badge.text( c.badgeFormat.replace( '{percent}', digits( percent, c.format.persian ) ) );
		setHidden( $badge, ! badgeOn );

		$old.find( '.tk-price__amount' ).text( onSale ? formatNumber( regular, c.format ) : '' );
		setHidden( $old, ! oldOn );

		setHidden( $el.find( '.tk-price__old-group' ), hidePrice || ( ! badgeOn && ! oldOn ) );

		// گزینهٔ انتخاب‌شده یک قیمت دارد: نه پیشوند «از» و نه بازه
		setHidden( $current.find( '.tk-price__prefix' ), true );
		setHidden( $current.find( '.tk-price__range' ), true );
		$current.children( '.tk-price__amount' ).text( free ? c.freeText : formatNumber( current, c.format ) );
		setHidden( $current.find( '.tk-price__currency' ), free );
		setHidden( $current, hidePrice );

		setHidden( $el.find( '.tk-price__message' ).text( c.stockText ), ! showMsg );

		$el.attr( 'class', 'tk-price' )
			.toggleClass( 'tk-price--sale', onSale )
			.toggleClass( 'tk-price--free', current === 0 )
			.toggleClass( 'tk-price--out-of-stock', outOfStock );
	};

	function widgetsFor( form ) {
		var productId = Number( $( form ).data( 'product_id' ) );

		return $( '.tk-price[data-tk-price]' ).filter( function () {
			return Number( $( this ).data( 'tkPrice' ).productId ) === productId;
		} ).map( function () {
			var $this = $( this );

			if ( ! $this.data( 'tkPriceWidget' ) ) {
				$this.data( 'tkPriceWidget', new Widget( this, $this.data( 'tkPrice' ) ) );
			}

			return $this.data( 'tkPriceWidget' );
		} ).get();
	}

	/** ویجت‌های قیمتِ یک محصول (بر اساس شناسه) */
	function widgetsForId( id ) {
		return widgetsFor( $( '<form data-product_id="' + Number( id ) + '">' )[ 0 ] );
	}

	/** وضعیت مشترک محصول دارد؟ (آن‌وقت فقط از همان پیروی می‌شود) */
	function hasState( id ) {
		return !! ( window.tektoProduct && window.tektoProduct.get( id ) );
	}

	// وضعیت مشترک: هر تغییر گونه (از ویجت ویژگی‌ها، فرم ووکامرس یا نشانی)
	document.addEventListener( 'tekto:product', function ( e ) {
		var d = e.detail || {};
		if ( ! d.state || d.changed.indexOf( 'variation' ) === -1 ) {
			return;
		}
		var v = d.state.variation;
		widgetsForId( d.state.id ).forEach( function ( widget ) {
			if ( v && v.price !== null ) {
				widget.show( { display_price: v.price, display_regular_price: v.regular, is_in_stock: v.in_stock } );
			} else {
				widget.reset();
			}
		} );
	} );

	// گونهٔ انتخاب‌شده از نشانی/پیش‌فرض، پیش از هر تعامل
	document.addEventListener( 'tekto:product-ready', function ( e ) {
		var store = e.detail && e.detail.store;
		var v = store && store.variation;
		if ( v && v.price !== null ) {
			widgetsForId( store.data.id ).forEach( function ( widget ) {
				widget.show( { display_price: v.price, display_regular_price: v.regular, is_in_stock: v.in_stock } );
			} );
		}
	} );

	// بدون وضعیت مشترک (قالب‌های قدیمی): مستقیم از فرم ووکامرس
	$( document )
		.on( 'found_variation', 'form.variations_form', function ( event, variation ) {
			if ( hasState( $( this ).data( 'product_id' ) ) ) {
				return;
			}
			widgetsFor( this ).forEach( function ( widget ) {
				widget.show( variation );
			} );
		} )
		.on( 'reset_data hide_variation', 'form.variations_form', function () {
			if ( hasState( $( this ).data( 'product_id' ) ) ) {
				return;
			}
			widgetsFor( this ).forEach( function ( widget ) {
				widget.reset();
			} );
		} );

	// وضعیت‌هایی که پیش از این اسکریپت آماده شده‌اند (ترتیب بارگذاری)
	function initial() {
		$( '.tk-price[data-tk-price]' ).each( function () {
			var id = Number( $( this ).data( 'tkPrice' ).productId );
			var store = window.tektoProduct && window.tektoProduct.get( id );
			var v = store && store.variation;
			if ( v && v.price !== null ) {
				widgetsForId( id ).forEach( function ( widget ) {
					widget.show( { display_price: v.price, display_regular_price: v.regular, is_in_stock: v.in_stock } );
				} );
			}
		} );
	}
	$( initial );

	// برای تست
	window.tektoProductPrice = { formatNumber: formatNumber, digits: digits };
}( jQuery ) );
