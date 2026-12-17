import { spawn } from 'node:child_process';
import { fileURLToPath } from 'node:url';
const next=fileURLToPath(new URL('../node_modules/next/dist/bin/next',import.meta.url));
const args=process.argv.slice(2).filter(arg=>arg!=='--strictPort').map(arg=>arg==='--host'?'--hostname':arg);
const child=spawn(process.execPath,[next,'dev',...args],{stdio:'inherit'});
child.on('exit',code=>{process.exitCode=code??1;});
for(const signal of ['SIGTERM','SIGINT'])process.on(signal,()=>child.kill(signal));
