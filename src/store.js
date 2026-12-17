import { defaults, seeds, isHotelItem } from './content.js';

export async function content(store) {
  const rows = await store.content();
  const mapped = new Map(seeds.map(item=>[item.id,item]));
  let settings = defaults;
  for (const row of rows) {
    if (row.kind==='auth') continue;
    const item = JSON.parse(row.data);
    if (row.kind==='settings') {
      settings = {...defaults,...item};
      if (!item.contactsConfigured) {
        for (const key of ['phone','instagram','telegram','youtube']) {
          if (!settings[key]) settings[key] = defaults[key];
        }
      }
    }
    else if (item.deleted) mapped.delete(row.id);
    else mapped.set(row.id,{...item,id:row.id,kind:row.kind});
  }
  if(/коттедж|вилл/i.test(settings.seoDescription)) settings={...settings,seoDescription:defaults.seoDescription};
  if(settings.seoTitle==='OLTIN BEL Resort — горный курорт в Кумушкане')settings={...settings,seoTitle:defaults.seoTitle};
  return {settings,items:[...mapped.values()].filter(isHotelItem).sort((a,b)=>a.order-b.order || a.title.localeCompare(b.title,'ru'))};
}

export function d1Store(db, bucket) {
  const query=(sql,...args)=>db.prepare(sql).bind(...args);
  return {
    credentials: async()=> {
      const row=await query("SELECT data FROM Content WHERE id='admin-credentials'").first();
      return row ? JSON.parse(row.data) : null;
    },
    setup: async(data)=>{
      const result=await query("INSERT INTO Content (id,kind,data) VALUES ('admin-credentials','auth',?) ON CONFLICT(id) DO NOTHING",JSON.stringify(data)).run();
      return result.meta.changes===1;
    },
    content: async()=> (await query('SELECT * FROM Content').all()).results,
    write: (id,kind,data)=>query('INSERT INTO Content (id,kind,data) VALUES (?,?,?) ON CONFLICT(id) DO UPDATE SET kind=excluded.kind,data=excluded.data',id,kind,JSON.stringify(data)).run(),
    add: b=>query('INSERT INTO Booking (id,createdAt,status,data,bitrix,telegram) VALUES (?,?,?,?,?,?)',b.id,b.createdAt,b.status,b.data,b.bitrix,b.telegram).run(),
    delivery: (id,bitrix,telegram)=>query('UPDATE Booking SET bitrix=?,telegram=? WHERE id=?',bitrix,telegram,id).run(),
    bookings: async(offset)=> (await query('SELECT * FROM Booking ORDER BY createdAt DESC,id DESC LIMIT 51 OFFSET ?',offset).all()).results,
    status: (id,status)=>query('UPDATE Booking SET status=? WHERE id=?',status,id).run(),
    limit: async(id,max,seconds)=>{
      const now = Math.floor(Date.now()/1000);
      const row = await query('INSERT INTO RateLimit(id,count,until) VALUES (?,1,?) ON CONFLICT(id) DO UPDATE SET count=CASE WHEN until<=? THEN 1 ELSE count+1 END,until=CASE WHEN until<=? THEN excluded.until ELSE until END RETURNING count',id,now+seconds,now,now).first();
      if (Math.random()<.02) await query('DELETE FROM RateLimit WHERE until<=?',now).run();
      return row.count<=max;
    },
    putFile: (key,bytes,type)=>bucket.put(key,bytes,{httpMetadata:{contentType:type}}),
    getFile: async key=>{
      const object = await bucket.get(key);
      return object ? {body:object.body,type:object.httpMetadata?.contentType} : null;
    }
  };
}
