<?php

declare(strict_types=1);

use App\DadataController;
use App\Exception\NotFoundException;
use App\Exception\UpstreamException;
use App\Exception\ValidationException;
use App\Http\ApiKeyGuard;
use App\Http\DebugLogger;
use App\Http\JsonContentTypeGuard;
use App\Http\JsonResponse;
use App\Http\RequestPayloadResolver;
use App\Http\Router;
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
$isDebug = DebugLogger::isEnabledFromEnv();
$logger = new DebugLogger($isDebug);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// В debug-режиме логируем старт запроса и минимальный контекст.
$logger->log('Incoming request', [
    'method' => $method,
    'uri' => $path,
    'app_env' => getenv('APP_ENV') ?: 'unknown',
    'debug' => $isDebug,
]);

// Публичный health-check endpoint для оркестрации и внешних проверок доступности.
if ($method === 'GET' && $path === '/health') {
    JsonResponse::send(200, ['data' => ['status' => 'ok'], 'error' => null]);
    return;
}

// Без API-ключа приложение не может обратиться к DaData.
if ($token === '') {
    JsonResponse::send(500, ['data' => null, 'error' => 'DADATA_API_KEY is not configured.']);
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
$router = new Router($controller);

$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

// Защищаем API от неавторизованных запросов по входящему Bearer-токену.
if (!ApiKeyGuard::isAuthorized($apiKey, $authHeader)) {
    JsonResponse::send(401, ['data' => null, 'error' => 'Unauthorized.']);
    return;
}

// Для POST-запросов принимаем только JSON, чтобы исключить неоднозначный парсинг.
if (!JsonContentTypeGuard::isSatisfied($method, $_SERVER['CONTENT_TYPE'] ?? '')) {
    JsonResponse::send(415, ['data' => null, 'error' => 'Content-Type must be application/json.']);
    return;
}

try {
    $payload = RequestPayloadResolver::resolve($_GET);
    $logger->log('Resolved request payload', ['path' => $path, 'payload' => $payload]);

    $response = $router->dispatch($method, $path, $payload);
    if ($response !== null) {
        JsonResponse::send(200, $response);
        return;
    }

    JsonResponse::send(404, ['data' => null, 'error' => 'Route not found.']);
} catch (ValidationException $exception) {
    // Ошибка валидации входных данных клиента.
    $logger->log('Validation error', ['message' => $exception->getMessage()]);
    JsonResponse::send(400, ['data' => null, 'error' => $exception->getMessage()]);
} catch (NotFoundException $exception) {
    // Корректный запрос, но сущность в DaData не найдена.
    $logger->log('Entity not found', ['message' => $exception->getMessage()]);
    JsonResponse::send(404, ['data' => null, 'error' => $exception->getMessage()]);
} catch (UpstreamException $exception) {
    // Внешний сервис недоступен или вернул некорректный ответ.
    $logger->log('Upstream error', ['message' => $exception->getMessage()]);
    JsonResponse::send(502, ['data' => null, 'error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    // Любая непредвиденная ошибка внутри приложения.
    $logger->log('Unhandled exception', [
        'message' => $exception->getMessage(),
        'trace' => $exception->getTraceAsString(),
    ]);
    JsonResponse::send(500, ['data' => null, 'error' => 'Internal server error.']);
}
