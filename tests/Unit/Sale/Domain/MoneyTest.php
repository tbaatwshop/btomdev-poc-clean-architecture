<?php

declare(strict_types=1);

namespace App\Tests\Unit\Sale\Domain;

use App\Shared\Domain\ValueObject\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires du Value Object Money.
 * Aucune dépendance externe : PHP pur.
 */
final class MoneyTest extends TestCase
{
    public function test_can_create_from_cents(): void
    {
        $money = Money::fromCents(1500, 'EUR');

        $this->assertSame(1500, $money->getCents());
        $this->assertSame('EUR', $money->getCurrency());
        $this->assertSame(15.0, $money->toFloat());
    }

    public function test_can_create_from_float(): void
    {
        $money = Money::fromFloat(25.99, 'EUR');

        $this->assertSame(2599, $money->getCents());
    }

    public function test_zero_returns_empty_money(): void
    {
        $money = Money::zero('EUR');

        $this->assertSame(0, $money->getCents());
        $this->assertTrue($money->isZero());
    }

    public function test_can_add_two_money_objects(): void
    {
        $a = Money::fromCents(1000, 'EUR');
        $b = Money::fromCents(500, 'EUR');

        $result = $a->add($b);

        $this->assertSame(1500, $result->getCents());
        // Vérifie l'immutabilité : l'original n'est pas modifié
        $this->assertSame(1000, $a->getCents());
    }

    public function test_can_subtract_money(): void
    {
        $a = Money::fromCents(1000, 'EUR');
        $b = Money::fromCents(300, 'EUR');

        $result = $a->subtract($b);

        $this->assertSame(700, $result->getCents());
    }

    public function test_can_multiply(): void
    {
        $price = Money::fromCents(1000, 'EUR');

        $total = $price->multiply(3);

        $this->assertSame(3000, $total->getCents());
    }

    public function test_cannot_add_different_currencies(): void
    {
        $eur = Money::fromCents(1000, 'EUR');
        $usd = Money::fromCents(1000, 'USD');

        $this->expectException(InvalidArgumentException::class);
        $eur->add($usd);
    }

    public function test_equals_compares_by_value(): void
    {
        $a = Money::fromCents(1000, 'EUR');
        $b = Money::fromCents(1000, 'EUR');
        $c = Money::fromCents(999, 'EUR');

        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($c));
    }

    public function test_format_displays_correctly(): void
    {
        $money = Money::fromCents(12345, 'EUR');

        $this->assertSame('123,45 EUR', $money->format());
    }
}
