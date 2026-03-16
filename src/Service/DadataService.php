<?php

declare(strict_types=1);

namespace App\Service;

use App\Contracts\DadataClientInterface;
use App\Exception\ValidationException;

final class DadataService
{
    /**
     * Принимает клиент DaData, через который сервис выполняет бизнес-операции.
     */
    public function __construct(
        private readonly DadataClientInterface $client
    ) {
    }

    /**
     * Валидирует ИНН и возвращает данные компании из DaData.
     *
     * @return array<string, mixed>
     */
    public function companyByInn(string $inn): array
    {
        // Нормализуем вход и проверяем формат ИНН до обращения к внешнему API.
        $normalizedInn = trim($inn);
        if (!preg_match('/^\d{10}(\d{2})?$/', $normalizedInn)) {
            throw new ValidationException('INN must contain 10 or 12 digits.');
        }

        return $this->client->findCompanyByInn($normalizedInn);
    }

    /**
     * Валидирует БИК и возвращает данные банка из DaData.
     *
     * @return array<string, mixed>
     */
    public function bankByBic(string $bic): array
    {
        // Нормализуем вход и валидируем БИК как 9 цифр.
        $normalizedBic = trim($bic);
        if (!preg_match('/^\d{9}$/', $normalizedBic)) {
            throw new ValidationException('BIC must contain 9 digits.');
        }

        return $this->client->findBankByBic($normalizedBic);
    }

    /**
     * Проверяет поисковый запрос и возвращает список стран из DaData.
     *
     * @return array<int, string>
     */
    public function countries(string $query): array
    {
        // Пустой поисковый запрос не имеет бизнес-смысла.
        $normalizedQuery = trim($query);
        if ($normalizedQuery === '') {
            throw new ValidationException('Country query is required.');
        }

        return $this->client->searchCountry($normalizedQuery);
    }

    /**
     * Проверяет запрос адреса и возвращает список адресных подсказок.
     *
     * @param array<int, array<string, string>>|null $locations
     * @return array<int, string>
     */
    public function addresses(string $query, ?array $locations = null): array
    {
        // Для адресного поиска обязателен непустой текст запроса.
        $normalizedQuery = trim($query);
        if ($normalizedQuery === '') {
            throw new ValidationException('Address query is required.');
        }

        return $this->client->searchAddress($normalizedQuery, $locations);
    }
}
