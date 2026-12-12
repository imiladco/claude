// ساخت فایل‌های assets از src. خروجی کامیت می‌شود تا افزونه بدون Node نصب شود.
//   npm run build   |   npm run watch
import * as esbuild from 'esbuild';

const watch = process.argv.includes( '--watch' );
const common = { bundle: true, minify: true, legalComments: 'none', charset: 'utf8', logLevel: 'info' };

// React از خود وردپرس (wp.element)؛ هیچ نسخهٔ دومی بسته‌بندی نمی‌شود
const wpGlobals = {
	name: 'wp-globals',
	setup( build ) {
		const map = { react: 'wp.element', 'react-dom': 'wp.element', 'react/jsx-runtime': 'wp.element' };
		build.onResolve( { filter: /^(react|react-dom|react\/jsx-runtime)$/ }, ( a ) => ( { path: a.path, namespace: 'wp-global' } ) );
		build.onLoad( { filter: /.*/, namespace: 'wp-global' }, ( a ) => ( { contents: `module.exports = window.${ map[ a.path ] };`, loader: 'js' } ) );
	},
};
const jsx = { jsx: 'transform', jsxFactory: 'wp.element.createElement', jsxFragment: 'wp.element.Fragment', plugins: [ wpGlobals ] };

const targets = [
	{ ...common, entryPoints: [ 'src/front/darvazeh.js' ], outfile: 'assets/front/darvazeh.js', target: 'es2019', format: 'iife' },
	{ ...common, entryPoints: [ 'src/front/darvazeh.css' ], outfile: 'assets/front/darvazeh.css', target: [ 'chrome105', 'safari16', 'firefox110' ] },
];
for ( const [ entry, out ] of [ [ 'src/admin/index.jsx', 'assets/admin/app.js' ], [ 'src/block/index.jsx', 'assets/block/index.js' ] ] ) {
	try {
		await import( 'node:fs' ).then( ( fs ) => fs.accessSync( entry ) );
		targets.push( { ...common, ...jsx, entryPoints: [ entry ], outfile: out, target: 'es2019', format: 'iife' } );
	} catch {}
}

if ( watch ) {
	for ( const t of targets ) {
		( await esbuild.context( t ) ).watch();
	}
} else {
	await Promise.all( targets.map( ( t ) => esbuild.build( t ) ) );
}
