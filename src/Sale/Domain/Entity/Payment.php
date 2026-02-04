<?php

declare(strict_types=1);

namespace App\Sale\Domain\Entity;

use App\Shared\Domain\ValueObject\Money;
use DateTimeImmutable;

/**
 * Paiement associé à une vente.
 * Une vente peut avoir plusieurs paiements (paiement mixte).
 */
final class Payment
{
    private ?int $id = null;
    private ?Sale $sale = null;
    private PaymentMethod $method;
    private Money $amount;
    private ?string $reference;
    private DateTimeImmutable $paidAt;

    private function __construct() {}

    public static function create(PaymentMethod $method, Money $amount, ?string $reference = null): self
    {
        $payment = new self();
        $payment->method = $method;
        $payment->amount = $amount;
        $payment->reference = $reference;
        $payment->paidAt = new DateTimeImmutable();

        return $payment;
    }

    public function getId(): ?int { return $this->id; }
    public function getMethod(): PaymentMethod { return $this->method; }
    public function getAmount(): Money { return $this->amount; }
    public function getReference(): ?string { return $this->reference; }
    public function getPaidAt(): DateTimeImmutable { return $this->paidAt; }

    /** @internal Utilisé par Sale::addPayment() */
    public function setSale(Sale $sale): void
    {
        $this->sale = $sale;
    }
}
