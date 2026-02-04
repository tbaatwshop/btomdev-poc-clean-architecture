<?php

declare(strict_types=1);

namespace App\Sale\Domain\Entity;

/**
 * Workflow : DRAFT → PENDING_PAYMENT → PENDING_CERTIFICATION → CERTIFIED
 *            (CANCELLED possible avant certification)
 */
enum SaleStatus: string
{
    case DRAFT = 'draft';
    case PENDING_PAYMENT = 'pending_payment';
    case PENDING_CERTIFICATION = 'pending_certification';
    case CERTIFIED = 'certified';
    case CANCELLED = 'cancelled';

    public function isModifiable(): bool
    {
        return $this === self::DRAFT;
    }

    public function isCancellable(): bool
    {
        return !in_array($this, [self::CERTIFIED, self::CANCELLED], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Brouillon',
            self::PENDING_PAYMENT => 'En attente de paiement',
            self::PENDING_CERTIFICATION => 'En attente de certification',
            self::CERTIFIED => 'Certifié',
            self::CANCELLED => 'Annulé',
        };
    }
}
