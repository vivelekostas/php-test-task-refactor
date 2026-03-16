<?php

declare(strict_types=1);

namespace App\Http;

use App\DadataController;

final class Router
{
    /**
     * @var array<string, callable(array<string, mixed>): array<string, mixed>>
     */
    private array $postRoutes;

    /**
     * Регистрирует бизнес-маршруты API и связывает их с методами контроллера.
     *
     * Бизнес-смысл: хранить карту маршрутов в одном месте, чтобы добавлять новые
     * endpoint-ы без роста условных блоков в HTTP entrypoint.
     */
    public function __construct(DadataController $controller)
    {
        $this->postRoutes = [
            '/inn' => static fn(array $payload): array => $controller->inn($payload),
            '/bank' => static fn(array $payload): array => $controller->bank($payload),
            '/country' => static fn(array $payload): array => $controller->country($payload),
            '/address' => static fn(array $payload): array => $controller->address($payload),
        ];
    }

    /**
     * Выполняет маршрутизацию запроса и возвращает payload ответа.
     *
     * Бизнес-смысл: неизвестный маршрут или неподдерживаемый метод не считаются
     * исключением, а возвращают `null`, чтобы entrypoint централизованно отдал 404.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>|null
     */
    public function dispatch(string $method, string $path, array $payload): ?array
    {
        if ($method !== 'POST') {
            return null;
        }

        $handler = $this->postRoutes[$path] ?? null;
        if ($handler === null) {
            return null;
        }

        return $handler($payload);
    }
}
