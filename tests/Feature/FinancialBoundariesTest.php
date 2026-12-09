<?php

namespace Tests\Feature;

use App\Models\Workspace;
use App\Services\Finance\FinancialDates;
use App\Services\Finance\Money;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinancialBoundariesTest extends TestCase
{
    public function test_money_rejects_invalid_precision_types_and_formats(): void
    {
        foreach ([null, 1, 1.5, '', '1.001', '1,001', '1.000,00', '1e2', '+1', ' 1', '10000000000000.00'] as $value) {
            try {
                Money::normalize($value);
                $this->fail('Valor inválido aceito: '.var_export($value, true));
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('amount', $exception->errors());
            }
        }
    }

    public function test_positive_money_rejects_zero_and_negative_values_but_accepts_one_cent(): void
    {
        foreach (['0', '0.00', '-0.01', '-10,00'] as $value) {
            try {
                Money::normalize($value, true);
                $this->fail('Valor não positivo aceito: '.$value);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('amount', $exception->errors());
            }
        }

        $this->assertSame('0.01', Money::normalize('0,01', true));
        $this->assertSame('-10.50', Money::normalize('-10,5'));
        $this->assertSame('9999999999999.99', Money::normalize('9999999999999,99', true));
    }

    public function test_actual_date_uses_workspace_timezone_at_the_day_boundary(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-01 01:00:00 UTC'));
        $saoPaulo = new Workspace(['timezone' => 'America/Sao_Paulo']);
        $tokyo = new Workspace(['timezone' => 'Asia/Tokyo']);

        FinancialDates::assertActual('2025-12-31', $saoPaulo);
        FinancialDates::assertActual('2026-01-01', $tokyo);
        $this->expectException(ValidationException::class);
        FinancialDates::assertActual('2026-01-01', $saoPaulo);
    }
}
