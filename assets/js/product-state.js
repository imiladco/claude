/**
 * وضعیت مشترک محصول — ستون فقرات ویجت‌های صفحهٔ محصول.
 *
 * هر محصول در صفحه یک «وضعیت» دارد: ویژگی‌های انتخاب‌شده، گونهٔ منطبق،
 * پیشنهاد فعلی (قیمت، موجودی، تصویر، پایان تخفیف…) و تعداد. ویجت‌ها
 * (ویژگی‌ها، افزودن به سبد، قیمت، تایمر، تصویر…) جدا از هم‌اند و فقط با
 * همین وضعیت حرف می‌زنند؛ پس همیشه و در لحظه با هم هماهنگ‌اند.
 *
 *   var s = tektoProduct.get( 42 );
 *   s.select( 'attribute_pa_color', 'red', 'swatches' );
 *   s.on( function ( state, changed ) { … } );    // changed: ['attributes','variation','offer','quantity']
 *   s.offer();          // پیشنهاد فعلی: گونهٔ منطبق، وگرنه خود محصول
 *   s.choices( name );  // { value: true|false } — قابل انتخاب با بقیهٔ انتخاب‌ها؟
 *
 * سازگاری دوطرفه با فرم متغیر خود ووکامرس (و افزونه‌هایی که به
 * found_variation گوش می‌دهند): انتخاب در فرم ← وضعیت، و انتخاب در
 * ویجت‌ها ← فرم. انتخاب در نشانی صفحه (attribute_*) هم نگه داشته می‌شود
 * تا لینک اشتراکی همان گونه را باز کند.
 */
( function () {
	'use strict';

	var stores = {};

	function parse( el ) {
		try {
			return JSON.parse( el.textContent );
		} catch ( e ) {
			return null;
		}
	}

	function Store( data ) {
		this.data = data;
		this.listeners = [];
		this.attributes = {};
		this.quantity = data.base && data.base.min ? data.base.min : 1;
		this.variation = null;
		var self = this;
		var url = new URLSearchParams( window.location.search );
		( data.attributes || [] ).forEach( function ( a ) {
			var v = url.get( a.name );
			var ok = function ( x ) {
				return a.options.some( function ( o ) {
					return o.value === x;
				} );
			};
			if ( v !== null && ok( v ) ) {
				self.attributes[ a.name ] = v;
			} else if ( data.defaults && data.defaults[ a.name ] && ok( data.defaults[ a.name ] ) ) {
				self.attributes[ a.name ] = data.defaults[ a.name ];
			} else {
				self.attributes[ a.name ] = '';
			}
		} );
		this.variation = this.match();
	}

	Store.prototype.isVariable = function () {
		return this.data.type === 'variable' && ( this.data.attributes || [] ).length > 0;
	};

	/** همهٔ ویژگی‌ها انتخاب شده‌اند؟ */
	Store.prototype.complete = function () {
		var a = this.attributes;
		return ( this.data.attributes || [] ).every( function ( x ) {
			return a[ x.name ];
		} );
	};

	/** گونهٔ سازگار با انتخاب‌ها (مقدار خالی در گونه = «هر کدام») */
	Store.prototype.fits = function ( v, attrs ) {
		return Object.keys( attrs ).every( function ( k ) {
			var want = attrs[ k ];
			var has = v.attributes[ k ];
			return ! want || ! has || has === want;
		} );
	};

	Store.prototype.match = function () {
		if ( ! this.isVariable() || ! this.complete() ) {
			return null;
		}
		var self = this;
		var found = null;
		( this.data.variations || [] ).some( function ( v ) {
			if ( self.fits( v, self.attributes ) ) {
				found = v;
				return true;
			}
			return false;
		} );
		return found;
	};

	/**
	 * گزینه‌های یک ویژگی با بقیهٔ انتخاب‌های فعلی: true = گونهٔ موجود هست،
	 * false = هست ولی ناموجود؛ گزینه‌ای که در هیچ گونه‌ای نیست اصلاً نمی‌آید.
	 */
	Store.prototype.choices = function ( name ) {
		var others = {};
		var self = this;
		Object.keys( this.attributes ).forEach( function ( k ) {
			others[ k ] = k === name ? '' : self.attributes[ k ];
		} );
		var out = {};
		var attr = ( this.data.attributes || [] ).filter( function ( a ) {
			return a.name === name;
		} )[ 0 ];
		( attr ? attr.options : [] ).forEach( function ( o ) {
			var probe = Object.assign( {}, others );
			probe[ name ] = o.value;
			( self.data.variations || [] ).forEach( function ( v ) {
				if ( self.fits( v, probe ) ) {
					out[ o.value ] = out[ o.value ] || ( v.in_stock && v.purchasable !== false );
				}
			} );
		} );
		return out;
	};

	/** پیشنهاد فعلی: گونهٔ منطبق، وگرنه خود محصول (برای متغیر: بازهٔ قیمت) */
	Store.prototype.offer = function () {
		return this.variation || this.data.base;
	};

	Store.prototype.state = function () {
		return {
			id: this.data.id,
			attributes: Object.assign( {}, this.attributes ),
			variation: this.variation,
			offer: this.offer(),
			quantity: this.quantity,
			complete: this.complete(),
			variable: this.isVariable(),
		};
	};

	Store.prototype.on = function ( fn ) {
		this.listeners.push( fn );
		return this;
	};

	Store.prototype.emit = function ( changed, origin ) {
		var st = this.state();
		this.listeners.forEach( function ( fn ) {
			try {
				fn( st, changed, origin );
			} catch ( e ) {
				if ( window.console ) {
					window.console.error( e );
				}
			}
		} );
		document.dispatchEvent( new CustomEvent( 'tekto:product', { detail: { state: st, changed: changed, origin: origin } } ) );
	};

	/** یک ویژگی (value خالی = برداشتن انتخاب) */
	Store.prototype.select = function ( name, value, origin ) {
		if ( ! ( name in this.attributes ) || this.attributes[ name ] === ( value || '' ) ) {
			return;
		}
		this.attributes[ name ] = value || '';
		this.update( [ 'attributes' ], origin );
	};

	/** چند ویژگی با هم (مثلاً از فرم ووکامرس) */
	Store.prototype.selectAll = function ( attrs, origin ) {
		var self = this;
		var changed = false;
		Object.keys( attrs ).forEach( function ( k ) {
			if ( k in self.attributes && self.attributes[ k ] !== ( attrs[ k ] || '' ) ) {
				self.attributes[ k ] = attrs[ k ] || '';
				changed = true;
			}
		} );
		if ( changed ) {
			this.update( [ 'attributes' ], origin );
		}
	};

	Store.prototype.reset = function ( origin ) {
		var empty = {};
		Object.keys( this.attributes ).forEach( function ( k ) {
			empty[ k ] = '';
		} );
		this.selectAll( empty, origin );
	};

	Store.prototype.update = function ( changed, origin ) {
		var before = this.variation;
		this.variation = this.match();
		if ( before !== this.variation ) {
			changed.push( 'variation', 'offer' );
		}
		// تعداد در محدودهٔ پیشنهاد تازه
		var o = this.offer();
		var q = Math.max( o.min || 1, Math.min( o.max || Infinity, this.quantity ) );
		if ( q !== this.quantity ) {
			this.quantity = q;
			changed.push( 'quantity' );
		}
		this.emit( changed, origin );
	};

	Store.prototype.setQuantity = function ( n, origin ) {
		var o = this.offer();
		var q = Math.max( o.min || 1, Math.min( o.max || Infinity, parseInt( n, 10 ) || 1 ) );
		if ( q !== this.quantity ) {
			this.quantity = q;
			this.emit( [ 'quantity' ], origin );
		}
	};

	/* ---------- نشانی صفحه: انتخاب‌ها در attribute_* ---------- */

	function syncUrl( store ) {
		if ( ! window.history || ! window.history.replaceState || ! store.isVariable() ) {
			return;
		}
		var u = new URL( window.location.href );
		Object.keys( store.attributes ).forEach( function ( k ) {
			if ( store.attributes[ k ] ) {
				u.searchParams.set( k, store.attributes[ k ] );
			} else {
				u.searchParams.delete( k );
			}
		} );
		if ( u.toString() !== window.location.href ) {
			window.history.replaceState( window.history.state, '', u.toString() );
		}
	}

	/* ---------- پل فرم متغیر ووکامرس (دوطرفه) ---------- */

	function bridge( store ) {
		var $ = window.jQuery;
		var id = store.data.id;
		var formSel = 'form.variations_form[data-product_id="' + id + '"]';
		var writing = false;

		if ( $ ) {
			// فرم ← وضعیت
			$( document ).on( 'woocommerce_variation_has_changed check_variations', formSel, function () {
				if ( writing ) {
					return;
				}
				var attrs = {};
				$( this ).find( 'select[name^="attribute_"]' ).each( function () {
					attrs[ this.name ] = this.value;
				} );
				store.selectAll( attrs, 'wc' );
			} );
			$( document ).on( 'reset_data', formSel, function () {
				if ( ! writing ) {
					store.reset( 'wc' );
				}
			} );
		}

		// وضعیت ← فرم (و رویدادهای خودِ ووکامرس برای افزونه‌ها)
		store.on( function ( st, changed, origin ) {
			if ( changed.indexOf( 'attributes' ) > -1 ) {
				syncUrl( store );
			}
			if ( origin === 'wc' || changed.indexOf( 'attributes' ) === -1 ) {
				return;
			}
			var forms = document.querySelectorAll( formSel );
			if ( ! forms.length ) {
				return;
			}
			writing = true;
			Array.prototype.forEach.call( forms, function ( form ) {
				Object.keys( st.attributes ).forEach( function ( k ) {
					var sel = form.querySelector( 'select[name="' + k + '"]' );
					if ( sel && sel.value !== st.attributes[ k ] ) {
						sel.value = st.attributes[ k ];
						if ( $ ) {
							$( sel ).trigger( 'change' );
						} else {
							sel.dispatchEvent( new Event( 'change', { bubbles: true } ) );
						}
					}
				} );
			} );
			writing = false;
		} );
	}

	function scan( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( 'script.tk-product-data[data-product]' ), function ( el ) {
			var id = parseInt( el.getAttribute( 'data-product' ), 10 );
			if ( ! id || stores[ id ] ) {
				return;
			}
			var data = parse( el );
			if ( data && data.id ) {
				stores[ id ] = new Store( data );
				bridge( stores[ id ] );
				document.dispatchEvent( new CustomEvent( 'tekto:product-ready', { detail: { id: id, store: stores[ id ] } } ) );
			}
		} );
	}

	window.tektoProduct = {
		/** وضعیت یک محصول (اگر دادهٔ آن هنوز خوانده نشده، الان خوانده می‌شود) */
		get: function ( id ) {
			id = parseInt( id, 10 );
			if ( ! stores[ id ] ) {
				scan();
			}
			return stores[ id ] || null;
		},
		scan: scan,
		/** برای ویرایشگر: دادهٔ تازهٔ همین محصول جایگزین شود */
		forget: function ( id ) {
			delete stores[ parseInt( id, 10 ) ];
		},
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			scan();
		} );
	} else {
		scan();
	}
}() );
