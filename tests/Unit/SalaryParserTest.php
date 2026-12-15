<?php

namespace Tests\Unit;

use App\Services\SalaryParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SalaryParserTest extends TestCase
{
    /**
     * @return array<string, array{string, string, int, int, string}>
     */
    public static function clearSalaries(): array
    {
        return [
            'lakhs per annum' => ['₹8-12 LPA', 'INR', 800000, 1200000, 'YEAR'],
            'indian commas' => ['INR 8,00,000 - 12,00,000 per annum', 'INR', 800000, 1200000, 'YEAR'],
            'dollars in thousands' => ['$120k - $150k', 'USD', 120000, 150000, 'YEAR'],
            'shared k suffix' => ['$120-150k a year', 'USD', 120000, 150000, 'YEAR'],
            'euros a month' => ['€4,000 - €5,000 per month', 'EUR', 4000, 5000, 'MONTH'],
            'hourly pounds' => ['£40-£55 per hour', 'GBP', 40, 55, 'HOUR'],
            'canadian dollars' => ['CAD 90,000 - 110,000', 'CAD', 90000, 110000, 'YEAR'],
        ];
    }

    #[DataProvider('clearSalaries')]
    public function test_clear_salaries_become_a_monetary_amount(string $text, string $currency, int $min, int $max, string $unit): void
    {
        $salary = (new SalaryParser)->parse($text);

        $this->assertSame($currency, $salary['currency']);
        $this->assertSame($min, $salary['value']['minValue']);
        $this->assertSame($max, $salary['value']['maxValue']);
        $this->assertSame($unit, $salary['value']['unitText']);
    }

    public function test_single_amount_uses_value(): void
    {
        $salary = (new SalaryParser)->parse('$95,000');

        $this->assertSame(95000, $salary['value']['value']);
        $this->assertSame('YEAR', $salary['value']['unitText']);
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function unclearSalaries(): array
    {
        return [
            'empty' => [null],
            'no currency' => ['120000 - 150000'],
            'competitive' => ['Competitive'],
            'small number without a period' => ['$50 - $70'],
            'too many numbers' => ['$10k bonus, $100k base, $20k equity'],
        ];
    }

    #[DataProvider('unclearSalaries')]
    public function test_unclear_salaries_are_left_out(?string $text): void
    {
        $this->assertNull((new SalaryParser)->parse($text));
    }
}
