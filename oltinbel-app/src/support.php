<?php
declare(strict_types=1);

const TIMEZONE = 'Asia/Tashkent';

function site_data(): array
{
    static $data;
    return $data ??= require __DIR__ . '/content.php';
}

function esc($value = ''): string
{
    return strtr((string) ($value ?? ''), ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;', '"' => '&quot;', "'" => '&#39;']);
}

/** Faqat o'z media fayllarimiz yoki https manzil. Natija HTML uchun ekranlangan. */
function safe_url($value): string
{
    if (!is_string($value)) {
        return '';
    }
    $local = preg_match('~^/(?:media/|uploads/)[a-z0-9._/-]+$~Di', $value);
    return $local || preg_match('~^https://[^\s\p{Z}]+$~Diu', $value) ? esc($value) : '';
}

function to_json($value, int $flags = 0): string
{
    return json_encode($value, $flags | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS | JSON_THROW_ON_ERROR);
}

function tashkent(string $format, string $time = 'now'): string
{
    return (new DateTimeImmutable($time))->setTimezone(new DateTimeZone(TIMEZONE))->format($format);
}

function uuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr(ord($bytes[6]) & 0x0f | 0x40);
    $bytes[8] = chr(ord($bytes[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

function money(int $amount, string $tag): string
{
    return number_format($amount, 0, '', $tag === 'en' ? ',' : "\u{00A0}");
}

const LANGUAGES = [
    'ru' => ['tag' => 'ru', 'label' => 'Русский', 'short' => 'RU', 'map' => 'ru_RU', 'og' => 'ru_RU'],
    'uz' => ['tag' => 'uz-Latn', 'label' => 'O‘zbekcha', 'short' => 'O‘Z', 'map' => 'uz_UZ', 'og' => 'uz_UZ'],
    'uz-cyrl' => ['tag' => 'uz-Cyrl', 'label' => 'Ўзбекча', 'short' => 'ЎЗ', 'map' => 'uz_UZ', 'og' => 'uz_UZ'],
    'en' => ['tag' => 'en', 'label' => 'English', 'short' => 'EN', 'map' => 'en_US', 'og' => 'en_US'],
];

function select_language($value): string
{
    return is_string($value) && isset(LANGUAGES[$value]) ? $value : 'ru';
}

function language_path(string $language): string
{
    return $language === 'ru' ? '/' : '/?lang=' . $language;
}

function translator(string $locale): Closure
{
    static $messages;
    $messages ??= require __DIR__ . '/translations.php';
    $index = array_search($locale, ['uz', 'uz-cyrl', 'en'], true);
    return static function (string $text, array $vars = []) use ($messages, $index): string {
        $text = $index === false ? $text : ($messages[$text][$index] ?? $text);
        foreach ($vars as $key => $value) {
            $text = str_replace('{' . $key . '}', (string) $value, $text);
        }
        return $text;
    };
}
