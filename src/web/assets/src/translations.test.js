import { readdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

import { expect, it } from 'vitest';

const src = path.dirname(fileURLToPath(import.meta.url));

// `cp/` holds the source edit page's own script. Its page loads `MetrixCpAsset`, which registers no strings.
const files = readdirSync(src, { recursive: true })
    .filter((file) => /\.jsx?$/.test(file) && !/\.test\.jsx?$/.test(file) && !file.startsWith(`cp${path.sep}`));

const unescape = (string) => string.replace(/\\(['"\\])/g, '$1');

// Comments can mention a call without making one, so leave out the lines that are only a comment.
const readSource = (file) => readFileSync(path.join(src, file), 'utf8').replace(/^\s*(?:\/\/|\/\*|\*|\{\/\*).*$/gm, '');

// `Craft.t('metrix', 'Some text')`, and the `titleKey: 'Some text'` form used where the call is given a variable.
const usedStrings = [...new Set(files.flatMap((file) => (
    [...readSource(file).matchAll(/(?:Craft\.t\(\s*(?:'metrix'|"metrix"),\s*|\b(?:title|message)Key:\s*)(?:'((?:[^'\\]|\\.)*)'|"((?:[^"\\]|\\.)*)")/g)]
        .map((match) => unescape(match[1] ?? match[2]))
)))].sort();

const listedStrings = (file) => (
    [...readFileSync(file, 'utf8').matchAll(/^\s*'((?:[^'\\]|\\.)*)' => '/gm)].map((match) => unescape(match[1]))
);

const missingFrom = (file) => {
    const listed = new Set(listedStrings(file));

    return usedStrings.filter((string) => !listed.has(string));
};

it('finds every translated string in the dashboard source', () => {
    const calls = files.flatMap((file) => [...readSource(file).matchAll(/Craft\.t\(\s*(.{0,60})/gs)].map((match) => match[1].trim()))
        // Another category, such as Craft's own `app`, isn't on Metrix's lists.
        .filter((call) => !/^(?:'(?!metrix')[^']*'|"(?!metrix")[^"]*"),/.test(call));
    const unreadable = calls.filter((call) => !/^(?:'metrix'|"metrix"),\s*(?:['"]|copy\.(?:title|message)Key\b)/.test(call));

    expect(usedStrings).toContain('Refresh');
    expect(usedStrings).toContain('Something went wrong');
    expect(unreadable).toEqual([]);
});

// `Craft.t()` can only translate what the asset bundle registered, so a string missing from it always shows in English.
it('registers every string the dashboard translates', () => {
    expect(missingFrom(path.join(src, 'CpReactAsset.php'))).toEqual([]);
});

it('lists every string the dashboard translates in the English file', () => {
    expect(missingFrom(path.resolve(src, '../../../translations/en/metrix.php'))).toEqual([]);
});
