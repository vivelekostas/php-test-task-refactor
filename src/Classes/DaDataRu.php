<?php

declare(strict_types=1);

use App\Contracts\DadataClientInterface;
use App\Infrastructure\CurlHttpClient;
use App\Infrastructure\DadataClient;

/**
 * Легаси-адаптер для старого контракта DaDataRu.
 *
 * Класс сохраняет совместимость со старым форматом вызовов:
 * принимает простые параметры и возвращает false вместо исключений.
 *
 * @deprecated Use App\Infrastructure\DadataClient directly.
 */
class DaDataRu
{
    private DadataClientInterface $client;

    /**
     * Инициализирует легаси-адаптер и поднимает новый клиент DaData на переменных окружения.
     */
    public function __construct(?DadataClientInterface $client = null)
    {
        // Позволяем передать готовый клиент извне для совместимости и тестов.
        if ($client !== null) {
            $this->client = $client;
            return;
        }

        // Если клиент не передан, собираем его из переменных окружения.
        $token = (string) (getenv('DADATA_API_KEY') ?: '');
        $baseUrl = (string) (getenv('DADATA_API_BASE_URL') ?: 'https://suggestions.dadata.ru/suggestions/api/4_1/rs');
        $timeout = (int) (getenv('DADATA_TIMEOUT') ?: 10);

        $this->client = new DadataClient(new CurlHttpClient($timeout), $baseUrl, $token);
    }

    /**
     * Делегирует поиск компании по ИНН в новый клиент и возвращает false для совместимости при ошибке.
     *
     * @return array<string, mixed>|false
     */
    public function getCompanyDataByInn(string $inn): array|false
    {
        try {
            return $this->client->findCompanyByInn($inn);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Делегирует поиск банка по БИК в новый клиент и возвращает false для легаси-контракта.
     *
     * @return array<string, mixed>|false
     */
    public function getBankDataByBic(string $bic): array|false
    {
        try {
            return $this->client->findBankByBic($bic);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Делегирует поиск страны в новый клиент и маппит любые ошибки в false.
     *
     * @return array<int, string>|false
     */
    public function searchCountry(string $country): array|false
    {
        try {
            return $this->client->searchCountry($country);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Делегирует поиск адреса в новый клиент и сохраняет легаси-поведение с false при сбое.
     *
     * @param array<int, array<string, string>>|null $locations
     * @return array<int, string>|false
     */
    public function searchAddress(string $search, ?array $locations = null): array|false
    {
        try {
            return $this->client->searchAddress($search, $locations);
        } catch (Throwable) {
            return false;
        }
    }
}
