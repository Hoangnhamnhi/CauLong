<?php
// ============================================================
// RUNTIME HELPERS - MÔI TRƯỜNG CLOUD (VERCEL) & MYSQL SESSION
// Giữ nguyên tương thích 100% với XAMPP local
// ============================================================

/**
 * Đọc biến môi trường (ưu tiên getenv / $_ENV / $_SERVER), trả về mặc định nếu rỗng.
 */
function envOrDefault($key, $default = '') {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return $_SERVER[$key];
    }
    return $default;
}

/**
 * Tạo mảng PDO options chuẩn cho MySQL (hỗ trợ SSL khi chạy trên Cloud DB).
 */
function buildMysqlPdoOptions($multiStatements = false) {
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ];
    if ($multiStatements) {
        $options[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = true;
    }

    $useSsl = strtolower((string) envOrDefault('DB_SSL', ''));
    if (in_array($useSsl, ['1', 'true', 'yes', 'required'], true)) {
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        $sslCa = envOrDefault('DB_SSL_CA', '');
        if ($sslCa !== '') {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        }
    }

    return $options;
}

/**
 * Lưu PHP Session vào bảng MySQL để hoạt động ổn định trên môi trường Serverless (Vercel).
 */
class DbSessionHandler implements SessionHandlerInterface {
    /** @var callable */
    private $dbProvider;
    private $tableReady = false;

    public function __construct(callable $dbProvider) {
        $this->dbProvider = $dbProvider;
    }

    private function db() {
        $pdo = call_user_func($this->dbProvider);
        if (!$this->tableReady) {
            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS php_sessions (
                    id VARCHAR(128) PRIMARY KEY,
                    data MEDIUMTEXT NOT NULL,
                    updated_at INT UNSIGNED NOT NULL,
                    INDEX idx_updated_at (updated_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            $this->tableReady = true;
        }
        return $pdo;
    }

    public function open($path, $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read($id): string|false {
        try {
            $stmt = $this->db()->prepare("SELECT data FROM php_sessions WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            return $row ? (string) $row['data'] : '';
        } catch (Throwable $e) {
            return '';
        }
    }

    public function write($id, $data): bool {
        try {
            $stmt = $this->db()->prepare(
                "INSERT INTO php_sessions (id, data, updated_at) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)"
            );
            return $stmt->execute([$id, $data, time()]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function destroy($id): bool {
        try {
            $stmt = $this->db()->prepare("DELETE FROM php_sessions WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function gc($max_lifetime): int|false {
        try {
            $stmt = $this->db()->prepare("DELETE FROM php_sessions WHERE updated_at < ?");
            $stmt->execute([time() - (int) $max_lifetime]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            return false;
        }
    }
}

/**
 * Khởi tạo session: dùng MySQL Session khi chạy trên Vercel/Cloud, dùng file session mặc định khi chạy local.
 */
function initAppSession(callable $dbProvider) {
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    $useDbSession = envOrDefault('VERCEL', '') !== '' || envOrDefault('DB_SESSION', '') === '1';
    if ($useDbSession) {
        $handler = new DbSessionHandler($dbProvider);
        session_set_save_handler($handler, true);
    }

    session_start();
}
