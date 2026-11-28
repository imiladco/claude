/**
 * تست رفتاری اسکریپت تایمر روی مارکاپ واقعی سرور:  node tests/js/timer.mjs
 */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const src = readFileSync( root + 'assets/js/widgets/offer-timer.js', 'utf8' );
const NOW = 1767225600; // ثانیه

function markup( input ) {
	return execFileSync( 'php', [ root + 'tests/js/timer-fixture.php', JSON.stringify( { now: NOW, ...input } ) ], { encoding: 'utf8' } );
}

function page( html, { editor = false, storage = null } = {} ) {
	const dom = new JSDOM( `<body class="${ editor ? 'elementor-editor-active' : '' }"><div class="elementor-widget">${ html }</div></body>`, { runScripts: 'outside-only', url: 'https://shop.test/' } );
	const w = dom.window;
	if ( storage ) {
		Object.entries( storage ).forEach( ( [ k, v ] ) => w.localStorage.setItem( k, v ) );
	}
	let clock = NOW * 1000;
	w.Date.now = () => clock;
	w.eval( src );
	const t = {
		w,
		set: ( sec ) => { clock = sec * 1000; w.tektoOfferTimer.tick(); },
		nums: () => [ ...w.document.querySelectorAll( '.tk-offer__num' ) ].map( ( n ) => n.textContent ).join( ':' ),
		q: ( s ) => w.document.querySelector( s ),
	};
	w.tektoOfferTimer.init();
	return t;
}

const tests = {
	'counts down from the server value'() {
		const t = page( markup( { end: NOW + 2 * 86400 + 12 * 3600 + 56 * 60 + 32 } ) );
		assert.equal( t.nums(), '۰۲:۱۲:۵۶:۳۲' );
		t.set( NOW + 1 );
		assert.equal( t.nums(), '۰۲:۱۲:۵۶:۳۱' );
		t.set( NOW + 3600 );
		assert.equal( t.nums(), '۰۲:۱۱:۵۶:۳۲', 'recomputed from the clock, not decremented' );
	},

	'restarts a repeating timer at the boundary'() {
		const t = page( markup( { end: NOW + 10, cycle: 60 } ) );
		t.set( NOW + 10 );
		assert.equal( t.nums(), '۰۰:۰۰:۰۱:۰۰', 'next cycle starts at full length' );
		assert.ok( ! t.q( '.tk-offer' ).classList.contains( 'tk-offer--expired' ) );
		t.set( NOW + 10 + 60 * 5 + 15 );
		assert.equal( t.nums(), '۰۰:۰۰:۰۰:۴۵', 'skips whole cycles while the tab slept' );
	},

	'end action: hide the whole widget'() {
		const t = page( markup( { end: NOW + 5 } ) );
		t.set( NOW + 5 );
		assert.equal( t.q( '.elementor-widget' ).hidden, true );
		assert.equal( t.nums(), '۰۰:۰۰:۰۰:۰۰' );
	},

	'end action: message and hide timer'() {
		const m = page( markup( { end: NOW + 5, settings: { end_action: 'message', end_text: 'تمام شد' } } ) );
		m.set( NOW + 6 );
		assert.equal( m.q( '.tk-offer__units' ).hidden, true );
		assert.equal( m.q( '.tk-offer__end' ).hidden, false );
		assert.equal( m.q( '.tk-offer__end' ).textContent, 'تمام شد' );

		const h = page( markup( { end: NOW + 5, settings: { end_action: 'hide_timer' } } ) );
		h.set( NOW + 6 );
		assert.equal( h.q( '.tk-offer__timer' ).hidden, true );
		assert.equal( h.q( '.elementor-widget' ).hidden, false );
	},

	'editor never hides an expired timer'() {
		const t = page( markup( { end: NOW + 5 } ), { editor: true } );
		t.set( NOW + 6 );
		assert.equal( t.q( '.elementor-widget' ).hidden, false );
		assert.ok( t.q( '.tk-offer' ).classList.contains( 'tk-offer--expired' ) );
	},

	'per-visitor duration survives reloads'() {
		const first = page( markup( { end: NOW + 7200, visitor: 7200, id: 'v1' } ) );
		assert.equal( first.nums(), '۰۰:۰۲:۰۰:۰۰' );
		const saved = first.w.localStorage.getItem( 'tektoOfferTimer:v1' );
		assert.equal( saved, String( NOW * 1000 ) );

		// بازدید دوباره یک ساعت بعد: همان شروع، نه از نو
		const later = page( markup( { end: NOW + 3600 + 7200, visitor: 7200, id: 'v1' } ), { storage: { 'tektoOfferTimer:v1': saved } } );
		later.set( NOW + 3600 );
		assert.equal( later.nums(), '۰۰:۰۱:۰۰:۰۰' );
	},

	'urgent class and hiding empty days'() {
		const t = page( markup( { end: NOW + 86400 + 10, settings: { urgent_hours: 1, hide_empty_days: 'yes' } } ) );
		assert.equal( t.q( '[data-unit="days"]' ).hidden, false );
		assert.ok( ! t.q( '.tk-offer' ).classList.contains( 'tk-offer--urgent' ) );
		t.set( NOW + 86400 + 10 - 1800 );
		assert.equal( t.q( '[data-unit="days"]' ).hidden, true );
		assert.ok( t.q( '.tk-offer' ).classList.contains( 'tk-offer--urgent' ) );
	},

	'folded units match PHP'() {
		const t = page( markup( { end: NOW + 2 * 86400 + 2 * 3600 + 300, settings: { show_days: '', digits: 'en' } } ) );
		assert.equal( t.nums(), '50:05:00' );
	},

	async 'timers added later by AJAX start automatically'() {
		const t = page( '' );
		const holder = t.w.document.createElement( 'div' );
		holder.innerHTML = markup( { end: NOW + 65 } );
		t.w.document.body.appendChild( holder );
		await new Promise( ( r ) => setTimeout( r, 250 ) );
		assert.equal( t.nums(), '۰۰:۰۰:۰۱:۰۵' );
		assert.ok( t.q( '.tk-offer' ).tektoTimer, 'initialised' );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try {
		await fn();
		console.log( 'ok   ' + name );
	} catch ( e ) {
		failed++;
		console.error( 'FAIL ' + name + '\n     ' + e.message );
	}
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
