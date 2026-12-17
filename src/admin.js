import { labels,statuses } from './content.js';
import { rates } from './rates.js';
import { shell,esc,safeUrl } from './view.js';

const metadata = {
  name:'Название курорта', region:'Город или регион', title:'Заголовок первого экрана', intro:'Описание первого экрана',
  hero:'Фото первого экрана',video:'Видео первого экрана',logo:'Логотип',
  phone:'Телефон', email:'Электронная почта', receptionHours:'Часы работы ресепшена', telegram:'Ссылка Telegram', whatsapp:'Ссылка WhatsApp', instagram:'Ссылка Instagram', youtube:'Ссылка YouTube',
  address:'Адрес',map:'Ссылка Яндекс Карт',mapEmbed:'Адрес виджета Яндекс Карт',
  promo:'Текст акционного баннера',promoOn:'Показывать баннер',seoTitle:'SEO-заголовок',seoDescription:'SEO-описание',
};
const saveButton='<button class="btn" type="submit">Сохранить</button><p class="feedback" role="status"></p>';
const input=(key,label,value='',type='text',attrs='')=>`<label class="field"><span>${label}</span><input name="${key}" type="${type}" value="${esc(value)}" ${attrs}></label>`;
const area=(key,label,value='')=>`<label class="field span-all"><span>${label}</span><textarea rows="3" name="${key}">${esc(value)}</textarea></label>`;
const check=(key,label,value)=>`<label class="flex gap-3 items-center"><input class="check" type="checkbox" name="${key}" ${value?'checked':''}>${label}</label>`;
function mediaInput(key,label,value,video=false) {
  return `<div class="field" data-media>${input(key,label,value)}<label class="field"><span>Загрузить файл</span><input data-upload type="file" accept="${video?'video/mp4':'image/jpeg,image/png,image/webp'}"></label></div>`;
}
function settingForm(s) {
  const fields=Object.keys(metadata).map(key=>{
    if(['intro','title','promo','seoDescription'].includes(key))return area(key,metadata[key],s[key]);
    if(['hero','logo','video'].includes(key))return mediaInput(key,metadata[key],s[key],key==='video');
    if(key==='promoOn')return check(key,metadata[key],s[key]);
    return input(key,metadata[key],s[key],key==='phone'?'tel':key==='email'?'email':'text',['name','seoTitle'].includes(key)?'required':'');
  }).join('');
  const prices=rates.map(rate=>input(rate.id+'Price',rate.title,s[rate.id+'Price']??0,'number','min="0" max="10000000000" step="1"')).join('');
  return `<form method="post" data-admin-form data-path="/api/admin/settings" data-method="PUT"><div class="fields">${fields}</div><fieldset class="fields rate-settings"><legend>Стартовые цены за ночь в сумах (0 — по запросу)</legend>${prices}</fieldset>${saveButton}</form>`;
}
const galleryRow=(value='')=>`<div class="gallery-row" data-gallery-row><img src="${safeUrl(value)||'/media/qish-2.webp'}" alt="" loading="lazy" ${value?'':'hidden'}><input name="photos" value="${esc(value)}" aria-label="Адрес фото"><div class="actions flex flex-wrap gap-1"><button class="btn outline" type="button" data-move="-1" aria-label="Переместить фото выше">↑</button><button class="btn outline" type="button" data-move="1" aria-label="Переместить фото ниже">↓</button><button class="btn outline" type="button" data-remove-photo>Убрать фото</button></div></div>`;
function editForm(x, categories) {
  const room=x.kind==='room', facility=x.kind==='facility', activity=x.kind==='activity';
  const details = room ? `<label class="field"><span>Категория</span><select name="category"><option value="">Без категории</option>${categories.map(c=>`<option value="${esc(c.id)}" ${x.category===c.id?'selected':''}>${esc(c.title)}</option>`).join('')}</select></label>
${input('capacity','Вместимость (0 — уточняется)',x.capacity??0,'number','min="0" max="50" required')}
${input('price','Цена за ночь в сумах (0 — по запросу)',x.price??0,'number','min="0" required')}
${input('tags','Удобства через запятую',(x.tags??[]).join(', '))}
<div class="span-all gallery-editor" data-editor><strong>Фотографии в порядке показа</strong><div data-rows class="grid gap-2">${(x.photos??[]).map(galleryRow).join('')}</div>
<label class="field"><span>Загрузить фотографии</span><input data-upload type="file" multiple accept="image/jpeg,image/png,image/webp"></label><button class="btn outline" type="button" data-add-photo>Добавить адрес фото</button></div>` : '';
  return `<form method="post" data-admin-form data-path="/api/admin/content" data-method="PUT" data-kind="${x.kind}" data-id="${esc(x.id)}"><div class="fields">
${input('title',x.kind==='review'?'Имя гостя':'Название',x.title,'text','required maxlength="120"')}
${input('order','Порядок отображения',x.order??0,'number','required min="0" max="99999"')}
${x.kind==='category'?'':area('description',x.kind==='faq'?'Ответ':x.kind==='review'?'Отзыв':'Описание',x.description)}
${check('visible','Показывать на сайте',x.visible??true)}
${facility||activity?mediaInput('photo','Фото',x.photo):''}
${facility?input('hours','Часы работы',x.hours):''}
${activity?input('group','Группа активностей',x.group??'Для детей','text','required list="activity-groups"'):''}
${details}</div><div class="flex flex-wrap gap-2"><button class="btn" type="submit">Сохранить</button>${x.id?'<button type="button" class="btn outline" data-delete>Удалить запись</button>':''}</div><p class="feedback" role="status"></p></form>`;
}
const stamp=x=>new Intl.DateTimeFormat('ru-RU',{dateStyle:'short',timeStyle:'short',timeZone:'Asia/Tashkent'}).format(new Date(x));
function bookings(rows,index,more) {
  if(!rows.length&&index===1)return '<p>Заявок пока нет.</p>';
  return `<div class="table-wrap"><table><thead><tr><th scope="col">Дата и заявка</th><th scope="col">Гость</th><th scope="col">Даты и размещение</th><th scope="col">Статус</th><th scope="col">Доставка</th></tr></thead><tbody>
${rows.map(row=>{
    const b=JSON.parse(row.data);
    return `<tr><td>${stamp(row.createdAt)}<br><small>${esc(row.id)}</small></td><td><strong>${esc(b.name)}</strong><br><a class="underline" href="tel:${esc(b.phone)}">${esc(b.phone)}</a></td>
<td>${esc(b.roomTitle||'Подбор номера')}${b.rateTitle?'<br>Тариф: '+esc(b.rateTitle):''}<br>${esc(b.arrival||'—')} / ${esc(b.departure||'—')}<br>${esc(b.adults)} взр. · ${esc(b.children)} дет.${b.comment?'<br>'+esc(b.comment):''}</td>
<td><label><span class="sr-only">Статус заявки ${esc(b.name)}</span><select data-booking-status="${esc(row.id)}" data-current="${esc(row.status)}">${statuses.map(s=>`<option ${s===row.status?'selected':''}>${esc(s)}</option>`).join('')}</select></label><p class="feedback" role="status"></p></td>
<td><strong>Битрикс24</strong><br>${esc(row.bitrix)}<br><strong>Telegram</strong><br>${esc(row.telegram)}</td></tr>`;
  }).join('')}</tbody></table></div>
<div class="flex flex-wrap gap-2 mt-4">${index>1?`<a class="btn outline" href="/admin?page=${index-1}#requests">Предыдущая страница</a>`:''}${more?`<a class="btn outline" href="/admin?page=${index+1}#requests">Следующая страница</a>`:''}</div>`;
}
export function login(ready,setup) {
  const body = ready||setup ? `<form method="post" data-admin-form data-path="${setup?'/api/admin/setup':'/api/admin/login'}" data-method="POST">
${setup?'<p>Создайте логин от 3 символов и пароль от 12. Менеджер будет использовать их для входа.</p>':''}
${input('login','Логин','','text','autocomplete="username" required')}
${input('password','Пароль','','password',setup?'autocomplete="new-password" minlength="12" required':'autocomplete="current-password" required')}
<button class="btn" type="submit">${setup?'Создать учётную запись':'Войти'}</button><p class="feedback" role="status"></p></form>` : '<p>Вход ещё не настроен владельцем сайта.</p>';
  return shell('Вход в панель управления',`<main class="container admin-shell"><div class="admin-head"><h1>Панель управления</h1><a href="/" class="btn outline">На сайт</a></div><div class="admin-panel max-w-lg">${body}</div></main>`,{admin:true,script:'admin.js'});
}
export function admin(s,items,rows,index,more) {
  const categories=items.filter(x=>x.kind==='category');
  const sections=Object.entries(labels).map(([kind,label])=>`<section id="${kind}" class="admin-panel"><h2 class="!text-3xl">${label}</h2>
<details><summary>Добавить запись</summary>${editForm({id:'',kind,order:items.filter(x=>x.kind===kind).length},categories)}</details>
${items.filter(x=>x.kind===kind).map(x=>`<details><summary>${esc(x.title)}${x.visible?'':' · скрыто'}</summary>${editForm(x,categories)}</details>`).join('')}</section>`).join('');
  return shell('Управление · '+s.name,`<main class="container admin-shell"><div class="admin-head"><h1>Панель управления</h1><div class="flex flex-wrap gap-2"><a class="btn outline" href="/">На сайт</a><button type="button" class="btn" data-logout>Выйти</button></div></div>
<nav class="flex flex-wrap gap-3 mb-5" aria-label="Разделы панели"><a class="btn outline" href="#requests">Заявки</a><a class="btn outline" href="#settings">Настройки</a>${Object.entries(labels).map(([key,label])=>`<a class="btn outline" href="#${key}">${label}</a>`).join('')}</nav>
<section class="admin-panel" id="requests"><h2 class="!text-3xl mb-5">Журнал заявок</h2>${bookings(rows,index,more)}</section>
<section class="admin-panel" id="settings"><details><summary>Главная страница, контакты и SEO</summary>${settingForm(s)}</details></section>
${sections}
<template id="photo-row">${galleryRow()}</template><datalist id="activity-groups"><option>Для детей</option><option>Для спокойного отдыха</option><option>Активности и SPA</option></datalist></main>`,{admin:true,script:'admin.js'});
}
