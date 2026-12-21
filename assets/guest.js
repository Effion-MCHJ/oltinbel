const all = (selector, root=document) => [...root.querySelectorAll(selector)];
const quick = document.getElementById('quick-trip');
const quickFeedback = document.getElementById('trip-feedback');
const reservation = document.getElementById('reservation');
const success = document.getElementById('success');
const forms = all('[data-booking]');
const roomDialog = document.getElementById('room-details');
const lightbox = document.getElementById('lightbox');
const film = document.getElementById('resort-film');
const photoGrid = document.querySelector('[data-photo-grid]');
const nightSummary = document.querySelector('[data-night-summary]');
const galleryState = new WeakMap();
const locale=document.documentElement.lang;
const messages=JSON.parse(document.getElementById('top').dataset.messages);
const t=(key,vars={})=>(Object.hasOwn(messages,key)?messages[key]:key).replace(/\{(\w+)\}/g,(match,name)=>vars[name]??match);
const money = new Intl.NumberFormat(locale);
const plurals = new Intl.PluralRules(locale);
const header = document.querySelector('.header');
const calm = matchMedia('(prefers-reduced-motion:reduce)');
let currentRoom;
const state = {arrival:'',departure:'',adults:1,children:0,room:'',name:'',phone:'',comment:''};
const today = new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Tashkent'}).format();
let category = '';
let party = 0;

// Harakatni kamaytirish yoqilgan bo'lsa, hech narsa qimirlamaydi.
function enter(element, from, {duration=700,delay=0}={}) {
  if (calm.matches) return;
  element.animate([{opacity:0,...from},{opacity:1,translate:'0 0',scale:'1'}],{duration,delay,easing:'cubic-bezier(.22,1,.36,1)',fill:'backwards'});
}

function refresh(form) {
  for (const key of Object.keys(state)) if (form.elements[key] && form.elements[key].value !== String(state[key])) form.elements[key].value = state[key];
  const arrival = form.elements.arrival;
  const departure = form.elements.departure;
  setMin(arrival, today);
  setMin(departure, arrival.value ? nextDay(arrival.value) : today);
  for (const step of all('[data-step]',form)) {
    const value = Number(step.querySelector('input').value);
    step.querySelector('output').value = value;
    step.querySelector('[data-change="-1"]').disabled = value <= Number(step.dataset.min);
    step.querySelector('[data-change="1"]').disabled = value >= Number(step.dataset.max);
  }
}
// min ni qayta yozish, qiymati bir xil bo'lsa ham, brauzerda terilayotgan sanani o'chirib yuboradi.
function setMin(input, value) {
  if (input.min !== value) input.min = value;
}
function nextDay(value) {
  const date = new Date(value+'T00:00:00Z');
  date.setUTCDate(date.getUTCDate()+1);
  return date.toISOString().slice(0,10);
}
function nights() {
  if (!state.arrival || !state.departure) return 0;
  return Math.max(0,(Date.parse(state.departure)-Date.parse(state.arrival))/86400000);
}
function nightLabel(count) {
  const noun={one:'ночь', few:'ночи', many:'ночей', other:'ночей'};
  return count+' '+t(noun[plurals.select(count)]);
}
function update() {
  [quick,...forms].forEach(refresh);
  const count=nights();
  nightSummary.hidden=!count;
  nightSummary.textContent=count?nightLabel(count):'';
}
function syncHeader() { header.classList.toggle('is-scrolled',window.scrollY>36); }
window.addEventListener('scroll',syncHeader,{passive:true});
syncHeader();
update();

function setDates(form) {
  form.elements.departure.setCustomValidity('');
  if (state.arrival && state.departure && state.departure <= state.arrival) {
    form.elements.departure.setCustomValidity(t('Выезд должен быть позже заезда.'));
    form.elements.departure.reportValidity();
    return false;
  }
  return true;
}
for (const form of [quick,...forms]) {
  form.addEventListener('input', event => {
    const {name,value} = event.target;
    if (!(name in state)) return;
    let formatted = value;
    if (name==='phone' && event.inputType?.startsWith('insert') && event.target.selectionStart===value.length) {
      const digits=value.replace(/\D/g,'');
      if (digits.startsWith('998') && digits.length<=12) {
        formatted=['+998',digits.slice(3,5),digits.slice(5,8),digits.slice(8,10),digits.slice(10,12)].filter(Boolean).join(' ');
      }
    }
    state[name] = formatted;
    if (name==='arrival' && value && state.departure && state.departure <= value) state.departure = '';
    if (name==='arrival' || name==='departure') for (const current of [quick,...forms]) current.elements.departure.setCustomValidity('');
    update();
  });
  form.addEventListener('focusout', event => {
    if (event.target.name !== 'phone') return;
    let digits = event.target.value.replace(/\D/g,'');
    if (digits.length===9 && !event.target.value.startsWith('+')) digits = '998'+digits;
    if (/^998\d{9}$/.test(digits)) {
      const [,a,b,c,d] = digits.match(/^998(\d{2})(\d{3})(\d{2})(\d{2})$/);
      state.phone = '+998 '+a+' '+b+' '+c+' '+d;
      update();
    }
  });
}
function filterRooms() {
  let count = 0;
  for (const card of all('[data-room-card]')) {
    const capacity = Number(card.dataset.capacity);
    card.hidden = Boolean((category && category!==card.dataset.category) || (capacity && capacity<party));
    if (!card.hidden) count++;
  }
  document.getElementById('empty-rooms').hidden = Boolean(count);
  return count;
}
function selectCategory(value) {
  category=value;
  all('[data-filter]').forEach(item=>item.setAttribute('aria-pressed',String(item.dataset.filter===value)));
  const count=filterRooms();
  all('[data-room-card]:not([hidden])').forEach((card,i)=>{if(!card.classList.contains('reveal'))enter(card,{scale:'.95'},{duration:450,delay:i*60});});
  quickFeedback.textContent=party?t('Подходящих по вместимости номеров: {count}. Наличие подтвердит менеджер.',{count}):'';
}
function showPhoto(viewer, step=0) {
  const slides=galleryState.get(viewer);
  if (!slides?.entries.length) return;
  slides.index=(slides.index+step+slides.entries.length)%slides.entries.length;
  const entry=slides.entries[slides.index];
  const image=viewer.querySelector('img');
  image.src=entry.url;
  image.alt=entry.title;
  if(step)enter(image,{translate:step*32+'px 0'},{duration:380});
  viewer.querySelector('[data-photo-caption]').textContent=entry.title;
  viewer.querySelector('output').value=(slides.index+1)+' / '+slides.entries.length;
  all('[data-photo]',viewer).forEach(button=>{button.hidden=slides.entries.length<2;});
}
function openViewer(viewer,entries,index=0) {
  viewer.hidden=!entries.length;
  galleryState.set(viewer,{entries,index});
  showPhoto(viewer);
}
function showRoom(card) {
  currentRoom=JSON.parse(card.dataset.roomDetail);
  const {title,description,capacity,tags,price,photos}=currentRoom;
  roomDialog.querySelector('#room-title').textContent=title;
  roomDialog.querySelector('#room-description').textContent=description;
  const labels=capacity?[t('До {count} гостей',{count:capacity}),...tags]:tags;
  roomDialog.querySelector('#room-tags').replaceChildren(...labels.map(label=>{
    const tag=document.createElement('span');
    tag.textContent=label;
    return tag;
  }));
  roomDialog.querySelector('#room-price').textContent=price>0?money.format(price)+' '+t('сум / ночь'):t('Цена по запросу');
  const estimate=roomDialog.querySelector('#room-estimate');
  const count=nights();
  estimate.hidden=!(price>0&&count);
  estimate.textContent=estimate.hidden?'':t('Ориентир за {nights}: {amount} сум',{nights:nightLabel(count),amount:money.format(price*count)});
  openViewer(roomDialog.querySelector('[data-viewer]'),photos.map((url,i)=>({url,title:title+' · '+t('фото')+' '+(i+1)})));
  roomDialog.showModal();
}
for (const viewer of all('[data-viewer]')) {
  let start;
  viewer.closest('dialog').addEventListener('keydown',event=>{
    if(!['ArrowLeft','ArrowRight'].includes(event.key) || viewer.hidden)return;
    event.preventDefault();
    showPhoto(viewer,event.key==='ArrowRight'?1:-1);
  });
  const frame=viewer.querySelector('.viewer-frame');
  frame.addEventListener('touchstart',event=>{
    const point=event.touches[0];
    start=event.touches.length===1?{x:point.clientX,y:point.clientY}:null;
  },{passive:true});
  frame.addEventListener('touchend',event=>{
    if(!start)return;
    const point=event.changedTouches[0];
    const x=point.clientX-start.x;
    const y=point.clientY-start.y;
    start=null;
    if(Math.abs(x)>44 && Math.abs(x)>Math.abs(y))showPhoto(viewer,x<0?1:-1);
  },{passive:true});
  frame.addEventListener('touchcancel',()=>{start=null;},{passive:true});
}
film?.addEventListener('close',()=>film.querySelector('video').pause());

function focusAnchor(id, selector) {
  const section = document.getElementById(id);
  section.scrollIntoView({block:'start'});
  const target = section.querySelector(selector);
  if(target) {
    target.setAttribute('tabindex','-1');
    target.focus({preventScroll:true});
  }
}
// Tezkor forma Yangi yil sahifasini (/newyear) tanlangan sana va mehmonlar bilan ochadi.
quick.addEventListener('submit', event => {
  event.preventDefault();
  if (!setDates(quick)) return;
  const query = new URLSearchParams();
  const lang = new URLSearchParams(location.search).get('lang');
  if (lang) query.set('lang', lang);
  for (const key of ['arrival','departure','adults','children']) if (quick.elements[key].value) query.set(key, quick.elements[key].value);
  location.href = '/newyear?' + query;
});
for (const form of forms) form.addEventListener('submit', async event => {
  event.preventDefault();
  if (!setDates(form)) return;
  const button = form.querySelector('button[type=submit]');
  const feedback = form.querySelector('.feedback');
  button.disabled = true;
  button.setAttribute('aria-busy','true');
  button.textContent = t('Отправляем…');
  feedback.textContent = '';
  try {
    const response = await fetch('/api/bookings',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(Object.fromEntries(new FormData(form)))});
    const result = await response.json();
    if (!response.ok) throw new Error(t(result.error || 'Сервис временно недоступен.'));
    form.reset();
    Object.assign(state,{arrival:'',departure:'',adults:1,children:0,room:'',name:'',phone:'',comment:''});
    party=0;
    selectCategory('');
    update();
    if (reservation.open) reservation.close();
    success.showModal();
  } catch (error) {
    const message = error instanceof TypeError ? t('Не удалось связаться с сайтом.') : error.message;
    feedback.textContent = message+' '+t('Попробуйте ещё раз.');
  } finally {
    button.disabled = false;
    button.removeAttribute('aria-busy');
    button.textContent = t('Отправить заявку');
  }
});
function openReservation(rate='', title='') {
  const form=reservation.querySelector('form');
  const badge=form.querySelector('[data-booking-rate]');
  form.elements.rate.value=rate;
  badge.hidden=!rate;
  badge.textContent=rate?t('Тариф: {title}',{title}):'';
  refresh(form);
  reservation.showModal();
}
const highlights = document.querySelector('[data-highlights]');
const highlightsToggle = highlights?.querySelector('[data-highlights-toggle]');
if (highlightsToggle) {
  highlights.dataset.motion='running';
  highlightsToggle.hidden=false;
  highlightsToggle.addEventListener('click',()=>{
    const paused=highlights.dataset.motion==='running';
    highlights.dataset.motion=paused?'paused':'running';
    highlightsToggle.setAttribute('aria-pressed',String(paused));
  });
}
const navigation = document.getElementById('navigation');
const menuButton = document.querySelector('.menu');
function toggleMenu(open) {
  navigation.classList.toggle('open',open);
  menuButton.setAttribute('aria-expanded',String(open));
}
document.addEventListener('click',event => {
  const button = event.target.closest('button');
  if (!button) return;
  if (button.hasAttribute('data-open-booking')) openReservation();
  if (button.hasAttribute('data-rate')) {
    state.room='';
    update();
    openReservation(button.dataset.rate,button.dataset.rateTitle);
  }
  if (button.hasAttribute('data-open-room')) showRoom(button.closest('[data-room-card]'));
  if (button.hasAttribute('data-room-book')) {
    state.room=currentRoom.id;
    roomDialog.close();
    update();
    openReservation();
  }
  if (button.hasAttribute('data-open-film')) film.showModal();
  if (button.hasAttribute('data-open-photo') && photoGrid) {
    openViewer(lightbox.querySelector('[data-viewer]'),JSON.parse(photoGrid.dataset.photoGrid),Number(button.dataset.openPhoto));
    lightbox.showModal();
  }
  if (button.hasAttribute('data-close')) button.closest('dialog').close();
  if (button.hasAttribute('data-change')) {
    const step = button.closest('[data-step]');
    const input = step.querySelector('input');
    state[input.name] = Math.max(Number(step.dataset.min),Math.min(Number(step.dataset.max),Number(input.value)+Number(button.dataset.change)));
    update();
  }
  if (button.hasAttribute('data-filter')) selectCategory(button.dataset.filter);
  if (button.hasAttribute('data-tab')) {
    const switcher = button.closest('[data-switcher]');
    all('[data-tab]',switcher).forEach(item=>item.setAttribute('aria-pressed',String(item===button)));
    all('[data-pane]',switcher).forEach(item=>{
      const opened=item.hidden&&item.dataset.pane===button.dataset.tab;
      item.hidden=item.dataset.pane!==button.dataset.tab;
      if(opened)enter(item,{translate:'0 18px'},{duration:500});
    });
  }
  if (button.hasAttribute('data-slide')) {
    const track=button.closest('[data-slider]').querySelector('[data-track]');
    track.scrollBy({left:track.clientWidth*Number(button.dataset.slide),behavior:'smooth'});
  }
  if (button.hasAttribute('data-photo')) showPhoto(button.closest('[data-viewer]'),Number(button.dataset.photo));
  if (button.classList.contains('menu')) {
    toggleMenu(!navigation.classList.contains('open'));
  }
});
all('a',navigation).forEach(a=>a.addEventListener('click',()=>toggleMenu(false)));
document.addEventListener('keydown',event=>{
  if(event.key!=='Escape' || !navigation.classList.contains('open'))return;
  toggleMenu(false);
  menuButton.focus();
});

// Bosh ekran rasmi sahifadan sekinroq siljiydi.
const heroImage = document.querySelector('.hero-media img');
let heroFrame = 0;
function moveHero() {
  heroFrame = 0;
  const y = calm.matches ? 0 : Math.min(window.scrollY,window.innerHeight*1.2);
  heroImage.style.translate = '0 '+(y*.2).toFixed(1)+'px';
}
if (heroImage) {
  window.addEventListener('scroll',()=>{heroFrame ||= requestAnimationFrame(moveHero);},{passive:true});
  moveHero();
}

// Ekrandan pastdagi bloklar ko'ringanda navbat bilan chiqadi. JS ishlamasa, hammasi oddiy ko'rinadi.
if (!calm.matches && 'IntersectionObserver' in window) {
  const observer = new IntersectionObserver(entries=>{
    entries.filter(entry=>entry.isIntersecting).forEach(({target},i)=>{
      observer.unobserve(target);
      target.classList.remove('reveal');
      enter(target,target.matches('.photo-tile')?{scale:'.94'}:{translate:'0 36px'},{duration:850,delay:Math.min(i,5)*90});
    });
  },{rootMargin:'0px 0px -8% 0px'});
  for (const block of all('.section-head,.section .chips,.room-card,.territory-picker,.feature,.rates-intro,.rate-card,.photo-tile,.gallery-more,figure.card,.faqs details,.contact>*,.book-wrap>*,.footer-content h2,.footer-grid>*')) {
    const box = block.getBoundingClientRect();
    if (!box.height || box.top < window.innerHeight) continue;
    block.classList.add('reveal');
    observer.observe(block);
  }
}

// Hudud bo'limidagi suratlar slayderi: hisoblagich va tugmalar holati.
all('[data-slider]').forEach(slider=>{
  const track=slider.querySelector('[data-track]');
  const count=slider.querySelector('[data-count]');
  const [prev,next]=slider.querySelectorAll('[data-slide]');
  const total=track.children.length;
  const sync=()=>{
    const index=Math.round(track.scrollLeft/Math.max(1,track.clientWidth));
    count.textContent=(index+1)+' / '+total;
    prev.disabled=index<=0;
    next.disabled=index>=total-1;
  };
  track.addEventListener('scroll',()=>requestAnimationFrame(sync),{passive:true});
  sync();
});
