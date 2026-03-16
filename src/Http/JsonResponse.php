<?php

declare(strict_types=1);

namespace App\Http;

final class JsonResponse
{
    /**
     * Отдает ответ в едином API-формате и добавляет базовые security-заголовки.
     *
     * Бизнес-смысл: все endpoint-ы должны отвечать одинаково (`data`/`error`),
     * чтобы клиентам не требовалась отдельная обработка для каждого маршрута.
     *
     * @param array<string, mixed> $body
     */
    public static function send(int $statusCode, array $body): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header_remove('X-Powered-By');

        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
