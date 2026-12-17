import { createHash, randomUUID } from 'node:crypto';
import { mkdirSync, readFileSync, readdirSync } from 'node:fs';
import { dirname } from 'node:path';
import { DatabaseSync } from 'node:sqlite';
import { databaseUrl } from '../src/database-url.js';

try {process.loadEnvFile('.env');} catch(error) {if(error.code!=='ENOENT')throw error;}
const url=databaseUrl(process.env.DATABASE_URL);
if(!url.startsWith('file:'))throw new Error('DATABASE_URL must be a SQLite file: URL.');
const filename=url.slice(5).split('?')[0];
mkdirSync(dirname(filename),{recursive:true});

const migrations=new URL('../prisma/migrations/',import.meta.url);
const names=readdirSync(migrations,{withFileTypes:true}).filter(entry=>entry.isDirectory()).map(entry=>entry.name).sort();
const db=new DatabaseSync(filename);
db.exec('PRAGMA busy_timeout = 10000; BEGIN IMMEDIATE;');
try{
  db.exec(`CREATE TABLE IF NOT EXISTS "_prisma_migrations" (
    "id" TEXT PRIMARY KEY NOT NULL,
    "checksum" TEXT NOT NULL,
    "finished_at" DATETIME,
    "migration_name" TEXT NOT NULL,
    "logs" TEXT,
    "rolled_back_at" DATETIME,
    "started_at" DATETIME NOT NULL DEFAULT current_timestamp,
    "applied_steps_count" INTEGER UNSIGNED NOT NULL DEFAULT 0
  )`);
  const applied=db.prepare('SELECT checksum, finished_at FROM "_prisma_migrations" WHERE migration_name=? AND rolled_back_at IS NULL');
  const record=db.prepare('INSERT INTO "_prisma_migrations" (id,checksum,migration_name,finished_at,applied_steps_count) VALUES (?,?,?,CURRENT_TIMESTAMP,1)');
  for(const name of names){
    const sql=readFileSync(new URL(name+'/migration.sql',migrations),'utf8');
    const checksum=createHash('sha256').update(sql.replaceAll('\r\n','\n')).digest('hex');
    const row=applied.get(name);
    if(row){
      if(!row.finished_at || row.checksum!==checksum)throw new Error('Resolve the migration history before applying '+name);
      continue;
    }
    db.exec(sql);
    record.run(randomUUID(),checksum,name);
    console.log('Applied '+name);
  }
  db.exec('COMMIT');
}catch(error){
  db.exec('ROLLBACK');
  throw error;
}finally{
  db.close();
}
console.log('SQLite migrations are up to date.');
