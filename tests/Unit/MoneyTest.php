<?php

namespace Tests\Unit;

use App\Core\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Rupee grouping is not `number_format`'s: the last three digits, then pairs
 * (app/Core/Support/Money.php).
 */
class MoneyTest extends TestCase
{
    #[DataProvider('amounts')]
    public function test_it_groups_the_indian_way(float $amount, string $expected): void
    {
        $this->assertSame($expected, Money::format($amount));
    }

    public static function amounts(): array
    {
        return [
            'nothing' => [0, '₹0'],
            'hundreds' => [850, '₹850'],
            'thousands' => [12500, '₹12,500'],
            'a lakh' => [125000, '₹1,25,000'],
            'ten lakh' => [1234567, '₹12,34,567'],
            'a crore' => [12345678, '₹1,23,45,678'],
            'rounded up' => [999.6, '₹1,000'],
            'negative' => [-4500, '-₹4,500'],
        ];
    }

    #[DataProvider('shortened')]
    public function test_it_shortens_big_amounts_to_fit_a_tile(float $amount, string $expected): void
    {
        $this->assertSame($expected, Money::short($amount));
    }

    public static function shortened(): array
    {
        return [
            'below a lakh stays whole' => [99999, '₹99,999'],
            'exactly a lakh' => [100000, '₹1 L'],
            'lakhs with paise dropped' => [1234567, '₹12.35 L'],
            'trailing zero trimmed' => [340000, '₹3.4 L'],
            'crores' => [12345678, '₹1.23 Cr'],
        ];
    }

    public function test_paise_are_available_when_asked_for(): void
    {
        $this->assertSame('₹1,25,000.50', Money::format(125000.5, 2));
    }
}
