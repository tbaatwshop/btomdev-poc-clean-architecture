<?php

declare(strict_types=1);

namespace App\Sale\Infrastructure\Http;

use App\Sale\Application\Port\StoreRepositoryInterface;
use App\Sale\Domain\Entity\Store;
use App\Shared\Domain\ValueObject\Address;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/stores', name: 'api_store_')]
final class StoreController extends AbstractController
{
    public function __construct(
        private readonly StoreRepositoryInterface $storeRepository
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $stores = $this->storeRepository->findAll();
        return $this->json([
            'data' => array_map(fn(Store $s) => $this->serialize($s), $stores),
            'count' => count($stores),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $store = $this->storeRepository->findById($id);
        if ($store === null) {
            return $this->json(['error' => 'Store not found'], Response::HTTP_NOT_FOUND);
        }
        return $this->json(['data' => $this->serialize($store)]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['code'], $data['name'], $data['address'])) {
            return $this->json(['error' => 'Missing required fields: code, name, address'], Response::HTTP_BAD_REQUEST);
        }

        if ($this->storeRepository->findByCode($data['code']) !== null) {
            return $this->json(['error' => 'Store code already exists'], Response::HTTP_CONFLICT);
        }

        $address = Address::create(
            $data['address']['street'] ?? '',
            $data['address']['postalCode'] ?? '',
            $data['address']['city'] ?? '',
            $data['address']['country'] ?? 'FR'
        );

        $store = Store::create($data['code'], $data['name'], $address);
        $this->storeRepository->save($store);

        return $this->json(['data' => $this->serialize($store)], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $store = $this->storeRepository->findById($id);
        if ($store === null) {
            return $this->json(['error' => 'Store not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['name'])) {
            $store->rename($data['name']);
        }
        if (isset($data['address'])) {
            $store->updateAddress(Address::create(
                $data['address']['street'] ?? $store->getAddress()->getStreet(),
                $data['address']['postalCode'] ?? $store->getAddress()->getPostalCode(),
                $data['address']['city'] ?? $store->getAddress()->getCity(),
                $data['address']['country'] ?? $store->getAddress()->getCountry()
            ));
        }
        if (isset($data['isActive'])) {
            $data['isActive'] ? $store->activate() : $store->deactivate();
        }

        $this->storeRepository->save($store);
        return $this->json(['data' => $this->serialize($store)]);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $store = $this->storeRepository->findById($id);
        if ($store === null) {
            return $this->json(['error' => 'Store not found'], Response::HTTP_NOT_FOUND);
        }
        $this->storeRepository->remove($store);
        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function serialize(Store $store): array
    {
        return [
            'id' => $store->getId(),
            'code' => $store->getCode(),
            'name' => $store->getName(),
            'address' => [
                'street' => $store->getAddress()->getStreet(),
                'postalCode' => $store->getAddress()->getPostalCode(),
                'city' => $store->getAddress()->getCity(),
                'country' => $store->getAddress()->getCountry(),
                'full' => $store->getAddress()->toString(),
            ],
            'isActive' => $store->isActive(),
            'createdAt' => $store->getCreatedAt()->format('c'),
        ];
    }
}
