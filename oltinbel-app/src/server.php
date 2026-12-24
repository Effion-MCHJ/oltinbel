<?php
declare(strict_types=1);

const SESSION_NAME = 'resort_session';
const UPLOAD_LIMIT = 8 * 1024 * 1024;

/** Foydalanuvchiga ko'rsatiladigan xato. */
final class Failure extends RuntimeException
{
}

function fail(string $message, int $status = 400): Failure
{
    return new Failure($message, $status);
}

/** Kiruvchi maydonlarni tekshiradi. Xatoda maydon nomi bilan Failure tashlaydi. */
final class Input
{
    private array $data;

    public function __construct($data)
    {
        $this->data = is_array($data) ? $data : [];
    }

    private static function invalid(string $path): Failure
    {
        return fail('Проверьте поле: ' . $path . '.');
    }

    public function text(string $key, int $max, int $min = 0): string
    {
        return self::checkText($this->data[$key] ?? null, $key, $max, $min);
    }

    private static function checkText($value, string $path, int $max, int $min = 0): string
    {
        if (!is_string($value)) {
            throw self::invalid($path);
        }
        $value = preg_replace('/^[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+$/u', '', $value);
        $length = $value === null ? -1 : mb_strlen($value, 'UTF-8');
        if ($length < $min || $length > $max) {
            throw self::invalid($path);
        }
        return $value;
    }

    public function url(string $key): string
    {
        $value = $this->text($key, 1600);
        if ($value !== '' && safe_url($value) === '') {
            throw self::invalid($key);
        }
        return $value;
    }

    public function int(string $key, int $min, int $max): int
    {
        $value = $this->data[$key] ?? null;
        if (is_float($value) && floor($value) === $value && abs($value) <= 1e15) {
            $value = (int) $value;
        }
        if (!is_int($value) || $value < $min || $value > $max) {
            throw self::invalid($key);
        }
        return $value;
    }

    /** Forma maydoni: son matn ko'rinishida ham kelishi mumkin. */
    public function formInt(string $key, int $min, int $max): int
    {
        $value = $this->data[$key] ?? null;
        if (is_string($value) && preg_match('/^\d{1,6}$/D', trim($value))) {
            $this->data[$key] = (int) trim($value);
        }
        return $this->int($key, $min, $max);
    }

    public function bool(string $key): bool
    {
        if (!is_bool($this->data[$key] ?? null)) {
            throw self::invalid($key);
        }
        return $this->data[$key];
    }

    /** @return string[] */
    public function list(string $key, int $maxItems, int $maxText, bool $urls = false): array
    {
        $values = $this->data[$key] ?? null;
        if (!is_array($values) || array_keys($values) !== array_keys(array_values($values)) || count($values) > $maxItems) {
            throw self::invalid($key);
        }
        $result = [];
        foreach ($values as $i => $value) {
            $value = self::checkText($value, "$key.$i", $maxText);
            if ($urls && safe_url($value) === '') {
                throw self::invalid("$key.$i");
            }
            $result[] = $value;
        }
        return $result;
    }
}

function settings_input(Input $in): array
{
    $s = [
        'name' => $in->text('name', 90, 1), 'region' => $in->text('region', 150), 'title' => $in->text('title', 150, 1), 'intro' => $in->text('intro', 1200),
        'hero' => $in->url('hero'), 'video' => $in->url('video'), 'logo' => $in->url('logo'), 'phone' => $in->text('phone', 32),
        'telegram' => $in->url('telegram'), 'whatsapp' => $in->url('whatsapp'), 'instagram' => $in->url('instagram'), 'youtube' => $in->url('youtube'),
        'address' => $in->text('address', 250), 'map' => $in->url('map'), 'mapEmbed' => $in->url('mapEmbed'),
        'email' => $in->text('email', 160), 'receptionHours' => $in->text('receptionHours', 150),
        'promo' => $in->text('promo', 500), 'promoOn' => $in->bool('promoOn'), 'seoTitle' => $in->text('seoTitle', 130, 1), 'seoDescription' => $in->text('seoDescription', 350, 1),
        'weekdayPrice' => $in->int('weekdayPrice', 0, 10000000000), 'weekendPrice' => $in->int('weekendPrice', 0, 10000000000),
    ];
    if ($s['phone'] !== '' && !preg_match('/^\+?[\d ()-]{7,31}$/D', $s['phone'])) {
        throw fail('Проверьте поле: phone.');
    }
    if ($s['email'] !== '' && !filter_var($s['email'], FILTER_VALIDATE_EMAIL)) {
        throw fail('Проверьте поле: email.');
    }
    return $s;
}

function entity_input(string $kind, Input $in): array
{
    $record = ['title' => $in->text('title', 120, 1), 'description' => $in->text('description', 2500), 'order' => $in->int('order', 0, 99999), 'visible' => $in->bool('visible')];
    if ($kind === 'room') {
        $record += [
            'category' => $in->text('category', 100), 'capacity' => $in->int('capacity', 0, 50), 'price' => $in->int('price', 0, 10000000000),
            'tags' => $in->list('tags', 25, 70), 'photos' => $in->list('photos', 16, 1600, true),
        ];
    } elseif ($kind === 'facility') {
        $record += ['photo' => $in->url('photo'), 'hours' => $in->text('hours', 150), 'photos' => $in->list('photos', 16, 1600, true)];
    } elseif ($kind === 'activity') {
        $record += ['photo' => $in->url('photo'), 'group' => $in->text('group', 100, 1)];
    }
    return $record;
}

function normalized_phone(string $phone): string
{
    if (!preg_match('/^\+?[\d ()-]+$/D', $phone)) {
        return '';
    }
    $digits = preg_replace('/\D/', '', $phone);
    if (strlen($digits) === 9 && $phone[0] !== '+') {
        return '+998' . $digits;
    }
    return preg_match('/^[1-9]\d{7,14}$/D', $digits) ? '+' . $digits : '';
}

function real_date(string $date): bool
{
    return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

final class Server
{
    private array $config;
    private Store $store;

    public function __construct(array $config, Store $store)
    {
        $this->config = $config;
        $this->store = $store;
    }

    private function origin(): string
    {
        $https = ($_SERVER['HTTPS'] ?? 'off') !== 'off' && ($_SERVER['HTTPS'] ?? '') !== '' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        return ($https ? 'https' : 'http') . '://' . strtolower($_SERVER['HTTP_HOST'] ?? '');
    }

    private function sameOrigin(): bool
    {
        $actual = $_SERVER['HTTP_ORIGIN'] ?? '';
        $site = parse_url($this->config['site_url']);
        $configured = isset($site['scheme'], $site['host']) ? $site['scheme'] . '://' . $site['host'] . (isset($site['port']) ? ':' . $site['port'] : '') : '';
        return $actual !== '' && ($actual === $this->origin() || $actual === $configured);
    }

    private function client(): string
    {
        $ip = $_SERVER[$this->config['trusted_ip_key'] ?: 'REMOTE_ADDR'] ?? '';
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return 'global';
        }
        // IPv6 mijozga odatda butun /64 beriladi, shuning uchun limit ham /64 bo'yicha.
        return strlen($packed) === 16 ? bin2hex(substr($packed, 0, 8)) : $ip;
    }

    private function ready(): bool
    {
        return strlen($this->config['auth_secret']) >= 32 && $this->config['admin_login'] !== '' && strlen($this->config['admin_password']) >= 12;
    }

    private function signature(string $value): string
    {
        return hash_hmac('sha256', $value, $this->config['auth_secret']);
    }

    private function sessionSignature(string $value): string
    {
        return $this->signature('session|' . $value . '|' . $this->config['admin_login'] . '|' . $this->config['admin_password']);
    }

    private function isAdmin(): bool
    {
        $token = $_COOKIE[SESSION_NAME] ?? '';
        if (!$this->ready() || !is_string($token) || !preg_match('/^(\d{1,12})\.([\da-f-]{36})\.([\da-f]{64})$/D', $token, $m)) {
            return false;
        }
        return (int) $m[1] > time() && hash_equals($this->sessionSignature($m[1] . '.' . $m[2]), $m[3]);
    }

    private function cookie(string $value, int $maxAge): string
    {
        $host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
        $plain = strncmp($this->origin(), 'http://', 7) === 0 && in_array($host, ['localhost', '127.0.0.1'], true);
        return SESSION_NAME . '=' . $value . '; Path=/; HttpOnly; SameSite=Strict; Max-Age=' . $maxAge . ($plain ? '' : '; Secure');
    }

    private function body(): ?array
    {
        if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
            return null;
        }
        $raw = file_get_contents('php://input', false, null, 0, 32769);
        $data = strlen($raw) > 32768 ? null : json_decode($raw, true, 16);
        return is_array($data) ? $data : null;
    }

    private static function json(array $body, int $status = 200, array $headers = []): array
    {
        return [$status, ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store'] + $headers, to_json($body)];
    }

    private static function html(string $body, int $status = 200): array
    {
        return [$status, ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store'], $body];
    }

    private function signIn(): array
    {
        if (!$this->ready()) {
            throw fail('Вход ещё не настроен владельцем сайта.', 503);
        }
        if (!$this->store->limit('login:' . $this->client(), 8, 900)) {
            throw fail('Слишком много попыток. Повторите позже.', 429);
        }
        $data = $this->body();
        $login = $data['login'] ?? null;
        $password = $data['password'] ?? null;
        $given = is_string($login) && is_string($password) ? $this->signature(to_json([trim($login), $password])) : '';
        if (!hash_equals($this->signature(to_json([$this->config['admin_login'], $this->config['admin_password']])), $given)) {
            throw fail('Проверьте логин и пароль.', 401);
        }
        $seconds = 8 * 3600;
        $value = (time() + $seconds) . '.' . uuid();
        return self::json(['ok' => true], 200, ['Set-Cookie' => $this->cookie($value . '.' . $this->sessionSignature($value), $seconds)]);
    }

    private function book(): array
    {
        $in = new Input($this->body());
        $rates = array_column(site_data()['rates'], 'title', 'id') + site_data()['campaignRates'];
        try {
            $f = [
                'name' => $in->text('name', 100, 1), 'phone' => $in->text('phone', 24), 'arrival' => $in->text('arrival', 10), 'departure' => $in->text('departure', 10),
                'adults' => $in->formInt('adults', 1, 30), 'children' => $in->formInt('children', 0, 20),
                'room' => $in->text('room', 100), 'comment' => $in->text('comment', 1500), 'rate' => $in->text('rate', 20),
            ];
            $trap = $in->text('website', 200);
        } catch (Failure $error) {
            throw fail('Проверьте поля заявки.');
        }
        if ($trap !== '' || ($f['rate'] !== '' && !isset($rates[$f['rate']]))) {
            throw fail('Проверьте поля заявки.');
        }
        $f['phone'] = normalized_phone($f['phone']);
        if ($f['phone'] === '') {
            throw fail('Введите телефон в международном формате.');
        }
        $today = tashkent('Y-m-d');
        foreach ([$f['arrival'], $f['departure']] as $date) {
            if ($date !== '' && (!real_date($date) || $date < $today)) {
                throw fail('Проверьте даты заезда и выезда.');
            }
        }
        if ($f['arrival'] !== '' && $f['departure'] !== '' && $f['departure'] <= $f['arrival']) {
            throw fail('Проверьте даты заезда и выезда.');
        }
        if (!$this->store->limit('booking:' . $this->client(), 12, 600)) {
            throw fail('Слишком много заявок. Попробуйте немного позже.', 429);
        }
        $room = null;
        foreach ($this->store->content()['items'] as $item) {
            if ($item['kind'] === 'room' && $item['visible'] && $item['id'] === $f['room']) {
                $room = $item;
            }
        }
        if ($f['room'] !== '' && !$room) {
            throw fail('Этот вариант больше недоступен. Обновите страницу и выберите другой.');
        }
        if ($room && $room['capacity'] && $room['capacity'] < $f['adults'] + $f['children']) {
            throw fail('Этот номер не вмещает всех гостей. Выберите другое размещение.');
        }
        $id = uuid();
        $createdAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.v\Z');
        $f['roomTitle'] = $room['title'] ?? '';
        if ($f['rate'] !== '') {
            $f['rateTitle'] = $rates[$f['rate']];
        }
        $this->store->addBooking($id, $createdAt, site_data()['statuses'][0], $f);
        // Ariza saqlandi: yuborishdagi xato mehmonga xato bo'lib ko'rinmasligi kerak.
        try {
            [$bitrix, $telegram] = deliver($f + ['id' => $id, 'createdAt' => $createdAt], $this->config);
            $this->store->delivery($id, $bitrix, $telegram);
        } catch (Throwable $error) {
            error_log('Booking delivery status could not be recorded ' . $id . ': ' . $error->getMessage());
        }
        return self::json(['ok' => true, 'id' => $id], 201);
    }

    private function upload(): array
    {
        $file = $_FILES['file'] ?? null;
        $error = $file['error'] ?? null;
        // post_max_size dan oshsa PHP $_FILES ni bo'sh qoldiradi.
        if ($error === UPLOAD_ERR_INI_SIZE || ($file === null && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > UPLOAD_LIMIT) || ($file['size'] ?? 0) > UPLOAD_LIMIT) {
            throw fail('Максимальный размер файла — 8 МБ.', 413);
        }
        if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'])) {
            throw fail('Выберите файл.');
        }
        $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 12);
        if (strncmp($head, "\xFF\xD8\xFF", 3) === 0) {
            $extension = 'jpg';
        } elseif (strncmp($head, "\x89PNG\r\n\x1a\n", 8) === 0) {
            $extension = 'png';
        } elseif (strncmp($head, 'RIFF', 4) === 0 && substr($head, 8, 4) === 'WEBP') {
            $extension = 'webp';
        } elseif (substr($head, 4, 4) === 'ftyp') {
            $extension = 'mp4';
        } else {
            throw fail('Допустимы JPEG, PNG, WebP и MP4.');
        }
        $name = uuid() . '.' . $extension;
        $this->store->putFile($name, $file['tmp_name']);
        return self::json(['url' => '/uploads/' . $name], 201);
    }

    private function adminWrite(string $path, string $method): array
    {
        if ($path === '/api/admin/upload' && $method === 'POST') {
            return $this->upload();
        }
        $payload = $this->body();
        if ($path === '/api/admin/settings' && $method === 'PUT') {
            $this->store->write('settings', 'settings', settings_input(new Input($payload)));
            return self::json(['ok' => true]);
        }
        if ($path === '/api/admin/content' && in_array($method, ['PUT', 'DELETE'], true)) {
            $id = $payload['id'] ?? null;
            $kind = $payload['kind'] ?? null;
            if (!is_string($kind) || !isset(site_data()['labels'][$kind]) || !is_string($id) || ($id !== '' && !preg_match('/^[a-z\d-]{1,100}$/Di', $id)) || $id === 'settings') {
                throw fail('Некорректная запись.');
            }
            $items = array_column($this->store->content()['items'], null, 'id');
            if ($id !== '' && ($items[$id]['kind'] ?? null) !== $kind) {
                throw fail('Запись не найдена. Обновите страницу.', 404);
            }
            if ($method === 'DELETE') {
                if ($id === '') {
                    throw fail('Запись не найдена.', 404);
                }
                if ($kind === 'category' && in_array($id, array_column($items, 'category'), true)) {
                    throw fail('Сначала измените категорию у связанных номеров.', 409);
                }
                $this->store->write($id, $kind, ['deleted' => true]);
            } else {
                $record = entity_input($kind, new Input($payload['fields'] ?? null));
                if (($record['category'] ?? '') !== '' && ($items[$record['category']]['kind'] ?? null) !== 'category') {
                    throw fail('Выберите существующую категорию.');
                }
                $this->store->write($id ?: uuid(), $kind, $record);
            }
            return self::json(['ok' => true]);
        }
        if ($path === '/api/admin/status' && $method === 'PUT') {
            $id = $payload['id'] ?? null;
            $status = $payload['status'] ?? null;
            if (!is_string($id) || !preg_match('/^[\da-f-]{36}$/D', $id) || !in_array($status, site_data()['statuses'], true)) {
                throw fail('Некорректный статус.');
            }
            $this->store->status($id, $status);
            return self::json(['ok' => true]);
        }
        throw fail('Страница не найдена.', 404);
    }

    private function api(string $path, string $method): array
    {
        if (!$this->sameOrigin()) {
            throw fail('Запрос отклонён.', 403);
        }
        if ($method === 'POST') {
            switch ($path) {
                case '/api/bookings':
                    return $this->book();
                case '/api/admin/login':
                    return $this->signIn();
                case '/api/admin/logout':
                    return self::json(['ok' => true], 200, ['Set-Cookie' => $this->cookie('', 0)]);
            }
        }
        if (strncmp($path, '/api/admin/', 11) === 0) {
            if (!$this->isAdmin()) {
                throw fail('Войдите в панель управления.', 401);
            }
            return $this->adminWrite($path, $method);
        }
        throw fail('Страница не найдена.', 404);
    }

    /** @return array{0: int, 1: array, 2: string} */
    public function handle(string $path, string $method): array
    {
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            try {
                return $this->api($path, $method);
            } catch (Failure $error) {
                return self::json(['error' => $error->getMessage()], $error->getCode());
            }
        }
        $siteUrl = rtrim($this->config['site_url'], '/');
        $indexable = $this->config['indexable'] === true && $siteUrl !== '';
        // Yangi yil sotuv sahifasi: oltinbel.uz/newyear
        if ($path === '/newyear') {
            ['settings' => $settings] = $this->store->content();
            return self::html(landing($settings, landing_select_language($_GET['lang'] ?? null), $this->origin(), $indexable));
        }
        switch ($path) {
            case '/':
                ['settings' => $settings, 'items' => $items] = $this->store->content();
                return self::html(home($settings, $items, $siteUrl, $indexable, select_language($_GET['lang'] ?? null), verification_tags($this->config)));
            case '/admin':
                if (!$this->isAdmin()) {
                    return self::html(login_page($this->ready()));
                }
                ['settings' => $settings, 'items' => $items] = $this->store->content();
                $page = min(100000, max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1)));
                $rows = $this->store->bookings(($page - 1) * 50);
                return self::html(admin_page($settings, $items, array_slice($rows, 0, 50), $page, count($rows) > 50));
            case '/robots.txt':
                $rules = $indexable ? "Allow: /\nDisallow: /admin\nDisallow: /api/\nSitemap: $siteUrl/sitemap.xml" : 'Disallow: /';
                return [200, ['Content-Type' => 'text/plain; charset=utf-8'], "User-agent: *\n$rules\n"];
            case '/sitemap.xml':
                $paths = $indexable ? array_merge(array_map('language_path', array_keys(LANGUAGES)), array_map('landing_path', array_keys(LANDING_LANGUAGES))) : [];
                $urls = implode('', array_map(static fn (string $page): string => '<url><loc>' . esc($siteUrl . $page) . '</loc></url>', $paths));
                return [200, ['Content-Type' => 'application/xml; charset=utf-8'], '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . $urls . '</urlset>'];
        }
        return self::html(message_page('Страница не найдена', '<p class="mt-5"><a class="btn" href="/">На главную</a></p>'), 404);
    }
}
