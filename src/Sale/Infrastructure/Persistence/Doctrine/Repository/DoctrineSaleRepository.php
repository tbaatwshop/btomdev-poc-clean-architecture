<?php

declare(strict_types=1);

namespace App\Sale\Infrastructure\Persistence\Doctrine\Repository;

use App\Sale\Application\Port\SaleRepositoryInterface;
use App\Sale\Domain\Entity\Sale;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;

/**
 * Implémentation Doctrine du repository Sale.
 * Démontre : QueryBuilder, jointures (fetch join), agrégations (COUNT).
 */
final class DoctrineSaleRepository implements SaleRepositoryInterface
{
    private EntityManagerInterface $em;
    /** @var EntityRepository<Sale> */
    private EntityRepository $repository;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
        $this->repository = $em->getRepository(Sale::class);
    }

    public function save(Sale $sale): void
    {
        $this->em->persist($sale);
        $this->em->flush();
    }

    public function remove(Sale $sale): void
    {
        $this->em->remove($sale);
        $this->em->flush();
    }

    public function findById(int $id): ?Sale { return $this->repository->find($id); }
    public function findByReceiptNumber(string $receiptNumber): ?Sale { return $this->repository->findOneBy(['receiptNumber' => $receiptNumber]); }
    public function findAll(): array { return $this->repository->findAll(); }

    public function findByStoreAndDateRange(int $storeId, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return $this->repository->createQueryBuilder('s')
            ->leftJoin('s.lines', 'l')->addSelect('l')
            ->where('s.store = :storeId')
            ->andWhere('s.createdAt >= :from')
            ->andWhere('s.createdAt <= :to')
            ->setParameter('storeId', $storeId)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->orderBy('s.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countByStore(int $storeId): int
    {
        return (int) $this->repository->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.store = :storeId')
            ->setParameter('storeId', $storeId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function generateReceiptNumber(string $storeCode): string
    {
        $today = new DateTimeImmutable();
        $datePrefix = 'T' . $today->format('Ymd') . $storeCode;

        $lastSale = $this->repository->createQueryBuilder('s')
            ->where('s.receiptNumber LIKE :prefix')
            ->setParameter('prefix', $datePrefix . '%')
            ->orderBy('s.receiptNumber', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        $sequence = $lastSale === null ? 1 : (int) substr($lastSale->getReceiptNumber(), -5) + 1;

        return $datePrefix . str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
    }
}
