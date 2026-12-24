<?php
declare(strict_types=1);

final class Store
{
    private PDO $db;
    private string $uploads;

    public function __construct(array $config, string $uploads)
    {
        $this->uploads = $uploads;
        $this->db = new PDO(
            'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4' . (empty($config['db_port']) ? '' : ';port=' . $config['db_port']),
            $config['db_user'],
            $config['db_password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 5]
        );
    }

    /** Birinchi so'rovda jadvallar bo'lmasa, schema.sql ni o'zi qo'llaydi. */
    public function install(): void
    {
        foreach (array_filter(array_map('trim', explode(';', file_get_contents(dirname(__DIR__) . '/schema.sql')))) as $sql) {
            $this->db->exec($sql);
        }
    }

    private function run(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    /** @return array{settings: array, items: array} */
    public function content(): array
    {
        $data = site_data();
        $settings = $data['defaults'];
        $items = array_column($data['seeds'], null, 'id');
        foreach ($this->run('SELECT id, kind, data FROM content')->fetchAll() as $row) {
            $item = json_decode($row['data'], true, 64, JSON_THROW_ON_ERROR);
            if ($row['kind'] === 'settings') {
                $settings = array_merge($settings, $item);
            } elseif (!empty($item['deleted'])) {
                unset($items[$row['id']]);
            } else {
                $items[$row['id']] = ['id' => $row['id'], 'kind' => $row['kind']] + $item;
            }
        }
        foreach ($data['oldSeo'] as $key => $old) {
            if ($settings[$key] === $old) {
                $settings[$key] = $data['defaults'][$key];
            }
        }
        $items = array_values($items);
        $collator = class_exists('Collator') ? new Collator('ru') : null;
        usort($items, static fn (array $a, array $b): int => $a['order'] <=> $b['order']
            ?: ($collator ? $collator->compare($a['title'], $b['title']) : strcmp($a['title'], $b['title'])));
        return ['settings' => $settings, 'items' => $items];
    }

    public function write(string $id, string $kind, array $data): void
    {
        $this->run(
            'INSERT INTO content (id, kind, data) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE kind = VALUES(kind), data = VALUES(data)',
            [$id, $kind, to_json($data)]
        );
    }

    public function addBooking(string $id, string $createdAt, string $status, array $data): void
    {
        $this->run(
            'INSERT INTO booking (id, created_at, status, data, bitrix, telegram) VALUES (?, ?, ?, ?, ?, ?)',
            [$id, $createdAt, $status, to_json($data), 'Ожидает отправки', 'Ожидает отправки']
        );
    }

    public function delivery(string $id, string $bitrix, string $telegram): void
    {
        $this->run('UPDATE booking SET bitrix = ?, telegram = ? WHERE id = ?', [$bitrix, $telegram, $id]);
    }

    /** 50 tadan sahifa; 51-qator keyingi sahifa borligini bildiradi. */
    public function bookings(int $offset): array
    {
        return $this->run('SELECT * FROM booking ORDER BY created_at DESC, id DESC LIMIT 51 OFFSET ' . $offset)->fetchAll();
    }

    public function status(string $id, string $status): void
    {
        $this->run('UPDATE booking SET status = ? WHERE id = ?', [$status, $id]);
    }

    public function limit(string $key, int $max, int $seconds): bool
    {
        $id = hash('sha256', $key);
        $now = time();
        // hits birinchi hisoblanadi: MySQL tayinlashlarni chapdan o'ngga bajaradi.
        $this->run(
            'INSERT INTO rate_limit (id, hits, expires_at) VALUES (?, 1, ?)
             ON DUPLICATE KEY UPDATE hits = IF(expires_at <= ?, 1, hits + 1), expires_at = IF(expires_at <= ?, VALUES(expires_at), expires_at)',
            [$id, $now + $seconds, $now, $now]
        );
        $hits = (int) $this->run('SELECT hits FROM rate_limit WHERE id = ?', [$id])->fetchColumn();
        if (random_int(1, 50) === 1) {
            $this->run('DELETE FROM rate_limit WHERE expires_at <= ?', [$now]);
        }
        return $hits <= $max;
    }

    public function putFile(string $name, string $temporary): void
    {
        if (!is_dir($this->uploads) || !move_uploaded_file($temporary, $this->uploads . '/' . $name)) {
            throw new RuntimeException('Upload could not be stored');
        }
        chmod($this->uploads . '/' . $name, 0644);
    }
}
