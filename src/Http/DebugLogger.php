<?php

declare(strict_types=1);

namespace App\Http;

final class DebugLogger
{
    public function __construct(
        private readonly bool $enabled
    ) {
    }

    /**
     * Пишет структурированные debug-записи в stderr.
     *
     * Бизнес-смысл: логирование не должно ломать JSON-ответ API и должно быть
     * отключаемым в production через переменную окружения.
     *
     * @param array<string, mixed> $context
     */
    public function log(string $message, array $context = []): void
    {
        if (!$this->enabled) {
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

    /**
     * Определяет, включен ли debug-режим по APP_DEBUG.
     *
     * Бизнес-смысл: во время CLI-запусков (например, тестов) debug-лог отключается,
     * чтобы не засорять вывод и не влиять на проверки ответов.
     */
    public static function isEnabledFromEnv(): bool
    {
        if (PHP_SAPI === 'cli') {
            return false;
        }

        $rawValue = strtolower(trim((string) (getenv('APP_DEBUG') ?: '')));

        return in_array($rawValue, ['1', 'true', 'yes', 'on'], true);
    }
}
