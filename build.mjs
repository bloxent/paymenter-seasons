// node build.mjs: takes the days and the drawings of Seasons for the panel (../../ext/seasons), so that both say and show the same. Nothing of them is written twice.
import { mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs'; import { dirname, resolve } from 'node:path'; import { fileURLToPath } from 'node:url';
const here = dirname(fileURLToPath(import.meta.url)), panel = resolve(here, process.env.PANEL ?? '../../ext/seasons'), house = resolve(here, 'BloxentSeasons');
const { build } = await import('file:///' + resolve(here, '../../wt/roost-shop/node_modules/vite/dist/node/index.js').replaceAll('\\', '/'));
for (const name of ['Feasts', 'Moon', 'Year', 'Plans']) {
    let text = readFileSync(`${panel}/php/${name}.php`, 'utf8').replace('namespace Seasons;', 'namespace Paymenter\\Extensions\\Others\\BloxentSeasons\\Core;').replace('<?php\n', '<?php\n\n// Made by build.mjs from Seasons for the panel.');
    if (name === 'Plans') {
        for (const [from, to] of [['use Pterodactyl\\Services\\Extensions\\ExtensionSettings;\n\n', ''], ['public static function read(ExtensionSettings $settings): array', 'public static function read(mixed $kept): array'], ['        $kept = $settings->get(self::KEY);\n', '']]) {
            if (!text.includes(from)) throw new Error(`Plans.php has changed: ${from}`);
            text = text.replace(from, to);
        }
    }
    writeFileSync(`${house}/Core/${name}.php`, text);
}
rmSync(`${house}/dist`, { recursive: true, force: true }); mkdirSync(`${house}/dist`, { recursive: true });
// The boxes of a shop without our theme have other names than those of the panel.
const boxes = { name: 'boxes', enforce: 'pre', transform: (code, id) => (id.replaceAll('\\', '/').endsWith('decor/touches.ts') ? code.replace("'.seasn-mini-card']", "'.seasn-mini-card', \"main .bg-background-secondary[class*='rounded']\"]") : id.replaceAll('\\', '/').endsWith('decor/field.ts') ? code.replace('.seasn-mini-card"', ".seasn-mini-card, main .bg-background-secondary[class*='rounded']\"") : null) };
await build({ configFile: false, root: here, base: './', logLevel: 'warn', plugins: [boxes], build: { outDir: `${house}/dist`, emptyOutDir: false, target: 'es2022', modulePreload: false, rollupOptions: { input: `${here}/web/seasons.ts`, output: { format: 'es', entryFileNames: 'seasons.js', chunkFileNames: '[name]-[hash].js' } } } });
console.log('built');
