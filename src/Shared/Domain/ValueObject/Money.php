<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Value Object représentant une somme d'argent.
 *
 * - Immutable : toutes les opérations retournent une nouvelle instance
 * - Stockage en centimes : évite les erreurs d'arrondi avec les floats
 * - Validation de devise : empêche les opérations entre devises différentes
 */
final class Money
{
    private int $cents;
    private string $currency;

    private function __construct(int $cents, string $currency)
    {
        $this->cents = $cents;
        $this->currency = strtoupper($currency);
    }

    // Factory Methods

    public static function fromCents(int $cents, string $currency): self
    {
        return new self($cents, $currency);
    }

    public static function fromFloat(float $amount, string $currency): self
    {
        return new self((int) round($amount * 100), $currency);
    }

    public static function zero(string $currency): self
    {
        return new self(0, $currency);
    }

    // Getters

    public function getCents(): int
    {
        return $this->cents;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function toFloat(): float
    {
        return $this->cents / 100;
    }

    // Opérations (immutables)

    public function add(Money $other): self
    {
        $this->assertSameCurrency($other);
        return new self($this->cents + $other->cents, $this->currency);
    }

    public function subtract(Money $other): self
    {
        $this->assertSameCurrency($other);
        return new self($this->cents - $other->cents, $this->currency);
    }

    public function multiply(int $factor): self
    {
        return new self($this->cents * $factor, $this->currency);
    }

    // Comparaisons

    public function equals(Money $other): bool
    {
        return $this->cents === $other->cents
            && $this->currency === $other->currency;
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }

    // Formatage

    public function format(): string
    {
        return number_format($this->toFloat(), 2, ',', ' ') . ' ' . $this->currency;
    }

    public function __toString(): string
    {
        return $this->format();
    }

    private function assertSameCurrency(Money $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException(
                sprintf('Cannot operate on different currencies: %s vs %s', $this->currency, $other->currency)
            );
        }
    }
}
