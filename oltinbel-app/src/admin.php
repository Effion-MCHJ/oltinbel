<?php
declare(strict_types=1);

const SETTING_LABELS = [
    'name' => 'Название курорта', 'region' => 'Город или регион', 'title' => 'Заголовок первого экрана', 'intro' => 'Описание первого экрана',
    'hero' => 'Фото первого экрана', 'video' => 'Видео первого экрана', 'logo' => 'Логотип',
    'phone' => 'Телефон', 'email' => 'Электронная почта', 'receptionHours' => 'Часы работы ресепшена', 'telegram' => 'Ссылка Telegram', 'whatsapp' => 'Ссылка WhatsApp', 'instagram' => 'Ссылка Instagram', 'youtube' => 'Ссылка YouTube',
    'address' => 'Адрес', 'map' => 'Ссылка Яндекс Карт', 'mapEmbed' => 'Адрес виджета Яндекс Карт',
    'promo' => 'Текст акционного баннера', 'promoOn' => 'Показывать баннер', 'seoTitle' => 'SEO-заголовок', 'seoDescription' => 'SEO-описание',
];
const SAVE_BUTTON = '<button class="btn" type="submit">Сохранить</button><p class="feedback" role="status"></p>';

function input_field(string $key, string $label, $value = '', string $type = 'text', string $attrs = ''): string
{
    return '<label class="field"><span>' . $label . '</span><input name="' . $key . '" type="' . $type . '" value="' . esc($value) . '" ' . $attrs . '></label>';
}

function area_field(string $key, string $label, $value = ''): string
{
    return '<label class="field span-all"><span>' . $label . '</span><textarea rows="3" name="' . $key . '">' . esc($value) . '</textarea></label>';
}

function check_field(string $key, string $label, bool $value): string
{
    return '<label class="flex gap-3 items-center"><input class="check" type="checkbox" name="' . $key . '" ' . ($value ? 'checked' : '') . '>' . $label . '</label>';
}

function media_field(string $key, string $label, $value, bool $video = false): string
{
    return '<div class="field" data-media>' . input_field($key, $label, $value) . '<label class="field"><span>Загрузить файл</span><input data-upload type="file" accept="' . ($video ? 'video/mp4' : 'image/jpeg,image/png,image/webp') . '"></label></div>';
}

function settings_form(array $s): string
{
    $fields = each(SETTING_LABELS, static function (string $label, string $key) use ($s): string {
        $value = $s[$key];
        if (in_array($key, ['intro', 'title', 'promo', 'seoDescription'], true)) {
            return area_field($key, $label, $value);
        }
        if (in_array($key, ['hero', 'logo', 'video'], true)) {
            return media_field($key, $label, $value, $key === 'video');
        }
        if ($key === 'promoOn') {
            return check_field($key, $label, $value);
        }
        return input_field($key, $label, $value, ['phone' => 'tel', 'email' => 'email'][$key] ?? 'text', in_array($key, ['name', 'seoTitle'], true) ? 'required' : '');
    });
    $prices = each(site_data()['rates'], static fn (array $rate): string => input_field($rate['id'] . 'Price', $rate['title'], $s[$rate['id'] . 'Price'] ?? 0, 'number', 'min="0" max="10000000000" step="1"'));
    return '<form method="post" data-admin-form data-path="/api/admin/settings" data-method="PUT"><div class="fields">' . $fields . '</div><fieldset class="fields rate-settings"><legend>Стартовые цены за ночь в сумах (0 — по запросу)</legend>' . $prices . '</fieldset>' . SAVE_BUTTON . '</form>';
}

function gallery_row(string $value = ''): string
{
    return '<div class="gallery-row" data-gallery-row><img src="' . (safe_url($value) ?: '/media/qish-2.webp') . '" alt="" loading="lazy" ' . ($value !== '' ? '' : 'hidden') . '><input name="photos" value="' . esc($value) . '" aria-label="Адрес фото"><div class="actions flex flex-wrap gap-1"><button class="btn outline" type="button" data-move="-1" aria-label="Переместить фото выше">↑</button><button class="btn outline" type="button" data-move="1" aria-label="Переместить фото ниже">↓</button><button class="btn outline" type="button" data-remove-photo>Убрать фото</button></div></div>';
}

function gallery_editor(array $photos, string $label): string
{
    return '<div class="span-all gallery-editor" data-editor><strong>' . esc($label) . '</strong><div data-rows class="grid gap-2">' . each($photos, static fn (string $url): string => gallery_row($url)) . "</div>\n"
        . '<label class="field"><span>Загрузить фотографии</span><input data-upload type="file" multiple accept="image/jpeg,image/png,image/webp"></label><button class="btn outline" type="button" data-add-photo>Добавить адрес фото</button></div>';
}

function edit_form(array $x, array $categories): string
{
    $kind = $x['kind'];
    $fields = [
        input_field('title', $kind === 'review' ? 'Имя гостя' : 'Название', $x['title'] ?? '', 'text', 'required maxlength="120"'),
        input_field('order', 'Порядок отображения', $x['order'], 'number', 'required min="0" max="99999"'),
        $kind === 'category' ? '' : area_field('description', ['faq' => 'Ответ', 'review' => 'Отзыв'][$kind] ?? 'Описание', $x['description'] ?? ''),
        check_field('visible', 'Показывать на сайте', $x['visible'] ?? true),
        in_array($kind, ['facility', 'activity'], true) ? media_field('photo', 'Фото', $x['photo'] ?? '') : '',
        $kind === 'facility' ? input_field('hours', 'Часы работы', $x['hours'] ?? '') : '',
        $kind === 'activity' ? input_field('group', 'Группа активностей', $x['group'] ?? 'Для детей', 'text', 'required list="activity-groups"') : '',
    ];
    if ($kind === 'room') {
        $options = each($categories, static fn (array $c): string => '<option value="' . esc($c['id']) . '" ' . (($x['category'] ?? '') === $c['id'] ? 'selected' : '') . '>' . esc($c['title']) . '</option>');
        $fields[] = '<label class="field"><span>Категория</span><select name="category"><option value="">Без категории</option>' . $options . "</select></label>\n"
            . input_field('capacity', 'Вместимость (0 — уточняется)', $x['capacity'] ?? 0, 'number', 'min="0" max="50" required') . "\n"
            . input_field('price', 'Цена за ночь в сумах (0 — по запросу)', $x['price'] ?? 0, 'number', 'min="0" required') . "\n"
            . input_field('tags', 'Удобства через запятую', implode(', ', $x['tags'] ?? [])) . "\n"
            . gallery_editor($x['photos'] ?? [], 'Фотографии в порядке показа');
    } elseif ($kind === 'facility') {
        $fields[] = gallery_editor($x['photos'] ?? [], 'Дополнительные фото (листаются после основного)');
    } else {
        $fields[] = '';
    }
    return '<form method="post" data-admin-form data-path="/api/admin/content" data-method="PUT" data-kind="' . $kind . '" data-id="' . esc($x['id']) . "\"><div class=\"fields\">\n" . implode("\n", $fields)
        . '</div><div class="flex flex-wrap gap-2"><button class="btn" type="submit">Сохранить</button>' . ($x['id'] !== '' ? '<button type="button" class="btn outline" data-delete>Удалить запись</button>' : '') . '</div><p class="feedback" role="status"></p></form>';
}

function bookings_table(array $rows, int $page, bool $more): string
{
    if (!$rows && $page === 1) {
        return '<p>Заявок пока нет.</p>';
    }
    $body = each($rows, static function (array $row): string {
        $b = json_decode($row['data'], true, 16, JSON_THROW_ON_ERROR);
        $options = each(site_data()['statuses'], static fn (string $s): string => '<option ' . ($s === $row['status'] ? 'selected' : '') . '>' . esc($s) . '</option>');
        return '<tr><td>' . tashkent('d.m.Y, H:i', $row['created_at']) . '<br><small>' . esc($row['id']) . '</small></td><td><strong>' . esc($b['name']) . '</strong><br><a class="underline" href="tel:' . esc($b['phone']) . '">' . esc($b['phone']) . "</a></td>\n"
            . '<td>' . esc($b['roomTitle'] ?: 'Подбор номера') . (!empty($b['rateTitle']) ? '<br>Тариф: ' . esc($b['rateTitle']) : '') . '<br>' . esc($b['arrival'] ?: '—') . ' / ' . esc($b['departure'] ?: '—') . '<br>' . esc($b['adults']) . ' взр. · ' . esc($b['children']) . ' дет.' . ($b['comment'] !== '' ? '<br>' . esc($b['comment']) : '') . "</td>\n"
            . '<td><label><span class="sr-only">Статус заявки ' . esc($b['name']) . '</span><select data-booking-status="' . esc($row['id']) . '" data-current="' . esc($row['status']) . '">' . $options . "</select></label><p class=\"feedback\" role=\"status\"></p></td>\n"
            . '<td><strong>Битрикс24</strong><br>' . esc($row['bitrix']) . '<br><strong>Telegram</strong><br>' . esc($row['telegram']) . '</td></tr>';
    });
    return '<div class="table-wrap"><table><thead><tr><th scope="col">Дата и заявка</th><th scope="col">Гость</th><th scope="col">Даты и размещение</th><th scope="col">Статус</th><th scope="col">Доставка</th></tr></thead><tbody>' . "\n" . $body . "</tbody></table></div>\n"
        . '<div class="flex flex-wrap gap-2 mt-4">' . ($page > 1 ? '<a class="btn outline" href="/admin?page=' . ($page - 1) . '#requests">Предыдущая страница</a>' : '') . ($more ? '<a class="btn outline" href="/admin?page=' . ($page + 1) . '#requests">Следующая страница</a>' : '') . '</div>';
}

function login_page(bool $ready): string
{
    $body = $ready
        ? "<form method=\"post\" data-admin-form data-path=\"/api/admin/login\" data-method=\"POST\">\n\n" . input_field('login', 'Логин', '', 'text', 'autocomplete="username" required') . "\n" . input_field('password', 'Пароль', '', 'password', 'autocomplete="current-password" required') . "\n" . '<button class="btn" type="submit">Войти</button><p class="feedback" role="status"></p></form>'
        : '<p>Вход ещё не настроен владельцем сайта.</p>';
    return shell('Вход в панель управления', '<main class="container admin-shell"><div class="admin-head"><h1>Панель управления</h1><a href="/" class="btn outline">На сайт</a></div><div class="admin-panel max-w-lg">' . $body . '</div></main>', ['admin' => true, 'script' => 'admin.js']);
}

function admin_page(array $s, array $items, array $rows, int $page, bool $more): string
{
    $byKind = array_fill_keys(array_keys(site_data()['labels']), []);
    foreach ($items as $item) {
        $byKind[$item['kind']][] = $item;
    }
    $sections = each(site_data()['labels'], static function (string $label, string $kind) use ($byKind): string {
        $entries = each($byKind[$kind], static fn (array $x): string => '<details><summary>' . esc($x['title']) . ($x['visible'] ? '' : ' · скрыто') . '</summary>' . edit_form($x, $byKind['category']) . '</details>');
        return '<section id="' . $kind . '" class="admin-panel"><h2 class="!text-3xl">' . $label . "</h2>\n<details><summary>Добавить запись</summary>" . edit_form(['id' => '', 'kind' => $kind, 'order' => count($byKind[$kind])], $byKind['category']) . "</details>\n" . $entries . '</section>';
    });
    $nav = each(site_data()['labels'], static fn (string $label, string $key): string => '<a class="btn outline" href="#' . $key . '">' . $label . '</a>');
    $bookings = bookings_table($rows, $page, $more);
    $settings = settings_form($s);
    $photoRow = gallery_row();
    return shell('Управление · ' . $s['name'], <<<HTML
<main class="container admin-shell"><div class="admin-head"><h1>Панель управления</h1><div class="flex flex-wrap gap-2"><a class="btn outline" href="/">На сайт</a><button type="button" class="btn" data-logout>Выйти</button></div></div>
<nav class="flex flex-wrap gap-3 mb-5" aria-label="Разделы панели"><a class="btn outline" href="#requests">Заявки</a><a class="btn outline" href="#settings">Настройки</a>$nav</nav>
<section class="admin-panel" id="requests"><h2 class="!text-3xl mb-5">Журнал заявок</h2>$bookings</section>
<section class="admin-panel" id="settings"><details><summary>Главная страница, контакты и SEO</summary>$settings</details></section>
$sections
<template id="photo-row">$photoRow</template><datalist id="activity-groups"><option>Для детей</option><option>Для спокойного отдыха</option><option>Активности и SPA</option></datalist></main>
HTML, ['admin' => true, 'script' => 'admin.js']);
}
