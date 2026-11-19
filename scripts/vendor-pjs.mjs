/**
 * Copies the ParallelogramJS drag engine (the `@parallelogram-js/core/draggable`
 * entry and the modules it imports) and its stylesheet from node_modules into
 * the tree editor's asset bundle, with the package's licence and notices.
 *
 * The copy is committed, so installing the plugin needs no npm. Run this only
 * after changing the pinned version in package.json:
 *
 *   npm ci && npm run vendor
 */
import { cpSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const pkg = join(root, 'node_modules/@parallelogram-js/core');
const out = join(root, 'src/web/assets/editor/dist/vendor/parallelogram-js');

const files = [
  'dist/draggable.js',
  'dist/shared/Draggable.js',
  'dist/shared/Droppable.js',
  'dist/shared/Focusable.js',
  'dist/shared/KeyboardSensor.js',
  'dist/shared/Sortable.js',
  'dist/shared/Swappable.js',
  'dist/managers/EventManager.js',
  'dist/styles/components/draggable.css',
  'LICENSE',
  'THIRD-PARTY-NOTICES.md',
];

const { version } = JSON.parse(readFileSync(join(pkg, 'package.json'), 'utf8'));

rmSync(out, { recursive: true, force: true });

for (const file of files) {
  const target = join(out, file.replace(/^dist\//, ''));
  mkdirSync(dirname(target), { recursive: true });
  cpSync(join(pkg, file), target);
}

writeFileSync(join(out, 'VERSION'), `${version}\n`);
console.log(`Copied @parallelogram-js/core ${version} (${files.length} files) to ${out}`);
