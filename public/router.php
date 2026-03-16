<?php

declare(strict_types=1);

// Определяем путь запроса и потенциальный путь к статическому файлу.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

// Если запрошен существующий статический файл, отдаем его встроенным сервером.
if ($path !== '/' && is_file($file)) {
    return false;
}

// Все остальные запросы передаем в основной HTTP-entrypoint.
require __DIR__ . '/index.php';
