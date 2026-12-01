/** تست رفتاری نظرات روی مارکاپ واقعی سرور:  node tests/js/reviews.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const src = readFileSync( root + 'assets/js/widgets/reviews.js', 'utf8' );
const markup = ( input = {} ) => execFileSync( 'php', [ root + 'tests/js/reviews-fixture.php', JSON.stringify( input ) ], { encoding: 'utf8' } );
const tick = () => new Promise( ( r ) => setTimeout( r, 0 ) );
const flush = async () => { for ( let i = 0; i < 6; i++ ) { await tick(); } };

/** routes: (url, init) => [status, body] */
function page( html, route ) {
	const dom = new JSDOM( `<html dir="rtl"><body><button id="before">x</button>${ html }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://shop.test/p/' } );
	const w = dom.window;
	const calls = [];
	w.fetch = ( url, init ) => {
		calls.push( { url, init, body: init.body ? JSON.parse( init.body ) : null } );
		const [ status, body ] = route( url, init );
		return Promise.resolve( { ok: status < 400, status, json: () => Promise.resolve( body ) } );
	};
	w.HTMLElement.prototype.scrollIntoView = function () {};
	w.eval( src );
	w.tektoReviews.init();
	const q = ( s ) => w.document.querySelector( s );
	const qa = ( s ) => [ ...w.document.querySelectorAll( s ) ];
	return { w, q, qa, calls };
}

const card = ( id ) => `<article class="tk-rv__card" id="comment-${ id }" data-id="${ id }">c${ id }</article>`;

const tests = {
	'modal: moves to body, opens with focus, Esc closes and returns focus'() {
		const t = page( markup(), () => [ 200, {} ] );
		const modal = t.q( '.tk-rvm' );
		assert.equal( modal.parentNode, t.w.document.body );
		const open = t.q( '.tk-rvs__open' );
		open.focus();
		open.click();
		assert.equal( modal.hidden, false );
		assert.ok( t.w.document.documentElement.classList.contains( 'tk-rvm-open' ) );
		assert.equal( t.w.document.activeElement.name, 'author', 'first field focused' );
		modal.dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'Escape', bubbles: true } ) );
		assert.equal( modal.hidden, true );
		assert.equal( t.w.document.activeElement, open );
		open.click();
		t.q( '.tk-rvm__cancel' ).click();
		assert.equal( modal.hidden, true );
	},

	'modal: Tab is trapped inside'() {
		const t = page( markup(), () => [ 200, {} ] );
		t.q( '.tk-rvs__open' ).click();
		const last = t.q( '.tk-rvm__cancel' );
		last.focus();
		const e = new t.w.KeyboardEvent( 'keydown', { key: 'Tab', bubbles: true, cancelable: true } );
		last.dispatchEvent( e );
		assert.ok( e.defaultPrevented );
		assert.ok( t.q( '.tk-rvm__panel' ).contains( t.w.document.activeElement ) );
	},

	async 'submit: rating required, then REST, stats update and list reload'() {
		const t = page( markup(), ( url, init ) => {
			if ( init.method === 'POST' ) {
				return [ 200, { status: 'approved', message: 'ثبت شد', id: 99, stats: { average: 4.5, count: 4 } } ];
			}
			return [ 200, { html: card( 99 ) + card( 2 ), more: false } ];
		} );
		t.q( '.tk-rvs__open' ).click();
		const form = t.q( '.tk-rvm__form' );
		form.querySelector( '[name=author]' ).value = 'رضا';
		form.querySelector( '[name=comment]' ).value = 'عالی';
		form.dispatchEvent( new t.w.Event( 'submit', { cancelable: true } ) );
		assert.equal( t.calls.length, 0, 'no request without rating' );
		assert.ok( t.q( '.tk-rvm__rating' ).classList.contains( 'is-invalid' ) );
		assert.match( t.q( '.tk-rvm__msg' ).textContent, /امتیاز/ );

		form.querySelector( '[name=rating][value="4"]' ).checked = true;
		form.dispatchEvent( new t.w.Event( 'change', { bubbles: true } ) );
		form.dispatchEvent( new t.w.Event( 'submit', { cancelable: true } ) );
		assert.equal( t.calls[ 0 ].url, 'https://shop.test/wp-json/tekto/v1/reviews' );
		assert.deepEqual( t.calls[ 0 ].body, { author: 'رضا', email: '', rating: '4', comment: 'عالی', comment_post_ID: '500', comment_parent: '0', tk_el: 'w123', tk_doc: t.calls[ 0 ].body.tk_doc } );
		assert.match( t.calls[ 0 ].body.tk_doc, /^\d+$/ );
		await flush();
		assert.equal( t.q( '[data-avg]' ).textContent, '۴.۵' );
		assert.equal( t.q( '[data-count]' ).textContent, 'از ۴ نظر کاربران' );
		assert.equal( t.qa( '.tk-rvs__s' )[ 4 ].style.getPropertyValue( '--tk-fill' ), '50%' );
		assert.equal( form.querySelector( '[name=comment]' ).value, '', 'form reset' );
		assert.match( t.calls[ 1 ].url, /post_id=500&element_id=w123&document=\d+&page=1&sort=newest/ );
		assert.ok( t.q( '#comment-99' ).classList.contains( 'is-new' ) );
	},

	async 'submit: first review swaps the empty state; pending does not reload'() {
		const t = page( markup( { empty: true } ), ( url, init ) => [ 200, { status: 'pending', message: 'پس از تأیید', id: 99, stats: { average: 5, count: 1 } } ] );
		assert.equal( t.q( '[data-full]' ).hidden, true );
		t.q( '.tk-rvs__open' ).click();
		const form = t.q( '.tk-rvm__form' );
		form.querySelector( '[name=author]' ).value = 'رضا';
		form.querySelector( '[name=comment]' ).value = 'عالی';
		form.querySelector( '[name=rating][value="5"]' ).checked = true;
		form.dispatchEvent( new t.w.Event( 'submit', { cancelable: true } ) );
		await flush();
		assert.equal( t.q( '[data-full]' ).hidden, false );
		assert.equal( t.q( '[data-empty]' ).hidden, true );
		assert.equal( t.q( '.tk-rvs__stars' ).hidden, false );
		assert.equal( t.calls.length, 1 );
		assert.ok( t.q( '.tk-rvm__msg' ).classList.contains( 'is-ok' ) );
	},

	async 'submit: server error message is shown'() {
		const t = page( markup(), () => [ 403, { code: 'buyers', message: 'فقط خریداران' } ] );
		t.q( '.tk-rvs__open' ).click();
		const form = t.q( '.tk-rvm__form' );
		form.querySelector( '[name=author]' ).value = 'رضا';
		form.querySelector( '[name=comment]' ).value = 'عالی';
		form.querySelector( '[name=rating][value="5"]' ).checked = true;
		form.dispatchEvent( new t.w.Event( 'submit', { cancelable: true } ) );
		await flush();
		assert.equal( t.q( '.tk-rvm__msg' ).textContent, 'فقط خریداران' );
		assert.ok( t.q( '.tk-rvm__msg' ).classList.contains( 'is-error' ) );
		assert.equal( t.q( '.tk-rvm__submit' ).disabled, false );
	},

	async 'reply: toggle opens the form, submit sends parent'() {
		const t = page( markup(), () => [ 200, { status: 'pending', message: 'پس از تأیید' } ] );
		const btn = t.q( '#comment-2 .tk-rv__reply-toggle' );
		btn.click();
		const form = t.q( '#tk-rv-reply-2' );
		assert.equal( form.hidden, false );
		assert.equal( btn.getAttribute( 'aria-expanded' ), 'true' );
		assert.equal( t.w.document.activeElement, form.querySelector( 'textarea' ) );
		form.dispatchEvent( new t.w.Event( 'submit', { cancelable: true, bubbles: true } ) );
		assert.equal( t.calls.length, 0, 'empty reply blocked' );
		form.querySelector( 'textarea' ).value = 'سلام';
		form.querySelector( '[name=author]' ).value = 'ر';
		form.dispatchEvent( new t.w.Event( 'submit', { cancelable: true, bubbles: true } ) );
		assert.equal( t.calls[ 0 ].body.comment_parent, '2' );
		await flush();
		assert.equal( form.querySelector( '.tk-rv__msg' ).textContent, 'پس از تأیید' );
		btn.click();
		assert.equal( form.hidden, true );
	},

	async 'votes: update both buttons with Persian digits'() {
		const t = page( markup(), () => [ 200, { likes: 10, dislikes: 0, mine: 'like' } ] );
		t.q( '#comment-3 .tk-rv__vote--like' ).click();
		assert.deepEqual( t.calls[ 0 ].body, { id: '3', vote: 'like' } );
		assert.equal( t.calls[ 0 ].url, 'https://shop.test/wp-json/tekto/v1/reviews/vote' );
		await flush();
		const like = t.q( '#comment-3 .tk-rv__vote--like' );
		assert.equal( like.querySelector( '.tk-rv__vote-num' ).textContent, '۱۰' );
		assert.equal( like.getAttribute( 'aria-pressed' ), 'true' );
		assert.ok( like.classList.contains( 'is-mine' ) );
		assert.equal( t.q( '#comment-3 .tk-rv__vote--dislike' ).getAttribute( 'aria-pressed' ), 'false' );
	},

	async 'more + sort: append the next page, sort replaces from page 1'() {
		const t = page( markup( { list: { per_page: 2, show_sort: 'yes' } } ), ( url ) => {
			const p = /page=(\d+)/.exec( url )[ 1 ];
			return [ 200, { html: card( 'p' + p ), more: p === '1' } ];
		} );
		const more = t.q( '.tk-rv__more' );
		assert.equal( more.hidden, false );
		more.click();
		await flush();
		assert.match( t.calls[ 0 ].url, /page=2/ );
		assert.ok( t.q( '#comment-p2' ) );
		assert.ok( t.q( '#comment-2' ), 'kept page 1' );
		assert.equal( more.hidden, true );

		const sel = t.q( '.tk-rv__sort select' );
		sel.value = 'helpful';
		sel.dispatchEvent( new t.w.Event( 'change' ) );
		await flush();
		assert.match( t.calls[ 1 ].url, /page=1&sort=helpful/ );
		assert.equal( t.qa( '.tk-rv__card' ).length, 1 );
		assert.equal( more.hidden, false );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
