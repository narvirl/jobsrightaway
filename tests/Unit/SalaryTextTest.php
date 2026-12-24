<?php

namespace Tests\Unit;

use App\Services\SalaryText;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class SalaryTextTest extends TestCase
{
    #[TestWith(['90000-140000 USD', '90,000 - 140,000 USD'])]
    #[TestWith(['$90,000 - $140,000', '$90,000 - $140,000'])]
    #[TestWith(['10-15 LPA', '10 - 15 LPA'])]
    #[TestWith(['AED1 - AED1 per year', null])]
    #[TestWith([null, null])]
    public function test_salaries_are_readable(?string $salary, ?string $shown): void
    {
        $this->assertSame($shown, SalaryText::format($salary));
    }

    public function test_one_lakh_is_a_real_amount(): void
    {
        $this->assertFalse(SalaryText::isPlaceholder('1 LPA'));
    }
}
