<?php

declare(strict_types=1);

namespace App\Http;

final class JsonContentTypeGuard
{
    /**
     * Проверяет, что POST-запросы приходят с JSON Content-Type.
     *
     * Бизнес-смысл: сервис принимает единый формат входа для POST endpoint-ов,
     * чтобы исключить неоднозначный парсинг тела запроса.
     */
    public static function isSatisfied(string $method, string $contentType): bool
    {
        if ($method !== 'POST') {
            return true;
        }

        return str_contains(strtolower($contentType), 'application/json');
    }
}
