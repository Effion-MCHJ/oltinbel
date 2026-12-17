import { z } from 'zod';
import { kinds, statuses } from './content.js';
import { content } from './store.js';
import { rates } from './rates.js';
import { languagePath, languages, selectLanguage } from './i18n.js';
import { home, shell, esc, safeUrl } from './view.js';
import { admin, login } from './admin.js';

const encoder = new TextEncoder();
const sessionName = 'resort_session';
const day = /^\d{4}-\d{2}-\d{2}$/;
const text = (max)=>z.string().trim().max(max);
const url = text(1600).refine(x=>!x||Boolean(safeUrl(x)));
const rateAmount = z.number().int().min(0).max(1e10).optional();
const config = z.object({
  name:text(90).min(1), region:text(150), title:text(150).min(1), intro:text(1200),
  hero:url, video:url, logo:url, phone:text(32).refine(x=>!x||/^\+?[\d ()-]{7,31}$/.test(x)),
  telegram:url, whatsapp:url, instagram:url, youtube:url.optional(), address:text(250), map:url, mapEmbed:url,
  email:z.union([z.literal(''),z.email().max(160)]).optional(), receptionHours:text(150).optional(),
  promo:text(500), promoOn:z.boolean(), seoTitle:text(130).min(1), seoDescription:text(350).min(1),
  weekdayPrice:rateAmount, weekendPrice:rateAmount
});
const base = {title:text(120).min(1), description:text(2500), order:z.number().int().min(0).max(99999),visible:z.boolean()};
const entity = {
  category:z.object(base),
  room:z.object({...base,category:text(100),capacity:z.number().int().min(0).max(50),price:z.number().int().min(0).max(1e10),tags:z.array(text(70)).max(25),photos:z.array(url.refine(Boolean)).max(16)}),
  facility:z.object({...base,photo:url,hours:text(150)}),
  activity:z.object({...base,photo:url,group:text(100).min(1)}),
  faq:z.object(base),
  review:z.object(base)
};
const bookingInput = z.object({
  name: text(100).min(1), phone:text(24), arrival:text(10),departure:text(10),
  adults:z.coerce.number().int().min(1).max(30),children:z.coerce.number().int().min(0).max(20),
  room:text(100),comment:text(1500),website:text(200),
  rate:z.enum(['',...rates.map(rate=>rate.id)]).optional()
});
const noStore={'Cache-Control':'no-store'};
const html=(body, status=200)=>new Response(body,{status,headers:{...noStore,'Content-Type':'text/html; charset=utf-8'}});
const json=(body,status=200,headers={})=>Response.json(body,{status,headers:{...noStore,...headers}});
const fail=(error,status=400)=>json({error},status);
const invalid=(parsed)=>fail('Проверьте поле: '+(parsed.error.issues[0].path.join('.')||'данные формы')+'.');
const cookieSecure=(req)=>new URL(req.url).protocol==='https:' || !['localhost','127.0.0.1','[::1]'].includes(new URL(req.url).hostname);
const cookie=(req,value,maxAge)=>`${sessionName}=${value}; Path=/; HttpOnly; SameSite=Strict; Max-Age=${maxAge}${cookieSecure(req)?'; Secure':''}`;

async function credentials(env,store) {
  if(!env.AUTH_SECRET || env.AUTH_SECRET.length<32)return null;
  if(env.ADMIN_LOGIN&&env.ADMIN_PASSWORD?.length>=12)return {login:env.ADMIN_LOGIN,key:env.ADMIN_PASSWORD};
  return store.credentials();
}
function canSetup(req,env) {
  const owner=env.ADMIN_SETUP_EMAIL?.trim().toLowerCase();
  return Boolean(owner && env.AUTH_SECRET?.length>=32 && req.headers.get('oai-authenticated-user-email')?.trim().toLowerCase()===owner);
}
const hex = (bytes)=>Array.from(new Uint8Array(bytes),v=>v.toString(16).padStart(2,'0')).join('');
async function verifier(password,salt,env) {
  const peppered=await signature('admin-password|'+password,env);
  const key=await crypto.subtle.importKey('raw',encoder.encode(peppered),'PBKDF2',false,['deriveBits']);
  return hex(await crypto.subtle.deriveBits({name:'PBKDF2',salt:encoder.encode(salt),iterations:100000,hash:'SHA-256'},key,256));
}
async function signature(value,env) {
  const key = await crypto.subtle.importKey('raw',encoder.encode(env.AUTH_SECRET),{name:'HMAC',hash:'SHA-256'},false,['sign']);
  const result = await crypto.subtle.sign('HMAC',key,encoder.encode(value));
  return hex(result);
}
function same(a,b) {
  if (a.length!==b.length) return false;
  let value=0;
  for(let i=0;i<a.length;i++) value |= a.charCodeAt(i)^b.charCodeAt(i);
  return value===0;
}
const sessionKey=(value,account)=>'session|'+value+'|'+account.login+'|'+account.key;

async function isAdmin(req,env,account) {
  if (!account) return false;
  const token=req.headers.get('cookie')?.split(/;\s*/).find(x=>x.startsWith(sessionName+'='))?.slice(sessionName.length+1);
  if (!token || !/^\d+\.[\da-f-]{36}\.[\da-f]{64}$/.test(token)) return false;
  const [end,nonce,hash]=token.split('.');
  return Number(end)>Date.now() && same(hash,await signature(sessionKey(end+'.'+nonce,account),env));
}
function origin(req,env) {
  const requestUrl=new URL(req.url);
  const actual=req.headers.get('origin');
  return actual===requestUrl.origin || Boolean(env.SITE_URL && actual===new URL(env.SITE_URL).origin);
}
function client(req,env) {
  if (env.TRUSTED_IP_HEADER) return (req.headers.get(env.TRUSTED_IP_HEADER)||'global').slice(0,90);
  return 'global';
}
async function parse(req) {
  if (!req.headers.get('content-type')?.toLowerCase().startsWith('application/json')) return null;
  const reader=req.body?.getReader();
  if (!reader) return null;
  const chunks=[];
  let size=0;
  while(true) {
    const {done,value}=await reader.read();
    if(done)break;
    size+=value.length;
    if(size>32768){await reader.cancel();return null;}
    chunks.push(value);
  }
  try{return JSON.parse(await new Blob(chunks).text());}catch{return null;}
}
async function issue(req,env,account){
  const expires=60*60*8;
  const value=(Date.now()+expires*1000)+'.'+crypto.randomUUID();
  return json({ok:true},200,{'Set-Cookie':cookie(req,value+'.'+await signature(sessionKey(value,account),env),expires)});
}
async function signIn(req,env,store) {
  const account=await credentials(env,store);
  if (!account) return fail('Вход ещё не настроен владельцем сайта.',503);
  if (!await store.limit('login:'+client(req,env),8,900)) return fail('Слишком много попыток. Повторите позже.',429);
  const attempt=z.object({login:text(160),password:z.string().max(256)}).safeParse(await parse(req));
  if (!attempt.success) return fail('Проверьте логин и пароль.',401);
  const password=account.salt?await verifier(attempt.data.password,account.salt,env):attempt.data.password;
  const given=await signature(JSON.stringify([attempt.data.login,password]),env);
  const expected=await signature(JSON.stringify([account.login,account.key]),env);
  if (!same(given,expected)) return fail('Проверьте логин и пароль.',401);
  return issue(req,env,account);
}
async function setupAdmin(req,env,store) {
  if(!canSetup(req,env))return fail('Настройка доступна владельцу сайта.',403);
  if(await credentials(env,store))return fail('Логин администратора уже создан.',409);
  const setup=z.object({login:text(160).min(3),password:z.string().min(12).max(256)}).safeParse(await parse(req));
  if(!setup.success)return fail('Укажите логин от 3 и пароль от 12 символов.');
  const salt=crypto.randomUUID();
  const account={login:setup.data.login,salt,key:await verifier(setup.data.password,salt,env)};
  if(!await store.setup(account))return fail('Логин администратора уже создан.',409);
  return issue(req,env,account);
}
 
function normalizedPhone(p) {
  if(!/^\+?[\d ()-]+$/.test(p))return '';
  const digits=p.replace(/\D/g,'');
  if (digits.length===9&&!p.startsWith('+')) return '+998'+digits;
  return /^[1-9]\d{7,14}$/.test(digits) ? '+'+digits : '';
}
function realDate(d) {
  if(!day.test(d))return false;
  const parsed=new Date(d+'T00:00:00Z');
  return !Number.isNaN(+parsed)&&parsed.toISOString().slice(0,10)===d;
}
function externalStatus(successKey) {
  return async (endpoint,payload) => {
    if (!endpoint) return 'Не настроено';
    try {
      const result=await fetch(endpoint,{
        method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload),
        signal:AbortSignal.timeout(6000),redirect:'error'
      });
      if(!result.ok)return 'Ошибка доставки (HTTP '+result.status+')';
      const data=await result.json();
      return data[successKey] && !data.error ? 'Доставлено' : 'Ошибка доставки';
    } catch(error) {
      return error.name==='TimeoutError' ? 'Время ожидания истекло' : 'Ошибка доставки';
    }
  };
}
const crmf=externalStatus('result');
const tg=externalStatus('ok');
const tgText=x=>String(x).replace(/[&<>]/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;'}[ch]));
function deliver(b, env) {
  const info=[
    ['Заезд',b.arrival||'Уточнить'],['Выезд',b.departure||'Уточнить'],
    ['Гости',b.adults+' взрослых, '+b.children+' детей'],['Размещение',b.roomTitle||'Подбор номера'],
    ...(b.rateTitle?[['Тариф',b.rateTitle]]:[]),
    ['Комментарий',b.comment||'—'],
    ['Время',new Intl.DateTimeFormat('ru-RU',{dateStyle:'short',timeStyle:'short',timeZone:'Asia/Tashkent'}).format(new Date(b.createdAt))+' (Ташкент)'],
    ['Заявка',b.id]
  ];
  const comments=info.map(([label,value])=>label+': '+value).join('\n');
  const webhook=/^https:\/\/[^/\s]+\/rest\/\d+\/[a-z\d_-]+\/?$/i.test(env.BITRIX24_WEBHOOK_URL||'') ? env.BITRIX24_WEBHOOK_URL.replace(/\/+$/,'')+'/crm.lead.add.json' : '';
  const bot=/^\d+:[A-Za-z0-9_-]+$/.test(env.TELEGRAM_BOT_TOKEN||'') && /^-?\d+$/.test(env.TELEGRAM_CHAT_ID||'') ? 'https://api.telegram.org/bot'+env.TELEGRAM_BOT_TOKEN+'/sendMessage' : '';
  return Promise.all([
    webhook || !env.BITRIX24_WEBHOOK_URL ? crmf(webhook,{fields:{TITLE:'Заявка с сайта · '+b.name,NAME:b.name,PHONE:[{VALUE:b.phone,VALUE_TYPE:'WORK'}],COMMENTS:comments,SOURCE_ID:'WEB'}}) : 'Ошибка настройки',
    bot || (!env.TELEGRAM_BOT_TOKEN&&!env.TELEGRAM_CHAT_ID) ? tg(bot,{
      chat_id:env.TELEGRAM_CHAT_ID, parse_mode:'HTML', link_preview_options:{is_disabled:true},
      text:'<b>Новая заявка на бронирование</b>\nИмя: '+tgText(b.name)+'\nТелефон: <a href="https://t.me/'+b.phone+'">'+b.phone+'</a>\n'+tgText(comments)
    }) : 'Ошибка настройки'
  ]);
}
async function book(req,env,store) {
  const parsed=bookingInput.safeParse(await parse(req));
  if(!parsed.success)return fail('Проверьте поля заявки.');
  const {website,...fields}=parsed.data;
  if(website)return fail('Проверьте поля заявки.');
  const phone=normalizedPhone(fields.phone);
  if(!phone)return fail('Введите телефон в международном формате.');
  const today=new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Tashkent'}).format();
  if((fields.arrival&&(!realDate(fields.arrival)||fields.arrival<today)) ||
     (fields.departure&&(!realDate(fields.departure)||fields.departure<today)) ||
     (fields.arrival&&fields.departure&&fields.departure<=fields.arrival)) return fail('Проверьте даты заезда и выезда.');
  if(!await store.limit('booking:'+client(req,env),12,600))return fail('Слишком много заявок. Попробуйте немного позже.',429);
  const {items}=await content(store);
  const room=items.find(x=>x.kind==='room'&&x.visible&&x.id===fields.room);
  if(fields.room&&!room)return fail('Этот вариант больше недоступен. Обновите страницу и выберите другой.');
  if(room?.capacity&&room.capacity<fields.adults+fields.children)return fail('Этот номер не вмещает всех гостей. Выберите другое размещение.');
  const id=crypto.randomUUID();
  const createdAt=new Date().toISOString();
  const rateTitle=rates.find(rate=>rate.id===fields.rate)?.title;
  const data={...fields,phone,roomTitle:room?.title||'',...(rateTitle?{rateTitle}:{})};
  await store.add({id,createdAt,status:statuses[0],data:JSON.stringify(data),bitrix:'Ожидает отправки',telegram:'Ожидает отправки'});
  const [bitrix,telegram]=await deliver({...data,id,createdAt},env);
  try{await store.delivery(id,bitrix,telegram);}catch{console.error('Booking delivery status could not be recorded',id);}
  return json({ok:true,id},201);
}

async function upload(req,store) {
  const type=req.headers.get('content-type');
  const limit=8*1024*1024;
  const extensions={'image/jpeg':'jpg','image/png':'png','image/webp':'webp','video/mp4':'mp4'};
  if (!Object.hasOwn(extensions,type)) return fail('Допустимы JPEG, PNG, WebP и MP4.');
  if(Number(req.headers.get('content-length'))>limit)return fail('Максимальный размер файла — 8 МБ.',413);
  const reader=req.body?.getReader();
  if(!reader)return fail('Выберите файл.');
  const chunks=[];
  let length=0;
  while(true){
    const {value,done}=await reader.read();
    if(done)break;
    length+=value.length;
    if(length>limit){await reader.cancel();return fail('Максимальный размер файла — 8 МБ.',413);}
    chunks.push(value);
  }
  const bytes=new Uint8Array(await new Blob(chunks).arrayBuffer());
  const sig=(at,count)=>String.fromCharCode(...bytes.slice(at,at+count));
  const valid = type==='image/jpeg' ? bytes[0]===255&&bytes[1]===216&&bytes[2]===255
    : type==='image/png' ? bytes[0]===137&&sig(1,7)==='PNG\r\n\x1a\n'
    : type==='image/webp' ? sig(0,4)==='RIFF'&&sig(8,4)==='WEBP'
    : sig(4,4)==='ftyp';
  if(!valid)return fail('Формат файла не соответствует содержимому.');
  const key=crypto.randomUUID()+'.'+extensions[type];
  await store.putFile(key,bytes,type);
  return json({url:'/uploads/'+key},201);
}
async function adminWrite(req,path,store) {
  if (path==='/api/admin/upload'&&req.method==='POST') return upload(req,store);
  const payload=await parse(req);
  if(path==='/api/admin/settings'&&req.method==='PUT'){
    const checked=config.safeParse(payload);
    if(!checked.success)return invalid(checked);
    await store.write('settings','settings',{...checked.data,contactsConfigured:true});
    return json({ok:true});
  }
  if(path==='/api/admin/content'&&['PUT','DELETE'].includes(req.method)){
    const id=payload?.id;
    const kind=payload?.kind;
    if(!kinds.includes(kind)||typeof id!=='string'||(id&&!/^[a-z\d-]{1,100}$/i.test(id))||id==='settings')return fail('Некорректная запись.');
    const {items}=await content(store);
    const existing=items.find(x=>x.id===id);
    if(id&&(!existing||existing.kind!==kind))return fail('Запись не найдена. Обновите страницу.',404);
    if(req.method==='DELETE'){
      if(!existing)return fail('Запись не найдена.',404);
      if(kind==='category'&&items.some(x=>x.kind==='room'&&x.category===id))return fail('Сначала измените категорию у связанных номеров.',409);
      await store.write(id,kind,{deleted:true});
    }else{
      const checked=entity[kind].safeParse(payload?.fields);
      if(!checked.success)return invalid(checked);
      if(kind==='room'&&checked.data.category&&!items.some(x=>x.kind==='category'&&x.id===checked.data.category))return fail('Выберите существующую категорию.');
      await store.write(id||crypto.randomUUID(),kind,checked.data);
    }
    return json({ok:true});
  }
  if(path==='/api/admin/status'&&req.method==='PUT'){
    if(!/^[\da-f-]{36}$/.test(payload?.id||'')||!statuses.includes(payload?.status))return fail('Некорректный статус.');
    await store.status(payload.id,payload.status);
    return json({ok:true});
  }
  return fail('Страница не найдена.',404);
}

export function createHandler(store,env,{asset}={}) {
  return async (req)=>{
    const page=new URL(req.url);
    const path=page.pathname.replace(/\/+$/,'')||'/';
    const read=['GET','HEAD'].includes(req.method);
    const siteUrl=(env.SITE_URL||'').replace(/\/$/,'');
    const indexable=env.INDEXABLE==='true'&&Boolean(siteUrl);
    let response;
    try{
      if(read&&path==='/' ){
        const {settings,items}=await content(store);
        response=html(home(settings,items,{siteUrl,indexable,locale:selectLanguage(page.searchParams.get('lang'))}));
      }else if(read&&path==='/robots.txt'){
        const directives=indexable?'Allow: /\nDisallow: /admin\nDisallow: /api/\nSitemap: '+siteUrl+'/sitemap.xml':'Disallow: /';
        response=new Response('User-agent: *\n'+directives+'\n',{headers:{'Content-Type':'text/plain; charset=utf-8'}});
      }else if(read&&path==='/sitemap.xml'){
        response= new Response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'+(indexable?Object.keys(languages).map(lang=>'<url><loc>'+esc(siteUrl+languagePath(lang))+'</loc></url>').join(''):'')+'</urlset>',{headers:{'Content-Type':'application/xml; charset=utf-8'}});
      }else if(read&&path==='/admin'){
        const account=await credentials(env,store);
        if(!await isAdmin(req,env,account))response=html(login(Boolean(account),!account&&canSetup(req,env)));
        else {
          const {settings,items}=await content(store);
          const index=Math.min(100000,Math.max(1,Math.trunc(Number(page.searchParams.get('page'))||1)));
          const entries=await store.bookings((index-1)*50);
          response=html(admin(settings,items,entries.slice(0,50),index,entries.length>50));
        }
      }else if(read&&/^\/uploads\/[\da-f-]{36}\.(?:jpg|png|webp|mp4)$/.test(path)){
        const stored=await store.getFile(path.split('/').pop());
        response=stored?new Response(stored.body,{headers:{'Content-Type':stored.type,'Cache-Control':'public, max-age=31536000, immutable'}}):new Response('Not found',{status:404});
      }else if(read&&(response=asset?.(path))){
      }else if(!read&&path.startsWith('/api/')){
        if(!origin(req,env))response=fail('Запрос отклонён.',403);
        else if(path==='/api/bookings'&&req.method==='POST')response=await book(req,env,store);
        else if(path==='/api/admin/setup'&&req.method==='POST')response=await setupAdmin(req,env,store);
        else if(path==='/api/admin/login'&&req.method==='POST')response=await signIn(req,env,store);
        else if(path==='/api/admin/logout'&&req.method==='POST')response=json({ok:true},200,{'Set-Cookie':cookie(req,'',0)});
        else if(path.startsWith('/api/admin/'))response=await isAdmin(req,env,await credentials(env,store))?await adminWrite(req,path,store):fail('Войдите в панель управления.',401);
        else response=fail('Страница не найдена.',404);
      }else response=html(shell('Страница не найдена','<main class="container section"><h1>Страница не найдена</h1><p class="mt-5"><a class="btn" href="/">На главную</a></p></main>',{admin:true}),404);
    }catch(error){
      console.error('Resort handler error',error.name,path);
      response=path.startsWith('/api/')?fail('Сервис временно недоступен.',503):html(shell('Сервис временно недоступен','<main class="container section"><h1>Сервис временно недоступен</h1><p>Обновите страницу немного позже.</p></main>',{admin:true}),503);
    }
    response.headers.set('X-Content-Type-Options','nosniff');
    response.headers.set('Referrer-Policy','strict-origin-when-cross-origin');
    response.headers.set('Content-Security-Policy',"default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' https:; media-src 'self' https:; frame-src https:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'");
    return req.method==='HEAD'?new Response(null,{status:response.status,headers:response.headers}):response;
  };
}
