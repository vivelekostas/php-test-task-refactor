<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Contracts\HttpClientInterface;
use App\Exception\UpstreamException;

final class CurlHttpClient implements HttpClientInterface
{
    /**
     * Сохраняет таймаут для запросов к внешним API.
     */
    public function __construct(
        private readonly int $timeoutSeconds = 10
    ) {
    }

    /**
     * Выполняет HTTP-запрос через cURL и возвращает сырое тело ответа со статусом.
     */
    public function request(string $method, string $url, array $headers = [], ?array $payload = null): array
    {
        // Инициализируем cURL-сессию для конкретного URL.
        $curl = curl_init($url);

        if ($curl === false) {
            throw new UpstreamException('Unable to initialize HTTP client.');
        }

        // Нормализуем метод и готовим JSON-пэйлоад для отправки.
        $method = strtoupper($method);
        $encodedPayload = $payload === null ? null : json_encode($payload, JSON_THROW_ON_ERROR);

        // Настраиваем безопасные и предсказуемые параметры HTTP-запроса.
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => $this->timeoutSeconds,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $this->buildHeaders($headers),
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => $encodedPayload,
        ]);

        // Выполняем запрос и собираем все служебные данные ответа.
        $responseBody = curl_exec($curl);
        $statusCode = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        // Любая транспортная ошибка поднимается как доменная ошибка внешнего сервиса.
        if ($responseBody === false) {
            throw new UpstreamException(sprintf('HTTP request failed: %s', $error ?: 'unknown error'));
        }

        return [
            'status' => $statusCode,
            'body' => $responseBody,
        ];
    }

    /**
     * Формирует базовые JSON-заголовки и добавляет к ним пользовательские.
     *
     * @param array<string, string> $headers
     * @return array<int, string>
     */
    private function buildHeaders(array $headers): array
    {
        // Гарантируем JSON-формат обмена по умолчанию.
        $result = ['Accept: application/json', 'Content-Type: application/json'];

        // Добавляем пользовательские заголовки поверх базовых.
        foreach ($headers as $headerName => $headerValue) {
            $result[] = sprintf('%s: %s', $headerName, $headerValue);
        }

        return $result;
    }
}
