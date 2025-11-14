<?php
declare(strict_types=1);

namespace Config;

use Config\Database;
use PDO;

class Auth {
    public static function requireApiKey(): void {
        $headers = getallheaders_safe();
        $key = $headers['X-API-Key'] ?? $headers['x-api-key'] ?? null;
        if (!$key) {
            send_json(['error' => 'API key required'], 401);
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id, api_key_hash, is_active FROM api_keys WHERE is_active = 1');
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            if (password_verify($key, $row['api_key_hash'])) {
                return;
            }
        }

        send_json(['error' => 'Invalid API key'], 401);
    }
}

function getallheaders_safe(): array {
    if (function_exists('getallheaders')) {
        return getallheaders();
    }
    $headers = [];
    foreach ($_SERVER as $name => $value) {
        if (substr($name, 0, 5) === 'HTTP_') {
            $header = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
            $headers[$header] = $value;
        }
    }
    return $headers;
}

function send_json($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
