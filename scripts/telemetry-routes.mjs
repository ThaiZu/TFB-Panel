import { readdir, readFile, writeFile } from 'node:fs/promises';
async function files(dir) {
  const out = [];
  for (const entry of await readdir(dir, { withFileTypes: true })) {
    const path = `${dir}/${entry.name}`;
    if (entry.isDirectory()) out.push(...await files(path));
    else if (entry.name.endsWith('.php') || entry.name.endsWith('.twig')) out.push(path);
  }
  return out;
}
export async function generateRouteCatalog() {
  const labels = new Set();
  for (const file of await files('core/Routes')) {
    const source = await readFile(file, 'utf8');
    // Only complete literal route arguments. Concatenated/dynamic route builders
    // deliberately stay unlabelled instead of guessing and leaking values.
    const matches = source.matchAll(/->addRoute\(\s*(?:\[[^\]]+\]|'[^']+')\s*,\s*'((?:\\.|[^'\\])*)'\s*,/g);
    for (const match of matches) {
      const label = match[1].replace(/\{([A-Za-z_][A-Za-z0-9_]*)(?::(?:[^{}]|\{[^{}]*\})*)?\}/g, ':$1');
      if (/^\/[A-Za-z0-9_:/.-]*$/.test(label) && label.length <= 180) labels.add(label);
    }
  }
  const sorted = [...labels].sort((a, b) => (a.match(/:/g) || []).length - (b.match(/:/g) || []).length || b.split('/').length - a.split('/').length || a.localeCompare(b));
  await writeFile('src/telemetry/routes.generated.mjs', '// Generated from complete literal Panel routes; contains no runtime URLs.\nexport const ROUTE_LABELS = Object.freeze(' + JSON.stringify(sorted, null, 2) + ');\n');
  const views = (await files('views')).filter(file => file.endsWith('.twig') || file.endsWith('.view.php')).map(file => file.slice(6).replace(/(?:\.twig|\.view\.php)$/, '')).filter(name => /^[A-Za-z0-9_/-]{1,160}$/.test(name));
  await writeFile('src/telemetry/views.generated.mjs', '// Generated from source templates; never populated from a request URL.\nexport const VIEW_IDS = Object.freeze(' + JSON.stringify([...new Set(views)].sort(), null, 2) + ');\n');
  return sorted.length;
}
