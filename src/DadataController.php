<?php

declare(strict_types=1);

namespace App;

use App\Service\DadataService;

final class DadataController
{
    /**
     * Принимает сервис, который реализует бизнес-логику работы с DaData.
     */
    public function __construct(
        private readonly DadataService $service
    ) {
    }

    /**
     * Читает ИНН из входного payload и отдает данные компании в стандартизированном ответе.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function inn(array $payload): array
    {
        $inn = (string) ($payload['inn'] ?? '');

        return ['data' => $this->service->companyByInn($inn), 'error' => null];
    }

    /**
     * Читает БИК из payload и возвращает данные банка в едином формате API.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function bank(array $payload): array
    {
        $bic = (string) ($payload['bic'] ?? '');

        return ['data' => $this->service->bankByBic($bic), 'error' => null];
    }

    /**
     * Читает поисковый запрос страны и возвращает список совпадений.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function country(array $payload): array
    {
        $query = (string) ($payload['query'] ?? '');

        return ['data' => $this->service->countries($query), 'error' => null];
    }

    /**
     * Читает запрос адреса и опциональные локации, затем возвращает найденные подсказки.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function address(array $payload): array
    {
        // Забираем текст адреса и опциональный фильтр по локациям из payload.
        $query = (string) ($payload['query'] ?? '');
        $locations = $payload['locations'] ?? null;

        // Возвращаем единый формат API-ответа для всех endpoint-ов.
        return [
            'data' => $this->service->addresses($query, is_array($locations) ? $locations : null),
            'error' => null,
        ];
    }
}