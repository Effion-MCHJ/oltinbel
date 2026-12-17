const photo = (name) => '/media/' + name + '.webp';
export const defaults = {
  name: 'OLTIN BEL Resort',
  region: 'Кумушкан, Ташкентская область',
  title: 'Горы. Тишина.\nВремя для себя.',
  intro: 'Горный курорт в Кумушкане. Остановитесь среди хребтов Чаткала, проведите день на свежем воздухе и отдохните всей семьёй.',
  hero: photo('mountains'), video: '', logo: '', email: '', receptionHours: '', whatsapp: '',
  phone: '+998 55 903 04 00',
  instagram: 'https://www.instagram.com/oltinbel__resort/',
  telegram: 'https://t.me/oltin_bel',
  youtube: 'https://youtube.com/@oltinbel',
  address: 'Посёлок Кумушкан, Паркентский район, Ташкентская область',
  map: 'https://yandex.uz/maps/geo/1508540130/',
  mapEmbed: 'https://yandex.uz/map-widget/v1/?ll=69.834285%2C41.318188&z=14',
  promo: '', promoOn: false,
  seoTitle: 'OLTIN BEL Resort — горный отель в Кумушкане',
  seoDescription: 'Гостиница в Паркентском районе. Картинг, горные санки и отдых для всей семьи. Подайте заявку на бронирование.'
};
const data = {
  category: [
    {id:'pair',title:'Для пары'}, {id:'family',title:'Для семьи'},
  ],
  room: [
    {id:'qish',title:'Отель Qish Fasli',description:'Гостиница со стеклянными балконами, каменным цоколем и тёплым светом лобби.',category:'pair',capacity:0,price:0,photos:['qish-2','qish-1','qish-3','qish-4'].map(photo),tags:['Гостиница','Балконы']},
  ],
  facility: [
    {id:'kart',title:'Картинг',description:'Трасса с расписными бортами. Над ней проходит эстакада горных санок.',photo:photo('karting')},
    {id:'sled',title:'Горные санки',description:'Трасса начинается на крытой станции и проходит по эстакаде над картингом.',photo:photo('sled')},
    {id:'padel',title:'Падел',description:'Стеклянные корты с прожекторами.',photo:photo('padel')},
    {id:'kids',title:'Детская площадка',description:'Песочная площадка, горка и стенка для лазания.',photo:photo('playground')},
    {id:'walk',title:'Прогулки',description:'Каменный круг на склоне и виды на горы.',photo:photo('stone-circle')},
    {id:'football',title:'Футбольное поле',description:'Площадка с искусственным газоном и прожекторами.',photo:photo('football')},
  ],
  activity: [
    {id:'child',title:'Детская площадка',group:'Для детей',description:'Горка и песочная площадка для семейного отдыха.',photo:photo('playground')},
    {id:'nature',title:'Каменный круг',group:'Для спокойного отдыха',description:'Прогулка по склону с видом на хребты.',photo:photo('stone-circle')},
    {id:'sport',title:'Спорт на свежем воздухе',group:'Активности и SPA',description:'Картинг, падел и горные санки.',photo:photo('karting')},
  ],
  faq: [
    {id:'arrival',title:'Во сколько заезд и выезд?',description:'Укажите даты в заявке. Менеджер подтвердит время заезда и выезда при согласовании бронирования.'},
    {id:'meals',title:'Как уточнить условия питания?',description:'Напишите в комментарии к заявке, какой вариант питания вам нужен.'},
    {id:'transfer',title:'Как узнать о трансфере?',description:'Укажите в заявке, откуда и на какое время нужен трансфер.'},
    {id:'pets',title:'Можно ли приехать с питомцем?',description:'Укажите вид и размер питомца в заявке. Менеджер уточнит условия для выбранного варианта размещения.'},
  ],
  review: [],
};
export const kinds = Object.keys(data);
export const seeds = Object.entries(data).flatMap(([kind, list]) => list.map((item, order) => ({...item,kind,order,visible:true})));
export const labels = {category:'Категории',room:'Номера',facility:'Территория',activity:'Активности',faq:'FAQ',review:'Отзывы'};
export const statuses = ['Новая','В работе','Подтверждена','Отменена'];

export function isHotelItem(item) {
  if(item.kind!=='room' && item.kind!=='category')return true;
  return !['cottage','villa','vip'].includes(item.id) &&
    !['cottage','villa','vip'].includes(item.category) &&
    !/вилл|коттедж|villa|cottage/i.test(item.title);
}
