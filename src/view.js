import { defaults } from './content.js';
import { languages, languagePath, translator, messageTable } from './i18n.js';
import { guestScript, stylesheet } from './stylesheet.js';
import { rates } from './rates.js';
export const esc = (value='') => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
export const safeUrl = (value) => typeof value === 'string' && (/^\/(?:media\/|uploads\/)[a-z0-9._/-]+$/i.test(value) || /^https:\/\/[^\s]+$/i.test(value)) ? esc(value) : '';
const img = (url, alt, extra='') => safeUrl(url) ? `<img src="${safeUrl(url)}" alt="${esc(alt)}" ${extra}>` : '';
const park = '<svg width="25" height="22" viewBox="0 0 25 22" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M1 18 8 7l4 6 5-10 7 15M5 18h15M7 9l1 3 2-2m5-3 2 3 2-3"/></svg>';
function brand(s, href='/') {
  const [name, suffix] = s.name.endsWith(' Resort') ? [s.name.slice(0,-7),'RESORT'] : [s.name,''];
  return `<a class="brand" href="${href}">${s.logo ? img(s.logo,'') : '<span class="mark">'+park+'</span>'}<span>${esc(name)}${suffix ? '<small>'+suffix+'</small>' : ''}</span></a>`;
}
const dateField=(key,label)=>`<label class="field"><span>${label}</span><input type="date" name="${key}"></label>`;
function step(key,label,min,max,id,t) {
  return `<fieldset class="field"><legend>${label}</legend><div class="step" data-step data-min="${min}" data-max="${max}"><button type="button" data-change="-1" aria-label="${label} — ${t('меньше')}" disabled>−</button><output for="${id}-${key}">${min}</output><input type="hidden" name="${key}" id="${id}-${key}" value="${min}"><button type="button" data-change="1" aria-label="${label} — ${t('больше')}">+</button></div></fieldset>`;
}
const trip=(id,t)=>dateField('arrival',t('Заезд'))+dateField('departure',t('Выезд'))+step('adults',t('Взрослые'),1,30,id,t)+step('children',t('Дети'),0,20,id,t);
function form(id,rooms,t) {
  return `<form class="book-form" method="post" data-booking id="${id}"><div class="fields">
<input type="hidden" name="rate" value=""><p class="booking-rate span-all" data-booking-rate hidden></p>
<label class="field"><span>${t('Имя')} *</span><input name="name" autocomplete="name" maxlength="100" required></label>
<label class="field"><span>${t('Телефон')} *</span><input name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="24" placeholder="+998 __ ___ __ __" required></label>
${trip(id,t)}
<label class="field span-all"><span>${t('Номер')}</span><select name="room"><option value="">${t('Помогите выбрать')}</option>${rooms.map(x=>`<option value="${esc(x.id)}">${esc(x.title)}</option>`).join('')}</select></label>
<label class="field span-all"><span>${t('Комментарий')}</span><textarea name="comment" maxlength="1500" rows="3"></textarea></label>
<label class="trap" aria-hidden="true">${t('Ваш сайт')}<input name="website" tabindex="-1" autocomplete="off"></label>
<button class="btn clay span-all" type="submit">${t('Отправить заявку')}</button>
</div><p class="feedback" role="status"></p></form>`;
}
const price=(r,t,locale)=>r.price>0 ? new Intl.NumberFormat(locale).format(r.price)+' '+t('сум / ночь') : t('Цена по запросу');
function heroTitle(title) {
  const lines=title.trim().split(/\n+/);
  if(lines.length<2)return esc(title);
  return esc(lines.slice(0,-1).join('\n'))+'<em>'+esc(lines.at(-1))+'</em>';
}
function roomCard(r, category,t,locale) {
  const photos=(r.photos??[]).filter(safeUrl);
  const details=esc(JSON.stringify({id:r.id,title:r.title,description:r.description,capacity:Number(r.capacity)||0,price:Number(r.price)||0,tags:r.tags??[],photos}));
  return `<article class="card room-card" data-room-card data-room-detail="${details}" data-category="${esc(r.category)}" data-capacity="${Number(r.capacity)||0}">
${photos.length?`<button class="room-photo card-media" type="button" data-open-room aria-label="${t('Подробнее')}: ${esc(r.title)}">${img(photos[0],r.title,'loading="lazy" width="900" height="590"')}${category?`<span class="category-tag">${esc(category)}</span>`:''}</button>`:''}
<div class="card-body"><h3>${esc(r.title)}</h3><p>${esc(r.description)}</p>
<div class="room-actions"><strong>${price(r,t,locale)}</strong><button class="btn outline" type="button" data-open-room>${t('Подробнее')}</button></div></div></article>`;
}
function gallerySection(s,rooms,facilities,t) {
  const seen=new Set();
  const entries=[
    {url:s.hero,title:s.name+' — '+t('территория')},
    ...rooms.flatMap(r=>(r.photos??[]).map((url,i)=>({url,title:r.title+(i?' — '+t('фото')+' '+(i+1):'')}))),
    ...facilities.map(f=>({url:f.photo,title:f.title}))
  ].filter(x=>{
    if(!safeUrl(x.url)||seen.has(x.url))return false;
    seen.add(x.url);
    return true;
  });
  if(!entries.length)return '';
  return `<section class="section gallery-section" id="gallery"><div class="container">
${sectionHead(t('Курорт в фотографиях'),t('Откройте фото, чтобы посмотреть галерею целиком.'))}
<div class="photo-grid" data-photo-grid="${esc(JSON.stringify(entries))}">${entries.slice(0,6).map((x,i)=>`<button class="photo-tile" type="button" data-open-photo="${i}" aria-label="${t('Открыть фото')}: ${esc(x.title)}">${img(x.url,x.title,'loading="lazy" width="900" height="600"')}<span>${esc(x.title)}</span></button>`).join('')}</div>
${entries.length>6?`<button class="btn outline gallery-more" type="button" data-open-photo="0">${t('Все фотографии')} · ${entries.length}</button>`:''}</div></section>`;
}
function viewer(id,t) {
  return `<div class="photo-viewer" id="${id}" data-viewer>
<div class="viewer-frame"><img alt=""><button class="viewer-arrow viewer-prev" type="button" data-photo="-1" aria-label="${t('Предыдущее фото')}">‹</button><button class="viewer-arrow viewer-next" type="button" data-photo="1" aria-label="${t('Следующее фото')}">›</button></div>
<div class="viewer-caption"><span data-photo-caption></span><output aria-live="polite"></output></div>
</div>`;
}
function territory(list,t) {
  return `<div class="territory-picker" data-switcher>
  <div class="territory-controls" role="group" aria-label="${t('Объекты на территории')}">${list.map((x,i)=>`<button type="button" data-tab="${i}" aria-controls="facility-${i}" aria-pressed="${i===0}">${safeUrl(x.photo)?img(x.photo,'','loading="lazy"'):''}<span>${esc(x.title)}</span><span class="territory-chevron" aria-hidden="true">›</span></button>`).join('')}</div>
  <div class="territory-display">${list.map((x,i)=>`<article class="territory-panel" data-pane="${i}" id="facility-${i}" ${i?'hidden':''}>
    ${img(x.photo,x.title,'loading="lazy" width="960" height="650"')}<div><h3>${esc(x.title)}</h3><p>${esc(x.description)}</p>${x.hours?'<strong>'+esc(x.hours)+'</strong>':''}</div>
  </article>`).join('')}</div></div>`;
}
function rateCard(rate,amount,t,locale) {
  return `<article class="rate-card${rate.featured?' rate-featured':''}">
${rate.featured?`<span class="rate-badge">${t('Рекомендуем')}</span>`:''}
<div class="rate-name"><h3>${esc(t(rate.title))}</h3><p>${t(rate.schedule)}</p></div>
<div class="rate-amount"><strong>${amount>0?t('от {amount} сум',{amount:new Intl.NumberFormat(locale).format(amount)}):t('По запросу')}</strong><p>${t('за ночь')}</p></div>
<ul class="rate-details" role="list">${rate.details.map(detail=>`<li><span aria-hidden="true">✓</span>${t(detail)}</li>`).join('')}</ul>
<button class="btn${rate.featured?' clay':''}" type="button" data-rate="${rate.id}" data-rate-title="${esc(t(rate.title))}" aria-label="${t('Запросить даты')} — ${esc(t(rate.title))}">${t('Запросить даты')}</button>
</article>`;
}
function switcher(list, key, group) {
  if (!list.length) return '';
  const tabs = group ? [...new Set(list.map(x=>x.group))] : list.map(x=>x.title);
  return `<div data-switcher><div class="chips">${tabs.map((label,i)=>`<button class="chip" type="button" data-tab="${i}" aria-pressed="${i===0}">${esc(label)}</button>`).join('')}</div>
${tabs.map((label,i)=>`<div data-pane="${i}" ${i?'hidden':''}>${(group?list.filter(x=>x.group===label):[list[i]]).map(x=>`<article class="feature ${key==='activity'?'mb-5':''}">
${img(x.photo,x.title,'loading="lazy"')}<div class="feature-copy"><h3>${esc(x.title)}</h3><p>${esc(x.description)}</p>${x.hours?'<strong>'+esc(x.hours)+'</strong>':''}</div></article>`).join('')}</div>`).join('')}</div>`;
}
function sectionHead(title,copy='') {
  return `<div class="section-head"><h2>${title}</h2>${copy?'<p>'+copy+'</p>':''}</div>`;
}
const social = [['instagram','Instagram'],['telegram','Telegram'],['youtube','YouTube']];
const externalLink = (url,label)=>`<a href="${safeUrl(url)}" target="_blank" rel="noopener noreferrer">${esc(label)}</a>`;
const phoneLink = phone=>`<a href="tel:${esc(phone.replace(/[^\d+]/g,''))}">${esc(phone)}</a>`;
const emailLink = email=>`<a href="mailto:${encodeURIComponent(email).replace('%40','@')}">${esc(email)}</a>`;
function siteLinks(s) {
  const links = [
    s.phone?phoneLink(s.phone):'', s.email?emailLink(s.email):'',
    ...social.map(([key,label])=>safeUrl(s[key])?externalLink(s[key],label):'')
  ];
  return links.filter(Boolean).map(link=>link.replace('<a ','<a class="btn outline" ')).join('');
}
function highlights(t) {
  const words=[t('Горы Чаткала'),t('Отдых в Кумушкане'),t('Семейные выходные'),t('Прогулки на свежем воздухе'),t('Время для себя')];
  const items=words.map(word=>'<li>'+t(word)+'</li>').join('');
  return `<div class="highlights" data-highlights>
<div class="highlights-window" id="resort-highlights"><div class="highlights-track">
<ul class="highlights-items" aria-label="${t('Отдых на курорте')}" role="list">${items}</ul>
<ul class="highlights-items" aria-hidden="true">${items}</ul>
</div></div>
<button class="highlights-toggle" type="button" aria-pressed="false" aria-controls="resort-highlights" aria-label="${t('Пауза бегущей строки')}" data-highlights-toggle hidden><span aria-hidden="true"></span></button>
</div>`;
}
const footerIcons = {
  address:'<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
  route:'<path d="M6 18 18 6M9 6h9v9"/>',
  phone:'<path d="M5 4h4l2 5-2.7 1.8a12 12 0 0 0 4.9 4.9L15 13l5 2v4c0 .6-.4 1-1 1C10.7 20 4 13.3 4 5c0-.6.4-1 1-1Z"/>',
  mail:'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
  chat:'<path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H8l-4 2v-4.5a7.5 7.5 0 0 1 0-10.5A7.5 7.5 0 0 1 20 11.5Z"/>',
  clock:'<circle cx="12" cy="12" r="8"/><path d="M12 7v5l3 2"/>'
};
function footerContact(icon,label,value) {
  return `<div class="footer-contact"><dt><span class="footer-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">${footerIcons[icon]}</svg></span>${label}</dt><dd>${value}</dd></div>`;
}
function siteFooter(s,t) {
  const channels=social.filter(([key])=>safeUrl(s[key])).map(([key,label])=>externalLink(s[key],label));
  const year=new Intl.DateTimeFormat('ru-RU',{timeZone:'Asia/Tashkent',year:'numeric'}).format(new Date());
  return `<footer class="footer resort-footer">
<div class="footer-landscape" aria-hidden="true">${img('/media/deer.webp','','loading="lazy"')}</div>
<div class="container footer-content">
<h2>${t('До встречи')} <em>${t('в горах')}</em></h2>
<div class="footer-grid">
<div class="footer-brand">${brand(s,'#top')}<p>${t('Горный отель в Кумушкане')}</p><button class="btn clay" type="button" data-open-booking>${t('Забронировать')}</button></div>
<dl class="footer-contacts">
${s.address?footerContact('address',t('Адрес'),esc(s.address)):''}
${footerContact('route',t('Как добраться'),safeUrl(s.map)?externalLink(s.map,t('Открыть в Яндекс Картах')):`<a href="#contacts">${t('Посмотреть контакты')}</a>`)}
${s.phone?footerContact('phone',t('Телефон'),phoneLink(s.phone)):''}
${s.email?footerContact('mail',t('Электронная почта'),emailLink(s.email)):''}
${channels.length?footerContact('chat',t('Социальные сети'),'<div class="footer-social">'+channels.join('')+'</div>'):''}
${s.receptionHours?footerContact('clock',t('Часы работы ресепшена'),esc(s.receptionHours)):''}
</dl>
</div>
</div>
<div class="footer-base"><div class="container">
<small>© ${year} ${esc(s.name)}</small>
<nav aria-label="${t('Навигация в подвале')}"><a href="#rooms">${t('Номера')}</a><a href="#territory">${t('Территория и отдых')}</a><a href="#prices">${t('Цены')}</a><a href="#gallery">${t('Галерея')}</a><a href="#contacts">${t('Контакты')}</a></nav>
</div></div></footer>`;
}
const plainJson = (obj) => JSON.stringify(obj).replace(/</g,'\\u003c').replace(/>/g,'\\u003e').replace(/&/g,'\\u0026');
export function shell(title,body,{head='',script='',admin=false,lang='ru'}={}) {
  return `<!doctype html><html lang="${lang}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>${esc(title)}</title><meta name="theme-color" content="#f7f4eb">${admin?'<meta name="robots" content="noindex,nofollow">':''}${head}<link rel="stylesheet" href="${stylesheet}">${script?`<script src="/${script}" defer></script>`:''}</head><body>${body}</body></html>`;
}
const clientKeys = [
  'ночь','ночи','ночей','Выезд должен быть позже заезда.',
  'Подходящих по вместимости номеров: {count}. Наличие подтвердит менеджер.',
  'До {count} гостей','сум / ночь','Цена по запросу','Ориентир за {nights}: {amount} сум','фото',
  'Отправляем…','Сервис временно недоступен.','Попробуйте ещё раз.',
  'Не удалось связаться с сайтом.','Отправить заявку','Тариф: {title}','Проверьте поля заявки.',
  'Введите телефон в международном формате.','Проверьте даты заезда и выезда.',
  'Слишком много заявок. Попробуйте немного позже.',
  'Этот вариант больше недоступен. Обновите страницу и выберите другой.',
  'Этот номер не вмещает всех гостей. Выберите другое размещение.','Запрос отклонён.'
];
const yandexLink = (value,fallback) => {
  try {
    const url=new URL(value);
    if(url.protocol==='https:'&&['yandex.uz','yandex.com','yandex.ru'].includes(url.hostname))return url;
  } catch {}
  return new URL(fallback);
};
const translateFields = (record,fields,t) => ({
  ...record,
  ...Object.fromEntries(fields.filter(field=>typeof record[field]==='string').map(field=>[
    field,record[field].split('\n').map(line=>t(line)).join('\n')
  ]))
});
function languageMenu(locale,t) {
  return `<details class="language-menu"><summary aria-label="${t('Язык сайта')}">${languages[locale].short}</summary><div class="language-options" role="group" aria-label="${t('Язык сайта')}">${Object.entries(languages).map(([key,language])=>`<a href="${languagePath(key)}" lang="${language.tag}"${locale===key?' aria-current="page"':''}>${language.label}</a>`).join('')}</div></details>`;
}
export function home(s,items,{siteUrl,indexable=false,locale='ru'}={}) {
  const language=languages[locale];
  const t=translator(locale);
  s=translateFields(s,['region','title','intro','address','promo','seoTitle','seoDescription','receptionHours'],t);
  const map=yandexLink(s.map,defaults.map);
  const mapEmbed=yandexLink(s.mapEmbed,defaults.mapEmbed);
  mapEmbed.searchParams.set('lang',language.map);
  s={...s,map:map.href,mapEmbed:mapEmbed.href};
  items=items.map(item=>({
    ...translateFields(item,['title','description','group','hours'],t),
    ...(item.tags?{tags:item.tags.map(tag=>t(tag))}:{})
  }));
  const pageUrl=siteUrl?siteUrl+languagePath(locale):'';

  const cats=items.filter(x=>x.kind==='category'&&x.visible), rooms=items.filter(x=>x.kind==='room'&&x.visible);
  const sections = Object.fromEntries(['facility','activity','faq','review'].map(k=>[k,items.filter(x=>x.kind===k&&x.visible)]));
  const data = {'@context':'https://schema.org','@type':'Hotel',name:s.name,description:s.seoDescription,
    address:{'@type':'PostalAddress',streetAddress:s.address,addressRegion:s.region},
    ...(pageUrl?{url:pageUrl}:{})};
  const head=`<meta name="description" content="${esc(s.seoDescription)}"><meta property="og:type" content="website"><meta property="og:locale" content="${language.og}"><meta property="og:title" content="${esc(s.seoTitle)}"><meta property="og:description" content="${esc(s.seoDescription)}">
${siteUrl ? `<link rel="canonical" href="${esc(pageUrl)}"><meta property="og:url" content="${esc(pageUrl)}">${Object.entries(languages).map(([key,value])=>`<link rel="alternate" hreflang="${value.tag}" href="${esc(siteUrl+languagePath(key))}">`).join('')}<link rel="alternate" hreflang="x-default" href="${esc(siteUrl)}/">${safeUrl(s.hero)?`<meta property="og:image" content="${s.hero.startsWith('/')?esc(siteUrl):''}${safeUrl(s.hero)}">`:''}`:''}
${indexable?'':'<meta name="robots" content="noindex,nofollow">'}<script type="application/ld+json">${plainJson(data)}</script>`;
  const body=`<div class="resort" id="top" data-messages="${esc(JSON.stringify(messageTable(locale,clientKeys)))}"><a class="skip" href="#main">${t('К содержанию')}</a><header class="header"><div class="container bar">${brand(s, '#top')}
<nav id="navigation" aria-label="${t('Основное меню')}"><a href="#rooms">${t('Номера')}</a><a href="#territory">${t('Территория и отдых')}</a><a href="#prices">${t('Цены')}</a><a href="#gallery">${t('Галерея')}</a><a href="#contacts">${t('Контакты')}</a></nav>
<div class="flex items-center gap-2">${languageMenu(locale,t)}<button class="btn outline menu" type="button" aria-controls="navigation" aria-expanded="false">${t('Меню')}</button><button class="btn clay" type="button" data-open-booking>${t('Забронировать')}</button></div></div></header>
<main id="main">
<section class="hero" aria-labelledby="hero-title">
<div class="hero-media">${img(s.hero,t('Горный курорт OLTIN BEL в Кумушкане'),'fetchpriority="high"')}</div>
<div class="container hero-layout">
<div class="hero-copy"><div class="hero-location"><span aria-hidden="true"></span>${esc(s.region)}</div><h1 id="hero-title">${heroTitle(s.title)}</h1><p>${esc(s.intro)}</p>
${safeUrl(s.video)?`<button class="btn hero-link" type="button" data-open-film>${t('Смотреть видео')}</button>`:`<a class="btn hero-link" href="#territory">${t('Исследовать курорт')}</a>`}</div>
<form class="quick" id="quick-trip" aria-label="${t('Подбор номера')}"><div class="quick-intro"><h2>${t('Подберите даты отдыха')}</h2><p>${t('Укажите даты и состав гостей.')}</p></div>${trip('quick',t)}<p class="trip-nights" data-night-summary role="status" hidden></p><button class="btn clay" type="submit">${t('Подобрать номер')}</button></form>
${s.promoOn&&s.promo?`<p class="promo">${esc(s.promo)}</p>`:''}
</div></section>
${highlights(t)}
<section class="section" id="rooms"><div class="container">${sectionHead(t('Номера гостиницы'),t('Выберите номер и отправьте заявку на подходящие даты.'))}
<div class="chips" id="room-filters" role="group" aria-label="${t('Категории номеров')}"><button class="chip" type="button" aria-pressed="true" data-filter="">${t('Все номера')}</button>${cats.map(c=>`<button class="chip" type="button" aria-pressed="false" data-filter="${esc(c.id)}">${esc(c.title)}</button>`).join('')}</div>
<p id="trip-feedback" class="trip-feedback feedback" role="status"></p><div class="grid-cards rooms-grid">${rooms.map(r=>roomCard(r,cats.find(c=>c.id===r.category)?.title,t,language.tag)).join('')}</div><p id="empty-rooms" ${rooms.length?'hidden':''}>${t('Подходящих номеров пока нет.')} <a class="underline" href="#booking">${t('Оставьте заявку на подбор')}</a>.</p></div></section>
${sections.facility.length?`<section class="section tinted" id="territory"><div class="container">${sectionHead(t('Территория и отдых'),t('Выберите место, чтобы посмотреть фото и подробности.'))}${territory(sections.facility,t)}</div></section>`:'<span id="territory"></span>'}
${sections.activity.length?`<section class="section" id="activities"><div class="container">${sectionHead(t('Чем заняться'))}${switcher(sections.activity,'activity',true)}</div></section>`:''}
<section class="section rates-section" id="prices" aria-labelledby="rates-title"><div class="container">
<div class="rates-intro"><p class="rates-kicker">${t('Цены')}</p><h2 id="rates-title">${t('Тарифы')} <em>${t('на ваш отдых')}</em></h2><p>${t('Цены за ночь в сумах. Точную стоимость менеджер уточнит по датам и составу гостей.')}</p></div>
<div class="rates-grid">${rates.map(rate=>rateCard(rate,s[rate.id+'Price'],t,language.tag)).join('')}</div></div></section>
${gallerySection(s,rooms,sections.facility,t)}
${sections.review.length?`<section class="section"><div class="container">${sectionHead(t('Отзывы гостей'))}<div class="grid-cards">${sections.review.map(x=>`<figure class="card card-body"><blockquote>${esc(x.description)}</blockquote><figcaption><strong>${esc(x.title)}</strong></figcaption></figure>`).join('')}</div></div></section>`:''}
${sections.faq.length?`<section class="section" id="faq"><div class="container">${sectionHead(t('Частые вопросы'))}<div class="faqs">${sections.faq.map(x=>`<details name="faq"><summary>${esc(x.title)}</summary><p>${esc(x.description)}</p></details>`).join('')}</div></div></section>`:''}
<section class="section tinted" id="contacts"><div class="container contact"><div class="contact-copy"><h2>${t('Как добраться')}</h2><p>${esc(s.address)}</p><div class="flex flex-wrap gap-2">
${safeUrl(s.map)?`<a class="btn" href="${safeUrl(s.map)}" target="_blank" rel="noopener noreferrer">${t('Открыть в Яндекс Картах')}</a>`:''}${siteLinks(s)}</div></div>
${safeUrl(s.mapEmbed)?`<iframe src="${safeUrl(s.mapEmbed)}" title="${t('Яндекс Карта Кумушкана')}" loading="lazy" referrerpolicy="no-referrer" sandbox="allow-scripts allow-same-origin"></iframe>`:img('/media/mountains.webp',t('Горный курорт OLTIN BEL в Кумушкане'),'loading="lazy"')}</div></section>
<section class="section book-section" id="booking"><div class="container book-wrap"><div class="book-copy"><h2>${t('Заявка на бронирование')}</h2><p>${t('Укажите желаемые даты и телефон. Менеджер свяжется с вами, чтобы подтвердить наличие и условия.')}</p></div>${form('inline-form',rooms,t)}</div></section></main>
${siteFooter(s,t)}
<dialog class="room-dialog" id="room-details" aria-labelledby="room-title"><div class="dialog-head"><h2 id="room-title"></h2><button class="btn outline" type="button" data-close>${t('Закрыть')}</button></div><div class="room-dialog-inner">${viewer('room-viewer',t)}<p id="room-description"></p><div class="tags" id="room-tags"></div><div class="room-actions"><div><strong id="room-price"></strong><p id="room-estimate" hidden></p></div><button class="btn clay" type="button" data-room-book>${t('Забронировать')}</button></div></div></dialog>
<dialog id="lightbox" class="lightbox" aria-labelledby="lightbox-title"><div class="dialog-head"><h2 id="lightbox-title">${t('Фотографии курорта')}</h2><button class="btn outline" type="button" data-close>${t('Закрыть')}</button></div><div class="room-dialog-inner">${viewer('site-viewer',t)}</div></dialog>
${safeUrl(s.video)?`<dialog id="resort-film" class="lightbox" aria-labelledby="film-title"><div class="dialog-head"><h2 id="film-title">${t('Видео курорта')}</h2><button class="btn outline" type="button" data-close>${t('Закрыть')}</button></div><div class="room-dialog-inner"><video controls playsinline preload="none" poster="${safeUrl(s.hero)}" src="${safeUrl(s.video)}"></video></div></dialog>`:''}
<dialog id="reservation" aria-labelledby="reservation-title"><div class="dialog-head"><h2 class="!text-3xl" id="reservation-title">${t('Заявка на бронирование')}</h2><button class="btn outline" type="button" data-close>${t('Закрыть')}</button></div>${form('modal-form',rooms,t)}</dialog>
<dialog id="success" aria-labelledby="success-title"><div class="book-form grid gap-4"><h2 class="!text-3xl" id="success-title">${t('Заявка принята')}</h2><p>${t('Менеджер свяжется с вами по указанному телефону.')}</p><button class="btn" type="button" data-close>${t('Готово')}</button></div></dialog></div>`;
  return shell(s.seoTitle,body,{head,script:guestScript.slice(1),lang:language.tag});
}
