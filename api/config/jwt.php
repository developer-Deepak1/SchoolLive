<?php
$key = getenv('JWT_SECRET');
if ($key === false || strlen($key) < 32) {
    throw new RuntimeException('JWT_SECRET must contain at least 32 bytes');
}
return [
    'secret_key' => $key,
    'algorithm' => 'HS256',
    'access_token_expiry' => 900,
    'refresh_token_expiry' => 30 * 24 * 60 * 60
];
