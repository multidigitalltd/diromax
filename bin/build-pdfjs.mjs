/**
 * Copy pdf.js, which the upload form uses to show a PDF's pages so the
 * manager can mark the signature lines (spec 26), from node_modules into
 * diromax-portal/assets/pdfjs/: the library, its worker and the
 * license. npm locks and audits the version (package.json at the root);
 * CI runs this and fails when the shipped files differ.
 *
 * The files keep pdf.js's ES module code but end in .js, so that any web
 * server sends them as JavaScript (some still send .mjs as a download).
 *
 * Usage: npm ci --ignore-scripts --omit=optional && node bin/build-pdfjs.mjs
 */
import { copyFileSync, existsSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const from = join( root, 'node_modules', 'pdfjs-dist' );
const to   = join( root, 'diromax-portal', 'assets', 'pdfjs' );

if ( ! existsSync( join( from, 'package.json' ) ) ) {
	process.stderr.write( 'Missing node_modules/pdfjs-dist: run npm ci --ignore-scripts first.\n' );
	process.exit( 1 );
}

const { version, license } = JSON.parse( readFileSync( join( from, 'package.json' ), 'utf8' ) );

rmSync( to, { recursive: true, force: true } );
mkdirSync( to, { recursive: true } );
copyFileSync( join( from, 'build', 'pdf.min.mjs' ), join( to, 'pdf.min.js' ) );
copyFileSync( join( from, 'build', 'pdf.worker.min.mjs' ), join( to, 'pdf.worker.min.js' ) );
copyFileSync( join( from, 'LICENSE' ), join( to, 'LICENSE.txt' ) );
writeFileSync(
	join( to, 'README.md' ),
	`# pdf.js, shipped with the plugin

Copied from \`node_modules/pdfjs-dist\` by \`bin/build-pdfjs.mjs\`; do not edit by hand. npm locks and audits the version (\`package.json\` and \`package-lock.json\` at the repository root).

| Library | Version | License | Files |
|---|---|---|---|
| pdfjs-dist (Mozilla) | ${ version } | ${ license } (\`LICENSE.txt\`) | \`pdf.min.js\`, \`pdf.worker.min.js\` (from \`build/*.min.mjs\`) |

Loaded only on the documents tab, when a PDF is chosen in the upload form, to show its pages. Never on the client's pages.
`
);
