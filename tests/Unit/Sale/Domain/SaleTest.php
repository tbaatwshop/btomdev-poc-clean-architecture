<?php

declare(strict_types=1);

namespace App\Tests\Unit\Sale\Domain;

use App\Sale\Domain\Entity\Payment;
use App\Sale\Domain\Entity\PaymentMethod;
use App\Sale\Domain\Entity\Sale;
use App\Sale\Domain\Entity\SaleLine;
use App\Sale\Domain\Entity\SaleStatus;
use App\Sale\Domain\Entity\Store;
use App\Sale\Domain\Exception\SaleException;
use App\Shared\Domain\ValueObject\Address;
use App\Shared\Domain\ValueObject\Money;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires de l'entité Sale (Aggregate Root).
 * Aucune dépendance Doctrine : on teste la logique métier pure.
 */
final class SaleTest extends TestCase
{
    // =========================================================================
    // Helpers
    // =========================================================================

    private function createStore(): Store
    {
        return Store::create('MAG001', 'Test Store', Address::create('1 rue Test', '75001', 'Paris', 'FR'));
    }

    private function createDraftSale(): Sale
    {
        return Sale::create($this->createStore(), 'T001', 'VEN001');
    }

    private function createLine(float $unitPriceHt = 10.00, int $quantity = 1, float $taxRate = 20.00): SaleLine
    {
        static $lineNumber = 0;
        $lineNumber++;

        return SaleLine::create(
            lineNumber: $lineNumber,
            productSku: 'PRD' . str_pad((string) $lineNumber, 3, '0', STR_PAD_LEFT),
            productName: 'Product ' . $lineNumber,
            quantity: $quantity,
            unitPriceHt: Money::fromFloat($unitPriceHt, 'EUR'),
            taxRate: $taxRate
        );
    }

    // =========================================================================
    // Création
    // =========================================================================

    public function test_sale_is_created_in_draft_status(): void
    {
        $sale = $this->createDraftSale();

        $this->assertSame(SaleStatus::DRAFT, $sale->getStatus());
        $this->assertCount(0, $sale->getLines());
        $this->assertTrue($sale->getTotalHt()->isZero());
    }

    // =========================================================================
    // Ajout de lignes + recalcul des totaux
    // =========================================================================

    public function test_can_add_line_to_draft_sale(): void
    {
        $sale = $this->createDraftSale();
        $line = $this->createLine(unitPriceHt: 10.00, quantity: 2, taxRate: 20.00);

        $sale->addLine($line);

        $this->assertCount(1, $sale->getLines());
    }

    public function test_totals_are_recalculated_when_adding_line(): void
    {
        $sale = $this->createDraftSale();

        // 2 x 10€ HT, TVA 20% = 20€ HT + 4€ TVA = 24€ TTC
        $sale->addLine($this->createLine(unitPriceHt: 10.00, quantity: 2, taxRate: 20.00));

        $this->assertSame(2000, $sale->getTotalHt()->getCents());   // 20€
        $this->assertSame(400, $sale->getTotalTax()->getCents());   // 4€
        $this->assertSame(2400, $sale->getTotalTtc()->getCents());  // 24€
    }

    public function test_totals_accumulate_with_multiple_lines(): void
    {
        $sale = $this->createDraftSale();

        // Ligne 1 : 2 x 25€ HT, TVA 20% = 50€ HT + 10€ TVA = 60€ TTC
        $sale->addLine($this->createLine(unitPriceHt: 25.00, quantity: 2, taxRate: 20.00));
        // Ligne 2 : 1 x 50€ HT, TVA 20% = 50€ HT + 10€ TVA = 60€ TTC
        $sale->addLine($this->createLine(unitPriceHt: 50.00, quantity: 1, taxRate: 20.00));

        $this->assertSame(10000, $sale->getTotalHt()->getCents());  // 100€
        $this->assertSame(2000, $sale->getTotalTax()->getCents());  // 20€
        $this->assertSame(12000, $sale->getTotalTtc()->getCents()); // 120€
    }

    // =========================================================================
    // Workflow : finalize → payment → certify
    // =========================================================================

    public function test_can_finalize_sale_with_lines(): void
    {
        $sale = $this->createDraftSale();
        $sale->addLine($this->createLine());

        $sale->finalize();

        $this->assertSame(SaleStatus::PENDING_PAYMENT, $sale->getStatus());
    }

    public function test_cannot_finalize_empty_sale(): void
    {
        $sale = $this->createDraftSale();

        $this->expectException(SaleException::class);
        $sale->finalize();
    }

    public function test_full_workflow_draft_to_certified(): void
    {
        $sale = $this->createDraftSale();

        // 1. Ajouter une ligne : 1 x 100€ HT, TVA 20% = 120€ TTC
        $sale->addLine($this->createLine(unitPriceHt: 100.00, quantity: 1, taxRate: 20.00));
        $this->assertSame(SaleStatus::DRAFT, $sale->getStatus());

        // 2. Finaliser
        $sale->finalize();
        $this->assertSame(SaleStatus::PENDING_PAYMENT, $sale->getStatus());

        // 3. Payer (120€)
        $sale->addPayment(Payment::create(PaymentMethod::CARD, Money::fromCents(12000, 'EUR'), 'TXN001'));
        $this->assertSame(SaleStatus::PENDING_CERTIFICATION, $sale->getStatus());
        $this->assertTrue($sale->isFullyPaid());

        // 4. Certifier
        $sale->certify();
        $this->assertSame(SaleStatus::CERTIFIED, $sale->getStatus());
        $this->assertNotNull($sale->getCertifiedAt());
    }

    // =========================================================================
    // Règles métier
    // =========================================================================

    public function test_cannot_add_line_to_finalized_sale(): void
    {
        $sale = $this->createDraftSale();
        $sale->addLine($this->createLine());
        $sale->finalize();

        $this->expectException(SaleException::class);
        $sale->addLine($this->createLine());
    }

    public function test_cannot_cancel_certified_sale(): void
    {
        $sale = $this->createDraftSale();
        $sale->addLine($this->createLine(unitPriceHt: 10.00));
        $sale->finalize();
        $sale->addPayment(Payment::create(PaymentMethod::CASH, Money::fromCents(1200, 'EUR')));
        $sale->certify();

        $this->expectException(SaleException::class);
        $sale->cancel();
    }

    public function test_partial_payment_keeps_pending_payment_status(): void
    {
        $sale = $this->createDraftSale();
        // 1 x 100€ HT, TVA 20% = 120€ TTC
        $sale->addLine($this->createLine(unitPriceHt: 100.00, quantity: 1, taxRate: 20.00));
        $sale->finalize();

        // Paiement partiel : 50€ sur 120€
        $sale->addPayment(Payment::create(PaymentMethod::CASH, Money::fromCents(5000, 'EUR')));

        $this->assertSame(SaleStatus::PENDING_PAYMENT, $sale->getStatus());
        $this->assertFalse($sale->isFullyPaid());
        $this->assertSame(7000, $sale->getRemainingAmount()->getCents()); // 70€ restants
    }
}
