<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exception\NotFoundException;
use App\Exception\UpstreamException;
use App\Infrastructure\DadataClient;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeHttpClient;

final class DadataClientTest extends TestCase
{
    /**
     * Проверяет, что клиент возвращает data первой подсказки компании по ИНН.
     */
    public function testFindCompanyByInnReturnsFirstSuggestionData(): void
    {
        $http = new FakeHttpClient(
            200,
            '{"suggestions":[{"value":"foo","data":{"inn":"1234567890","name":"Acme"}}]}'
        );

        $client = new DadataClient($http, 'https://example.local/rs', 'token-value');
        $result = $client->findCompanyByInn('1234567890');

        self::assertSame('1234567890', $result['inn']);
        self::assertSame('https://example.local/rs/findById/party', $http->requests[0]['url']);
    }

    /**
     * Проверяет бизнес-правило: если подсказок нет, клиент должен вернуть ошибку "не найдено".
     */
    public function testSearchCountryThrowsWhenNotFound(): void
    {
        $http = new FakeHttpClient(200, '{"suggestions":[]}');
        $client = new DadataClient($http, 'https://example.local/rs', 'token-value');

        $this->expectException(NotFoundException::class);
        $client->searchCountry('Atlantis');
    }

    /**
     * Проверяет обработку ошибок внешнего API: ответ 4xx/5xx маппится в UpstreamException.
     */
    public function testThrowsUpstreamExceptionOnErrorStatus(): void
    {
        $http = new FakeHttpClient(500, '{"message":"error"}');
        $client = new DadataClient($http, 'https://example.local/rs', 'token-value');

        $this->expectException(UpstreamException::class);
        $client->findBankByBic('044525225');
    }
}
