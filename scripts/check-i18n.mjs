import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const vi = JSON.parse(fs.readFileSync(path.join(root, 'src/locales/vi.json'), 'utf8'));
const en = JSON.parse(fs.readFileSync(path.join(root, 'src/locales/en.json'), 'utf8'));

function flatten(obj, prefix = '') {
    return Object.entries(obj).reduce((acc, [k, v]) => {
        const key = prefix ? `${prefix}.${k}` : k;
        if (v && typeof v === 'object' && !Array.isArray(v)) {
            Object.assign(acc, flatten(v, key));
        } else {
            acc[key] = v;
        }
        return acc;
    }, {});
}

const viKeys = new Set(Object.keys(flatten(vi)));
const enKeys = new Set(Object.keys(flatten(en)));

const missingInEn = [...viKeys].filter((k) => !enKeys.has(k));
const missingInVi = [...enKeys].filter((k) => !viKeys.has(k));

if (missingInEn.length || missingInVi.length) {
    if (missingInEn.length) console.error('Missing in en.json:', missingInEn);
    if (missingInVi.length) console.error('Missing in vi.json:', missingInVi);
    process.exit(1);
}

console.log(`i18n OK: ${viKeys.size} keys synced between vi.json and en.json.`);
