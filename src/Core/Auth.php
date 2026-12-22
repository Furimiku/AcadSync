<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $overrideUser = null;

    /**
     * @param array<string, mixed>|null $user
     */
    public static function setTestUser(?array $user): void
    {
        self::$overrideUser = $user;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$overrideUser !== null) {
            return self::$overrideUser;
        }
        Session::start();
        return $_SESSION['auth_user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user !== null ? (int) $user['id'] : null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role'] ?? '') === 'admin';
    }

    public static function attempt(string $email, string $password): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id, name, email, password, role, is_active FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([trim($email)]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !(bool) $user['is_active'] || ($user['role'] ?? '') !== 'admin') {
            return false;
        }

        if (!password_verify($password, (string) $user['password'])) {
            return false;
        }

        Session::start();
        if (PHP_SAPI !== 'cli') {
            session_regenerate_id(true);
        }
        $_SESSION['auth_user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        return true;
    }

    public static function logout(): void
    {
        Session::start();
        unset($_SESSION['auth_user']);
        if (PHP_SAPI !== 'cli') {
            session_regenerate_id(true);
        }
    }

    public static function requireAuth(): void
    {
        if (!self::check()) {
            if (self::expectsJson()) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Authentication required.']);
                exit;
            }
            Session::flash('error', 'Please sign in to continue.');
            header('Location: ' . View::url('/login'));
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireAuth();
        if (!self::isAdmin()) {
            if (self::expectsJson()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Administrator access required.']);
                exit;
            }
            http_response_code(403);
            View::render('errors/403', ['title' => 'Access Denied']);
            exit;
        }
    }

    public static function requireCsrf(): void
    {
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!Session::verifyCsrf(is_string($token) ? $token : null)) {
            if (self::expectsJson()) {
                http_response_code(419);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Invalid or expired CSRF token.']);
                exit;
            }
            http_response_code(419);
            Session::flash('error', 'Your session form token expired. Please try again.');
            $referer = $_SERVER['HTTP_REFERER'] ?? View::url('/');
            header('Location: ' . $referer);
            exit;
        }
    }

    private static function expectsJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return str_contains($accept, 'application/json') || strtolower($xhr) === 'xmlhttprequest';
    }
}
