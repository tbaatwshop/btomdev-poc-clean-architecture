<?php

declare(strict_types=1);

namespace App\Sale\Application\Port;

use App\Sale\Domain\Entity\Sale;
use DateTimeImmutable;

/**
 * Port (interface) pour le repository Sale.
 * L'Infrastructure fournit l'implémentation concrète (Dependency Inversion).
 */
interface SaleRepositoryInterface
{
    public function save(Sale $sale): void;
    public function remove(Sale $sale): void;
    public function findById(int $id): ?Sale;
    public function findByReceiptNumber(string $receiptNumber): ?Sale;

    /** @return Sale[] */
    public function findAll(): array;

    /** @return Sale[] */
    public function findByStoreAndDateRange(int $storeId, DateTimeImmutable $from, DateTimeImmutable $to): array;

    public function countByStore(int $storeId): int;
    public function generateReceiptNumber(string $storeCode): string;
}
