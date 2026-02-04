<?php

declare(strict_types=1);

namespace App\Sale\Infrastructure\Persistence\Doctrine\Type;

use App\Sale\Domain\Entity\PaymentMethod;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Custom Doctrine Type : convertit l'enum PaymentMethod ↔ string en BDD.
 */
final class PaymentMethodType extends Type
{
    public const NAME = 'payment_method';

    public function getName(): string { return self::NAME; }

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL(['length' => 30]);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        return $value?->value;
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?PaymentMethod
    {
        if ($value === null || $value === '') {
            return null;
        }
        return PaymentMethod::from($value);
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
