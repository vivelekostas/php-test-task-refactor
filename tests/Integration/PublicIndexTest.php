<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class PublicIndexTest extends TestCase
{
    /**
     * Проверяет, что публичный health-check доступен без API-ключей и авторизации.
     */
    #[RunInSeparateProcess]
    public function testHealthEndpointReturns200Json(): void
    {
        putenv('DADATA_API_KEY=');
        putenv('APP_API_KEY=');
        putenv('APP_DEBUG=false');

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/health';
        $_GET = [];

        ob_start();
        require __DIR__ . '/../../public/index.php';
        $output = (string) ob_get_clean();

        self::assertSame(200, http_response_code());
        self::assertStringContainsString('"status":"ok"', $output);
    }

    /**
     * Проверяет, что неизвестный маршрут возвращает бизнес-ошибку 404 в JSON-формате.
     */
    #[RunInSeparateProcess]
    public function testUnknownRouteReturns404Json(): void
    {
        putenv('DADATA_API_KEY=test-token');
        putenv('APP_API_KEY=');
        putenv('APP_DEBUG=false');

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/unknown';
        $_GET = [];

        ob_start();
        require __DIR__ . '/../../public/index.php';
        $output = (string) ob_get_clean();

        self::assertSame(404, http_response_code());
        self::assertStringContainsString('"error":"Route not found."', $output);
    }

    /**
     * Проверяет, что ошибка валидации входных данных возвращается как 400 с понятным сообщением.
     */
    #[RunInSeparateProcess]
    public function testValidationErrorReturns400Json(): void
    {
        putenv('DADATA_API_KEY=test-token');
        putenv('APP_API_KEY=');
        putenv('APP_DEBUG=false');

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/inn';
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $_GET = ['inn' => 'invalid-value'];

        ob_start();
        require __DIR__ . '/../../public/index.php';
        $output = (string) ob_get_clean();

        self::assertSame(400, http_response_code());
        self::assertStringContainsString('"error":"INN must contain 10 or 12 digits."', $output);
    }

    /**
     * Проверяет, что при включенном APP_API_KEY запрос без Bearer-токена отклоняется с 401.
     */
    #[RunInSeparateProcess]
    public function testUnauthorizedReturns401Json(): void
    {
        putenv('DADATA_API_KEY=test-token');
        putenv('APP_API_KEY=secret-key');
        putenv('APP_DEBUG=false');

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/inn';
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer wrong-key';
        $_GET = ['inn' => '7707083893'];

        ob_start();
        require __DIR__ . '/../../public/index.php';
        $output = (string) ob_get_clean();

        self::assertSame(401, http_response_code());
        self::assertStringContainsString('"error":"Unauthorized."', $output);
    }

    /**
     * Проверяет, что POST-запросы без application/json отклоняются с 415.
     */
    #[RunInSeparateProcess]
    public function testUnsupportedContentTypeReturns415Json(): void
    {
        putenv('DADATA_API_KEY=test-token');
        putenv('APP_API_KEY=');
        putenv('APP_DEBUG=false');

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/inn';
        $_SERVER['CONTENT_TYPE'] = 'text/plain';
        $_GET = ['inn' => '7707083893'];

        ob_start();
        require __DIR__ . '/../../public/index.php';
        $output = (string) ob_get_clean();

        self::assertSame(415, http_response_code());
        self::assertStringContainsString('"error":"Content-Type must be application/json."', $output);
    }
}
