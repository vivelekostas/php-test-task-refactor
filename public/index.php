<?php

declare(strict_types=1);

use App\DadataController;
use App\Exception\NotFoundException;
use App\Exception\UpstreamException;
use App\Exception\ValidationException;
use App\Infrastructure\CurlHttpClient;
use App\Infrastructure\DadataClient;
use App\Service\DadataService;
use Dotenv\Dotenv;

require_once __DIR__ . '/../vendor/autoload.php';

// Загружаем локальные переменные окружения, если файл существует.
if (file_exists(__DIR__ . '/../.env')) {
    Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
}

// Читаем конфигурацию интеграции с DaData.
$token = (string) (getenv('DADATA_API_KEY') ?: '');
$baseUrl = (string) (getenv('DADATA_API_BASE_URL') ?: 'https://suggestions.dadata.ru/suggestions/api/4_1/rs');
$timeout = (int) (getenv('DADATA_TIMEOUT') ?: 10);
$apiKey = (string) (getenv('APP_API_KEY') ?: '');
$isDebug = isDebugEnabled();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// В debug-режиме логируем старт запроса и минимальный контекст.
debug_log('Incoming request', [
    'method' => $method,
    'uri' => $path,
    'app_env' => getenv('APP_ENV') ?: 'unknown',
    'debug' => $isDebug,
]);

// Публичный health-check endpoint для оркестрации и внешних проверок доступности.
if ($method === 'GET' && $path === '/health') {
    sendJson(200, ['data' => ['status' => 'ok'], 'error' => null]);
    return;
}

// Без API-ключа приложение не может обратиться к DaData.
if ($token === '') {
    sendJson(500, ['data' => null, 'error' => 'DADATA_API_KEY is not configured.']);
    return;
}

// Собираем контроллер и зависимости вручную (минимальный DI).
$controller = new DadataController(
    new DadataService(
        new DadataClient(
            new CurlHttpClient($timeout),
            $baseUrl,
            $token
        )
    )
);

$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

// Защищаем API от неавторизованных запросов по входящему Bearer-токену.
if ($apiKey !== '' && $authHeader !== 'Bearer ' . $apiKey) {
    sendJson(401, ['data' => null, 'error' => 'Unauthorized.']);
    return;
}

// Для POST-запросов принимаем только JSON, чтобы исключить неоднозначный парсинг.
if ($method === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (!str_contains(strtolower($contentType), 'application/json')) {
        sendJson(415, ['data' => null, 'error' => 'Content-Type must be application/json.']);
        return;
    }
}

try {
    $payload = requestPayload();
    debug_log('Resolved request payload', ['path' => $path, 'payload' => $payload]);

    // Маршрутизируем запрос на нужный метод контроллера.
    if ($method === 'POST' && $path === '/inn') {
        sendJson(200, $controller->inn($payload));
        return;
    }

    if ($method === 'POST' && $path === '/bank') {
        sendJson(200, $controller->bank($payload));
        return;
    }

    if ($method === 'POST' && $path === '/country') {
        sendJson(200, $controller->country($payload));
        return;
    }

    if ($method === 'POST' && $path === '/address') {
        sendJson(200, $controller->address($payload));
        return;
    }

    sendJson(404, ['data' => null, 'error' => 'Route not found.']);
} catch (ValidationException $exception) {
    // Ошибка валидации входных данных клиента.
    debug_log('Validation error', ['message' => $exception->getMessage()]);
    sendJson(400, ['data' => null, 'error' => $exception->getMessage()]);
} catch (NotFoundException $exception) {
    // Корректный запрос, но сущность в DaData не найдена.
    debug_log('Entity not found', ['message' => $exception->getMessage()]);
    sendJson(404, ['data' => null, 'error' => $exception->getMessage()]);
} catch (UpstreamException $exception) {
    // Внешний сервис недоступен или вернул некорректный ответ.
    debug_log('Upstream error', ['message' => $exception->getMessage()]);
    sendJson(502, ['data' => null, 'error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    // Любая непредвиденная ошибка внутри приложения.
    debug_log('Unhandled exception', [
        'message' => $exception->getMessage(),
        'trace' => $exception->getTraceAsString(),
    ]);
    sendJson(500, ['data' => null, 'error' => 'Internal server error.']);
}

/**
 * Собирает входные данные запроса из query string и JSON body в единый payload.
 *
 * @return array<string, mixed>
 */
function requestPayload(): array
{
    // Ограничиваем размер тела запроса для защиты от лишней нагрузки.
    $maxBytes = 64 * 1024;

    // Пытаемся прочитать JSON-тело запроса.
    $stream = fopen('php://input', 'rb');
    if ($stream === false) {
        throw new ValidationException('Request body cannot be read.');
    }
    $rawInput = stream_get_contents($stream, $maxBytes + 1);
    fclose($stream);

    if (!is_string($rawInput)) {
        throw new ValidationException('Request body cannot be read.');
    }

    if (strlen($rawInput) > $maxBytes) {
        throw new ValidationException('Request body is too large. Max size is 64KB.');
    }

    $jsonPayload = trim($rawInput) !== '' ? json_decode($rawInput, true) : [];

    // Если JSON невалидный, используем пустой массив как fallback.
    if (!is_array($jsonPayload)) {
        $jsonPayload = [];
    }

    // Объединяем query-параметры и JSON-тело в единый payload.
    return array_merge($_GET, $jsonPayload);
}

/**
 * Отдает JSON-ответ с нужным HTTP-статусом в едином формате API.
 *
 * @param array<string, mixed> $body
 */
function sendJson(int $statusCode, array $body): void
{
    // Выставляем статус и всегда отвечаем в JSON.
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    // Базовые security-заголовки защищают ответ от MIME sniffing и встраивания в iframe.
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    // Не раскрываем лишнюю техническую информацию о runtime.
    header_remove('X-Powered-By');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

/**
 * Проверяет, включен ли debug-режим по переменной APP_DEBUG.
 */
function isDebugEnabled(): bool
{
    // Во время CLI-запусков (например, unit/integration тестов) шум в stderr мешает проверкам.
    if (PHP_SAPI === 'cli') {
        return false;
    }

    $rawValue = strtolower(trim((string) (getenv('APP_DEBUG') ?: '')));

    return in_array($rawValue, ['1', 'true', 'yes', 'on'], true);
}

/**
 * Пишет структурированный debug-лог в stderr контейнера, не ломая JSON-ответ API.
 *
 * @param array<string, mixed> $context
 */
function debug_log(string $message, array $context = []): void
{
    if (!isDebugEnabled()) {
        return;
    }

    $record = [
        'ts' => date(DATE_ATOM),
        'message' => $message,
        'context' => $context,
    ];

    $encoded = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    file_put_contents('php://stderr', '[debug] ' . ($encoded ?: $message) . PHP_EOL);
}
