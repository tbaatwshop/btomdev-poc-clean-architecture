<?php

declare(strict_types=1);

namespace App\Tests\Integration\Sale\Persistence;

use App\Sale\Application\Port\SaleRepositoryInterface;
use App\Sale\Domain\Entity\Payment;
use App\Sale\Domain\Entity\PaymentMethod;
use App\Sale\Domain\Entity\Sale;
use App\Sale\Domain\Entity\SaleLine;
use App\Sale\Domain\Entity\Store;
use App\Shared\Domain\ValueObject\Address;
use App\Shared\Domain\ValueObject\Money;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Tests d'intégration : vérifie que Doctrine persiste et hydrate correctement
 * les entités Domain via le mapping XML.
 */
final class SaleRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private SaleRepositoryInterface $saleRepository;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $this->em = $container->get('doctrine.orm.entity_manager');
        $this->saleRepository = $container->get(SaleRepositoryInterface::class);

        // Créer le schéma pour les tests (BDD SQLite en mémoire ou fichier)
        $schemaTool = new \Doctrine\ORM\Tools\SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    private function createStore(): Store
    {
        $store = Store::create('MAG001', 'Boutique Test', Address::create('1 rue Test', '75001', 'Paris', 'FR'));
        $this->em->persist($store);
        $this->em->flush();

        return $store;
    }

    // =========================================================================
    // Persist & Retrieve
    // =========================================================================

    public function test_can_persist_and_retrieve_sale(): void
    {
        $store = $this->createStore();

        // Créer une vente avec une ligne
        $sale = Sale::create($store, 'T20260203001', 'VEN001');
        $sale->addLine(SaleLine::create(1, 'PRD001', 'Chemise', 2, Money::fromCents(2500, 'EUR'), 20.00));

        $this->saleRepository->save($sale);

        // Vider le cache Doctrine pour forcer le rechargement depuis la BDD
        $this->em->clear();

        $retrieved = $this->saleRepository->findByReceiptNumber('T20260203001');

        $this->assertNotNull($retrieved);
        $this->assertSame('T20260203001', $retrieved->getReceiptNumber());
        $this->assertSame('VEN001', $retrieved->getOperatorCode());
    }

    public function test_value_objects_are_persisted_correctly(): void
    {
        $store = $this->createStore();

        $sale = Sale::create($store, 'T002', 'VEN001');
        $sale->addLine(SaleLine::create(1, 'PRD001', 'Test', 2, Money::fromCents(1000, 'EUR'), 20.00));
        $this->saleRepository->save($sale);
        $this->em->clear();

        $retrieved = $this->saleRepository->findByReceiptNumber('T002');

        // Vérifie que les Value Objects Money sont bien hydratés
        $this->assertSame(2000, $retrieved->getTotalHt()->getCents());
        $this->assertSame('EUR', $retrieved->getTotalHt()->getCurrency());
        $this->assertSame(400, $retrieved->getTotalTax()->getCents());
        $this->assertSame(2400, $retrieved->getTotalTtc()->getCents());
    }

    public function test_relations_are_loaded(): void
    {
        $store = $this->createStore();

        $sale = Sale::create($store, 'T003', 'VEN001');
        $sale->addLine(SaleLine::create(1, 'PRD001', 'Produit A', 1, Money::fromCents(1000, 'EUR'), 20.00));
        $sale->addLine(SaleLine::create(2, 'PRD002', 'Produit B', 3, Money::fromCents(500, 'EUR'), 20.00));
        $this->saleRepository->save($sale);
        $this->em->clear();

        $retrieved = $this->saleRepository->findByReceiptNumber('T003');

        // Vérifie que les relations OneToMany sont chargées
        $this->assertCount(2, $retrieved->getLines());
        $this->assertSame('PRD001', $retrieved->getLines()->first()->getProductSku());
        $this->assertSame('MAG001', $retrieved->getStore()->getCode());
    }

    // =========================================================================
    // Cascade Remove
    // =========================================================================

    public function test_cascade_remove_deletes_lines_and_payments(): void
    {
        $store = $this->createStore();

        $sale = Sale::create($store, 'T004', 'VEN001');
        $sale->addLine(SaleLine::create(1, 'PRD001', 'Test', 1, Money::fromCents(1000, 'EUR'), 20.00));
        $sale->finalize();
        $sale->addPayment(Payment::create(PaymentMethod::CASH, Money::fromCents(1200, 'EUR')));
        $this->saleRepository->save($sale);
        $this->em->flush();

        $saleId = $sale->getId();

        // Supprimer la vente
        $this->saleRepository->remove($sale);
        $this->em->clear();

        // Vérifier que les lignes et paiements sont supprimés (cascade)
        $linesCount = $this->em->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM sale_lines WHERE sale_id = ?',
            [$saleId]
        );
        $paymentsCount = $this->em->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM payments WHERE sale_id = ?',
            [$saleId]
        );

        $this->assertSame(0, (int) $linesCount);
        $this->assertSame(0, (int) $paymentsCount);
    }

    // =========================================================================
    // Query Builder
    // =========================================================================

    public function test_find_by_store_and_date_range(): void
    {
        $store = $this->createStore();

        // Créer 3 ventes
        for ($i = 1; $i <= 3; $i++) {
            $sale = Sale::create($store, 'T10' . $i, 'VEN001');
            $sale->addLine(SaleLine::create(1, 'PRD001', 'Test', 1, Money::fromCents(1000, 'EUR'), 20.00));
            $this->saleRepository->save($sale);
        }
        $this->em->clear();

        $sales = $this->saleRepository->findByStoreAndDateRange(
            $store->getId(),
            new \DateTimeImmutable('-1 day'),
            new \DateTimeImmutable('+1 day')
        );

        $this->assertCount(3, $sales);
    }

    public function test_count_by_store(): void
    {
        $store = $this->createStore();

        for ($i = 1; $i <= 5; $i++) {
            $sale = Sale::create($store, 'T20' . $i, 'VEN001');
            $sale->addLine(SaleLine::create(1, 'PRD001', 'Test', 1, Money::fromCents(100, 'EUR'), 20.00));
            $this->saleRepository->save($sale);
        }

        $count = $this->saleRepository->countByStore($store->getId());

        $this->assertSame(5, $count);
    }
}
