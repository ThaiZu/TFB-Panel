import { build } from 'esbuild';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { gzipSync } from 'node:zlib';
import { generateRouteCatalog } from './telemetry-routes.mjs';
await generateRouteCatalog();
const license = await readFile('node_modules/@sentry/browser/LICENSE', 'utf8');
await writeFile('public/assets/js/panel-telemetry.LICENSE.txt', 'Includes @sentry/browser and @sentry/core (MIT).\n\n' + license);
await mkdir('build/telemetry', { recursive: true });
const result = await build({ entryPoints: ['src/telemetry/index.mjs'], bundle: true, minify: true, sourcemap: 'external', sourcesContent: true, write: false, outfile: 'public/assets/js/panel-telemetry.js', target: ['es2020'], legalComments: 'none', define: { __SENTRY_DEBUG__: 'false', __SENTRY_TRACING__: 'false' } });
for (const output of result.outputFiles) {
  if (output.path.endsWith('.map')) await writeFile('build/telemetry/panel-telemetry.js.map', output.contents);
  else {
    await writeFile('public/assets/js/panel-telemetry.js', output.contents);
    await writeFile('build/telemetry/panel-telemetry.js', output.contents);
  }
}
const bytes = await readFile('public/assets/js/panel-telemetry.js');
if (bytes.includes('sourceMappingURL')) throw new Error('Public bundle must not expose source map references');
const metadata = { file: 'panel-telemetry.js', sha256: createHash('sha256').update(bytes).digest('hex'), bytes: bytes.length, gzipBytes: gzipSync(bytes).length, sourceMap: 'build/telemetry/panel-telemetry.js.map' };
await writeFile('build/telemetry/manifest.json', JSON.stringify(metadata, null, 2) + '\n');
await writeFile('public/assets/js/panel-telemetry-manifest.json', JSON.stringify({ version: metadata.sha256.slice(0, 12), size: metadata.bytes, gzipSize: metadata.gzipBytes }) + '\n');
console.log(JSON.stringify(metadata));
