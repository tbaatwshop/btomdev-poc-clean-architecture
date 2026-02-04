<?php

declare(strict_types=1);

namespace App\Sale\Infrastructure\Persistence\Doctrine\Repository;

use App\Sale\Application\Port\StoreRepositoryInterface;
use App\Sale\Domain\Entity\Store;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;

/**
 * Implémentation Doctrine du repository Store.
 * C'est ICI (et uniquement ici) qu'on utilise Doctrine ORM.
 */
final class DoctrineStoreRepository implements StoreRepositoryInterface
{
    private EntityManagerInterface $em;
    /** @var EntityRepository<Store> */
    private EntityRepository $repository;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
        $this->repository = $em->getRepository(Store::class);
    }

    public function save(Store $store): void
    {
        $this->em->persist($store);
        $this->em->flush();
    }

    public function remove(Store $store): void
    {
        $this->em->remove($store);
        $this->em->flush();
    }

    public function findById(int $id): ?Store { return $this->repository->find($id); }
    public function findByCode(string $code): ?Store { return $this->repository->findOneBy(['code' => $code]); }
    public function findAll(): array { return $this->repository->findAll(); }
}
