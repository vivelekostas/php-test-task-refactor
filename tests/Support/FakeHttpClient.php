<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Contracts\HttpClientInterface;

final class FakeHttpClient implements HttpClientInterface
{
    /** @var list<array{method:string,url:string,headers:array<string,string>,payload:array<string,mixed>|null}> */
    public array $requests = [];

    /** @var array{status:int,body:string} */
    private array $nextResponse;

    /**
     * Поднимает фейковый HTTP-клиент с заранее заданным ответом для тестового сценария.
     */
    public function __construct(
        int $status = 200,
        string $body = '{"suggestions":[]}'
    ) {
        $this->nextResponse = ['status' => $status, 'body' => $body];
    }

    /**
     * Позволяет тесту поменять следующий ответ, чтобы проверить разные ветки бизнес-логики.
     */
    public function setNextResponse(int $status, string $body): void
    {
        $this->nextResponse = ['status' => $status, 'body' => $body];
    }

    /**
     * Эмулирует HTTP-запрос: сохраняет параметры вызова и возвращает заранее подготовленный ответ.
     */
    public function request(string $method, string $url, array $headers = [], ?array $payload = null): array
    {
        $this->requests[] = [
            'method' => $method,
            'url' => $url,
            'headers' => $headers,
            'payload' => $payload,
        ];

        return $this->nextResponse;
    }
}
