// CSS va JS'ni yig'ib, nomiga xesh qo'shadi. --zip bilan cPanel uchun dist/oltinbel-cpanel.zip ham tayyorlaydi.
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { cpSync, mkdirSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { fileURLToPath } from 'node:url';

process.chdir(fileURLToPath(new URL('..', import.meta.url)));
const css = `${tmpdir()}/oltinbel-site-${process.pid}.css`;
execFileSync('node_modules/.bin/tailwindcss', ['-i', 'assets/style.css', '-o', css, '--minify'], { stdio: 'inherit' });

const files = { 'site.css': readFileSync(css), 'guest.js': readFileSync('assets/guest.js'), 'admin.js': readFileSync('assets/admin.js') };
rmSync(css);
mkdirSync('public_html/assets', { recursive: true });
for (const name of readdirSync('public_html/assets')) rmSync('public_html/assets/' + name);
const urls = Object.entries(files).map(([name, bytes]) => {
  const digest = createHash('sha256').update(bytes).digest('hex').slice(0, 16);
  const url = '/assets/' + name.replace('.', `-${digest}.`);
  writeFileSync('public_html' + url, bytes);
  return `    '${name}' => '${url}',\n`;
});
writeFileSync('oltinbel-app/assets.php', `<?php\n// npm run build yaratadi.\nreturn [\n${urls.join('')}];\n`);

if (process.argv.includes('--zip')) {
  rmSync('dist', { recursive: true, force: true });
  mkdirSync('dist/package', { recursive: true });
  // config.php va yuklangan fayllar paketga kirmaydi, shuning uchun yangilash ularni o'zgartirmaydi.
  cpSync('oltinbel-app', 'dist/package/oltinbel-app', { recursive: true, filter: path => !path.endsWith('/config.php') });
  cpSync('public_html', 'dist/package/public_html', { recursive: true, filter: path => !/\/uploads\/[^.]/.test(path) && !path.endsWith('.DS_Store') });
  execFileSync('zip', ['-qrX', '../oltinbel-cpanel.zip', 'oltinbel-app', 'public_html'], { cwd: 'dist/package', stdio: 'inherit' });
  rmSync('dist/package', { recursive: true });
  console.log('dist/oltinbel-cpanel.zip');
}
