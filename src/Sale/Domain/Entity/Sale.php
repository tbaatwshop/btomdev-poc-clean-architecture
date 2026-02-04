<?php

declare(strict_types=1);

namespace App\Sale\Domain\Entity;

use App\Sale\Domain\Exception\SaleException;
use App\Shared\Domain\ValueObject\Money;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * Aggregate Root du Bounded Context "Sale".
 *
 * Gère le cycle de vie complet d'une vente :
 *   DRAFT → PENDING_PAYMENT → PENDING_CERTIFICATION → CERTIFIED
 *
 * Clean Architecture : cette classe est PURE, aucun "use Doctrine\ORM".
 */
final class Sale
{
    private ?int $id = null;
    private Store $store;
    private string $receiptNumber;
    private SaleStatus $status;
    private Money $totalHt;
    private Money $totalTax;
    private Money $totalTtc;
    private string $operatorCode;
    private DateTimeImmutable $createdAt;
    private ?DateTimeImmutable $certifiedAt = null;

    /** @var Collection<int, SaleLine> */
    private Collection $lines;

    /** @var Collection<int, Payment> */
    private Collection $payments;

    private function __construct()
    {
        $this->lines = new ArrayCollection();
        $this->payments = new ArrayCollection();
    }

    public static function create(Store $store, string $receiptNumber, string $operatorCode): self
    {
        $sale = new self();
        $sale->store = $store;
        $sale->receiptNumber = $receiptNumber;
        $sale->operatorCode = $operatorCode;
        $sale->status = SaleStatus::DRAFT;
        $sale->createdAt = new DateTimeImmutable();
        $sale->totalHt = Money::zero('EUR');
        $sale->totalTax = Money::zero('EUR');
        $sale->totalTtc = Money::zero('EUR');

        return $sale;
    }

    // --- Gestion des lignes ---

    public function addLine(SaleLine $line): void
    {
        if (!$this->status->isModifiable()) {
            throw SaleException::cannotModifyNonDraftSale();
        }
        $line->setSale($this);
        $this->lines->add($line);
        $this->recalculateTotals();
    }

    // --- Workflow ---

    public function finalize(): void
    {
        if ($this->status !== SaleStatus::DRAFT) {
            throw SaleException::saleAlreadyFinalized();
        }
        if ($this->lines->isEmpty()) {
            throw SaleException::cannotFinalizeEmptySale();
        }
        $this->status = SaleStatus::PENDING_PAYMENT;
    }

    public function addPayment(Payment $payment): void
    {
        if ($this->status !== SaleStatus::PENDING_PAYMENT) {
            throw SaleException::cannotAddPaymentToNonPendingSale();
        }
        $payment->setSale($this);
        $this->payments->add($payment);

        if ($this->isFullyPaid()) {
            $this->status = SaleStatus::PENDING_CERTIFICATION;
        }
    }

    public function certify(): void
    {
        if ($this->status !== SaleStatus::PENDING_CERTIFICATION) {
            throw SaleException::cannotCertifyUnpaidSale();
        }
        $this->status = SaleStatus::CERTIFIED;
        $this->certifiedAt = new DateTimeImmutable();
    }

    public function cancel(): void
    {
        if (!$this->status->isCancellable()) {
            throw SaleException::cannotCancelCertifiedSale();
        }
        $this->status = SaleStatus::CANCELLED;
    }

    // --- Calculs ---

    private function recalculateTotals(): void
    {
        $this->totalHt = Money::zero('EUR');
        $this->totalTax = Money::zero('EUR');

        foreach ($this->lines as $line) {
            $this->totalHt = $this->totalHt->add($line->getTotalHt());
            $this->totalTax = $this->totalTax->add($line->getTaxAmount());
        }
        $this->totalTtc = $this->totalHt->add($this->totalTax);
    }

    public function getTotalPaid(): Money
    {
        $total = Money::zero('EUR');
        foreach ($this->payments as $payment) {
            $total = $total->add($payment->getAmount());
        }
        return $total;
    }

    public function getRemainingAmount(): Money
    {
        return $this->totalTtc->subtract($this->getTotalPaid());
    }

    public function isFullyPaid(): bool
    {
        $remaining = $this->getRemainingAmount();
        return $remaining->isZero() || $remaining->getCents() <= 0;
    }

    // --- Getters ---

    public function getId(): ?int { return $this->id; }
    public function getStore(): Store { return $this->store; }
    public function getReceiptNumber(): string { return $this->receiptNumber; }
    public function getStatus(): SaleStatus { return $this->status; }
    public function getTotalHt(): Money { return $this->totalHt; }
    public function getTotalTax(): Money { return $this->totalTax; }
    public function getTotalTtc(): Money { return $this->totalTtc; }
    public function getOperatorCode(): string { return $this->operatorCode; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
    public function getCertifiedAt(): ?DateTimeImmutable { return $this->certifiedAt; }

    /** @return Collection<int, SaleLine> */
    public function getLines(): Collection { return $this->lines; }

    /** @return Collection<int, Payment> */
    public function getPayments(): Collection { return $this->payments; }
}
