<?php
declare(strict_types=1);

const SOCIAL = ['instagram' => 'Instagram', 'telegram' => 'Telegram', 'youtube' => 'YouTube'];
const FOOTER_ICONS = [
    'address' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
    'route' => '<path d="M6 18 18 6M9 6h9v9"/>',
    'phone' => '<path d="M5 4h4l2 5-2.7 1.8a12 12 0 0 0 4.9 4.9L15 13l5 2v4c0 .6-.4 1-1 1C10.7 20 4 13.3 4 5c0-.6.4-1 1-1Z"/>',
    'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
    'chat' => '<path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H8l-4 2v-4.5a7.5 7.5 0 0 1 0-10.5A7.5 7.5 0 0 1 20 11.5Z"/>',
    'clock' => '<circle cx="12" cy="12" r="8"/><path d="M12 7v5l3 2"/>',
];
// guest.js ga tarjimasi bilan uzatiladigan matnlar.
const CLIENT_KEYS = [
    'ночь', 'ночи', 'ночей', 'Выезд должен быть позже заезда.',
    'Подходящих по вместимости номеров: {count}. Наличие подтвердит менеджер.',
    'До {count} гостей', 'сум / ночь', 'Цена по запросу', 'Ориентир за {nights}: {amount} сум', 'фото',
    'Отправляем…', 'Сервис временно недоступен.', 'Попробуйте ещё раз.',
    'Не удалось связаться с сайтом.', 'Отправить заявку', 'Тариф: {title}', 'Проверьте поля заявки.',
    'Введите телефон в международном формате.', 'Проверьте даты заезда и выезда.',
    'Слишком много заявок. Попробуйте немного позже.',
    'Этот вариант больше недоступен. Обновите страницу и выберите другой.',
    'Этот номер не вмещает всех гостей. Выберите другое размещение.', 'Запрос отклонён.',
];

/** Ro'yxatning har bir elementini HTML'ga aylantirib birlashtiradi. */
function each(array $items, callable $render): string
{
    return implode('', array_map($render, $items, array_keys($items)));
}

function img($url, string $alt, string $extra = ''): string
{
    $src = safe_url($url);
    return $src !== '' ? '<img src="' . $src . '" alt="' . esc($alt) . '" ' . $extra . '>' : '';
}

function brand(array $s, string $href): string
{
    [$name, $suffix] = substr($s['name'], -7) === ' Resort' ? [substr($s['name'], 0, -7), '<small>RESORT</small>'] : [$s['name'], ''];
    $mark = img($s['logo'] ?: '/media/logo-emblem.webp', '', 'width="58" height="58"');
    return '<a class="brand" href="' . $href . '">' . $mark . '<span>' . esc($name) . $suffix . '</span></a>';
}

function step(string $key, string $label, int $min, int $max, string $id, Closure $t): string
{
    return <<<HTML
<fieldset class="field"><legend>$label</legend><div class="step" data-step data-min="$min" data-max="$max"><button type="button" data-change="-1" aria-label="$label — {$t('меньше')}" disabled>−</button><output for="$id-$key">$min</output><input type="hidden" name="$key" id="$id-$key" value="$min"><button type="button" data-change="1" aria-label="$label — {$t('больше')}">+</button></div></fieldset>
HTML;
}

function trip(string $id, Closure $t): string
{
    $date = static fn (string $key, string $label): string => '<label class="field"><span>' . $label . '</span><input type="date" name="' . $key . '"></label>';
    return $date('arrival', $t('Заезд')) . $date('departure', $t('Выезд')) . step('adults', $t('Взрослые'), 1, 30, $id, $t) . step('children', $t('Дети'), 0, 20, $id, $t);
}

function booking_form(string $id, array $rooms, Closure $t): string
{
    $trip = trip($id, $t);
    $options = each($rooms, static fn (array $x): string => '<option value="' . esc($x['id']) . '">' . esc($x['title']) . '</option>');
    return <<<HTML
<form class="book-form" method="post" data-booking id="$id"><div class="fields">
<input type="hidden" name="rate" value=""><p class="booking-rate span-all" data-booking-rate hidden></p>
<label class="field"><span>{$t('Имя')} *</span><input name="name" autocomplete="name" maxlength="100" required></label>
<label class="field"><span>{$t('Телефон')} *</span><input name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="24" placeholder="+998 __ ___ __ __" required></label>
$trip
<label class="field span-all"><span>{$t('Номер')}</span><select name="room"><option value="">{$t('Помогите выбрать')}</option>$options</select></label>
<label class="field span-all"><span>{$t('Комментарий')}</span><textarea name="comment" maxlength="1500" rows="3"></textarea></label>
<label class="trap" aria-hidden="true">{$t('Ваш сайт')}<input name="website" tabindex="-1" autocomplete="off"></label>
<button class="btn clay span-all" type="submit">{$t('Отправить заявку')}</button>
</div><p class="feedback" role="status"></p></form>
HTML;
}

function hero_title(string $title): string
{
    $lines = preg_split('/\n+/', trim($title));
    $last = array_pop($lines);
    return $lines ? esc(implode("\n", $lines)) . '<em>' . esc($last) . '</em>' : esc($title);
}

function room_card(array $r, ?string $category, Closure $t, string $tag): string
{
    $photos = array_values(array_filter($r['photos'] ?? [], 'safe_url'));
    $title = esc($r['title']);
    $details = esc(to_json([
        'id' => $r['id'], 'title' => $r['title'], 'description' => $r['description'], 'capacity' => $r['capacity'],
        'price' => $r['price'], 'tags' => $r['tags'] ?? [], 'photos' => $photos,
    ]));
    $photo = $photos ? '<button class="room-photo card-media" type="button" data-open-room aria-label="' . $t('Подробнее') . ': ' . $title . '">'
        . img($photos[0], $r['title'], 'loading="lazy" width="900" height="590"')
        . ($category ? '<span class="category-tag">' . esc($category) . '</span>' : '') . '</button>' : '';
    $price = $r['price'] > 0 ? money($r['price'], $tag) . ' ' . $t('сум / ночь') : $t('Цена по запросу');
    $categoryId = esc($r['category']);
    $description = esc($r['description']);
    return <<<HTML
<article class="card room-card" data-room-card data-room-detail="$details" data-category="$categoryId" data-capacity="{$r['capacity']}">
$photo
<div class="card-body"><h3>$title</h3><p>$description</p>
<div class="room-actions"><strong>$price</strong><button class="btn outline" type="button" data-open-room>{$t('Подробнее')}</button></div></div></article>
HTML;
}

function section_head(string $title, string $copy = ''): string
{
    return '<div class="section-head"><h2>' . $title . '</h2>' . ($copy !== '' ? '<p>' . $copy . '</p>' : '') . '</div>';
}

function gallery_section(array $s, array $rooms, array $facilities, Closure $t): string
{
    // Avval har bir xonaning ikkita surati, keyin hudud obyektlari: galereyaning birinchi qatorida ikkalasi ham ko'rinadi.
    $all = [['url' => $s['hero'], 'title' => $s['name'] . ' — ' . $t('территория')]];
    $rest = [];
    foreach ($rooms as $r) {
        foreach ($r['photos'] ?? [] as $i => $url) {
            $entry = ['url' => $url, 'title' => $r['title'] . ($i ? ' — ' . $t('фото') . ' ' . ($i + 1) : '')];
            if ($i < 2) {
                $all[] = $entry;
            } else {
                $rest[] = $entry;
            }
        }
    }
    foreach ($facilities as $f) {
        $all[] = ['url' => $f['photo'], 'title' => $f['title']];
    }
    $all = array_merge($all, $rest);
    $unique = [];
    foreach ($all as $entry) {
        if (safe_url($entry['url']) !== '') {
            $unique[$entry['url']] ??= $entry;
        }
    }
    $entries = array_values($unique);
    if (!$entries) {
        return '';
    }
    $tiles = each(array_slice($entries, 0, 6), static fn (array $x, int $i): string => '<button class="photo-tile" type="button" data-open-photo="' . $i . '" aria-label="' . $t('Открыть фото') . ': ' . esc($x['title']) . '">' . img($x['url'], $x['title'], 'loading="lazy" width="900" height="600"') . '<span>' . esc($x['title']) . '</span></button>');
    $more = count($entries) > 6 ? '<button class="btn outline gallery-more" type="button" data-open-photo="0">' . $t('Все фотографии') . ' · ' . count($entries) . '</button>' : '';
    $head = section_head($t('Курорт в фотографиях'), $t('Откройте фото, чтобы посмотреть галерею целиком.'));
    $json = esc(to_json($entries));
    return <<<HTML
<section class="section gallery-section" id="gallery"><div class="container">
$head
<div class="photo-grid" data-photo-grid="$json">$tiles</div>
$more</div></section>
HTML;
}

function viewer(string $id, Closure $t): string
{
    return <<<HTML
<div class="photo-viewer" id="$id" data-viewer>
<div class="viewer-frame"><img alt=""><button class="viewer-arrow viewer-prev" type="button" data-photo="-1" aria-label="{$t('Предыдущее фото')}">‹</button><button class="viewer-arrow viewer-next" type="button" data-photo="1" aria-label="{$t('Следующее фото')}">›</button></div>
<div class="viewer-caption"><span data-photo-caption></span><output aria-live="polite"></output></div>
</div>
HTML;
}

function hours_line(array $x): string
{
    return !empty($x['hours']) ? '<strong>' . esc($x['hours']) . '</strong>' : '';
}

function facility_slider(array $x, Closure $t): string
{
    $photos = array_values(array_unique(array_filter([$x['photo'] ?? '', ...($x['photos'] ?? [])], 'safe_url')));
    $count = count($photos);
    $slides = each($photos, static fn (string $url, int $i): string => img($url, $count > 1 ? $x['title'] . ' — ' . ($i + 1) . '/' . $count : $x['title'], 'loading="lazy" width="960" height="650"'));
    if ($count < 2) {
        return '<div class="territory-slider">' . $slides . '</div>';
    }
    return '<div class="territory-slider" data-slider><div class="territory-track" data-track>' . $slides . '</div>'
        . '<button type="button" class="slider-arrow prev" data-slide="-1" aria-label="' . $t('Предыдущее фото') . '">‹</button>'
        . '<button type="button" class="slider-arrow next" data-slide="1" aria-label="' . $t('Следующее фото') . '">›</button>'
        . '<span class="slider-count" data-count aria-live="polite">1 / ' . $count . '</span></div>';
}

function territory(array $list, Closure $t): string
{
    $tabs = each($list, static fn (array $x, int $i): string => '<button type="button" data-tab="' . $i . '" aria-controls="facility-' . $i . '" aria-pressed="' . ($i ? 'false' : 'true') . '">' . img($x['photo'], '', 'loading="lazy"') . '<span>' . esc($x['title']) . '</span><span class="territory-chevron" aria-hidden="true">›</span></button>');
    $panels = each($list, static fn (array $x, int $i): string => '<article class="territory-panel" data-pane="' . $i . '" id="facility-' . $i . '" ' . ($i ? 'hidden' : '') . ">\n    "
        . facility_slider($x, $t) . '<div><h3>' . esc($x['title']) . '</h3><p>' . esc($x['description']) . '</p>' . hours_line($x) . "</div>\n  </article>");
    return <<<HTML
<div class="territory-picker" data-switcher>
  <div class="territory-controls" role="group" aria-label="{$t('Объекты на территории')}">$tabs</div>
  <div class="territory-display">$panels</div></div>
HTML;
}

function activities(array $list): string
{
    $groups = array_values(array_unique(array_column($list, 'group')));
    $tabs = each($groups, static fn (string $label, int $i): string => '<button class="chip" type="button" data-tab="' . $i . '" aria-pressed="' . ($i ? 'false' : 'true') . '">' . esc($label) . '</button>');
    $panes = each($groups, static function (string $label, int $i) use ($list): string {
        $cards = each(array_filter($list, static fn (array $x): bool => $x['group'] === $label), static fn (array $x): string => "<article class=\"feature mb-5\">\n"
            . img($x['photo'], $x['title'], 'loading="lazy"') . '<div class="feature-copy"><h3>' . esc($x['title']) . '</h3><p>' . esc($x['description']) . '</p>' . hours_line($x) . '</div></article>');
        return '<div data-pane="' . $i . '" ' . ($i ? 'hidden' : '') . '>' . $cards . '</div>';
    });
    return "<div data-switcher><div class=\"chips\">$tabs</div>\n$panes</div>";
}

function rate_card(array $rate, int $amount, Closure $t, string $tag): string
{
    $featured = !empty($rate['featured']);
    $title = esc($t($rate['title']));
    $class = $featured ? ' rate-featured' : '';
    $badge = $featured ? '<span class="rate-badge">' . $t('Рекомендуем') . '</span>' : '';
    $price = $amount > 0 ? $t('от {amount} сум', ['amount' => money($amount, $tag)]) : $t('По запросу');
    $details = each($rate['details'], static fn (string $detail): string => '<li><span aria-hidden="true">✓</span>' . $t($detail) . '</li>');
    $button = $featured ? ' clay' : '';
    $link = newyear_link();
    return <<<HTML
<article class="rate-card$class">
$badge
<div class="rate-name"><h3>$title</h3><p>{$t($rate['schedule'])}</p></div>
<div class="rate-amount"><strong>$price</strong><p>{$t('за ночь')}</p></div>
<ul class="rate-details" role="list">$details</ul>
<a class="btn$button" href="$link">{$t('Забронировать')}</a>
</article>
HTML;
}

function external_link(string $url, string $label): string
{
    return '<a href="' . safe_url($url) . '" target="_blank" rel="noopener noreferrer">' . esc($label) . '</a>';
}

function phone_link(string $phone): string
{
    return '<a href="tel:' . esc(preg_replace('/[^\d+]/', '', $phone)) . '">' . esc($phone) . '</a>';
}

function email_link(string $email): string
{
    return '<a href="mailto:' . str_replace('%40', '@', rawurlencode($email)) . '">' . esc($email) . '</a>';
}

const SOCIAL_ICONS = [
    'instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.4" cy="6.6" r="1.3" fill="currentColor"/></svg>',
    'telegram' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21.4 3.6 2.9 10.8c-1.2.5-1.2 1.2-.2 1.5l4.7 1.5 1.8 5.6c.2.6.1.9.8.9.5 0 .7-.2 1-.5l2.3-2.2 4.8 3.5c.9.5 1.5.2 1.7-.8l3.1-14.7c.3-1.3-.5-1.9-1.5-1.5Zm-3.3 3.6-8.9 8-.3 3.6-1.6-5 10.4-6.6c.5-.3.9-.1.4 0Z"/></svg>',
    'youtube' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M22.5 7.2a2.8 2.8 0 0 0-2-2C18.7 4.7 12 4.7 12 4.7s-6.7 0-8.5.5a2.8 2.8 0 0 0-2 2C1 9 1 12 1 12s0 3 .5 4.8a2.8 2.8 0 0 0 2 2c1.8.5 8.5.5 8.5.5s6.7 0 8.5-.5a2.8 2.8 0 0 0 2-2c.5-1.8.5-4.8.5-4.8s0-3-.5-4.8ZM9.8 15.3V8.7l5.7 3.3-5.7 3.3Z"/></svg>',
];

/** @return string[] */
function social_links(array $s): array
{
    $links = [];
    foreach (SOCIAL as $key => $label) {
        if (safe_url($s[$key]) !== '') {
            $links[] = '<a class="social-icon social-' . $key . '" href="' . safe_url($s[$key]) . '" target="_blank" rel="noopener noreferrer" aria-label="' . $label . '" title="' . $label . '">' . SOCIAL_ICONS[$key] . '</a>';
        }
    }
    return $links;
}

function site_links(array $s): string
{
    $links = array_merge($s['phone'] ? [phone_link($s['phone'])] : [], $s['email'] ? [email_link($s['email'])] : []);
    $social = implode('', social_links($s));
    return each($links, static fn (string $link): string => '<a class="btn outline" ' . substr($link, 3))
        . ($social !== '' ? '<div class="social-icons">' . $social . '</div>' : '');
}

function highlights(Closure $t): string
{
    $items = each(['Горы Чаткала', 'Отдых в Кумушкане', 'Семейные выходные', 'Прогулки на свежем воздухе', 'Время для себя'], static fn (string $word): string => '<li>' . $t($word) . '</li>');
    return <<<HTML
<div class="highlights" data-highlights>
<div class="highlights-window" id="resort-highlights"><div class="highlights-track">
<ul class="highlights-items" aria-label="{$t('Отдых на курорте')}" role="list">$items</ul>
<ul class="highlights-items" aria-hidden="true">$items</ul>
</div></div>
<button class="highlights-toggle" type="button" aria-pressed="false" aria-controls="resort-highlights" aria-label="{$t('Пауза бегущей строки')}" data-highlights-toggle hidden><span aria-hidden="true"></span></button>
</div>
HTML;
}

function footer_contact(string $icon, string $label, string $value): string
{
    return '<div class="footer-contact"><dt><span class="footer-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . FOOTER_ICONS[$icon] . '</svg></span>' . $label . '</dt><dd>' . $value . '</dd></div>';
}

/** Bron va narx tugmalari Yangi yil sahifasini (/newyear) joriy tilda ochadi. */
function newyear_link(?string $locale = null): string
{
    static $current = 'ru';
    if ($locale !== null) {
        $current = $locale;
    }
    return '/newyear' . ($current === 'ru' ? '' : '?lang=' . $current);
}

function nav_links(Closure $t): string
{
    return "<a href=\"#rooms\">{$t('Номера')}</a><a href=\"#territory\">{$t('Территория и отдых')}</a><a href=\"" . newyear_link() . "\">{$t('Цены')}</a><a href=\"#gallery\">{$t('Галерея')}</a><a href=\"#contacts\">{$t('Контакты')}</a>";
}

function site_footer(array $s, Closure $t): string
{
    $deer = img('/media/deer.webp', '', 'loading="lazy"');
    $newyear = newyear_link();
    $brand = brand($s, '#top');
    $channels = implode('', social_links($s));
    $contacts = implode("\n", [
        $s['address'] ? footer_contact('address', $t('Адрес'), esc($s['address'])) : '',
        footer_contact('route', $t('Как добраться'), external_link($s['map'], $t('Открыть в Яндекс Картах'))),
        $s['phone'] ? footer_contact('phone', $t('Телефон'), phone_link($s['phone'])) : '',
        $s['email'] ? footer_contact('mail', $t('Электронная почта'), email_link($s['email'])) : '',
        $channels !== '' ? footer_contact('chat', $t('Социальные сети'), '<div class="footer-social">' . $channels . '</div>') : '',
        $s['receptionHours'] ? footer_contact('clock', $t('Часы работы ресепшена'), esc($s['receptionHours'])) : '',
    ]);
    $year = tashkent('Y');
    $name = esc($s['name']);
    $nav = nav_links($t);
    return <<<HTML
<footer class="footer resort-footer">
<div class="footer-landscape" aria-hidden="true">$deer</div>
<div class="container footer-content">
<h2>{$t('До встречи')} <em>{$t('в горах')}</em></h2>
<div class="footer-grid">
<div class="footer-brand">$brand<p>{$t('Горный отель в Кумушкане')}</p><a class="btn clay" href="$newyear">{$t('Забронировать')}</a></div>
<dl class="footer-contacts">
$contacts
</dl>
</div>
</div>
<div class="footer-base"><div class="container">
<small>© $year $name</small>
<nav aria-label="{$t('Навигация в подвале')}">$nav</nav>
</div></div></footer>
HTML;
}

function shell(string $title, string $body, array $options = []): string
{
    static $assets;
    $assets ??= require dirname(__DIR__) . '/assets.php';
    ['head' => $head, 'script' => $script, 'admin' => $admin, 'lang' => $lang] = $options + ['head' => '', 'script' => '', 'admin' => false, 'lang' => 'ru'];
    $script = $script === '' ? '' : '<script src="' . $assets[$script] . '" defer></script>';
    return '<!doctype html><html lang="' . $lang . "\"><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n"
        . '<title>' . esc($title) . '</title><meta name="theme-color" content="#f7f4eb">'
        . '<link rel="icon" href="/favicon.ico" sizes="48x48"><link rel="icon" type="image/png" href="/media/icon-192.png" sizes="192x192"><link rel="apple-touch-icon" href="/apple-touch-icon.png">' . ($admin ? '<meta name="robots" content="noindex,nofollow">' : '') . $head
        . '<link rel="stylesheet" href="' . $assets['site.css'] . '">' . $script . '</head><body>' . $body . '</body></html>';
}

function message_page(string $title, string $html): string
{
    return shell($title, '<main class="container section"><h1>' . esc($title) . '</h1>' . $html . '</main>', ['admin' => true]);
}

/** Faqat Yandex Xaritalar manzili; boshqasi bo'lsa boshlang'ich qiymat. $lang berilsa, so'rovga qo'shiladi. */
function yandex_link($value, string $fallback, string $lang = ''): string
{
    $valid = is_string($value) && preg_match('~^https://yandex\.(?:uz|com|ru)(?:[/?#][^\s\\\\]*)?$~Di', $value);
    $url = $valid ? $value : $fallback;
    if ($lang === '') {
        return $url;
    }
    [$url] = explode('#', $url, 2);
    [$base, $query] = explode('?', $url, 2) + [1 => ''];
    $pairs = array_filter(explode('&', $query), static fn (string $pair): bool => $pair !== '' && strncmp($pair, 'lang=', 5) !== 0);
    $pairs[] = 'lang=' . $lang;
    return $base . '?' . implode('&', $pairs);
}

function translate_fields(array $record, array $fields, Closure $t): array
{
    foreach ($fields as $field) {
        if (is_string($record[$field] ?? null)) {
            $record[$field] = implode("\n", array_map(static fn (string $line): string => $t($line), explode("\n", $record[$field])));
        }
    }
    return $record;
}

function language_menu(string $locale, Closure $t): string
{
    $links = each(LANGUAGES, static fn (array $language, string $key): string => '<a href="' . language_path($key) . '" lang="' . $language['tag'] . '"' . ($locale === $key ? ' aria-current="page"' : '') . '>' . $language['label'] . '</a>');
    return '<details class="language-menu"><summary aria-label="' . $t('Язык сайта') . '">' . LANGUAGES[$locale]['short'] . '</summary><div class="language-options" role="group" aria-label="' . $t('Язык сайта') . '">' . $links . '</div></details>';
}

/** Google va Yandex'da sayt egaligini tasdiqlovchi metateglar. */
function verification_tags(array $config): string
{
    return each(['google-site-verification' => 'google_verification', 'yandex-verification' => 'yandex_verification'], static function (string $key, string $name) use ($config): string {
        $code = trim((string) ($config[$key] ?? ''));
        return $code !== '' ? '<meta name="' . $name . '" content="' . esc($code) . '">' : '';
    });
}

/** @param string[] $amenities */
function home_head(array $s, string $siteUrl, bool $indexable, string $locale, array $amenities, string $verification): string
{
    $language = LANGUAGES[$locale];
    $description = esc($s['seoDescription']);
    $title = esc($s['seoTitle']);
    $siteName = esc($s['name']);
    $pageUrl = $siteUrl !== '' ? $siteUrl . language_path($locale) : '';
    $data = ['@context' => 'https://schema.org', '@type' => 'Hotel', 'name' => $s['name'], 'description' => $s['seoDescription'],
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => $s['address'], 'addressRegion' => $s['region'], 'addressCountry' => 'UZ']] + ($pageUrl !== '' ? ['url' => $pageUrl] : []);
    $hero = safe_url($s['hero']) === '' ? '' : ($s['hero'][0] === '/' ? $siteUrl : '') . $s['hero'];
    $data += array_filter([
        'image' => strncmp($hero, 'https://', 8) === 0 ? $hero : '',
        'telephone' => $s['phone'],
        'email' => $s['email'],
        'hasMap' => $s['map'],
        'sameAs' => array_values(array_filter(array_map(static fn (string $key): string => safe_url($s[$key]) !== '' ? $s[$key] : '', array_keys(SOCIAL)))),
        'amenityFeature' => array_map(static fn (string $name): array => ['@type' => 'LocationFeatureSpecification', 'name' => $name, 'value' => true], $amenities),
    ]);
    $links = '';
    if ($siteUrl !== '') {
        $links = '<link rel="canonical" href="' . esc($pageUrl) . '"><meta property="og:url" content="' . esc($pageUrl) . '">'
            . each(LANGUAGES, static fn (array $value, string $key): string => '<link rel="alternate" hreflang="' . $value['tag'] . '" href="' . esc($siteUrl . language_path($key)) . '">')
            . '<link rel="alternate" hreflang="x-default" href="' . esc($siteUrl) . '/">'
            . ($hero !== '' ? '<meta property="og:image" content="' . esc($hero) . '"><meta name="twitter:card" content="summary_large_image">' : '');
    }
    $robots = $indexable ? '' : '<meta name="robots" content="noindex,nofollow">';
    // HEX bayroqlari matn ichidagi </script> blokni yopib yuborishining oldini oladi.
    $json = to_json($data, JSON_HEX_TAG | JSON_HEX_AMP);
    return <<<HTML
<meta name="description" content="$description"><meta property="og:type" content="website"><meta property="og:site_name" content="{$siteName}"><meta property="og:locale" content="{$language['og']}"><meta property="og:title" content="$title"><meta property="og:description" content="$description">
$links
$robots$verification<script type="application/ld+json">$json</script>
HTML;
}

function home(array $s, array $items, string $siteUrl, bool $indexable, string $locale, string $verification = ''): string
{
    $tag = LANGUAGES[$locale]['tag'];
    $t = translator($locale);
    $newyear = newyear_link($locale);
    $defaults = site_data()['defaults'];
    $s = translate_fields($s, ['region', 'title', 'intro', 'address', 'promo', 'seoTitle', 'seoDescription', 'receptionHours'], $t);
    $s['map'] = yandex_link($s['map'], $defaults['map']);
    $s['mapEmbed'] = yandex_link($s['mapEmbed'], $defaults['mapEmbed'], LANGUAGES[$locale]['map']);

    $byKind = array_fill_keys(array_keys(site_data()['labels']), []);
    foreach ($items as $item) {
        if ($item['visible']) {
            $item = translate_fields($item, ['title', 'description', 'group', 'hours'], $t);
            if (!empty($item['tags'])) {
                $item['tags'] = array_map(static fn (string $x): string => $t($x), $item['tags']);
            }
            $byKind[$item['kind']][] = $item;
        }
    }
    ['category' => $categories, 'room' => $rooms, 'facility' => $facilities, 'activity' => $activities, 'faq' => $faq, 'review' => $reviews] = $byKind;
    $categoryTitles = array_column($categories, 'title', 'id');

    $messages = [];
    foreach (CLIENT_KEYS as $key) {
        $messages[$key] = $t($key);
    }
    $messages = esc(to_json($messages));
    $brand = brand($s, '#top');
    $nav = nav_links($t);
    $languageMenu = language_menu($locale, $t);
    $hero = img($s['hero'], $t('Горный курорт OLTIN BEL в Кумушкане'), 'fetchpriority="high"');
    $region = esc($s['region']);
    $heading = hero_title($s['title']);
    $intro = esc($s['intro']);
    $video = safe_url($s['video']);
    $heroLink = $video !== '' ? '<button class="btn hero-link" type="button" data-open-film>' . $t('Смотреть видео') . '</button>' : '<a class="btn hero-link" href="#territory">' . $t('Исследовать курорт') . '</a>';
    $quickTrip = trip('quick', $t);
    $promo = $s['promoOn'] && $s['promo'] ? '<p class="promo">' . esc($s['promo']) . '</p>' : '';
    $highlights = highlights($t);
    $roomsHead = section_head($t('Номера гостиницы'), $t('Выберите номер и отправьте заявку на подходящие даты.'));
    $filters = each($categories, static fn (array $c): string => '<button class="chip" type="button" aria-pressed="false" data-filter="' . esc($c['id']) . '">' . esc($c['title']) . '</button>');
    $roomCards = each($rooms, static fn (array $r): string => room_card($r, $categoryTitles[$r['category']] ?? null, $t, $tag));
    $emptyRooms = $rooms ? 'hidden' : '';
    $territory = $facilities
        ? '<section class="section tinted" id="territory"><div class="container">' . section_head($t('Территория и отдых'), $t('Выберите место, чтобы посмотреть фото и подробности.')) . territory($facilities, $t) . '</div></section>'
        : '<span id="territory"></span>';
    $activitySection = $activities ? '<section class="section" id="activities"><div class="container">' . section_head($t('Чем заняться')) . activities($activities) . '</div></section>' : '';
    $rates = each(site_data()['rates'], static fn (array $rate): string => rate_card($rate, $s[$rate['id'] . 'Price'] ?? 0, $t, $tag));
    $gallery = gallery_section($s, $rooms, $facilities, $t);
    $reviewSection = $reviews ? '<section class="section"><div class="container">' . section_head($t('Отзывы гостей')) . '<div class="grid-cards">'
        . each($reviews, static fn (array $x): string => '<figure class="card card-body"><blockquote>' . esc($x['description']) . '</blockquote><figcaption><strong>' . esc($x['title']) . '</strong></figcaption></figure>') . '</div></div></section>' : '';
    $faqSection = $faq ? '<section class="section" id="faq"><div class="container">' . section_head($t('Частые вопросы')) . '<div class="faqs">'
        . each($faq, static fn (array $x): string => '<details name="faq"><summary>' . esc($x['title']) . '</summary><p>' . esc($x['description']) . '</p></details>') . '</div></div></section>' : '';
    $address = esc($s['address']);
    $map = safe_url($s['map']);
    $mapEmbed = safe_url($s['mapEmbed']);
    $siteLinks = site_links($s);
    $modalForm = booking_form('modal-form', $rooms, $t);
    $footer = site_footer($s, $t);
    $roomViewer = viewer('room-viewer', $t);
    $siteViewer = viewer('site-viewer', $t);
    $poster = safe_url($s['hero']);
    $film = $video === '' ? '' : <<<HTML
<dialog id="resort-film" class="lightbox" aria-labelledby="film-title"><div class="dialog-head"><h2 id="film-title">{$t('Видео курорта')}</h2><button class="btn outline" type="button" data-close>{$t('Закрыть')}</button></div><div class="room-dialog-inner"><video controls playsinline preload="none" poster="$poster" src="$video"></video></div></dialog>
HTML;

    $body = <<<HTML
<div class="resort" id="top" data-messages="$messages"><a class="skip" href="#main">{$t('К содержанию')}</a><header class="header"><div class="container bar">$brand
<nav id="navigation" aria-label="{$t('Основное меню')}">$nav</nav>
<div class="flex items-center gap-2">$languageMenu<button class="menu" type="button" aria-controls="navigation" aria-expanded="false" aria-label="{$t('Меню')}"><span aria-hidden="true"></span></button><a class="btn clay" href="$newyear">{$t('Забронировать')}</a></div></div></header>
<main id="main">
<section class="hero" aria-labelledby="hero-title">
<div class="hero-media">$hero</div>
<div class="container hero-layout">
<div class="hero-copy"><div class="hero-location"><span aria-hidden="true"></span>$region</div><h1 id="hero-title">$heading</h1><p>$intro</p>
$heroLink</div>
<form class="quick" id="quick-trip" aria-label="{$t('Подбор номера')}"><div class="quick-intro"><h2>{$t('Подберите даты отдыха')}</h2><p>{$t('Укажите даты и состав гостей.')}</p></div>$quickTrip<p class="trip-nights" data-night-summary role="status" hidden></p><button class="btn clay" type="submit">{$t('Подобрать номер')}</button></form>
$promo
</div></section>
$highlights
<section class="section" id="rooms"><div class="container">$roomsHead
<div class="chips" id="room-filters" role="group" aria-label="{$t('Категории номеров')}"><button class="chip" type="button" aria-pressed="true" data-filter="">{$t('Все номера')}</button>$filters</div>
<p id="trip-feedback" class="trip-feedback feedback" role="status"></p><div class="grid-cards rooms-grid">$roomCards</div><p id="empty-rooms" $emptyRooms>{$t('Подходящих номеров пока нет.')} <a class="underline" href="#booking">{$t('Оставьте заявку на подбор')}</a>.</p></div></section>
$territory
$activitySection
<section class="section rates-section" id="prices" aria-labelledby="rates-title"><div class="container">
<div class="rates-intro"><p class="rates-kicker">{$t('Цены')}</p><h2 id="rates-title">{$t('Тарифы')} <em>{$t('на ваш отдых')}</em></h2><p>{$t('Цены за ночь в сумах. Точную стоимость менеджер уточнит по датам и составу гостей.')}</p></div>
<div class="rates-grid">$rates</div></div></section>
$gallery
$reviewSection
$faqSection
<section class="section tinted" id="contacts"><div class="container contact"><div class="contact-copy"><h2>{$t('Как добраться')}</h2><p>$address</p><div class="flex flex-wrap gap-2">
<a class="btn" href="$map" target="_blank" rel="noopener noreferrer">{$t('Открыть в Яндекс Картах')}</a>$siteLinks</div></div>
<iframe src="$mapEmbed" title="{$t('Яндекс Карта Кумушкана')}" loading="lazy" referrerpolicy="no-referrer" sandbox="allow-scripts allow-same-origin"></iframe></div></section>
<section class="section book-section" id="booking"><div class="container book-wrap"><div class="book-copy"><h2>{$t('Заявка на бронирование')}</h2><p>{$t('Укажите желаемые даты и телефон. Менеджер свяжется с вами, чтобы подтвердить наличие и условия.')}</p><a class="btn clay" href="$newyear">{$t('Забронировать')}</a></div></div></section></main>
$footer
<dialog class="room-dialog" id="room-details" aria-labelledby="room-title"><div class="dialog-head"><h2 id="room-title"></h2><button class="btn outline" type="button" data-close>{$t('Закрыть')}</button></div><div class="room-dialog-inner">$roomViewer<p id="room-description"></p><div class="tags" id="room-tags"></div><div class="room-actions"><div><strong id="room-price"></strong><p id="room-estimate" hidden></p></div><a class="btn clay" href="$newyear">{$t('Забронировать')}</a></div></div></dialog>
<dialog id="lightbox" class="lightbox" aria-labelledby="lightbox-title"><div class="dialog-head"><h2 id="lightbox-title">{$t('Фотографии курорта')}</h2><button class="btn outline" type="button" data-close>{$t('Закрыть')}</button></div><div class="room-dialog-inner">$siteViewer</div></dialog>
$film
<dialog id="reservation" aria-labelledby="reservation-title"><div class="dialog-head"><h2 class="!text-3xl" id="reservation-title">{$t('Заявка на бронирование')}</h2><button class="btn outline" type="button" data-close>{$t('Закрыть')}</button></div>$modalForm</dialog>
<dialog id="success" aria-labelledby="success-title"><div class="book-form grid gap-4"><h2 class="!text-3xl" id="success-title">{$t('Заявка принята')}</h2><p>{$t('Менеджер свяжется с вами по указанному телефону.')}</p><button class="btn" type="button" data-close>{$t('Готово')}</button></div></dialog></div>
HTML;
    return shell($s['seoTitle'], $body, ['head' => home_head($s, $siteUrl, $indexable, $locale, array_column($facilities, 'title'), $verification), 'script' => 'guest.js', 'lang' => $tag]);
}
