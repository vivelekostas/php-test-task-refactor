<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Contracts\DadataClientInterface;
use App\Exception\ValidationException;
use App\Service\DadataService;
use PHPUnit\Framework\TestCase;

final class DadataServiceTest extends TestCase
{
    /**
     * Проверяет, что сервис отклоняет некорректный ИНН до обращения к внешнему API.
     */
    public function testCompanyByInnValidatesInput(): void
    {
        $service = $this->createService();

        $this->expectException(ValidationException::class);
        $service->companyByInn('abc');
    }

    /**
     * Проверяет, что сервис отдает данные банка при валидном БИК.
     */
    public function testBankByBicReturnsDataForValidInput(): void
    {
        $client = $this->createMock(DadataClientInterface::class);
        $client->expects(self::once())
            ->method('findBankByBic')
            ->with('044525225')
            ->willReturn(['bic' => '044525225', 'name' => ['payment' => 'SBER']]);

        $service = new DadataService($client);

        $result = $service->bankByBic('044525225');

        self::assertSame('044525225', $result['bic']);
    }

    /**
     * Собирает сервис с мок-клиентом для изолированной проверки бизнес-сценариев.
     */
    private function createService(): DadataService
    {
        $client = $this->createMock(DadataClientInterface::class);
        $client->method('findCompanyByInn')
            ->willReturn(['inn' => '1234567890']);

        return new DadataService($client);
    }
}
