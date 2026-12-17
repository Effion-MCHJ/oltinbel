export const languages = {
  ru: {tag:'ru', label:'Русский', short:'RU', map:'ru_RU', og:'ru_RU'},
  uz: {tag:'uz-Latn', label:'O‘zbekcha', short:'O‘Z', map:'uz_UZ', og:'uz_UZ'},
  'uz-cyrl': {tag:'uz-Cyrl', label:'Ўзбекча', short:'ЎЗ', map:'uz_UZ', og:'uz_UZ'},
  en: {tag:'en', label:'English', short:'EN', map:'en_US', og:'en_US'}
};

export function selectLanguage(value) {
  return Object.hasOwn(languages,value) ? value : 'ru';
}

export function languagePath(language) {
  return language==='ru' ? '/' : '/?lang='+language;
}

const rows = `
меньше|kamaytirish|камайтириш|decrease
больше|ko‘paytirish|кўпайтириш|increase
Заезд|Kirish|Кириш|Check-in
Выезд|Chiqish|Чиқиш|Check-out
Взрослые|Kattalar|Катталар|Adults
Дети|Bolalar|Болалар|Children
Имя|Ism|Исм|Name
Телефон|Telefon|Телефон|Phone
Номер|Xona|Хона|Room
Помогите выбрать|Tanlashga yordam bering|Танлашга ёрдам беринг|Help me choose
Комментарий|Izoh|Изоҳ|Comments
Ваш сайт|Saytingiz|Сайтингиз|Your website
Отправить заявку|So‘rov yuborish|Сўров юбориш|Send request
сум / ночь|so‘m / tun|сўм / тун|UZS per night
Цена по запросу|Narx so‘rov bo‘yicha|Нарх сўров бўйича|Price on request
Подробнее|Batafsil|Батафсил|Details
территория|hudud|ҳудуд|grounds
фото|surat|сурат|photo
Курорт в фотографиях|Kurort suratlari|Курорт суратлари|Resort gallery
Откройте фото, чтобы посмотреть галерею целиком.|Galereyani ko‘rish uchun suratni oching.|Галереяни кўриш учун суратни очинг.|Open a photo to browse the gallery.
Открыть фото|Suratni ochish|Суратни очиш|Open photo
Все фотографии|Barcha suratlar|Барча суратлар|All photos
Предыдущее фото|Avvalgi surat|Аввалги сурат|Previous photo
Следующее фото|Keyingi surat|Кейинги сурат|Next photo
Объекты на территории|Hududdagi obyektlar|Ҳудуддаги объектлар|Resort facilities
Рекомендуем|Tavsiya etamiz|Тавсия этамиз|Recommended
от {amount} сум|{amount} so‘mdan|{amount} сўмдан|From {amount} UZS
По запросу|So‘rov bo‘yicha|Сўров бўйича|On request
за ночь|bir tun uchun|бир тун учун|per night
Запросить даты|Sanalar bo‘yicha so‘rov|Саналар бўйича сўров|Enquire about dates
Горы Чаткала|Chotqol tog‘lari|Чотқол тоғлари|Chatkal Mountains
Отдых в Кумушкане|Kumushkonda dam olish|Кумушконда дам олиш|Stay in Kumushkon
Семейные выходные|Oilaviy dam olish|Оилавий дам олиш|Family weekends
Прогулки на свежем воздухе|Toza havoda sayr|Тоза ҳавода сайр|Walks in the fresh air
Время для себя|O‘zingiz uchun vaqt|Ўзингиз учун вақт|Time for yourself
Отдых на курорте|Kurortda dam olish|Курортда дам олиш|Resort highlights
Пауза бегущей строки|Harakatlanuvchi satrni to‘xtatish|Ҳаракатланувчи сатрни тўхтатиш|Pause scrolling text
До встречи|Ko‘rishguncha|Кўришгунча|See you
в горах|tog‘larda|тоғларда|in the mountains
Горный отель в Кумушкане|Kumushkondagi tog‘ mehmonxonasi|Кумушкондаги тоғ меҳмонхонаси|Mountain hotel in Kumushkon
Забронировать|Band qilish|Банд қилиш|Book a stay
Адрес|Manzil|Манзил|Address
Как добраться|Qanday borish mumkin|Қандай бориш мумкин|Getting here
Открыть в Яндекс Картах|Yandex Maps ilovasida ochish|Яндекс Карталарда очиш|Open in Yandex Maps
Посмотреть контакты|Aloqa ma’lumotlari|Алоқа маълумотлари|View contact details
Электронная почта|Elektron pochta|Электрон почта|Email
Социальные сети|Ijtimoiy tarmoqlar|Ижтимоий тармоқлар|Social media
Часы работы ресепшена|Qabulxona ish vaqti|Қабулхона иш вақти|Reception hours
Навигация в подвале|Pastki menyu|Пастки меню|Footer navigation
Номера|Xonalar|Хоналар|Rooms
Территория и отдых|Hudud va dam olish|Ҳудуд ва дам олиш|Grounds and recreation
Цены|Narxlar|Нархлар|Rates
Галерея|Galereya|Галерея|Gallery
Контакты|Aloqa|Алоқа|Contact
К содержанию|Mazmunga o‘tish|Мазмунга ўтиш|Skip to content
Основное меню|Asosiy menyu|Асосий меню|Main navigation
Меню|Menyu|Меню|Menu
Язык сайта|Sayt tili|Сайт тили|Site language
Горный курорт OLTIN BEL в Кумушкане|Kumushkondagi OLTIN BEL tog‘ kurorti|Кумушкондаги OLTIN BEL тоғ курорти|OLTIN BEL mountain resort in Kumushkon
Смотреть видео|Videoni ko‘rish|Видеони кўриш|Watch video
Исследовать курорт|Kurort bilan tanishish|Курорт билан танишиш|Explore the resort
Подбор номера|Xona tanlash|Хона танлаш|Find a room
Подберите даты отдыха|Dam olish sanalarini tanlang|Дам олиш саналарини танланг|Choose your dates
Укажите даты и состав гостей.|Sanalarni va mehmonlar sonini ko‘rsating.|Саналарни ва меҳмонлар сонини кўрсатинг.|Enter your dates and guest count.
Подобрать номер|Xona topish|Хона топиш|Find a room
Номера гостиницы|Mehmonxona xonalari|Меҳмонхона хоналари|Hotel rooms
Выберите номер и отправьте заявку на подходящие даты.|Xonani tanlang va kerakli sanalar uchun so‘rov yuboring.|Хонани танланг ва керакли саналар учун сўров юборинг.|Choose a room and send a request for your dates.
Категории номеров|Xona toifalari|Хона тоифалари|Room categories
Все номера|Barcha xonalar|Барча хоналар|All rooms
Подходящих номеров пока нет.|Mos xona hozircha topilmadi.|Мос хона ҳозирча топилмади.|No matching rooms at the moment.
Оставьте заявку на подбор|Xona tanlash uchun so‘rov yuboring|Хона танлаш учун сўров юборинг|Ask us to help you find a room
Выберите место, чтобы посмотреть фото и подробности.|Surat va ma’lumotlarni ko‘rish uchun joyni tanlang.|Сурат ва маълумотларни кўриш учун жойни танланг.|Select a place to see its photos and details.
Чем заняться|Nima bilan shug‘ullanish mumkin|Нима билан шуғулланиш мумкин|Things to do
Тарифы|Tariflar|Тарифлар|Rates
на ваш отдых|dam olishingiz uchun|дам олишингиз учун|for your stay
Цены за ночь в сумах. Точную стоимость менеджер уточнит по датам и составу гостей.|Bir tunlik narxlar so‘mda. Menejer narxni sanalar va mehmonlar soniga qarab aniqlaydi.|Бир тунлик нархлар сўмда. Менежер нархни саналар ва меҳмонлар сонига қараб аниқлайди.|Rates are per night in UZS. Our team will confirm the price for your dates and party size.
Отзывы гостей|Mehmonlar fikri|Меҳмонлар фикри|Guest reviews
Частые вопросы|Ko‘p beriladigan savollar|Кўп бериладиган саволлар|Frequently asked questions
Яндекс Карта Кумушкана|Kumushkonning Yandex xaritasi|Кумушконнинг Яндекс харитаси|Kumushkon on Yandex Maps
Заявка на бронирование|Band qilish uchun so‘rov|Банд қилиш учун сўров|Booking enquiry
Укажите желаемые даты и телефон. Менеджер свяжется с вами, чтобы подтвердить наличие и условия.|Kerakli sanalar va telefon raqamingizni kiriting. Menejer bo‘sh xonalar va shartlarni tasdiqlash uchun siz bilan bog‘lanadi.|Керакли саналар ва телефон рақамингизни киритинг. Менежер бўш хоналар ва шартларни тасдиқлаш учун сиз билан боғланади.|Enter your dates and phone number. Our team will contact you to confirm availability and conditions.
Закрыть|Yopish|Ёпиш|Close
Фотографии курорта|Kurort suratlari|Курорт суратлари|Resort photos
Видео курорта|Kurort videosi|Курорт видеоси|Resort video
Заявка принята|So‘rov qabul qilindi|Сўров қабул қилинди|Request received
Менеджер свяжется с вами по указанному телефону.|Menejer ko‘rsatilgan raqam orqali siz bilan bog‘lanadi.|Менежер кўрсатилган рақам орқали сиз билан боғланади.|Our team will contact you at the number you provided.
Готово|Tayyor|Тайёр|Done
ночь|tun|тун|night
ночи|tun|тун|nights
ночей|tun|тун|nights
Выезд должен быть позже заезда.|Chiqish sanasi kirish sanasidan keyin bo‘lishi kerak.|Чиқиш санаси кириш санасидан кейин бўлиши керак.|Check-out must be after check-in.
Подходящих по вместимости номеров: {count}. Наличие подтвердит менеджер.|Mehmonlar soniga mos xonalar: {count}. Bo‘sh joylarni menejer tasdiqlaydi.|Меҳмонлар сонига мос хоналар: {count}. Бўш жойларни менежер тасдиқлайди.|Rooms matching your party size: {count}. Our team will confirm availability.
До {count} гостей|{count} nafargacha mehmon|{count} нафаргача меҳмон|Up to {count} guests
Ориентир за {nights}: {amount} сум|{nights} uchun taxminiy narx: {amount} so‘m|{nights} учун тахминий нарх: {amount} сўм|Estimated for {nights}: {amount} UZS
Отправляем…|Yuborilmoqda…|Юборилмоқда…|Sending…
Сервис временно недоступен.|Xizmat vaqtincha ishlamayapti.|Хизмат вақтинча ишламаяпти.|The service is temporarily unavailable.
Попробуйте ещё раз.|Qayta urinib ko‘ring.|Қайта уриниб кўринг.|Please try again.
Не удалось связаться с сайтом.|Sayt bilan bog‘lanib bo‘lmadi.|Сайт билан боғланиб бўлмади.|Could not connect to the website.
Тариф: {title}|Tarif: {title}|Тариф: {title}|Rate: {title}
Проверьте поля заявки.|So‘rov maydonlarini tekshiring.|Сўров майдонларини текширинг.|Check the form fields.
Введите телефон в международном формате.|Telefon raqamini xalqaro formatda kiriting.|Телефон рақамини халқаро форматда киритинг.|Enter a phone number in international format.
Проверьте даты заезда и выезда.|Kirish va chiqish sanalarini tekshiring.|Кириш ва чиқиш саналарини текширинг.|Check your check-in and check-out dates.
Слишком много заявок. Попробуйте немного позже.|So‘rovlar juda ko‘p. Birozdan keyin qayta urinib ko‘ring.|Сўровлар жуда кўп. Бироздан кейин қайта уриниб кўринг.|Too many requests. Please try again later.
Этот вариант больше недоступен. Обновите страницу и выберите другой.|Bu xona hozir mavjud emas. Sahifani yangilab, boshqa xonani tanlang.|Бу хона ҳозир мавжуд эмас. Саҳифани янгилаб, бошқа хонани танланг.|This room is no longer available. Refresh the page and choose another.
Этот номер не вмещает всех гостей. Выберите другое размещение.|Bu xona barcha mehmonlarga yetmaydi. Boshqa xonani tanlang.|Бу хона барча меҳмонларга етмайди. Бошқа хонани танланг.|This room cannot accommodate your party. Choose another room.
Запрос отклонён.|So‘rov rad etildi.|Сўров рад этилди.|Request rejected.
Кумушкан, Ташкентская область|Kumushkon, Toshkent viloyati|Кумушкон, Тошкент вилояти|Kumushkon, Tashkent Region
Горы. Тишина.|Tog‘lar. Sukunat.|Тоғлар. Сукунат.|Mountains. Quiet.
Время для себя.|O‘zingiz uchun vaqt.|Ўзингиз учун вақт.|Time for yourself.
Горный курорт в Кумушкане. Остановитесь среди хребтов Чаткала, проведите день на свежем воздухе и отдохните всей семьёй.|Kumushkondagi tog‘ kurorti. Chotqol tizmalari bag‘ridagi mehmonxonada qoling va oilangiz bilan toza havoda dam oling.|Кумушкондаги тоғ курорти. Чотқол тизмалари бағридаги меҳмонхонада қолинг ва оилангиз билан тоза ҳавода дам олинг.|A mountain resort in Kumushkon. Stay at our hotel in the Chatkal Mountains and spend time outdoors with your family.
Посёлок Кумушкан, Паркентский район, Ташкентская область|Kumushkon aholi punkti, Parkent tumani, Toshkent viloyati|Кумушкон аҳоли пункти, Паркент тумани, Тошкент вилояти|Kumushkon, Parkent District, Tashkent Region
OLTIN BEL Resort — горный отель в Кумушкане|OLTIN BEL Resort — Kumushkondagi tog‘ mehmonxonasi|OLTIN BEL Resort — Кумушкондаги тоғ меҳмонхонаси|OLTIN BEL Resort — Mountain hotel in Kumushkon
Гостиница в Паркентском районе. Картинг, горные санки и отдых для всей семьи. Подайте заявку на бронирование.|Parkent tumanidagi mehmonxona. Karting, tog‘ chanalari va oilaviy dam olish. Xona band qilish uchun so‘rov yuboring.|Паркент туманидаги меҳмонхона. Картинг, тоғ чаналари ва оилавий дам олиш. Хона банд қилиш учун сўров юборинг.|Hotel in Parkent District with karting, mountain sleds and family activities. Send a booking enquiry.
Для пары|Juftlik uchun|Жуфтлик учун|For couples
Для семьи|Oila uchun|Оила учун|For families
Отель Qish Fasli|Qish Fasli mehmonxonasi|Qish Fasli меҳмонхонаси|Qish Fasli Hotel
Гостиница со стеклянными балконами, каменным цоколем и тёплым светом лобби.|Shisha balkonli, tosh poydevorli va iliq yoritilgan foyesi bor mehmonxona.|Шиша балконли, тош пойдеворли ва илиқ ёритилган фойеси бор меҳмонхона.|A hotel with glass-fronted balconies, a stone base and a warmly lit lobby.
Гостиница|Mehmonxona|Меҳмонхона|Hotel
Балконы|Balkonlar|Балконлар|Balconies
Картинг|Karting|Картинг|Karting
Трасса с расписными бортами. Над ней проходит эстакада горных санок.|Bortlari bezatilgan trassa. Uning tepasidan tog‘ chanalari yo‘li o‘tadi.|Бортлари безатилган трасса. Унинг тепасидан тоғ чаналари йўли ўтади.|A track with painted barriers. The mountain sled track passes above it.
Горные санки|Tog‘ chanalari|Тоғ чаналари|Mountain sleds
Трасса начинается на крытой станции и проходит по эстакаде над картингом.|Yo‘l yopiq bekatdan boshlanib, karting ustidagi estakada orqali o‘tadi.|Йўл ёпиқ бекатдан бошланиб, картинг устидаги эстакада орқали ўтади.|The track starts at a covered station and crosses above the karting circuit.
Падел|Padel|Падел|Padel
Стеклянные корты с прожекторами.|Projektorlar bilan yoritilgan shisha kortlar.|Прожекторлар билан ёритилган шиша кортлар.|Glass-walled courts with floodlights.
Детская площадка|Bolalar maydonchasi|Болалар майдончаси|Playground
Песочная площадка, горка и стенка для лазания.|Qumli maydon, sirpanchiq va tirmashish devori.|Қумли майдон, сирпанчиқ ва тирмашиш девори.|A sand play area, slide and climbing wall.
Прогулки|Sayr|Сайр|Walks
Каменный круг на склоне и виды на горы.|Yonbag‘irdagi tosh doira va tog‘ manzaralari.|Ёнбағирдаги тош доира ва тоғ манзаралари.|A hillside stone circle and views of the mountains.
Футбольное поле|Futbol maydoni|Футбол майдони|Football pitch
Площадка с искусственным газоном и прожекторами.|Sun’iy chimli va projektorli maydon.|Сунъий чимли ва прожекторли майдон.|An artificial turf pitch with floodlights.
Для детей|Bolalar uchun|Болалар учун|For children
Горка и песочная площадка для семейного отдыха.|Oilaviy hordiq uchun sirpanchiq va qumli maydon.|Оилавий ҳордиқ учун сирпанчиқ ва қумли майдон.|A slide and sand play area for families.
Каменный круг|Tosh doira|Тош доира|Stone circle
Для спокойного отдыха|Sokin dam olish uchun|Сокин дам олиш учун|For a quiet break
Прогулка по склону с видом на хребты.|Tog‘ tizmalari ko‘rinadigan yonbag‘ir bo‘ylab sayr.|Тоғ тизмалари кўринадиган ёнбағир бўйлаб сайр.|A hillside walk overlooking the mountain ridges.
Спорт на свежем воздухе|Toza havoda sport|Тоза ҳавода спорт|Outdoor sports
Активности и SPA|Faol dam olish va SPA|Фаол дам олиш ва SPA|Activities and spa
Картинг, падел и горные санки.|Karting, padel va tog‘ chanalari.|Картинг, падел ва тоғ чаналари.|Karting, padel and mountain sleds.
Во сколько заезд и выезд?|Kirish va chiqish soat nechada?|Кириш ва чиқиш соат нечада?|What are the check-in and check-out times?
Укажите даты в заявке. Менеджер подтвердит время заезда и выезда при согласовании бронирования.|So‘rovda sanalarni ko‘rsating. Menejer band qilishni kelishayotganda kirish va chiqish vaqtini tasdiqlaydi.|Сўровда саналарни кўрсатинг. Менежер банд қилишни келишаётганда кириш ва чиқиш вақтини тасдиқлайди.|Enter your dates in the enquiry. Our team will confirm check-in and check-out times when arranging your booking.
Как уточнить условия питания?|Ovqatlanish shartlarini qanday bilsam bo‘ladi?|Овқатланиш шартларини қандай билсам бўлади?|How can I ask about meals?
Напишите в комментарии к заявке, какой вариант питания вам нужен.|So‘rov izohida qaysi ovqatlanish varianti kerakligini yozing.|Сўров изоҳида қайси овқатланиш варианти кераклигини ёзинг.|Tell us in the comments which meal option you would like.
Как узнать о трансфере?|Transfer haqida qanday bilsam bo‘ladi?|Трансфер ҳақида қандай билсам бўлади?|How can I enquire about a transfer?
Укажите в заявке, откуда и на какое время нужен трансфер.|So‘rovda transfer qayerdan va qaysi vaqtda kerakligini ko‘rsating.|Сўровда трансфер қаердан ва қайси вақтда кераклигини кўрсатинг.|Include your pickup location and preferred time in the enquiry.
Можно ли приехать с питомцем?|Uy hayvoni bilan kelish mumkinmi?|Уй ҳайвони билан келиш мумкинми?|Can I bring a pet?
Укажите вид и размер питомца в заявке. Менеджер уточнит условия для выбранного варианта размещения.|So‘rovda uy hayvoningizning turi va o‘lchamini yozing. Menejer tanlangan xona uchun shartlarni aniqlaydi.|Сўровда уй ҳайвонингизнинг тури ва ўлчамини ёзинг. Менежер танланган хона учун шартларни аниқлайди.|Tell us your pet’s type and size. Our team will confirm the rules for your chosen room.
Будни|Ish kunlari|Иш кунлари|Weekdays
Воскресенье — четверг|Yakshanba — payshanba|Якшанба — пайшанба|Sunday–Thursday
Подбор номера на ваши даты|Sanalaringizga mos xona tanlash|Саналарингизга мос хона танлаш|Room selection for your dates
Условия питания по запросу|Ovqatlanish shartlari so‘rov bo‘yicha|Овқатланиш шартлари сўров бўйича|Meal options on request
Поздний выезд по запросу|Kech chiqish so‘rov bo‘yicha|Кеч чиқиш сўров бўйича|Late check-out on request
Выходные|Dam olish kunlari|Дам олиш кунлари|Weekends
Пятница — суббота|Juma — shanba|Жума — шанба|Friday–Saturday
Подбор номера на выходные|Dam olish kunlariga xona tanlash|Дам олиш кунларига хона танлаш|Room selection for the weekend
Уточнение программы на ваши даты|Sanalaringiz uchun dasturni aniqlash|Саналарингиз учун дастурни аниқлаш|Ask about activities for your dates
`.trim().split('\n').map(row=>row.split('|'));

const byLanguage = Object.fromEntries(['uz','uz-cyrl','en'].map((locale,index)=>[
  locale,Object.fromEntries(rows.map(row=>[row[0],row[index+1]]))
]));

export function translator(locale) {
  const messages=byLanguage[locale];
  return (text,vars={})=>(messages&&Object.hasOwn(messages,text)?messages[text]:text).replace(/\{(\w+)\}/g,(match,key)=>vars[key]??match);
}

export function messageTable(locale,keys) {
  const t=translator(locale);
  return Object.fromEntries(keys.map(key=>[key,t(key)]));
}
