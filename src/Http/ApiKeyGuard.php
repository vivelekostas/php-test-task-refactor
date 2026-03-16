<?php

declare(strict_types=1);

namespace App\Http;

final class ApiKeyGuard
{
    /**
     * Проверяет авторизацию по входящему Bearer-токену.
     *
     * Бизнес-смысл: если APP_API_KEY не задан, endpoint-ы доступны без авторизации;
     * если задан — каждый запрос должен быть подтвержден этим ключом.
     */
    public static function isAuthorized(string $configuredApiKey, string $authorizationHeader): bool
    {
        if ($configuredApiKey === '') {
            return true;
        }

        return $authorizationHeader === 'Bearer ' . $configuredApiKey;
    }
}
