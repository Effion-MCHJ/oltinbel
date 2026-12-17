import { build } from 'esbuild';
import { mkdir, readFile, readdir, writeFile, copyFile } from 'node:fs/promises';

import { guestScript, stylesheet } from '../src/stylesheet.js';

const files = [stylesheet,guestScript,'/site.css','/guest.js','/admin.js',...(await readdir('public/media')).map(name=>'/media/'+name)];
const assets = {};
for(const path of files){
  const file=await readFile('public'+path);
  const type=path.endsWith('.css')?'text/css; charset=utf-8':path.endsWith('.js')?'text/javascript; charset=utf-8':path.endsWith('.woff2')?'font/woff2':path.endsWith('.txt')?'text/plain; charset=utf-8':'image/webp';
  assets[path]=[type,file.toString('base64')];
}
const manifest = JSON.stringify(assets);
await writeFile('worker/assets.generated.js',`const assets = ${manifest};
export function asset(path){
  const entry=Object.hasOwn(assets,path)?assets[path]:null;
  if(!entry)return null;
  const cache = [${JSON.stringify(stylesheet)},${JSON.stringify(guestScript)}].includes(path) ? 'public, max-age=31536000, immutable' : ['/site.css','/guest.js'].includes(path) ? 'no-cache' : 'public, max-age=3600';
  return new Response(Uint8Array.fromBase64(entry[1]),{headers:{'Content-Type':entry[0],'Cache-Control':cache}});
}`);
await mkdir('dist/.openai',{recursive:true});
await copyFile('.openai/hosting.json','dist/.openai/hosting.json');
await build({entryPoints:['worker/index.js'],outfile:'dist/server/index.js',bundle:true,platform:'browser',format:'esm',minify:true});
