<?php
declare(strict_types=1);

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
            $requests[0] = [rtrim($hook, '/') . '/crm.lead.add.json', 'result', ['fields' => [
                'TITLE' => 'Заявка с сайта · ' . $b['name'], 'NAME' => $b['name'],
                'PHONE' => [['VALUE' => $b['phone'], 'VALUE_TYPE' => 'WORK']], 'COMMENTS' => $comments, 'SOURCE_ID' => 'WEB',
            ]]];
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
            $result[$i] = 'Ошибка доставки';
        } elseif ($http < 200 || $http > 299) {
            $result[$i] = 'Ошибка доставки (HTTP ' . $http . ')';
        } else {
            $result[$i] = is_array($body) && !empty($body[$requests[$i][1]]) && empty($body['error']) ? 'Доставлено' : 'Ошибка доставки';
        }
        curl_multi_remove_handle($multi, $handle);
    }
    curl_multi_close($multi);
    return $result;
}
