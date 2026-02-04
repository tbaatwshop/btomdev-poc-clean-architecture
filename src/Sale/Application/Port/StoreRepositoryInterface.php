<?php

declare(strict_types=1);

namespace App\Sale\Application\Port;

use App\Sale\Domain\Entity\Store;

/**
 * Port (interface) pour le repository Store.
 * L'Infrastructure fournit l'implémentation concrète (Dependency Inversion).
 */
interface StoreRepositoryInterface
{
    public function save(Store $store): void;
    public function remove(Store $store): void;
    public function findById(int $id): ?Store;
    public function findByCode(string $code): ?Store;

    /** @return Store[] */
    public function findAll(): array;
}
