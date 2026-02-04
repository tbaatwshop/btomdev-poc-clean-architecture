<?php

declare(strict_types=1);

namespace App\Sale\Domain\Exception;

use DomainException;

/**
 * Exception métier pour les règles de gestion des ventes.
 * Factory methods pour des messages explicites et réutilisables.
 */
final class SaleException extends DomainException
{
    public static function cannotModifyNonDraftSale(): self
    {
        return new self('Cannot modify a sale that is not in DRAFT status.');
    }

    public static function cannotFinalizeEmptySale(): self
    {
        return new self('Cannot finalize a sale with no lines.');
    }

    public static function saleAlreadyFinalized(): self
    {
        return new self('Sale is already finalized.');
    }

    public static function cannotAddPaymentToNonPendingSale(): self
    {
        return new self('Cannot add payment to a sale not in PENDING_PAYMENT status.');
    }

    public static function cannotCertifyUnpaidSale(): self
    {
        return new self('Cannot certify a sale that is not fully paid.');
    }

    public static function cannotCancelCertifiedSale(): self
    {
        return new self('Cannot cancel a certified sale.');
    }
}
