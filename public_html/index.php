<?php
declare(strict_types=1);

// Ilova kodi va config.php veb-papkadan tashqarida, public_html yonida turadi.
$app = dirname(__DIR__) . '/oltinbel-app';
ini_set('display_errors', '0');
ini_set('log_errors', '1');

foreach (['support', 'store', 'delivery', 'server', 'view', 'admin', 'landing'] as $file) {
    require $app . '/src/' . $file . '.php';
}

$path = rtrim((string) parse_url('http://x' . ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
// Ba'zi hostinglarda ModSecurity PUT va DELETE ni to'sadi, shuning uchun admin.js ularni POST ichida yuboradi.
if ($method === 'POST' && in_array($_GET['method'] ?? '', ['PUT', 'DELETE'], true)) {
    $method = $_GET['method'];
}

try {
    if (!is_file($app . '/config.php')) {
        throw new RuntimeException('oltinbel-app/config.php topilmadi');
    }
    $config = (require $app . '/config.php') + (require $app . '/config.sample.php');
    $store = new Store($config, __DIR__ . '/uploads');
    $server = new Server($config, $store);
    try {
        [$status, $headers, $body] = $server->handle($path, $method);
    } catch (PDOException $error) {
        if ($error->getCode() !== '42S02') {
            throw $error;
        }
        $store->install();
        [$status, $headers, $body] = $server->handle($path, $method);
    }
} catch (Throwable $error) {
    // PDO xabarida parol bo'lmaydi; trace yozilmaydi, chunki unda ulanish parametrlari bor.
    error_log('Oltin Bel: ' . get_class($error) . ': ' . $error->getMessage() . ' @ ' . basename($error->getFile()) . ':' . $error->getLine());
    $status = 503;
    if (strncmp($path, '/api/', 5) === 0) {
        $headers = ['Content-Type' => 'application/json'];
        $body = '{"error":"Сервис временно недоступен."}';
    } else {
        $headers = ['Content-Type' => 'text/html; charset=utf-8'];
        $body = message_page('Сервис временно недоступен', '<p>Обновите страницу немного позже.</p>');
    }
    $headers['Cache-Control'] = 'no-store';
}

http_response_code($status);
header_remove('X-Powered-By');
foreach ($headers + [
    'X-Content-Type-Options' => 'nosniff',
    'Referrer-Policy' => 'strict-origin-when-cross-origin',
    'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' https:; media-src 'self' https:; frame-src https:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'",
] as $name => $value) {
    header($name . ': ' . $value);
}
if ($method !== 'HEAD') {
    echo $body;
}
