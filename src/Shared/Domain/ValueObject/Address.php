<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObject;

/**
 * Value Object représentant une adresse postale.
 *
 * Immutable : une fois créé, l'objet ne peut être modifié.
 */
final class Address
{
    private string $street;
    private string $postalCode;
    private string $city;
    private string $country;

    private function __construct(string $street, string $postalCode, string $city, string $country)
    {
        $this->street = $street;
        $this->postalCode = $postalCode;
        $this->city = $city;
        $this->country = strtoupper($country);
    }

    public static function create(string $street, string $postalCode, string $city, string $country): self
    {
        return new self($street, $postalCode, $city, $country);
    }

    public function getStreet(): string { return $this->street; }
    public function getPostalCode(): string { return $this->postalCode; }
    public function getCity(): string { return $this->city; }
    public function getCountry(): string { return $this->country; }

    public function toString(): string
    {
        return sprintf('%s, %s %s, %s', $this->street, $this->postalCode, $this->city, $this->country);
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
