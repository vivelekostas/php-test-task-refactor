<?php

declare(strict_types=1);

namespace App\Contracts;

interface DadataClientInterface
{
    /**
     * Возвращает данные компании по ИНН.
     *
     * @return array<string, mixed>
     */
    public function findCompanyByInn(string $inn): array;

    /**
     * Возвращает данные банка по БИК.
     *
     * @return array<string, mixed>
     */
    public function findBankByBic(string $bic): array;

    /**
     * Возвращает список стран по поисковому запросу.
     *
     * @return array<int, string>
     */
    public function searchCountry(string $country): array;

    /**
     * Возвращает список адресных подсказок по строке запроса.
     *
     * @param array<int, array<string, string>>|null $locations
     * @return array<int, string>
     */
    public function searchAddress(string $query, ?array $locations = null): array;
}
