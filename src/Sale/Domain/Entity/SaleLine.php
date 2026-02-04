<?php

declare(strict_types=1);

namespace App\Sale\Domain\Entity;

use App\Shared\Domain\ValueObject\Money;

/**
 * Ligne de vente : représente un article dans une vente.
 * Calcule automatiquement ses totaux HT/TTC.
 */
final class SaleLine
{
    private ?int $id = null;
    private ?Sale $sale = null;
    private int $lineNumber;
    private string $productSku;
    private string $productName;
    private int $quantity;
    private Money $unitPriceHt;
    private float $taxRate;
    private Money $totalHt;
    private Money $totalTtc;

    private function __construct() {}

    public static function create(
        int $lineNumber,
        string $productSku,
        string $productName,
        int $quantity,
        Money $unitPriceHt,
        float $taxRate
    ): self {
        $line = new self();
        $line->lineNumber = $lineNumber;
        $line->productSku = $productSku;
        $line->productName = $productName;
        $line->quantity = $quantity;
        $line->unitPriceHt = $unitPriceHt;
        $line->taxRate = $taxRate;
        $line->calculateTotals();

        return $line;
    }

    public function getId(): ?int { return $this->id; }
    public function getLineNumber(): int { return $this->lineNumber; }
    public function getProductSku(): string { return $this->productSku; }
    public function getProductName(): string { return $this->productName; }
    public function getQuantity(): int { return $this->quantity; }
    public function getUnitPriceHt(): Money { return $this->unitPriceHt; }
    public function getTaxRate(): float { return $this->taxRate; }
    public function getTotalHt(): Money { return $this->totalHt; }
    public function getTotalTtc(): Money { return $this->totalTtc; }

    public function getTaxAmount(): Money
    {
        return $this->totalTtc->subtract($this->totalHt);
    }

    /** @internal Utilisé par Sale::addLine() */
    public function setSale(Sale $sale): void
    {
        $this->sale = $sale;
    }

    private function calculateTotals(): void
    {
        $this->totalHt = $this->unitPriceHt->multiply($this->quantity);
        $taxAmountCents = (int) round($this->totalHt->getCents() * $this->taxRate / 100);
        $this->totalTtc = Money::fromCents(
            $this->totalHt->getCents() + $taxAmountCents,
            $this->totalHt->getCurrency()
        );
    }
}
