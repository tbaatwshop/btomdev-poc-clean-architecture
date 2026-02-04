<?php

declare(strict_types=1);

namespace App\Sale\Domain\Entity;

/**
 * Moyens de paiement acceptés par le système POS.
 */
enum PaymentMethod: string
{
    case CASH = 'cash';
    case CARD = 'card';

    public function label(): string
    {
        return match ($this) {
            self::CASH => 'Espèces',
            self::CARD => 'Carte bancaire',
        };
    }
}
