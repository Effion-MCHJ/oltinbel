// Yangi yil sotuv sahifasi: taymer, narx kalkulyatori va bron arizasi (/api/bookings).
(() => {
  const form = document.querySelector('[data-landing]');
  const cfg = JSON.parse(form.dataset.landing);
  const T = cfg.text;
  const fmt = (n) => new Intl.NumberFormat(cfg.locale === 'en' ? 'en-US' : 'ru-RU').format(Math.round(n)) + ' ' + cfg.sum;
  const day = (s) => new Date(s + 'T00:00:00Z');
  const iso = (d) => d.toISOString().slice(0, 10);

  // Taymer
  const count = document.querySelector('[data-countdown]');
  if (count) {
    const target = new Date(count.dataset.countdown).getTime();
    const tick = () => {
      const left = Math.max(0, target - Date.now());
      if (!left) { count.hidden = true; return; }
      const set = (u, v) => { count.querySelector(`[data-unit="${u}"]`).textContent = v; };
      set('d', Math.floor(left / 864e5));
      set('h', Math.floor(left / 36e5) % 24);
      set('m', Math.floor(left / 6e4) % 60);
    };
    tick();
    setInterval(tick, 30000);
  }

  // Asosiy saytdagi tezkor formadan kelgan qiymatlar: ?arrival=…&departure=…&adults=…&children=…
  const params = new URLSearchParams(location.search);
  const isDate = (v) => /^\d{4}-\d{2}-\d{2}$/.test(v || '');
  if (isDate(params.get('arrival'))) form.elements.arrival.value = params.get('arrival');
  if (isDate(params.get('departure'))) form.elements.departure.value = params.get('departure');
  if (+params.get('adults') > 0) form.elements.adults.value = Math.min(6, +params.get('adults'));
  if (+params.get('children') > 0) form.elements.kids511.value = Math.min(6, +params.get('children'));
  if (+form.elements.adults.value > 3 || +form.elements.adults.value + +form.elements.kids511.value > 4) form.elements.roomType.value = 'family';

  // Sanalar: bugundan oldingi kunni tanlab bo'lmaydi
  const today = iso(new Date(Date.now() + 5 * 36e5));
  const { arrival, departure } = form.elements;
  arrival.min = today;
  departure.min = today;
  if (departure.value <= arrival.value) departure.value = iso(new Date(day(arrival.value).getTime() + 864e5));
  if (arrival.value < today) {
    arrival.value = today;
    departure.value = iso(new Date(day(today).getTime() + 864e5));
  }
  arrival.addEventListener('change', () => {
    if (arrival.value && (!departure.value || departure.value <= arrival.value)) {
      departure.value = iso(new Date(day(arrival.value).getTime() + 864e5));
    }
    departure.min = arrival.value || today;
  });

  // +/- tugmalari
  form.querySelectorAll('[data-step]').forEach((btn) => btn.addEventListener('click', () => {
    const input = btn.parentElement.querySelector('input');
    const v = Math.min(+input.max, Math.max(+input.min, (+input.value || 0) + +btn.dataset.step));
    input.value = v;
    update();
  }));

  // Narx kartochkasidagi "Bron qilish" xonani oldindan tanlaydi
  document.querySelectorAll('[data-pick-room]').forEach((a) => a.addEventListener('click', () => {
    form.elements.roomType.value = a.dataset.pickRoom;
    const room = cfg.rooms.find((r) => r.id === a.dataset.pickRoom);
    if (room && +form.elements.adults.value > room.maxAdults) form.elements.adults.value = room.maxAdults;
    update();
  }));

  const num = (name) => Math.max(0, parseInt(form.elements[name].value, 10) || 0);
  const errorBox = form.querySelector('[data-error]');
  const totalBox = form.querySelector('[data-total]');
  const breakdown = form.querySelector('[data-breakdown]');
  const P = cfg.pricing;

  function quote() {
    const room = cfg.rooms.find((r) => r.id === form.elements.roomType.value);
    const adults = Math.max(1, num('adults'));
    const kids = num('kids511');
    const babies = num('kids04');
    if (!arrival.value || !departure.value || departure.value <= arrival.value) return { error: T.badDates };
    if (adults + kids + babies > room.max) return { error: T.tooMany };
    if (adults > room.maxAdults) return { error: room.max === 1 ? T.tooMany : T.tooManyAdults };
    // Narxga kiradigan o'rinlarni avval kattalar, keyin 5–11 yoshli bolalar egallaydi; 0–4 yosh bepul.
    const extraAdults = Math.max(0, adults - room.base);
    const extraKids = Math.max(0, kids - Math.max(0, room.base - adults));
    let total = 0; let ny = 0; let nights = 0;
    for (let d = day(arrival.value); iso(d) < departure.value; d = new Date(d.getTime() + 864e5)) {
      nights += 1;
      if (nights > 60) return { error: T.badDates };
      const date = iso(d);
      if (date >= P.nyFrom && date < P.nyTo) {
        ny += 1;
        total += room.ny + extraAdults * P.nyExtra.adult + extraKids * P.nyExtra.kid;
      } else {
        const base = room.base >= 4 || adults + kids > 1 ? room.p2 : room.p1;
        const night = base + extraAdults * P.extra.adult + extraKids * P.extra.kid;
        const weekend = [5, 6].includes(d.getUTCDay());
        total += weekend ? night * (1 + P.weekend) : night;
      }
    }
    const discount = (P.long.find(([n]) => nights >= n) || [0, 0])[1];
    total *= 1 - discount;
    return { room, adults, kids, babies, nights, ny, total, discount };
  }

  function update() {
    const q = quote();
    errorBox.textContent = q.error || '';
    if (q.error) { totalBox.textContent = '—'; breakdown.textContent = ''; return q; }
    totalBox.textContent = fmt(q.total);
    const parts = [`${q.nights} ${T.nights}`];
    if (q.ny && q.ny < q.nights) parts.push(`${q.ny} ${T.nyNights}, ${q.nights - q.ny} ${T.regNights}`);
    if (q.discount) parts.push(`−${q.discount * 100}%`);
    breakdown.textContent = parts.join(' · ');
    return q;
  }
  form.addEventListener('input', update);
  form.addEventListener('change', update);
  update();

  // Ariza yuborish
  const button = form.querySelector('button[type=submit]');
  const ok = document.querySelector('[data-ok]');
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const q = update();
    if (q.error) return;
    const name = form.elements.name.value.trim();
    const phone = form.elements.phone.value.trim();
    if (!name) { errorBox.textContent = '✎ ' + form.elements.name.closest('label').querySelector('span').textContent; form.elements.name.focus(); return; }
    if (phone.replace(/\D/g, '').length < 9) { errorBox.textContent = '✎ ' + form.elements.phone.closest('label').querySelector('span').textContent; form.elements.phone.focus(); return; }
    const wish = form.elements.wish.value.trim();
    const comment = [
      `Лендинг «Новый год» (${cfg.lang.toUpperCase()})`,
      `Номер: ${q.room.name.ru}`,
      `Взрослые 12+: ${q.adults}, дети 5–11: ${q.kids}, дети 0–4: ${q.babies}`,
      `Расчёт на сайте: ${fmt(q.total)} за ${q.nights} ноч.${q.discount ? ` (скидка ${q.discount * 100}%)` : ''}`,
      wish ? `Пожелания: ${wish}` : '',
    ].filter(Boolean).join('\n');
    const body = {
      name, phone, arrival: arrival.value, departure: departure.value,
      adults: q.adults, children: q.kids + q.babies, room: '', rate: 'newyear2027',
      comment, website: form.elements.website.value,
    };
    button.disabled = true;
    button.textContent = T.sending;
    try {
      const response = await fetch('/api/bookings', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
      const result = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(result.error || T.fail);
      form.hidden = true;
      ok.hidden = false;
      ok.focus();
      if (typeof window.fbq === 'function') window.fbq('track', 'Lead');
      if (typeof window.gtag === 'function') window.gtag('event', 'generate_lead');
    } catch (error) {
      errorBox.textContent = error instanceof TypeError || cfg.lang !== 'ru' ? T.fail : error.message;
    } finally {
      button.disabled = false;
      button.textContent = T.send;
    }
  });
  document.querySelector('[data-again]').addEventListener('click', () => {
    form.reset();
    ok.hidden = true;
    form.hidden = false;
    update();
  });
})();
