<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Contracts\DadataClientInterface;
use App\Contracts\HttpClientInterface;
use App\Exception\NotFoundException;
use App\Exception\UpstreamException;

final class DadataClient implements DadataClientInterface
{
    /**
     * Инициализирует клиент DaData с транспортом, базовым URL и API-токеном.
     */
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUrl,
        private readonly string $token
    ) {
    }

    /**
     * Запрашивает карточку компании по ИНН и возвращает данные первой найденной записи.
     *
     * @return array<string, mixed>
     */
    public function findCompanyByInn(string $inn): array
    {
        $result = $this->post('/findById/party', ['query' => $inn, 'branch_type' => 'MAIN']);

        return $this->getFirstSuggestionData($result, 'Company is not found.');
    }

    /**
     * Запрашивает карточку банка по БИК и возвращает данные первой найденной записи.
     *
     * @return array<string, mixed>
     */
    public function findBankByBic(string $bic): array
    {
        $result = $this->post('/suggest/bank', ['query' => $bic]);

        return $this->getFirstSuggestionData($result, 'Bank is not found.');
    }

    /**
     * Ищет страны по строке запроса и возвращает список человеко-читаемых значений.
     *
     * @return array<int, string>
     */
    public function searchCountry(string $country): array
    {
        $result = $this->post('/suggest/country', ['query' => $country]);

        return $this->getSuggestionValues($result, 'Country is not found.');
    }

    /**
     * Ищет адреса по запросу и опциональным локациям и возвращает список подходящих значений.
     *
     * @param array<int, array<string, string>>|null $locations
     * @return array<int, string>
     */
    public function searchAddress(string $query, ?array $locations = null): array
    {
        // Базовый payload для поиска адреса.
        $payload = ['query' => $query];

        // Фильтры по локациям добавляем только если они переданы.
        if ($locations !== null && $locations !== []) {
            $payload['locations'] = $locations;
        }

        $result = $this->post('/suggest/address', $payload);

        return $this->getSuggestionValues($result, 'Address is not found.');
    }

    /**
     * Выполняет POST-запрос в DaData, проверяет HTTP-статус и декодирует JSON-ответ.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function post(string $path, array $payload): array
    {
        // Делаем авторизованный POST-запрос в нужный endpoint DaData.
        $response = $this->httpClient->request(
            'POST',
            rtrim($this->baseUrl, '/') . $path,
            ['Authorization' => 'Token ' . $this->token],
            $payload
        );

        // Любой HTTP-статус >= 400 считаем ошибкой внешнего сервиса.
        if ($response['status'] >= 400) {
            throw new UpstreamException('DaData returned an error status: ' . $response['status']);
        }

        // Декодируем JSON-ответ в массив.
        /** @var array<string, mixed>|null $decoded */
        $decoded = json_decode($response['body'], true);

        if (!is_array($decoded)) {
            throw new UpstreamException('DaData returned invalid JSON response.');
        }

        return $decoded;
    }

    /**
     * Достает блок data из первой подсказки DaData или выбрасывает доменную ошибку.
     *
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private function getFirstSuggestionData(array $result, string $notFoundMessage): array
    {
        $suggestions = $this->extractSuggestions($result, $notFoundMessage);

        // Берем data из первой подсказки как целевой результат.
        $first = $suggestions[0] ?? null;
        $data = is_array($first) ? ($first['data'] ?? null) : null;

        if (!is_array($data)) {
            throw new UpstreamException('Invalid DaData response structure.');
        }

        return $data;
    }

    /**
     * Преобразует список подсказок DaData в массив строковых значений для ответа API.
     *
     * @param array<string, mixed> $result
     * @return array<int, string>
     */
    private function getSuggestionValues(array $result, string $notFoundMessage): array
    {
        $suggestions = $this->extractSuggestions($result, $notFoundMessage);

        // Из каждой валидной подсказки вытаскиваем строковое поле value.
        $values = [];

        foreach ($suggestions as $suggestion) {
            if (!is_array($suggestion)) {
                continue;
            }

            $value = $suggestion['value'] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $values[] = $value;
            }
        }

        // Если валидных значений нет, считаем структуру ответа некорректной.
        if ($values === []) {
            throw new UpstreamException('Invalid DaData suggestions payload.');
        }

        return $values;
    }

    /**
     * Достает массив suggestions из ответа DaData и валидирует, что он не пустой.
     *
     * @param array<string, mixed> $result
     * @return array<int, mixed>
     */
    private function extractSuggestions(array $result, string $notFoundMessage): array
    {
        $suggestions = $result['suggestions'] ?? null;
        if (!is_array($suggestions) || $suggestions === []) {
            throw new NotFoundException($notFoundMessage);
        }

        return $suggestions;
    }
}
