<?php
declare(strict_types=1);

// Bitimning qo'shimcha maydonlari Bitrix24'dagi nomi bo'yicha topiladi: u yerda nom o'zgarsa, shu yerda ham o'zgartiring.
const BITRIX_FIELDS = [
    'Дата заезда (check in)' => 'arrival', 'Дата выезда (check out)' => 'departure',
    'Кол-во гостей' => 'guests', 'Кол-во детей' => 'children',
    'Тип клиента' => 'client',
];
// Saytdan kelgan har bir bitim uchun "Тип клиента" qiymati.
const BITRIX_CLIENT_TYPE = 'Заинтересован';
// Sayt bitimlari tushadigan bosqich nomi. Voronkada topilmasa, bitim birinchi bosqichga tushadi.
const BITRIX_STAGE = 'Web сайт';

/**
 * Tanlangan voronkada bitim ochadigan batch so'rovi. Telefon bo'yicha kontakt topilsa, bitim unga ulanadi, topilmasa yangisi ochiladi.
 * @return array{0: string, 1: string, 2: array, 3: string[]} oxirgisi: to'ldirib bo'lmagan maydonlar
 */
function bitrix_deal(array $b, string $hook, int $category, string $comments): array
{
    $landing = ($b['rate'] ?? '') === 'newyear2027';
    $deal = [
        'TITLE' => ($landing ? 'Новый год · ' : 'Заявка с сайта · ') . $b['name'],
        'CATEGORY_ID' => $category, 'SOURCE_ID' => 'WEB',
        // Kontakt ochilmay qolsa ham telefon bitimda ko'rinadi.
        'COMMENTS' => 'Телефон: ' . $b['phone'] . "\n" . $comments,
    ];
    // Sahifadagi hisob faqat taxminiy summa: menejer tasdiqlaydi.
    if ($landing && preg_match('/^Расчёт на сайте: ([\d\s]+)/mu', $b['comment'], $m)) {
        $deal += ['OPPORTUNITY' => (int) preg_replace('/\D+/u', '', $m[1]), 'CURRENCY_ID' => 'UZS'];
    }
    [$contact, $fields, $stages] = bitrix_lookup($hook, $b['phone'], $category);
    [$custom, $missing] = bitrix_custom($b, $fields);
    $deal += $custom;
    foreach ($stages as $stage) {
        if (bitrix_name((string) ($stage['NAME'] ?? '')) === bitrix_name(BITRIX_STAGE)) {
            $deal['STAGE_ID'] = $stage['STATUS_ID'];
        }
    }
    if (!isset($deal['STAGE_ID'])) {
        array_unshift($missing, 'стадия ' . BITRIX_STAGE);
    }
    $commands = [];
    if ($contact === 0) {
        $commands['contact'] = 'crm.contact.add?' . http_build_query(['fields' => [
            'NAME' => $b['name'], 'PHONE' => [['VALUE' => $b['phone'], 'VALUE_TYPE' => 'WORK']], 'SOURCE_ID' => 'WEB',
        ]]);
    }
    $commands['deal'] = 'crm.deal.add?' . http_build_query(['fields' => $deal])
        . '&fields[CONTACT_IDS][0]=' . ($contact ?: '$result[contact]');
    return [$hook . '/batch.json', 'deal', ['halt' => 0, 'cmd' => $commands], $missing];
}

/**
 * Bron ma'lumotlarini bitimning qo'shimcha maydonlariga joylaydi.
 * @return array{0: array, 1: string[]} maydon qiymatlari va to'ldirib bo'lmagan maydon nomlari
 */
function bitrix_custom(array $b, array $fields): array
{
    // "Кол-во гостей" bolalar bilan birga jami mehmonlar soni.
    $values = ['guests' => $b['adults'] + $b['children'], 'client' => BITRIX_CLIENT_TYPE] + $b;
    $custom = $missing = [];
    foreach (BITRIX_FIELDS as $title => $key) {
        if ($values[$key] === '') {
            continue;
        }
        $found = false;
        foreach ($fields as $code => $field) {
            $code = (string) ($field['upperName'] ?? $code);
            if (strncmp($code, 'UF_', 3) !== 0 || bitrix_name((string) ($field['title'] ?? '')) !== bitrix_name($title)) {
                continue;
            }
            $value = bitrix_value($values[$key], $field);
            if ($value !== null) {
                $custom[$code] = !empty($field['isMultiple']) ? [$value] : $value;
                $found = true;
            }
        }
        if (!$found) {
            $missing[] = $title;
        }
    }
    return [$custom, $missing];
}

/** Nomlarni katta-kichik harf, ortiqcha bo'shliq va bir xil ko'rinadigan lotin/kirill harflariga qaramay solishtirish uchun. */
function bitrix_name(string $text): string
{
    $text = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)));
    return strtr($text, ['а' => 'a', 'е' => 'e', 'о' => 'o', 'р' => 'p', 'с' => 'c', 'у' => 'y', 'х' => 'x']);
}

/** Qiymatni maydon turiga moslaydi. Ro'yxatda mos variant bo'lmasa null. @param string|int $value @return string|int|null */
function bitrix_value($value, array $field)
{
    $type = $field['type'] ?? '';
    if ($type === 'enumeration') {
        foreach ($field['items'] ?? [] as $item) {
            if (bitrix_name((string) ($item['VALUE'] ?? '')) === bitrix_name((string) $value)) {
                return $item['ID'];
            }
        }
        return null;
    }
    // Matnni faqat matn maydoniga yozish mumkin: boshqa turlar (masalan, ma'lumotnoma) ID kutadi.
    if ($value === BITRIX_CLIENT_TYPE && $type !== 'string') {
        return null;
    }
    // Vaqtli maydonda kun boshqa vaqt mintaqasida surilib ketmasligi uchun kun o'rtasi yoziladi.
    return $type === 'datetime' ? $value . 'T12:00:00+05:00' : $value;
}

/**
 * Bitrix24 bitimni aniq xato bilan rad etgan bo'lsa, summa va qo'shimcha maydonlarsiz qayta urinadi.
 * Bu ma'lumotlar izohda baribir bor. Birinchi urinishda ochilgan kontakt qayta ochilmaydi.
 */
function bitrix_retry(array $request, array $body, string $reason): string
{
    [$url, , $payload] = $request;
    $contact = (int) ($body['result']['result']['contact'] ?? 0);
    unset($payload['cmd']['contact']);
    $command = preg_replace('/&fields%5B(OPPORTUNITY|CURRENCY_ID|UF_\w+)%5D(%5B\d+%5D)?=[^&]*/', '', $payload['cmd']['deal']);
    // Kontakt ochilmagan bo'lsa, bitim kontaktsiz ochiladi: ism va telefon bitimning o'zida bor.
    $payload['cmd']['deal'] = str_replace('&fields[CONTACT_IDS][0]=$result[contact]', $contact ? '&fields[CONTACT_IDS][0]=' . $contact : '', $command);
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POSTFIELDS => to_json($payload), CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 6,
    ]);
    $body = json_decode((string) curl_exec($curl), true);
    $code = curl_errno($curl);
    curl_close($curl);
    if (!empty($body['result']['result']['deal'])) {
        return 'Доставлено без суммы и полей: ' . $reason;
    }
    return 'Ошибка доставки: ' . ((is_array($body) ? bitrix_error($body) : '') ?: ($code ? curl_strerror($code) : $reason));
}

/** Bitrix24 javobidagi xato matni, xato bo'lmasa bo'sh satr. */
function bitrix_error(array $body): string
{
    $errors = $body['result']['result_error'] ?? [];
    $error = $errors['deal'] ?? $body;
    $text = is_array($error) ? (($error['error_description'] ?? '') ?: ($error['error'] ?? '')) : $error;
    return trim(strip_tags((string) $text));
}

/**
 * Shu telefonli kontakt ID'si (topilmasa 0), bitim maydonlari tavsifi va voronka bosqichlari. Bitrix24 javob bermasa, hammasi bo'sh.
 * @return array{0: int, 1: array, 2: array}
 */
function bitrix_lookup(string $hook, string $phone, int $category): array
{
    $curl = curl_init($hook . '/batch.json');
    curl_setopt_array($curl, [
        CURLOPT_POSTFIELDS => to_json(['halt' => 0, 'cmd' => [
            'found' => 'crm.duplicate.findbycomm?' . http_build_query(['entity_type' => 'CONTACT', 'type' => 'PHONE', 'values' => [$phone]]),
            'fields' => 'crm.item.fields?entityTypeId=2&useOriginalUfNames=Y',
            'stages' => 'crm.status.list?' . http_build_query(['filter' => ['ENTITY_ID' => 'DEAL_STAGE' . ($category ? '_' . $category : '')]]),
        ]]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5,
    ]);
    $body = json_decode((string) curl_exec($curl), true);
    curl_close($curl);
    $result = $body['result']['result'] ?? [];
    return [(int) ($result['found']['CONTACT'][0] ?? 0), $result['fields']['fields'] ?? [], $result['stages'] ?? []];
}

/** Arizani Bitrix24 va Telegram'ga parallel yuboradi. @return array{0: string, 1: string} */
function deliver(array $b, array $config): array
{
    $info = [
        ['Заезд', $b['arrival'] ?: 'Уточнить'], ['Выезд', $b['departure'] ?: 'Уточнить'],
        ['Гости', $b['adults'] . ' взрослых, ' . $b['children'] . ' детей'], ['Размещение', $b['roomTitle'] ?: 'Подбор номера'],
    ];
    if (!empty($b['rateTitle'])) {
        $info[] = ['Тариф', $b['rateTitle']];
    }
    $info[] = ['Комментарий', $b['comment'] !== '' ? $b['comment'] : '—'];
    $info[] = ['Время', tashkent('d.m.Y, H:i', $b['createdAt']) . ' (Ташкент)'];
    $info[] = ['Заявка', $b['id']];
    $comments = implode("\n", array_map(static fn (array $row): string => $row[0] . ': ' . $row[1], $info));

    $result = ['Не настроено', 'Не настроено'];
    $requests = [];
    $hook = $config['bitrix24_webhook_url'];
    if ($hook !== '') {
        $result[0] = 'Ошибка настройки';
        if (preg_match('~^https://[^/\s]+/rest/\d+/[a-z\d_-]+/?$~Di', $hook)) {
            $category = trim((string) ($config['bitrix24_category_id'] ?? ''));
            if ($category === '') {
                $requests[0] = [rtrim($hook, '/') . '/crm.lead.add.json', 'result', ['fields' => [
                    'TITLE' => 'Заявка с сайта · ' . $b['name'], 'NAME' => $b['name'],
                    'PHONE' => [['VALUE' => $b['phone'], 'VALUE_TYPE' => 'WORK']], 'COMMENTS' => $comments, 'SOURCE_ID' => 'WEB',
                ]]];
            } elseif (ctype_digit($category)) {
                $requests[0] = bitrix_deal($b, rtrim($hook, '/'), (int) $category, $comments);
            }
        }
    }
    $token = $config['telegram_bot_token'];
    $chat = (string) $config['telegram_chat_id'];
    if ($token !== '' || $chat !== '') {
        $result[1] = 'Ошибка настройки';
        if (preg_match('/^\d+:[A-Za-z0-9_-]+$/D', $token) && preg_match('/^-?\d+$/D', $chat)) {
            $plain = static fn (string $text): string => strtr($text, ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;']);
            $requests[1] = [($config['telegram_api'] ?? 'https://api.telegram.org') . '/bot' . $token . '/sendMessage', 'ok', [
                'chat_id' => $chat, 'parse_mode' => 'HTML', 'link_preview_options' => ['is_disabled' => true],
                'text' => "<b>Новая заявка на бронирование</b>\nИмя: " . $plain($b['name']) . "\nТелефон: <a href=\"https://t.me/{$b['phone']}\">{$b['phone']}</a>\n" . $plain($comments),
            ]];
        }
    }
    if (!$requests) {
        return $result;
    }

    $multi = curl_multi_init();
    $handles = [];
    foreach ($requests as $i => [$url, , $payload]) {
        $handles[$i] = curl_init($url);
        curl_setopt_array($handles[$i], [
            CURLOPT_POSTFIELDS => to_json($payload), CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 6,
        ]);
        curl_multi_add_handle($multi, $handles[$i]);
    }
    do {
        $state = curl_multi_exec($multi, $running);
        if ($running) {
            curl_multi_select($multi, 1.0);
        }
    } while ($running && $state === CURLM_OK);
    $codes = [];
    while ($done = curl_multi_info_read($multi)) {
        $codes[array_search($done['handle'], $handles, true)] = $done['result'];
    }
    foreach ($handles as $i => $handle) {
        $http = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $code = $codes[$i] ?? CURLE_RECV_ERROR;
        $body = json_decode((string) curl_multi_getcontent($handle), true);
        if ($code === CURLE_OPERATION_TIMEDOUT) {
            $result[$i] = 'Время ожидания истекло';
        } elseif ($code !== CURLE_OK) {
            $result[$i] = 'Ошибка доставки: ' . curl_strerror($code);
        } elseif ($http < 200 || $http > 299) {
            $result[$i] = 'Ошибка доставки (HTTP ' . $http . ')' . ($i === 0 && is_array($body) ? ': ' . bitrix_error($body) : '');
        } else {
            // batch ichidagi xato ham HTTP 200 bilan keladi, shuning uchun bitim ID'si alohida tekshiriladi.
            $made = $requests[$i][1] === 'deal' ? ($body['result']['result']['deal'] ?? null) : ($body[$requests[$i][1]] ?? null);
            $result[$i] = !empty($made) && empty($body['error']) ? 'Доставлено' : 'Ошибка доставки';
            if ($requests[$i][1] === 'deal' && empty($made)) {
                $reason = is_array($body) ? bitrix_error($body) : '';
                $result[$i] = $reason !== '' ? bitrix_retry($requests[$i], $body, $reason) : 'Ошибка доставки: неожиданный ответ';
            }
        }
        if ($result[$i] === 'Доставлено' && !empty($requests[$i][3])) {
            $result[$i] = 'Доставлено, не заполнено: ' . implode(', ', $requests[$i][3]);
        }
        if ($result[$i] !== 'Доставлено') {
            error_log('Booking delivery ' . $b['id'] . ' #' . $i . ': ' . $result[$i]);
        }
        // Bazadagi ustun 100 belgidan oshmaydi.
        $result[$i] = mb_substr($result[$i], 0, 100);
        curl_multi_remove_handle($multi, $handle);
    }
    curl_multi_close($multi);
    return $result;
}
