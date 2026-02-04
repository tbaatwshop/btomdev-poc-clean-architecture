<?php

declare(strict_types=1);

namespace App\Sale\Infrastructure\Persistence\Doctrine\Type;

use App\Sale\Domain\Entity\SaleStatus;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Custom Doctrine Type : convertit l'enum SaleStatus ↔ string en BDD.
 */
final class SaleStatusType extends Type
{
    public const NAME = 'sale_status';

    public function getName(): string { return self::NAME; }

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL(['length' => 30]);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        return $value?->value;
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?SaleStatus
    {
        if ($value === null || $value === '') {
            return null;
        }
        return SaleStatus::from($value);
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
