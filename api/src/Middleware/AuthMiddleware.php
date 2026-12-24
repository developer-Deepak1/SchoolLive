<?php
namespace SchoolLive\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use SchoolLive\Models\UserModel;
use SchoolLive\Modules\Authentication\SessionSecurity;

class AuthMiddleware {
    private static function config(): array {
        return require __DIR__ . '/../../config/jwt.php';
    }

    public static function authenticate() {
        unset($GLOBALS['current_user']);
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? $_SERVER['Authorization'] ?? '';
        if (!$header && function_exists('getallheaders')) {
            foreach (getallheaders() ?: [] as $name => $value) {
                if (strcasecmp($name, 'Authorization') === 0) { $header = $value; break; }
            }
        }
        if (!preg_match('/^Bearer\s+([^\s]+)$/i', $header, $matches)) {
            return self::unauthorized();
        }
        $claims = self::decode($matches[1], 'access');
        if (!$claims || !self::accountStillValid($claims)) return self::unauthorized();
        $GLOBALS['current_user'] = $claims;
        return true;
    }

    public static function handle() { return self::authenticate(); }
    public static function getCurrentUser() { return $GLOBALS['current_user'] ?? null; }

    public static function requireRole($requiredRoles) {
        $user = self::getCurrentUser();
        if ($user && in_array($user['role'], (array)$requiredRoles, true)) return true;
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Forbidden']);
        return false;
    }

    private static function unauthorized(): bool {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired credentials']);
        return false;
    }

    // Fingerprint invalidates existing sessions on password reset/change without exposing a password hash.
    public static function accountVersion(array $user): string {
        return hash_hmac('sha256', $user['PasswordHash'], self::config()['secret_key']);
    }

    public static function accountMatches(array $claims, array $user): bool {
        return (int)($user['IsActive'] ?? 0) === 1
            && (int)($user['UserID'] ?? 0) === (int)$claims['id']
            && ($user['RoleName'] ?? null) === $claims['role']
            && (int)($user['SchoolID'] ?? 0) === (int)($claims['school_id'] ?? 0)
            && ($claims['role'] === 'super_admin' || ((int)$user['SchoolID'] > 0 && (int)($user['SchoolActive'] ?? 0) === 1))
            && !empty($user['PasswordHash'])
            && hash_equals(self::accountVersion($user), $claims['account_version'] ?? '');
    }

    private static function accountStillValid(array $claims): bool {
        $model = new UserModel();
        $user = $model->findAuthById($claims['id']);
        $security = new SessionSecurity($model->getPdo());
        return $user && self::accountMatches($claims, $user)
            && (bool)($claims['first_login'] ?? false) === ((int)$user['IsFirstLogin'] === 1)
            && !empty($claims['session_id']) && $security->valid((int)$claims['id'],$claims['session_id'],time())
            && !$security->temporaryExpired((int)$claims['id'],time());
    }

    // Kept public for focused token validation tests without database access.
    public static function decode($token, string $type) {
        $config = self::config();
        if (!is_string($token) || !in_array($type, ['access', 'refresh'], true)) return false;
        try {
            $decoded = JWT::decode($token, new Key($config['secret_key'], $config['algorithm']));
            if (($decoded->iss ?? null) !== 'SchoolLive' || ($decoded->type ?? null) !== $type
                || !isset($decoded->iat, $decoded->exp, $decoded->data)
                || !is_object($decoded->data)) return false;
            $claims = (array)$decoded->data;
            if ((int)($claims['id'] ?? 0) <= 0
                || !in_array($claims['role'] ?? null, ['super_admin', 'client_admin', 'teacher', 'student'], true)
                || !is_string($claims['account_version'] ?? null)) return false;
            if ($claims['role'] !== 'super_admin' && (int)($claims['school_id'] ?? 0) <= 0) return false;
            return $claims;
        } catch (\Exception $e) {
            return false;
        }
    }

    private static function issue(array $claims, string $type, int $expiry): string {
        $config = self::config();
        return JWT::encode([
            'iss' => 'SchoolLive', 'iat' => time(), 'exp' => $expiry,
            'type' => $type, 'jti' => bin2hex(random_bytes(16)), 'data' => $claims
        ], $config['secret_key'], $config['algorithm']);
    }

    public static function generateToken($userData, $expirationTime = null) {
        return self::issue($userData, 'access', $expirationTime ?? time() + self::config()['access_token_expiry']);
    }

    public static function generateRefreshToken($userData) {
        return self::issue($userData, 'refresh', time() + self::config()['refresh_token_expiry']);
    }

    public static function validateRefreshToken($token) {
        return self::decode($token, 'refresh');
    }
}
