<?php
declare(strict_types=1);

// Yangi yil sotuv sahifasi: oltinbel.uz/newyear.
// Narxlar 2026-2027 narxlar ro'yxatidan (LOT 2). Arizalar asosiy saytdagi /api/bookings orqali admin, Telegram va Bitrix'ga tushadi.

const LANDING_PHONE = '+998 55 903 05 00';
const LANDING_LANGUAGES = ['ru' => 'RU', 'uz' => 'O‘Z', 'uz-cyrl' => 'ЎЗ', 'en' => 'EN'];

/** Narxlar so'mda. ny — 30.12–02.01 kechasi (yashash va ovqatlanish), p1/p2 — 29-dekabrgacha 1 va 2 mehmon uchun. */
function landing_rooms(): array
{
    return [
        ['id' => 'single', 'photo' => '/media/room-double.webp', 'ny' => 2200000, 'p1' => 1200000, 'p2' => 1200000, 'base' => 1, 'max' => 1, 'maxAdults' => 1,
            'name' => ['ru' => 'Стандарт одноместный', 'uz' => 'Standart bir kishilik', 'uz-cyrl' => 'Стандарт бир кишилик', 'en' => 'Standard Single']],
        ['id' => 'twin', 'photo' => '/media/room-twin.webp', 'ny' => 4000000, 'p1' => 1400000, 'p2' => 1800000, 'base' => 2, 'max' => 4, 'maxAdults' => 3,
            'name' => ['ru' => 'Стандарт Twin с балконом', 'uz' => 'Standart Twin, balkonli', 'uz-cyrl' => 'Стандарт Twin, балконли', 'en' => 'Standard Twin with balcony']],
        ['id' => 'double', 'photo' => '/media/room-double.webp', 'ny' => 4000000, 'p1' => 1400000, 'p2' => 1800000, 'base' => 2, 'max' => 4, 'maxAdults' => 3,
            'name' => ['ru' => 'Стандарт Double с балконом', 'uz' => 'Standart Double, balkonli', 'uz-cyrl' => 'Стандарт Double, балконли', 'en' => 'Standard Double with balcony']],
        ['id' => 'family', 'photo' => '/media/qish-2.webp', 'ny' => 8500000, 'p1' => 3600000, 'p2' => 3600000, 'base' => 4, 'max' => 6, 'maxAdults' => 6,
            'name' => ['ru' => 'Семейный номер', 'uz' => 'Oilaviy xona', 'uz-cyrl' => 'Оилавий хона', 'en' => 'Family Room']],
        ['id' => 'suite', 'photo' => '/media/qish-3.webp', 'ny' => 9000000, 'p1' => 4000000, 'p2' => 4000000, 'base' => 4, 'max' => 6, 'maxAdults' => 6,
            'name' => ['ru' => 'Люкс с балконом', 'uz' => 'Lyuks, balkonli', 'uz-cyrl' => 'Люкс, балконли', 'en' => 'Suite with balcony']],
    ];
}

/** Narx kalkulyatori uchun qoidalar: landing.js ham shu qiymatlardan foydalanadi. */
function landing_pricing(): array
{
    return [
        'nyFrom' => '2026-12-30', 'nyTo' => '2027-01-02',
        'nyExtra' => ['kid' => 1500000, 'adult' => 2100000],
        'extra' => ['kid' => 400000, 'adult' => 800000],
        'weekend' => 0.4,
        'long' => [[14, 0.10], [7, 0.05]],
    ];
}

function landing_text(string $lang): array
{
    $all = [
        'ru' => [
            'title' => 'Новый год в горах — OLTIN BEL Resort', 'description' => 'Новогодние цены 30 декабря — 2 января: трёхразовое питание, концерт и шоу-программа, бассейн и сауна. Забронируйте онлайн.',
            'dates' => '30 декабря 2026 — 2 января 2027', 'kicker' => 'Новый год 2027 · Oltin Bel Resort',
            'h1' => "Встретьте Новый год\nв горах", 'lead' => 'Трёхразовое питание «шведский стол», концерт и шоу-программа, бассейн, сауна и тренажёрный зал входят в цену. Дети до 4 лет — бесплатно.',
            'from' => 'от', 'night' => 'за ночь', 'book' => 'Забронировать', 'call' => 'Позвонить', 'prices' => 'Цены', 'offers' => 'Акции', 'terms' => 'Условия',
            'left' => 'До Нового года осталось', 'd' => 'дн', 'h' => 'ч', 'm' => 'мин',
            'perks' => ['Трёхразовое питание «шведский стол»', 'Концерт и шоу-программа', 'Бассейн, сауна, тренажёрный зал', 'Дети до 4 лет — бесплатно'],
            'nyKicker' => 'Новогодний прайс', 'nyTitle' => 'Цены на 30.12 — 02.01', 'nyCopy' => 'Цена за номер за 1 ночь. Цены в сумах.',
            'guests' => ['1' => '1 человек', '2' => '2 человека', '4' => 'до 4 человек'], 'choose' => 'Выбрать',
            'extraTitle' => 'Дополнительные места', 'extraCopy' => 'Доплата за каждого дополнительного гостя за ночь, 30.12 — 02.01.',
            'kid04' => 'ребёнок 0–4 года', 'kid511' => 'ребёнок 5–11 лет', 'adult12' => 'от 12 лет и взрослые', 'free' => 'бесплатно',
            'stdRule' => 'Стандарт: до 4 гостей, взрослых (от 12 лет) не более 3. В цену входят 2 гостя.', 'famRule' => 'Семейный и Люкс: в цену входят 4 гостя, ещё 2 места — с доплатой по возрасту.',
            'offersTitle' => 'Акции и выгоды', 'offersList' => [
                ['Дети до 4 лет', 'Проживание и питание бесплатно, включительно до 4 лет.'],
                ['От 7 ночей — −5%', 'Скидка на проживание при бронировании от 7 ночей.'],
                ['От 14 ночей — −10%', 'Скидка на проживание при бронировании от 14 ночей. От 30 ночей — по договору.'],
                ['Компаниям и группам', 'Корпоративный и групповой тариф от 10 номеров — по договору.'],
            ], 'offersNote' => 'Скидки не суммируются.',
            'regTitle' => 'Цены до 29 декабря', 'regCopy' => 'За номер за ночь, завтрак «шведский стол» включён. В выходные (пятница и суббота) +40%.',
            'room' => 'Категория номера', 'g1' => '1 гость', 'g2' => '2 гостя', 'regExtra' => 'Дополнительное место: взрослая кровать — 800 000, детская — 400 000, завтрак включён.',
            'formKicker' => 'Онлайн-бронирование', 'formTitle' => 'Забронируйте номер', 'formCopy' => 'Заполните заявку: менеджер перезвонит, подтвердит наличие и расскажет об оплате. Это бесплатно и ни к чему не обязывает.',
            'arrival' => 'Заезд', 'departure' => 'Выезд', 'roomType' => 'Номер', 'adults' => 'Взрослые (от 12 лет)', 'kids511' => 'Дети 5–11 лет', 'kids04' => 'Дети 0–4 года',
            'name' => 'Ваше имя', 'phone' => 'Телефон', 'comment' => 'Пожелания', 'send' => 'Отправить заявку', 'sending' => 'Отправляем…',
            'estimate' => 'Предварительная стоимость', 'nights' => 'ночей', 'estimateNote' => 'Точную сумму подтвердит менеджер. Туристический сбор оплачивается отдельно.',
            'tooMany' => 'В этот номер не помещаются все гости. Выберите номер больше.', 'tooManyAdults' => 'В стандартном номере не более 3 взрослых.',
            'badDates' => 'Проверьте даты заезда и выезда.', 'okTitle' => 'Заявка отправлена!', 'okText' => 'Менеджер скоро перезвонит, чтобы подтвердить бронь.', 'again' => 'Новая заявка',
            'fail' => 'Не удалось отправить заявку. Попробуйте ещё раз или позвоните нам.', 'consent' => 'Нажимая кнопку, вы соглашаетесь, чтобы мы связались с вами по этому номеру.',
            'termsTitle' => 'Полезно знать', 'termsList' => [['Заезд / выезд', '14:00 / 12:00'], ['Поздний выезд до 18:00', '50%'], ['Ранний заезд', '50%'], ['Оплата', 'наличные, карта, перечисление'], ['Туристический сбор', 'оплачивается отдельно'], ['Трансфер, экскурсии', 'по запросу']],
            'address' => 'Адрес', 'map' => 'Открыть на карте', 'site' => 'Основной сайт', 'phoneLabel' => 'Телефон',
            'greeting' => 'С наступающим Новым годом!', 'kidsNote' => 'Возраст детей', 'nyNights' => 'новогодних ночей', 'regNights' => 'обычных ночей',
            'incTitle' => 'В цену за ночь входит', 'inc' => ['Трёхразовое питание «шведский стол»', 'Концертная и шоу-программа', 'Крытый бассейн', 'Сауна', 'Тренажёрный зал']
        ],
        'uz' => [
            'title' => 'Yangi yil tog‘larda — OLTIN BEL Resort', 'description' => 'Yangi yil narxlari: 30-dekabr — 2-yanvar. Uch mahal ovqatlanish, konsert va shou dasturi, basseyn va sauna. Onlayn bron qiling.',
            'dates' => '2026-yil 30-dekabr — 2027-yil 2-yanvar', 'kicker' => 'Yangi yil 2027 · Oltin Bel Resort',
            'h1' => "Yangi yilni\ntog‘larda kutib oling", 'lead' => 'Uch mahal «shved stoli», konsert va shou dasturi, basseyn, sauna va trenajyor zali narxga kiritilgan. 4 yoshgacha bolalar — bepul.',
            'from' => '', 'night' => 'so‘mdan / kecha', 'book' => 'Bron qilish', 'call' => 'Qo‘ng‘iroq', 'prices' => 'Narxlar', 'offers' => 'Aksiyalar', 'terms' => 'Shartlar',
            'left' => 'Yangi yilgacha qoldi', 'd' => 'kun', 'h' => 'soat', 'm' => 'daq',
            'perks' => ['Uch mahal «shved stoli» ovqatlanish', 'Konsert va shou dasturi', 'Basseyn, sauna, trenajyor zali', '4 yoshgacha bolalar — bepul'],
            'nyKicker' => 'Yangi yil narxlari', 'nyTitle' => '30.12 — 02.01 narxlari', 'nyCopy' => 'Xona uchun 1 kecha narxi. Narxlar so‘mda.',
            'guests' => ['1' => '1 kishi', '2' => '2 kishi', '4' => '4 kishigacha'], 'choose' => 'Tanlash',
            'extraTitle' => 'Qo‘shimcha o‘rinlar', 'extraCopy' => 'Har bir qo‘shimcha mehmon uchun bir kechaga to‘lov, 30.12 — 02.01.',
            'kid04' => 'bola 0–4 yosh', 'kid511' => 'bola 5–11 yosh', 'adult12' => '12 yoshdan va kattalar', 'free' => 'bepul',
            'stdRule' => 'Standart: 4 mehmongacha, kattalar (12 yoshdan) 3 tadan oshmasin. Narxga 2 mehmon kiradi.', 'famRule' => 'Oilaviy va Lyuks: narxga 4 mehmon kiradi, yana 2 o‘rin — yoshiga qarab to‘lov.',
            'offersTitle' => 'Aksiyalar va imtiyozlar', 'offersList' => [
                ['4 yoshgacha bolalar', 'Yashash va ovqatlanish bepul (4 yosh ham kiradi).'],
                ['7 kechadan — −5%', '7 kecha va undan ko‘p bron qilinganda yashashga chegirma.'],
                ['14 kechadan — −10%', '14 kecha va undan ko‘p bron uchun chegirma. 30 kechadan — shartnoma asosida.'],
                ['Kompaniya va guruhlarga', '10 xonadan korporativ va guruh tarifi — shartnoma asosida.'],
            ], 'offersNote' => 'Chegirmalar qo‘shilmaydi.',
            'regTitle' => '29-dekabrgacha narxlar', 'regCopy' => 'Xona uchun bir kecha, «shved stoli» nonushtasi kiritilgan. Dam olish kunlari (juma va shanba) +40%.',
            'room' => 'Xona toifasi', 'g1' => '1 mehmon', 'g2' => '2 mehmon', 'regExtra' => 'Qo‘shimcha joy: kattalar karavoti — 800 000, bolalar karavoti — 400 000, nonushta kiritilgan.',
            'formKicker' => 'Onlayn bron', 'formTitle' => 'Xonani bron qiling', 'formCopy' => 'Arizani to‘ldiring: menejer qo‘ng‘iroq qilib, bo‘sh xonani tasdiqlaydi va to‘lov haqida aytadi. Bu bepul va hech narsaga majbur qilmaydi.',
            'arrival' => 'Kelish', 'departure' => 'Ketish', 'roomType' => 'Xona', 'adults' => 'Kattalar (12 yoshdan)', 'kids511' => 'Bolalar 5–11 yosh', 'kids04' => 'Bolalar 0–4 yosh',
            'name' => 'Ismingiz', 'phone' => 'Telefon', 'comment' => 'Istaklar', 'send' => 'Arizani yuborish', 'sending' => 'Yuborilmoqda…',
            'estimate' => 'Taxminiy narx', 'nights' => 'kecha', 'estimateNote' => 'Aniq summani menejer tasdiqlaydi. Turistik yig‘im alohida to‘lanadi.',
            'tooMany' => 'Bu xonaga barcha mehmonlar sig‘maydi. Kattaroq xonani tanlang.', 'tooManyAdults' => 'Standart xonada kattalar 3 tadan oshmasin.',
            'badDates' => 'Kelish va ketish sanalarini tekshiring.', 'okTitle' => 'Ariza yuborildi!', 'okText' => 'Menejer tez orada bronni tasdiqlash uchun qo‘ng‘iroq qiladi.', 'again' => 'Yangi ariza',
            'fail' => 'Arizani yuborib bo‘lmadi. Yana urinib ko‘ring yoki bizga qo‘ng‘iroq qiling.', 'consent' => 'Tugmani bosib, shu raqam orqali siz bilan bog‘lanishimizga rozilik bildirasiz.',
            'termsTitle' => 'Bilish foydali', 'termsList' => [['Kirish / chiqish', '14:00 / 12:00'], ['Kech chiqish, 18:00 gacha', '50%'], ['Erta kirish', '50%'], ['To‘lov', 'naqd, karta, pul o‘tkazish'], ['Turistik yig‘im', 'alohida to‘lanadi'], ['Transfer, ekskursiya', 'so‘rov bo‘yicha']],
            'address' => 'Manzil', 'map' => 'Xaritada ochish', 'site' => 'Asosiy sayt', 'phoneLabel' => 'Telefon',
            'greeting' => 'Yangi yilingiz muborak bo‘lsin!', 'kidsNote' => 'Bolalar yoshi', 'nyNights' => 'yangi yil kechasi', 'regNights' => 'oddiy kecha',
            'incTitle' => 'Bir kecha narxiga kiradi', 'inc' => ['Uch mahal «shved stoli»', 'Konsert va shou dasturi', 'Yopiq basseyn', 'Sauna', 'Trenajyor zali']
        ],
        'uz-cyrl' => [
            'title' => 'Янги йил тоғларда — OLTIN BEL Resort',
            'description' => 'Янги йил нархлари: 30-декабр — 2-январ. Уч маҳал овқатланиш, концерт ва шоу дастури, бассейн ва сауна. Онлайн брон қилинг.',
            'dates' => '2026-йил 30-декабр — 2027-йил 2-январ',
            'kicker' => 'Янги йил 2027 · Oltin Bel Resort',
            'h1' => "Янги йилни\nтоғларда кутиб олинг",
            'lead' => 'Уч маҳал «швед столи», концерт ва шоу дастури, бассейн, сауна ва тренажёр зали нархга киритилган. 4 ёшгача болалар — бепул.',
            'from' => '',
            'night' => 'сўмдан / кеча',
            'book' => 'Брон қилиш',
            'call' => 'Қўнғироқ',
            'prices' => 'Нархлар',
            'offers' => 'Аксиялар',
            'terms' => 'Шартлар',
            'left' => 'Янги йилгача қолди',
            'd' => 'кун',
            'h' => 'соат',
            'm' => 'дақ',
            'perks' => ['Уч маҳал «швед столи» овқатланиш', 'Концерт ва шоу дастури', 'Бассейн, сауна, тренажёр зали', '4 ёшгача болалар — бепул'],
            'nyKicker' => 'Янги йил нархлари',
            'nyTitle' => '30.12 — 02.01 нархлари',
            'nyCopy' => 'Хона учун 1 кеча нархи. Нархлар сўмда.',
            'guests' => ['1' => '1 киши', '2' => '2 киши', '4' => '4 кишигача'],
            'choose' => 'Танлаш',
            'extraTitle' => 'Қўшимча ўринлар',
            'extraCopy' => 'Ҳар бир қўшимча меҳмон учун бир кечага тўлов, 30.12 — 02.01.',
            'kid04' => 'бола 0–4 ёш',
            'kid511' => 'бола 5–11 ёш',
            'adult12' => '12 ёшдан ва катталар',
            'free' => 'бепул',
            'stdRule' => 'Стандарт: 4 меҳмонгача, катталар (12 ёшдан) 3 тадан ошмасин. Нархга 2 меҳмон киради.',
            'famRule' => 'Оилавий ва Люкс: нархга 4 меҳмон киради, яна 2 ўрин — ёшига қараб тўлов.',
            'offersTitle' => 'Аксиялар ва имтиёзлар',
            'offersList' => [['4 ёшгача болалар', 'Яшаш ва овқатланиш бепул (4 ёш ҳам киради).'], ['7 кечадан — −5%', '7 кеча ва ундан кўп брон қилинганда яшашга чегирма.'], ['14 кечадан — −10%', '14 кеча ва ундан кўп брон учун чегирма. 30 кечадан — шартнома асосида.'], ['Компания ва гуруҳларга', '10 хонадан корпоратив ва гуруҳ тарифи — шартнома асосида.']],
            'offersNote' => 'Чегирмалар қўшилмайди.',
            'regTitle' => '29-декабргача нархлар',
            'regCopy' => 'Хона учун бир кеча, «швед столи» нонуштаси киритилган. Дам олиш кунлари (жума ва шанба) +40%.',
            'room' => 'Хона тоифаси',
            'g1' => '1 меҳмон',
            'g2' => '2 меҳмон',
            'regExtra' => 'Қўшимча жой: катталар каравоти — 800 000, болалар каравоти — 400 000, нонушта киритилган.',
            'formKicker' => 'Онлайн брон',
            'formTitle' => 'Хонани брон қилинг',
            'formCopy' => 'Аризани тўлдиринг: менежер қўнғироқ қилиб, бўш хонани тасдиқлайди ва тўлов ҳақида айтади. Бу бепул ва ҳеч нарсага мажбур қилмайди.',
            'arrival' => 'Келиш',
            'departure' => 'Кетиш',
            'roomType' => 'Хона',
            'adults' => 'Катталар (12 ёшдан)',
            'kids511' => 'Болалар 5–11 ёш',
            'kids04' => 'Болалар 0–4 ёш',
            'name' => 'Исмингиз',
            'phone' => 'Телефон',
            'comment' => 'Истаклар',
            'send' => 'Аризани юбориш',
            'sending' => 'Юборилмоқда…',
            'estimate' => 'Тахминий нарх',
            'nights' => 'кеча',
            'estimateNote' => 'Аниқ суммани менежер тасдиқлайди. Туристик йиғим алоҳида тўланади.',
            'tooMany' => 'Бу хонага барча меҳмонлар сиғмайди. Каттароқ хонани танланг.',
            'tooManyAdults' => 'Стандарт хонада катталар 3 тадан ошмасин.',
            'badDates' => 'Келиш ва кетиш саналарини текширинг.',
            'okTitle' => 'Ариза юборилди!',
            'okText' => 'Менежер тез орада бронни тасдиқлаш учун қўнғироқ қилади.',
            'again' => 'Янги ариза',
            'fail' => 'Аризани юбориб бўлмади. Яна уриниб кўринг ёки бизга қўнғироқ қилинг.',
            'consent' => 'Тугмани босиб, шу рақам орқали сиз билан боғланишимизга розилик билдирасиз.',
            'termsTitle' => 'Билиш фойдали',
            'termsList' => [['Кириш / чиқиш', '14:00 / 12:00'], ['Кеч чиқиш, 18:00 гача', '50%'], ['Эрта кириш', '50%'], ['Тўлов', 'нақд, карта, пул ўтказиш'], ['Туристик йиғим', 'алоҳида тўланади'], ['Трансфер, экскурсия', 'сўров бўйича']],
            'address' => 'Манзил',
            'map' => 'Харитада очиш',
            'site' => 'Асосий сайт',
            'phoneLabel' => 'Телефон',
            'greeting' => 'Янги йилингиз муборак бўлсин!',
            'kidsNote' => 'Болалар ёши',
            'nyNights' => 'янги йил кечаси',
            'regNights' => 'оддий кеча',
            'incTitle' => 'Бир кеча нархига киради',
            'inc' => ['Уч маҳал «швед столи»', 'Концерт ва шоу дастури', 'Ёпиқ бассейн', 'Сауна', 'Тренажёр зали'],
        ],
        'en' => [
            'title' => 'New Year in the mountains — OLTIN BEL Resort', 'description' => 'New Year rates 30 December — 2 January: three meals a day, concert and show programme, pool and sauna. Book online.',
            'dates' => '30 December 2026 — 2 January 2027', 'kicker' => 'New Year 2027 · Oltin Bel Resort',
            'h1' => "Celebrate New Year\nin the mountains", 'lead' => 'Three buffet meals a day, a concert and show programme, pool, sauna and gym are all included. Children under 4 stay free.',
            'from' => 'from', 'night' => 'per night', 'book' => 'Book now', 'call' => 'Call', 'prices' => 'Prices', 'offers' => 'Offers', 'terms' => 'Terms',
            'left' => 'New Year is in', 'd' => 'd', 'h' => 'h', 'm' => 'min',
            'perks' => ['Three buffet meals a day', 'Concert and show programme', 'Pool, sauna and gym', 'Children 0–4 stay free'],
            'nyKicker' => 'New Year rates', 'nyTitle' => 'Rates for 30.12 — 02.01', 'nyCopy' => 'Per room per night. Prices in UZS.',
            'guests' => ['1' => '1 person', '2' => '2 persons', '4' => 'up to 4 persons'], 'choose' => 'Choose',
            'extraTitle' => 'Extra guests', 'extraCopy' => 'Surcharge per extra guest, per night, 30.12 — 02.01.',
            'kid04' => 'child aged 0–4', 'kid511' => 'child aged 5–11', 'adult12' => '12+ and adults', 'free' => 'free',
            'stdRule' => 'Standard: up to 4 guests, no more than 3 adults (12+). The rate covers 2 guests.', 'famRule' => 'Family room and Suite: the rate covers 4 guests, 2 extra beds with a surcharge by age.',
            'offersTitle' => 'Offers', 'offersList' => [
                ['Children under 4', 'Stay and meals free of charge, up to and including 4 years old.'],
                ['7+ nights — −5%', 'Discount on accommodation for stays of 7 nights or more.'],
                ['14+ nights — −10%', 'Discount for stays of 14 nights or more. 30+ nights by agreement.'],
                ['Companies and groups', 'Corporate and group rates from 10 rooms, by contract.'],
            ], 'offersNote' => 'Discounts cannot be combined.',
            'regTitle' => 'Rates until 29 December', 'regCopy' => 'Per room per night, buffet breakfast included. Weekends (Friday and Saturday) +40%.',
            'room' => 'Room type', 'g1' => '1 guest', 'g2' => '2 guests', 'regExtra' => 'Extra bed: adult bed — 800,000, child bed — 400,000, breakfast included.',
            'formKicker' => 'Book online', 'formTitle' => 'Book your room', 'formCopy' => 'Send a request: our manager will call you back, confirm availability and explain payment. It is free and non-binding.',
            'arrival' => 'Check-in', 'departure' => 'Check-out', 'roomType' => 'Room', 'adults' => 'Adults (12+)', 'kids511' => 'Children 5–11', 'kids04' => 'Children 0–4',
            'name' => 'Your name', 'phone' => 'Phone', 'comment' => 'Wishes', 'send' => 'Send request', 'sending' => 'Sending…',
            'estimate' => 'Estimated price', 'nights' => 'nights', 'estimateNote' => 'The manager will confirm the exact amount. Tourist tax is paid separately.',
            'tooMany' => 'This room does not fit all guests. Choose a bigger room.', 'tooManyAdults' => 'A standard room takes no more than 3 adults.',
            'badDates' => 'Check the arrival and departure dates.', 'okTitle' => 'Request sent!', 'okText' => 'Our manager will call you soon to confirm the booking.', 'again' => 'New request',
            'fail' => 'Could not send the request. Try again or call us.', 'consent' => 'By pressing the button you agree that we contact you at this number.',
            'termsTitle' => 'Good to know', 'termsList' => [['Check-in / check-out', '14:00 / 12:00'], ['Late check-out until 18:00', '50%'], ['Early check-in', '50%'], ['Payment', 'cash, card, bank transfer'], ['Tourist tax', 'paid separately'], ['Transfer, excursions', 'on request']],
            'address' => 'Address', 'map' => 'Open map', 'site' => 'Main website', 'phoneLabel' => 'Phone',
            'greeting' => 'Happy New Year!', 'kidsNote' => 'Children ages', 'nyNights' => 'New Year nights', 'regNights' => 'regular nights',
            'incTitle' => 'Included in the nightly rate', 'inc' => ['Three buffet meals a day', 'Concert and show programme', 'Indoor pool', 'Sauna', 'Gym']
        ],
    ];
    return $all[$lang];
}

function landing_select_language($value): string
{
    return is_string($value) && isset(LANDING_LANGUAGES[$value]) ? $value : 'ru';
}

/** Sahifaning yagona (canonical) manzili: rus tili parametrsiz. */
function landing_path(string $lang): string
{
    return '/newyear' . ($lang === 'ru' ? '' : '?lang=' . $lang);
}

function landing_icon(string $name): string
{
    $paths = [
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'gift' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C11 3 12 8 12 8s1-5 4.5-5a2.5 2.5 0 0 1 0 5"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'flake' => '<path d="M12 2v20M4.9 6l14.2 12M4.9 18 19.1 6M9 3.5l3 2.5 3-2.5M9 20.5l3-2.5 3 2.5M2.6 9.5l3.7.6L5 13.6M21.4 14.5l-3.7-.6 1.3-3.5M2.6 14.5l3.7-.6L5 10.4M21.4 9.5l-3.7.6 1.3 3.5"/>',
        'star' => '<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1Z"/>',
    ];
    return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}

function landing(array $s, string $lang, string $origin, bool $indexable): string
{
    $x = landing_text($lang);
    $tag = ['uz' => 'uz-Latn', 'uz-cyrl' => 'uz-Cyrl'][$lang] ?? $lang;
    $uzbek = $lang === 'uz' || $lang === 'uz-cyrl';
    $sum = ['en' => 'UZS', 'uz' => 'so‘m', 'uz-cyrl' => 'сўм'][$lang] ?? 'сум';
    $m = static fn (int $amount): string => money($amount, $tag);
    $e = static fn (string $key): string => esc($x[$key]);
    $rooms = landing_rooms();
    // Sotuv bo'limi raqami: admin sozlamasidan qat'i nazar shu raqam ko'rsatiladi.
    $phone = LANDING_PHONE;
    $tel = esc('tel:' . preg_replace('/[^\d+]/', '', $phone));
    $phone = esc($phone);
    $canonical = esc($origin . landing_path($lang));
    $ogImage = esc($origin . '/media/hero-winter.webp');
    $year = '2027';
    $phoneIcon = landing_icon('phone');
    $checkIcon = landing_icon('check');
    $flake = '<span class="lb-flake">' . landing_icon('flake') . '</span>';

    $langs = each(LANDING_LANGUAGES, static fn (string $label, string $key): string => '<a href="?lang=' . $key . '"' . ($key === $lang ? ' aria-current="page"' : '') . '>' . $label . '</a>');
    $inc = each($x['inc'], static fn (string $p): string => '<li>' . landing_icon('check') . '<span>' . esc($p) . '</span></li>');
    $perks = each($x['perks'], static fn (string $p): string => '<li>' . landing_icon('check') . '<span>' . esc($p) . '</span></li>');
    $capacity = static function (array $r) use ($x): string {
        return esc($x['guests'][(string) min($r['base'], 4)] ?? '') . ($r['max'] > $r['base'] && $r['base'] > 1 ? ' + ' . ($r['max'] - $r['base']) : '');
    };
    $cards = each($rooms, static function (array $r) use ($lang, $x, $m, $e, $sum, $capacity): string {
        $name = esc($r['name'][$lang]);
        return '<article class="ny-card"><div class="ny-card-media"><img src="' . esc($r['photo']) . '" alt="' . $name . '" loading="lazy"></div><div class="ny-card-body">'
            . '<h3>' . $name . '</h3><p class="ny-cap">' . $capacity($r) . '</p><p class="ny-price"><strong>' . $m($r['ny']) . '</strong> ' . $sum . '<span> / ' . esc($x['nights'] === 'kecha' || $x['nights'] === 'кеча' ? $x['nights'] : $x['night']) . '</span></p>'
            . '<a class="lb-btn" href="#book" data-pick-room="' . $r['id'] . '">' . $e('book') . '</a></div></article>';
    });
    $regRows = each($rooms, static fn (array $r): string => '<tr><th scope="row">' . esc($r['name'][$lang]) . '</th><td>' . ($r['base'] >= 4 ? '–' : $m($r['p1'])) . '</td><td>' . ($r['max'] === 1 ? '–' : $m($r['p2'])) . '</td></tr>');
    $offers = each($x['offersList'], static fn (array $o, int $i): string => '<article class="offer' . ($i === 0 ? ' hot' : '') . '">' . landing_icon($i === 0 ? 'gift' : 'star') . '<h3>' . esc($o[0]) . '</h3><p>' . esc($o[1]) . '</p></article>');
    $terms = each($x['termsList'], static fn (array $t): string => '<div><dt>' . esc($t[0]) . '</dt><dd>' . esc($t[1]) . '</dd></div>');
    $options = each($rooms, static fn (array $r): string => '<option value="' . $r['id'] . '"' . ($r['id'] === 'double' ? ' selected' : '') . '>' . esc($r['name'][$lang]) . '</option>');
    $counter = static fn (string $name, string $label, int $value, int $min): string => '<div class="lb-field"><span>' . esc($label) . '</span><div class="lb-step"><button type="button" data-step="-1" aria-label="−">−</button>'
        . '<input name="' . $name . '" type="number" inputmode="numeric" min="' . $min . '" max="6" value="' . $value . '" aria-label="' . esc($label) . '"><button type="button" data-step="1" aria-label="+">+</button></div></div>';
    $config = esc(to_json(['rooms' => array_map(static fn (array $r): array => $r + ['label' => $r['name'][$lang]], $rooms), 'pricing' => landing_pricing(), 'text' => array_intersect_key($x, array_flip(['nights', 'tooMany', 'tooManyAdults', 'badDates', 'sending', 'send', 'fail', 'kid04', 'kid511', 'adult12', 'nyNights', 'regNights', 'estimate'])), 'sum' => $sum, 'locale' => $tag, 'lang' => $lang]));
    $alternates = each(LANDING_LANGUAGES, static fn (string $label, string $key): string => '<link rel="alternate" hreflang="' . (['uz' => 'uz-Latn', 'uz-cyrl' => 'uz-Cyrl'][$key] ?? $key) . '" href="' . esc($origin . landing_path($key)) . '">') . '<link rel="alternate" hreflang="x-default" href="' . esc($origin . landing_path('ru')) . '">';
    $robots = $indexable ? '' : '<meta name="robots" content="noindex">';
    $address = esc($s['address'] ?? '');
    $map = esc(safe_url($s['map'] ?? ''));
    $social = implode('', social_links($s));
    $mainSite = 'https://oltinbel.uz/' . ($lang === 'ru' ? '' : '?lang=' . $lang);
    $h1 = esc($x['h1']);
    $fromPrice = $uzbek ? '<strong>' . $m(2200000) . '</strong> ' . $e('night') : esc($x['from']) . ' <strong>' . $m(2200000) . '</strong> ' . $sum . ' ' . $e('night');

    return <<<HTML
<!doctype html><html lang="$tag"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$e('title')}</title><meta name="description" content="{$e('description')}">$robots
<link rel="canonical" href="$canonical"><meta property="og:url" content="$canonical">$alternates
<meta property="og:title" content="{$e('title')}"><meta property="og:description" content="{$e('description')}"><meta property="og:image" content="$ogImage"><meta property="og:type" content="website">
<meta name="theme-color" content="#14281d"><link rel="icon" href="/favicon.ico" sizes="48x48"><link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="stylesheet" href="/landing/landing.css?v=6"><script src="/landing/landing.js?v=3" defer></script></head>
<body>
<header class="lb-header"><div class="lb-wrap lb-bar">
<a class="lb-brand" href="#top"><img src="/media/logo-emblem.webp" alt="" width="44" height="44"><span>OLTIN BEL<small>RESORT</small></span></a>
<nav class="lb-nav"><a href="#prices">{$e('prices')}</a><a href="#offers">{$e('offers')}</a><a href="#terms">{$e('terms')}</a></nav>
<div class="lb-tools"><div class="lb-social head">$social</div><div class="lb-langs">$langs</div><a class="lb-phone" href="$tel">$phoneIcon<span>$phone</span></a><a class="lb-btn small" href="#book">{$e('book')}</a></div>
</div></header>

<main id="top">
<section class="lb-hero"><img class="lb-hero-bg" src="/media/hero-winter.webp" alt="" fetchpriority="high"><div class="lb-snow" aria-hidden="true"></div><div class="lb-snow far" aria-hidden="true"></div><div class="lb-year" aria-hidden="true">2027</div>
<div class="lb-wrap lb-hero-in">
<p class="lb-kicker">{$e('kicker')}</p>
<h1>$h1</h1>
<p class="lb-dates">{$e('dates')}</p>
<p class="lb-lead">{$e('lead')}</p>
<p class="lb-from">$fromPrice</p>
<div class="lb-cta"><a class="lb-btn gold" href="#book">{$e('book')}</a><a class="lb-btn ghost" href="$tel">{$e('call')}: $phone</a></div>
<div class="lb-count" data-countdown="{$year}-01-01T00:00:00+05:00"><span>{$e('left')}</span><b data-unit="d">–</b><small>{$e('d')}</small><b data-unit="h">–</b><small>{$e('h')}</small><b data-unit="m">–</b><small>{$e('m')}</small></div>
</div></section>

<section class="lb-perks"><div class="lb-wrap"><ul>$perks</ul></div></section>

<section class="lb-section" id="prices"><div class="lb-wrap">
<div class="lb-head">{$flake}<p class="lb-kicker">{$e('nyKicker')} · {$e('dates')}</p><h2>{$e('nyTitle')}</h2><p>{$e('nyCopy')}</p></div>
<div class="ny-grid">$cards</div>
<div class="ny-inc"><h3>{$e('incTitle')}</h3><ul>$inc</ul></div>
</div></section>

<section class="lb-section tint"><div class="lb-wrap">
<div class="lb-head">{$flake}<h2>{$e('extraTitle')}</h2><p>{$e('extraCopy')}</p></div>
<div class="extra-grid"><div class="extra green"><span>{$e('kid04')}</span><strong>{$e('free')}</strong></div><div class="extra gold"><span>{$e('kid511')}</span><strong>{$m(1500000)} $sum</strong></div><div class="extra red"><span>{$e('adult12')}</span><strong>{$m(2100000)} $sum</strong></div></div>
<ul class="extra-rules"><li>{$e('stdRule')}</li><li>{$e('famRule')}</li></ul>
</div></section>

<section class="lb-section" id="offers"><div class="lb-wrap">
<div class="lb-head">{$flake}<p class="lb-kicker">{$e('offers')}</p><h2>{$e('offersTitle')}</h2><p>{$e('offersNote')}</p></div>
<div class="offer-grid">$offers</div>
</div></section>

<section class="lb-section tint"><div class="lb-wrap">
<div class="lb-head">{$flake}<h2>{$e('regTitle')}</h2><p>{$e('regCopy')}</p></div>
<div class="lb-table"><table><thead><tr><th scope="col">{$e('room')}</th><th scope="col">{$e('g1')}</th><th scope="col">{$e('g2')}</th></tr></thead><tbody>$regRows</tbody></table></div>
<p class="lb-note">{$e('regExtra')}</p>
</div></section>

<section class="lb-section lb-book" id="book"><div class="lb-wrap lb-book-in">
<div class="lb-book-copy"><p class="lb-kicker">{$e('formKicker')}</p><h2>{$e('formTitle')}</h2><p>{$e('formCopy')}</p>
<a class="lb-phone big" href="$tel">$phoneIcon<span>$phone</span></a></div>
<div class="lb-form-box">
<form class="lb-form" data-landing="$config" novalidate>
<div class="lb-grid">
<label class="lb-field"><span>{$e('arrival')}</span><input name="arrival" type="date" value="2026-12-30" required></label>
<label class="lb-field"><span>{$e('departure')}</span><input name="departure" type="date" value="2027-01-02" required></label>
<label class="lb-field all"><span>{$e('roomType')}</span><select name="roomType">$options</select></label>
{$counter('adults', $x['adults'], 2, 1)}
{$counter('kids511', $x['kids511'], 0, 0)}
{$counter('kids04', $x['kids04'], 0, 0)}
<label class="lb-field all"><span>{$e('name')}</span><input name="name" autocomplete="name" maxlength="100" required></label>
<label class="lb-field all"><span>{$e('phone')}</span><input name="phone" type="tel" autocomplete="tel" inputmode="tel" value="+998 " maxlength="24" required></label>
<label class="lb-field all"><span>{$e('comment')}</span><textarea name="wish" rows="2" maxlength="900"></textarea></label>
<label class="lb-trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
</div>
<div class="lb-total" aria-live="polite"><span>{$e('estimate')}</span><strong data-total>—</strong><small data-breakdown></small><small>{$e('estimateNote')}</small></div>
<p class="lb-error" data-error role="alert"></p>
<button class="lb-btn gold wide" type="submit">{$e('send')}</button>
<p class="lb-consent">{$e('consent')}</p>
</form>
<div class="lb-ok" data-ok hidden tabindex="-1"><div class="lb-ok-mark">$checkIcon</div><h3>{$e('okTitle')}</h3><p>{$e('okText')}</p><button class="lb-btn" type="button" data-again>{$e('again')}</button></div>
</div>
</div></section>

<section class="lb-section" id="terms"><div class="lb-wrap">
<div class="lb-head">{$flake}<h2>{$e('termsTitle')}</h2></div>
<dl class="terms">$terms</dl>
</div></section>
</main>

<footer class="lb-footer"><div class="lb-wrap lb-foot">
<div><a class="lb-brand" href="#top"><img src="/media/logo-emblem.webp" alt="" width="44" height="44"><span>OLTIN BEL<small>RESORT</small></span></a><p class="lb-greet">{$e('greeting')}</p><p>{$e('address')}: $address</p><div class="lb-social">$social</div></div>
<div class="lb-links"><a href="$tel">$phone</a><a href="$map" target="_blank" rel="noopener">{$e('map')}</a><a href="$mainSite">{$e('site')}</a></div>
</div></footer>
<div class="lb-sticky"><a class="lb-btn ghost dark" href="$tel">$phoneIcon{$e('call')}</a><a class="lb-btn gold" href="#book">{$e('book')}</a></div>
</body></html>
HTML;
}
