/**
 * نظرات — پنجرهٔ ثبت نظر (تله‌ی فوکوس، Esc، برگشت فوکوس)، ارسال با REST،
 * به‌روزرسانی خلاصه، پاسخ، رأی مفید/نامفید، «نمایش بیشتر» و مرتب‌سازی.
 * بدون جاوااسکریپت هم فرم‌ها به wp-comments-post.php ارسال می‌شوند.
 */
( function () {
	'use strict';

	var FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),textarea:not([disabled]),select:not([disabled]),[tabindex]:not([tabindex="-1"])';

	function json( text, fallback ) {
		try {
			return JSON.parse( text ) || fallback;
		} catch ( e ) {
			return fallback;
		}
	}

	function persian( text ) {
		return String( text ).replace( /\d/g, function ( d ) {
			return '۰۱۲۳۴۵۶۷۸۹'.charAt( +d );
		} );
	}

	function number( n, decimal, fa ) {
		var s = decimal ? ( Math.round( n * 10 ) / 10 ).toFixed( 1 ) : String( Math.round( n ) );
		return fa ? persian( s ) : s;
	}

	/** درخواست REST؛ خطای وردپرس (message) را به‌صورت Error برمی‌گرداند */
	function request( url, opts ) {
		var init = { method: opts.method || 'GET', credentials: 'same-origin', headers: { Accept: 'application/json' } };
		if ( opts.nonce ) {
			init.headers[ 'X-WP-Nonce' ] = opts.nonce;
		}
		if ( opts.body ) {
			init.headers[ 'Content-Type' ] = 'application/json';
			init.body = JSON.stringify( opts.body );
		}
		return window.fetch( url, init ).then( function ( res ) {
			return res.json().catch( function () {
				return {};
			} ).then( function ( data ) {
				if ( ! res.ok ) {
					var err = new Error( ( data && data.message ) || 'خطا در ارتباط؛ دوباره تلاش کنید.' );
					err.code = data && data.code;
					throw err;
				}
				return data;
			} );
		} );
	}

	function query( url, params ) {
		var parts = [];
		Object.keys( params ).forEach( function ( k ) {
			parts.push( encodeURIComponent( k ) + '=' + encodeURIComponent( params[ k ] ) );
		} );
		return url + ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + parts.join( '&' );
	}

	function formData( form ) {
		var out = {};
		Array.prototype.forEach.call( form.elements, function ( el ) {
			if ( ! el.name || el.disabled || ( ( el.type === 'radio' || el.type === 'checkbox' ) && ! el.checked ) ) {
				return;
			}
			out[ el.name ] = el.value;
		} );
		return out;
	}

	function say( el, text, kind ) {
		if ( ! el ) {
			return;
		}
		el.textContent = text || '';
		el.classList.toggle( 'is-error', kind === 'error' );
		el.classList.toggle( 'is-ok', kind === 'ok' );
	}

	function editMode() {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	}

	/* ---------------- خلاصه + پنجره ---------------- */

	function Summary( el ) {
		this.el = el;
		this.cfg = json( el.getAttribute( 'data-tk-rvs' ), {} );
		this.open = el.querySelector( '.tk-rvs__open' );
		this.modal = this.open ? document.getElementById( this.open.getAttribute( 'aria-controls' ) ) : null;
		this.form = this.modal ? this.modal.querySelector( '.tk-rvm__form' ) : null;
		this.last = null;
		this.bind();
	}

	Summary.prototype.bind = function () {
		var self = this;
		if ( ! this.open || ! this.modal ) {
			return;
		}
		// پنجره به body منتقل می‌شود تا transform/overflow والدها آن را نبُرَد
		if ( ! editMode() && this.modal.parentNode !== document.body ) {
			document.body.appendChild( this.modal );
		}

		this.open.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			self.show();
		} );
		this.modal.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-close]' ) ) {
				e.preventDefault();
				self.hide();
			}
		} );
		this.modal.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) {
				e.preventDefault();
				self.hide();
			} else if ( e.key === 'Tab' ) {
				self.trap( e );
			}
		} );

		if ( this.form ) {
			this.form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				self.submit();
			} );
			this.form.addEventListener( 'change', function ( e ) {
				if ( e.target.name === 'rating' ) {
					var box = self.form.querySelector( '.tk-rvm__rating' );
					if ( box ) {
						box.classList.remove( 'is-invalid' );
					}
				}
			} );
		}

		// لینک مستقیم (#id) یا بازگشت از ورود
		if ( window.location.hash === '#' + this.modal.id ) {
			this.show();
		}
	};

	Summary.prototype.show = function () {
		this.last = document.activeElement;
		this.modal.hidden = false;
		this.open.setAttribute( 'aria-expanded', 'true' );
		document.documentElement.classList.add( 'tk-rvm-open' );
		var first = this.modal.querySelector( '.tk-rvm__form ' + FOCUSABLE ) || this.modal.querySelector( FOCUSABLE );
		if ( first ) {
			try {
				first.focus( { preventScroll: true } );
			} catch ( e ) {
				first.focus();
			}
		}
	};

	Summary.prototype.hide = function () {
		this.modal.hidden = true;
		this.open.setAttribute( 'aria-expanded', 'false' );
		document.documentElement.classList.remove( 'tk-rvm-open' );
		if ( window.location.hash === '#' + this.modal.id && window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', window.location.pathname + window.location.search );
		}
		if ( this.last && this.last.focus ) {
			this.last.focus();
		}
	};

	Summary.prototype.trap = function ( e ) {
		var items = Array.prototype.filter.call( this.modal.querySelectorAll( FOCUSABLE ), function ( n ) {
			return ! n.closest( '[hidden]' ) && n.getAttribute( 'tabindex' ) !== '-1';
		} );
		if ( ! items.length ) {
			return;
		}
		var first = items[ 0 ];
		var last = items[ items.length - 1 ];
		if ( e.shiftKey && document.activeElement === first ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault();
			first.focus();
		}
	};

	Summary.prototype.validate = function () {
		var msg = this.form.querySelector( '.tk-rvm__msg' );
		var box = this.form.querySelector( '.tk-rvm__rating[data-required]' );
		if ( box && ! this.form.querySelector( 'input[name="rating"]:checked' ) ) {
			box.classList.add( 'is-invalid' );
			say( msg, 'لطفاً امتیاز را انتخاب کنید.', 'error' );
			var star = box.querySelector( 'input' );
			if ( star ) {
				star.focus();
			}
			return false;
		}
		var bad = Array.prototype.filter.call( this.form.querySelectorAll( '[required]' ), function ( n ) {
			return ! String( n.value ).trim() || ( n.checkValidity && ! n.checkValidity() );
		} )[ 0 ];
		if ( bad ) {
			say( msg, bad.type === 'email' && bad.value ? 'ایمیل معتبر نیست.' : 'لطفاً فیلدهای لازم را پر کنید.', 'error' );
			bad.focus();
			return false;
		}
		return true;
	};

	Summary.prototype.submit = function () {
		var self = this;
		var msg = this.form.querySelector( '.tk-rvm__msg' );
		var btn = this.form.querySelector( '.tk-rvm__submit' );
		if ( editMode() ) {
			say( msg, 'ثبت نظر در ویرایشگر غیرفعال است.', 'error' );
			return;
		}
		if ( ! this.validate() || ( btn && btn.disabled ) ) {
			return;
		}
		if ( btn ) {
			btn.disabled = true;
		}
		say( msg, 'در حال ارسال…' );

		request( this.cfg.rest, { method: 'POST', nonce: this.cfg.nonce, body: formData( this.form ) } ).then( function ( data ) {
			say( msg, data.message, 'ok' );
			self.form.reset();
			if ( data.stats ) {
				self.stats( data.stats );
			}
			document.dispatchEvent( new CustomEvent( 'tekto:review-added', { detail: { post: self.cfg.post, id: data.id, status: data.status } } ) );
			window.setTimeout( function () {
				if ( ! self.modal.hidden ) {
					self.hide();
					say( msg, '' );
				}
			}, 2200 );
		} ).catch( function ( err ) {
			say( msg, err.message, 'error' );
		} ).then( function () {
			if ( btn ) {
				btn.disabled = false;
			}
		} );
	};

	/** میانگین، تعداد و ستاره‌ها پس از ثبت */
	Summary.prototype.stats = function ( s ) {
		var cfg = this.cfg;
		var has = s.count > 0;
		var full = this.el.querySelector( '[data-full]' );
		var empty = this.el.querySelector( '[data-empty]' );
		var stars = this.el.querySelector( '.tk-rvs__stars' );
		if ( full ) {
			full.hidden = ! has;
		}
		if ( empty ) {
			empty.hidden = has;
		}
		var avg = this.el.querySelector( '[data-avg]' );
		var count = this.el.querySelector( '[data-count]' );
		if ( avg ) {
			avg.textContent = number( s.average, cfg.decimal, cfg.persian );
		}
		if ( count && cfg.count ) {
			count.textContent = String( cfg.count ).replace( '%s', cfg.persian ? persian( s.count ) : s.count );
		}
		if ( stars ) {
			stars.hidden = ! has;
			stars.setAttribute( 'aria-label', 'امتیاز ' + persian( ( Math.round( s.average * 10 ) / 10 ).toFixed( 1 ) ) + ' از ۵' );
			Array.prototype.forEach.call( stars.querySelectorAll( '.tk-rvs__s' ), function ( star, i ) {
				var fill = Math.max( 0, Math.min( 1, s.average - i ) );
				star.style.setProperty( '--tk-fill', Math.round( fill * 100 ) + '%' );
			} );
		}
	};

	/* ---------------- فهرست ---------------- */

	function List( el ) {
		this.el = el;
		this.cfg = json( el.getAttribute( 'data-tk-rv' ), {} );
		this.list = el.querySelector( '.tk-rv__list' );
		this.more = el.querySelector( '.tk-rv__more' );
		this.select = el.querySelector( '.tk-rv__sort select' );
		this.page = 1;
		this.sort = this.cfg.sort || '';
		this.busy = false;
		this.bind();
	}

	List.prototype.bind = function () {
		var self = this;

		this.el.addEventListener( 'click', function ( e ) {
			var toggle = e.target.closest( '.tk-rv__reply-toggle' );
			var vote = e.target.closest( '.tk-rv__vote' );
			if ( toggle && self.el.contains( toggle ) ) {
				self.toggle( toggle );
			} else if ( vote && self.el.contains( vote ) ) {
				self.vote( vote );
			} else if ( e.target.closest( '.tk-rv__more' ) ) {
				self.load( self.page + 1, false );
			}
		} );

		this.el.addEventListener( 'submit', function ( e ) {
			var form = e.target.closest( '.tk-rv__reply-form' );
			if ( form ) {
				e.preventDefault();
				self.reply( form );
			}
		} );

		if ( this.select ) {
			this.select.addEventListener( 'change', function () {
				self.sort = self.select.value;
				self.load( 1, true );
			} );
		}

		document.addEventListener( 'tekto:review-added', function ( e ) {
			if ( e.detail && +e.detail.post === +self.cfg.post && e.detail.status === 'approved' ) {
				self.load( 1, true, e.detail.id );
			}
		} );
	};

	List.prototype.toggle = function ( btn ) {
		var form = document.getElementById( btn.getAttribute( 'aria-controls' ) );
		if ( ! form ) {
			return;
		}
		var open = form.hidden;
		form.hidden = ! open;
		btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( open ) {
			var area = form.querySelector( 'textarea' );
			if ( area ) {
				area.focus();
			}
		}
	};

	List.prototype.reply = function ( form ) {
		var self = this;
		var msg = form.querySelector( '.tk-rv__msg' );
		var btn = form.querySelector( '.tk-rv__reply-submit' );
		if ( editMode() ) {
			say( msg, 'در ویرایشگر غیرفعال است.', 'error' );
			return;
		}
		var bad = Array.prototype.filter.call( form.querySelectorAll( '[required]' ), function ( n ) {
			return ! String( n.value ).trim();
		} )[ 0 ];
		if ( bad ) {
			say( msg, 'لطفاً متن پاسخ را بنویسید.', 'error' );
			bad.focus();
			return;
		}
		if ( btn.disabled ) {
			return;
		}
		btn.disabled = true;
		say( msg, 'در حال ارسال…' );
		request( this.cfg.rest, { method: 'POST', nonce: this.cfg.nonce, body: formData( form ) } ).then( function ( data ) {
			say( msg, data.message, 'ok' );
			form.reset();
			if ( data.status === 'approved' ) {
				var card = form.closest( '.tk-rv__card' );
				window.setTimeout( function () {
					self.load( self.page, true, card ? card.getAttribute( 'data-id' ) : 0, true );
				}, 900 );
			}
		} ).catch( function ( err ) {
			say( msg, err.message, 'error' );
		} ).then( function () {
			btn.disabled = false;
		} );
	};

	List.prototype.vote = function ( btn ) {
		var id = btn.getAttribute( 'data-id' );
		var fa = this.cfg.persian !== false;
		var votes = btn.closest( '.tk-rv__votes' );
		var buttons = votes ? votes.querySelectorAll( '.tk-rv__vote' ) : [ btn ];
		if ( editMode() || btn.disabled ) {
			return;
		}
		Array.prototype.forEach.call( buttons, function ( b ) {
			b.disabled = true;
		} );
		request( this.cfg.rest + '/vote', { method: 'POST', nonce: this.cfg.nonce, body: { id: id, vote: btn.getAttribute( 'data-vote' ) } } ).then( function ( data ) {
			Array.prototype.forEach.call( buttons, function ( b ) {
				var dir = b.getAttribute( 'data-vote' );
				var n = dir === 'like' ? data.likes : data.dislikes;
				var mine = data.mine === dir;
				var num = b.querySelector( '.tk-rv__vote-num' );
				if ( num ) {
					num.textContent = fa ? persian( n ) : String( n );
				}
				b.classList.toggle( 'is-mine', mine );
				b.setAttribute( 'aria-pressed', mine ? 'true' : 'false' );
			} );
		} ).catch( function () {} ).then( function () {
			Array.prototype.forEach.call( buttons, function ( b ) {
				b.disabled = false;
			} );
		} );
	};

	/**
	 * صفحهٔ page را می‌گیرد. replace: جایگزینی کل فهرست (مرتب‌سازی، نظر تازه)
	 * — با upto تمام صفحه‌های ۱ تا page یکجا (بعد از پاسخ، جای کاربر حفظ شود).
	 */
	List.prototype.load = function ( page, replace, focusId, upto ) {
		var self = this;
		if ( this.busy || ! this.cfg.rest ) {
			return;
		}
		this.busy = true;
		this.el.setAttribute( 'aria-busy', 'true' );
		if ( this.more ) {
			this.more.classList.add( 'is-busy' );
		}

		var pages = [];
		for ( var p = upto ? 1 : page; p <= page; p++ ) {
			pages.push( p );
		}

		Promise.all( pages.map( function ( n ) {
			return request( query( self.cfg.rest, {
				post_id: self.cfg.post,
				element_id: self.cfg.element,
				document: self.cfg.document,
				page: n,
				sort: self.sort,
			} ), { nonce: self.cfg.nonce } );
		} ) ).then( function ( results ) {
			var html = results.map( function ( r ) {
				return r.html || '';
			} ).join( '' );
			var last = results[ results.length - 1 ] || {};
			if ( replace ) {
				if ( html ) {
					self.list.innerHTML = html;
				}
			} else {
				self.list.insertAdjacentHTML( 'beforeend', html );
			}
			self.page = page;
			if ( self.more ) {
				self.more.hidden = ! last.more;
			}
			if ( focusId ) {
				var card = document.getElementById( 'comment-' + focusId );
				if ( card ) {
					card.classList.add( 'is-new' );
					if ( card.scrollIntoView ) {
						card.scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
					}
				}
			}
		} ).catch( function () {} ).then( function () {
			self.busy = false;
			self.el.removeAttribute( 'aria-busy' );
			if ( self.more ) {
				self.more.classList.remove( 'is-busy' );
			}
		} );
	};

	/* ---------------- راه‌اندازی ---------------- */

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-rvs[data-tk-rvs]' ), function ( el ) {
			if ( ! el.tektoReviews ) {
				try {
					el.tektoReviews = new Summary( el );
				} catch ( e ) {}
			}
		} );
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-rv[data-tk-rv]' ), function ( el ) {
			if ( ! el.tektoReviews ) {
				try {
					el.tektoReviews = new List( el );
				} catch ( e ) {}
			}
		} );
	}

	window.tektoReviews = { init: init };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			[ 'tekto-reviews', 'tekto-reviews-summary' ].forEach( function ( name ) {
				window.elementorFrontend.hooks.addAction( 'frontend/element_ready/' + name + '.default', function ( $scope ) {
					init( $scope[ 0 ] );
				} );
			} );
		}
	} );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}
}() );
