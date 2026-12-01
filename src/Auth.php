<?php
declare(strict_types=1);

namespace Cms;

use PDO;

final class Auth
{
    public function __construct(private readonly PDO $db)
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name(Config::local() ? 'cms_dev' : '__Host-cms');
        session_set_cookie_params([
            'path' => '/', 'secure' => !Config::local(), 'httponly' => true, 'samesite' => 'Lax',
        ]);
        session_start();
        if (isset($_SESSION['actor']) && (time() - ($_SESSION['seen'] ?? 0) > 1800
            || time() - ($_SESSION['issued'] ?? 0) > 28800)) {
            $this->reset();
        }
        $_SESSION['seen'] = time();
    }

    public function actor(): ?int
    {
        return $_SESSION['actor'] ?? null;
    }

    public function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public function checkToken(): void
    {
        if (!hash_equals($this->token(), Http::field('csrf'))) {
            Http::error(403, 'Invalid request token.');
        }
    }

    public function login(string $email, string $password, string $address): bool
    {
        if (strlen($email) > 254 || strlen($password) > 1024
            || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $window = intdiv(time(), 900);
            $increment = $this->db->prepare(
                'INSERT INTO login_limits (bucket, window_start, hits) VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE hits = IF(window_start = ?, LEAST(hits + 1, 1000), 1), window_start = ?'
            );
            $read = $this->db->prepare('SELECT hits FROM login_limits WHERE bucket = ?');
            $allowed = true;
            foreach (['address:' . $address => 30, 'account:' . $email => 10] as $identifier => $limit) {
                $bucket = hash('sha256', $identifier, true);
                $increment->execute([$bucket, $window, $window, $window]);
                $read->execute([$bucket]);
                if ((int) $read->fetchColumn() > $limit) {
                    $allowed = false;
                    break;
                }
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }

        if (!$allowed) {
            Http::error(429, 'Too many sign-in attempts. Try again later.');
        }

        $query = $this->db->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $query->execute([$email]);
        $user = $query->fetch();
        $hash = $user['password_hash'] ?? '$argon2id$v=19$m=65536,t=4,p=1$AAAAAAAAAAAAAAAAAAAAAA$AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA';
        if (!password_verify($password, $hash) || !$user) {
            return false;
        }
        if (password_needs_rehash($hash, PASSWORD_ARGON2ID)) {
            $update = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND password_hash = ?');
            $update->execute([password_hash($password, PASSWORD_ARGON2ID), $user['id'], $hash]);
        }
        $this->reset();
        $_SESSION['actor'] = (int) $user['id'];
        $_SESSION['issued'] = $_SESSION['seen'] = time();
        return true;
    }

    public function reset(): void
    {
        $_SESSION = [];
        if (!session_regenerate_id(true)) {
            Http::error(503, 'Could not refresh the session.');
        }
    }
}
