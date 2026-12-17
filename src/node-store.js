import { PrismaClient } from '@prisma/client';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { resolve, join } from 'node:path';
import { databaseUrl } from './database-url.js';

const prisma = globalThis.resortPrisma ?? new PrismaClient({datasourceUrl:databaseUrl(process.env.DATABASE_URL)});
if (process.env.NODE_ENV!=='production') globalThis.resortPrisma = prisma;
const directory=resolve(process.env.UPLOAD_DIR || './data/media');
const types={jpg:'image/jpeg',png:'image/png',webp:'image/webp',mp4:'video/mp4'};
export const nodeStore = {
  credentials:async()=>{
    const row=await prisma.content.findUnique({where:{id:'admin-credentials'}});
    return row ? JSON.parse(row.data) : null;
  },
  setup:async data=>{
    try {await prisma.content.create({data:{id:'admin-credentials',kind:'auth',data:JSON.stringify(data)}});return true;}
    catch(error){if(error.code==='P2002')return false;throw error;}
  },
  content:()=>prisma.content.findMany(),
  write:(id,kind,data)=>prisma.content.upsert({where:{id},create:{id,kind,data:JSON.stringify(data)},update:{kind,data:JSON.stringify(data)}}),
  add:b=>prisma.booking.create({data:b}),
  delivery:(id,bitrix,telegram)=>prisma.booking.update({where:{id},data:{bitrix,telegram}}),
  bookings:offset=>prisma.booking.findMany({orderBy:[{createdAt:'desc'},{id:'desc'}],skip:offset,take:51}),
  status:(id,status)=>prisma.booking.updateMany({where:{id},data:{status}}),
  limit:async(id,max,seconds)=>{
    const now=Math.floor(Date.now()/1000);
    const [row]=await prisma.$queryRaw`INSERT INTO RateLimit(id,count,until) VALUES (${id},1,${now+seconds}) ON CONFLICT(id) DO UPDATE SET count=CASE WHEN until<=${now} THEN 1 ELSE count+1 END,until=CASE WHEN until<=${now} THEN excluded.until ELSE until END RETURNING count`;
    if (Math.random()<.02) await prisma.rateLimit.deleteMany({where:{until:{lte:now}}});
    return Number(row.count)<=max;
  },
  putFile:async(key,bytes)=>{
    await mkdir(directory,{recursive:true});
    await writeFile(join(directory,key),new Uint8Array(bytes),{flag:'wx'});
  },
  getFile:async key=>{
    try {return {body:await readFile(join(directory,key)),type:types[key.split('.').pop()]};}
    catch(error){if(error.code==='ENOENT')return null;throw error;}
  }
};
