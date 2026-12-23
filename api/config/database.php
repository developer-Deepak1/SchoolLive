<?php
// Required settings are supplied by the hosting environment, never source control.
$required = static function ($name) {
    $value = getenv($name);
    if ($value === false || $value === '') {
        throw new RuntimeException('Missing required database configuration');
    }
    return $value;
};
return [
    'host' => $required('DB_HOST'),
    'port' => getenv('DB_PORT') ?: '3306',
    'db_name' => $required('DB_NAME'),
    'username' => $required('DB_USER'),
    'password' => $required('DB_PASSWORD'),
    'charset' => 'utf8mb4'
];
