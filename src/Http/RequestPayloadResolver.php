<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\ValidationException;

final class RequestPayloadResolver
{
    /**
     * Собирает единый payload из query-параметров и JSON-тела.
     *
     * Бизнес-смысл: контроллеры получают один источник входных данных, а не зависят
     * от того, пришел параметр в URL или в body. Это уменьшает дублирование в endpoint-ах.
     *
     * @param array<string, mixed> $queryParams
     * @return array<string, mixed>
     */
    public static function resolve(array $queryParams): array
    {
        $maxBytes = 64 * 1024;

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
        if (!is_array($jsonPayload)) {
            $jsonPayload = [];
        }

        return array_merge($queryParams, $jsonPayload);
    }
}
