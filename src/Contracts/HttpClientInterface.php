<?php

declare(strict_types=1);

namespace App\Contracts;

interface HttpClientInterface
{
    /**
     * Отправляет HTTP-запрос к внешнему сервису и возвращает статус и тело ответа.
     *
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $payload
     *
     * @return array{status:int, body:string}
     */
    public function request(string $method, string $url, array $headers = [], ?array $payload = null): array;
}
