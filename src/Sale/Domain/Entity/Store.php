<?php

declare(strict_types=1);

namespace App\Sale\Domain\Entity;

use App\Shared\Domain\ValueObject\Address;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * Entité Domain représentant un magasin/point de vente.
 *
 * Clean Architecture : cette classe est PURE, aucun "use Doctrine\ORM".
 * Le mapping est défini dans un fichier XML externe.
 */
final class Store
{
    private ?int $id = null;
    private string $code;
    private string $name;
    private Address $address;
    private bool $isActive;
    private DateTimeImmutable $createdAt;

    /** @var Collection<int, Sale> */
    private Collection $sales;

    private function __construct()
    {
        $this->sales = new ArrayCollection();
    }

    public static function create(string $code, string $name, Address $address): self
    {
        $store = new self();
        $store->code = $code;
        $store->name = $name;
        $store->address = $address;
        $store->isActive = true;
        $store->createdAt = new DateTimeImmutable();

        return $store;
    }

    public function getId(): ?int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function getName(): string { return $this->name; }
    public function getAddress(): Address { return $this->address; }
    public function isActive(): bool { return $this->isActive; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }

    public function deactivate(): void { $this->isActive = false; }
    public function activate(): void { $this->isActive = true; }
    public function updateAddress(Address $address): void { $this->address = $address; }
    public function rename(string $name): void { $this->name = $name; }
}
