<?php
namespace SchoolLive\Core;

class Response {
    private static bool $headerSent = false;

    private static function ensureHeader(): void {
        if (!self::$headerSent) {
            header('Content-Type: application/json');
            self::$headerSent = true;
        }
    }

    public static function json(array $payload, int $status = 200): void {
        self::ensureHeader();
        http_response_code($status);
        echo json_encode($payload);
    }

    public static function success(string $message, $data = null, int $status = 200): void {
        $resp = ['success' => true, 'message' => $message];
        if ($data !== null) { $resp['data'] = $data; }
        self::json($resp, $status);
    }

    public static function error(string $message, int $status, $data = null): void {
        // Every server-side error uses the same public envelope. Controller-supplied
        // exception messages and payloads may contain SQL, credentials or personal data.
        if ($status >= 500) {
            self::serverError($status);
            return;
        }
        $resp = ['success' => false, 'message' => $message];
        if ($data !== null) { $resp['data'] = $data; }
        self::json($resp, $status);
    }

    public static function serverError(int $status = 500, ?\Throwable $exception = null): void {
        $reference = bin2hex(random_bytes(16));
        // Do not copy arbitrary exception messages or request input into this log.
        $type = $exception ? get_class($exception) : 'controller';
        error_log('SchoolLive server error reference=' . $reference . ' status=' . $status . ' type=' . $type);
        self::json([
            'success' => false,
            'message' => 'Internal server error',
            'correlationId' => $reference,
        ], $status);
    }
}
