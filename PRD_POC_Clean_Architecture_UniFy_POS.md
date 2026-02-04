# PRD - POC Clean Architecture pour UniFy POS

## Document Information

| Attribut | Valeur |
|----------|--------|
| **Projet** | POC Clean Architecture - UniFy POS |
| **Version** | 1.0 |
| **Date** | 2026-02-03 |
| **Auteur** | Tom (Rythme Code / WShop GROUP) |
| **Stack** | PHP 8.3+, Symfony 7.x, Doctrine ORM 3.x |
| **Environnement** | Windows 11, Laragon |

---

## 1. Contexte et Objectif

### 1.1 Contexte

L'équipe UniFy POS débat de l'architecture à adopter pour le backend API (`pos-backend-api`). Deux approches sont en discussion :

| Approche | Description |
|----------|-------------|
| **Option A** | 1 Entité Domain pure + Mapping XML externe |
| **Option B** | 2 Entités (Domain pure + Infrastructure avec annotations Doctrine) |

Ce POC vise à **prouver que l'Option A est viable** et ne dégrade pas la Developer Experience (DX).

### 1.2 Objectif du POC

Démontrer que l'approche **"1 Entité Domain + Mapping XML"** permet :

1. ✅ Générer des migrations automatiquement (`make:migration`)
2. ✅ Gérer les relations Doctrine (OneToMany, ManyToOne, ManyToMany)
3. ✅ Utiliser le Lazy Loading
4. ✅ Utiliser le Query Builder sans friction
5. ✅ Persister des Value Objects (Embedded)
6. ✅ Gérer les cascades (persist, remove)
7. ✅ Maintenir une excellente DX

### 1.3 Critères de Succès

Le POC est réussi si :

- [ ] `php bin/console make:migration` génère une migration valide
- [ ] `php bin/console doctrine:migrations:migrate` s'exécute sans erreur
- [ ] Les tests d'intégration passent (CRUD + relations + queries)
- [ ] Le code Domain ne contient AUCUNE dépendance Doctrine ORM
- [ ] La DX est fluide (autocomplétion IDE, pas de friction)

---

## 2. Spécifications Fonctionnelles

### 2.1 Domaine Métier Simulé

Le POC simule une partie simplifiée du domaine UniFy POS :

```
┌─────────────────────────────────────────────────────────────────┐
│                        DOMAINE POC                              │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│   ┌──────────┐         ┌──────────────┐         ┌──────────┐  │
│   │  Store   │ 1    * │    Sale      │ 1    * │ SaleLine │  │
│   │          │─────────│              │─────────│          │  │
│   └──────────┘         └──────────────┘         └──────────┘  │
│                               │                               │
│                               │ 1                             │
│                               │                               │
│                               ▼ *                             │
│                        ┌──────────────┐                       │
│                        │   Payment    │                       │
│                        └──────────────┘                       │
│                                                                 │
│   Value Objects: Money, Address                                │
│   Enum: SaleStatus, PaymentMethod                              │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

### 2.2 Entités et Relations

#### Store (Magasin)
- `id`: int (PK, auto-increment)
- `code`: string (unique, ex: "MAG001")
- `name`: string
- `address`: Address (Value Object embedded)
- `isActive`: bool
- `createdAt`: DateTimeImmutable

**Relations :**
- OneToMany → Sale

#### Sale (Vente)
- `id`: int (PK, auto-increment)
- `receiptNumber`: string (unique, ex: "T20260203MAG00100001")
- `status`: SaleStatus (enum)
- `totalHt`: Money (Value Object embedded)
- `totalTax`: Money (Value Object embedded)
- `totalTtc`: Money (Value Object embedded)
- `operatorCode`: string
- `createdAt`: DateTimeImmutable
- `certifiedAt`: ?DateTimeImmutable

**Relations :**
- ManyToOne → Store
- OneToMany → SaleLine (cascade persist, remove, orphanRemoval)
- OneToMany → Payment (cascade persist, remove, orphanRemoval)

#### SaleLine (Ligne de vente)
- `id`: int (PK, auto-increment)
- `lineNumber`: int
- `productSku`: string
- `productName`: string
- `quantity`: int
- `unitPriceHt`: Money (Value Object embedded)
- `taxRate`: float (ex: 20.00 pour 20%)
- `totalHt`: Money (Value Object embedded)
- `totalTtc`: Money (Value Object embedded)

**Relations :**
- ManyToOne → Sale

#### Payment (Paiement)
- `id`: int (PK, auto-increment)
- `method`: PaymentMethod (enum)
- `amount`: Money (Value Object embedded)
- `reference`: ?string (ex: numéro de transaction CB)
- `paidAt`: DateTimeImmutable

**Relations :**
- ManyToOne → Sale

### 2.3 Value Objects

#### Money
```php
final class Money
{
    private int $cents;      // Montant en centimes
    private string $currency; // Code devise (EUR, USD)
    
    // Méthodes: fromCents(), fromFloat(), add(), subtract(), equals(), format()
}
```

#### Address
```php
final class Address
{
    private string $street;
    private string $postalCode;
    private string $city;
    private string $country;
    
    // Méthodes: toString(), equals()
}
```

### 2.4 Enums

#### SaleStatus
```php
enum SaleStatus: string
{
    case DRAFT = 'draft';
    case PENDING_PAYMENT = 'pending_payment';
    case PENDING_CERTIFICATION = 'pending_certification';
    case CERTIFIED = 'certified';
    case CANCELLED = 'cancelled';
}
```

#### PaymentMethod
```php
enum PaymentMethod: string
{
    case CASH = 'cash';
    case CARD = 'card';
    case GIFT_CARD = 'gift_card';
    case PAYMENT_LINK = 'payment_link';
}
```

---

## 3. Spécifications Techniques

### 3.1 Structure des Dossiers

```
poc-clean-architecture/
├── src/
│   ├── Domain/                              # 🟡 COUCHE DOMAIN (pure PHP)
│   │   ├── Store/
│   │   │   └── Entity/
│   │   │       └── Store.php
│   │   │
│   │   ├── Sale/
│   │   │   ├── Entity/
│   │   │   │   ├── Sale.php
│   │   │   │   ├── SaleLine.php
│   │   │   │   ├── Payment.php
│   │   │   │   ├── SaleStatus.php          # Enum
│   │   │   │   └── PaymentMethod.php       # Enum
│   │   │   └── Exception/
│   │   │       └── SaleException.php
│   │   │
│   │   └── Shared/
│   │       └── ValueObject/
│   │           ├── Money.php
│   │           └── Address.php
│   │
│   ├── Application/                         # 🟢 COUCHE APPLICATION
│   │   └── Sale/
│   │       └── Port/
│   │           ├── SaleRepositoryInterface.php
│   │           └── StoreRepositoryInterface.php
│   │
│   └── Infrastructure/                      # 🔵 COUCHE INFRASTRUCTURE
│       └── Persistence/
│           └── Doctrine/
│               ├── Mapping/                 # Mapping XML
│               │   ├── Store.orm.xml
│               │   ├── Sale.orm.xml
│               │   ├── SaleLine.orm.xml
│               │   ├── Payment.orm.xml
│               │   └── Money.orm.xml        # Embedded mapping
│               ├── Type/                    # Custom Doctrine Types
│               │   ├── SaleStatusType.php
│               │   └── PaymentMethodType.php
│               └── Repository/
│                   ├── DoctrineSaleRepository.php
│                   └── DoctrineStoreRepository.php
│
├── config/
│   └── packages/
│       └── doctrine.yaml                    # Configuration Doctrine
│
├── migrations/                              # Migrations générées
│
└── tests/
    ├── Unit/
    │   └── Domain/
    │       ├── MoneyTest.php
    │       └── SaleTest.php
    └── Integration/
        └── Persistence/
            ├── SaleRepositoryTest.php
            └── StoreRepositoryTest.php
```

### 3.2 Configuration Doctrine

```yaml
# config/packages/doctrine.yaml
doctrine:
    dbal:
        url: '%env(resolve:DATABASE_URL)%'
        
    orm:
        auto_generate_proxy_classes: true
        enable_lazy_ghost_objects: true
        naming_strategy: doctrine.orm.naming_strategy.underscore_number_aware
        auto_mapping: false
        
        mappings:
            Domain:
                type: xml
                dir: '%kernel.project_dir%/src/Infrastructure/Persistence/Doctrine/Mapping'
                prefix: 'App\Domain'
                alias: Domain
                is_bundle: false
        
        # Custom types pour les enums
        types:
            sale_status: App\Infrastructure\Persistence\Doctrine\Type\SaleStatusType
            payment_method: App\Infrastructure\Persistence\Doctrine\Type\PaymentMethodType
```

### 3.3 Règles d'Implémentation

#### Règle 1 : Pureté du Domain
```php
// ✅ CORRECT - Aucun use Doctrine ORM
namespace App\Domain\Sale\Entity;

class Sale
{
    private ?int $id = null;
    // ...
}

// ❌ INTERDIT - Dépendance Doctrine ORM
namespace App\Domain\Sale\Entity;

use Doctrine\ORM\Mapping as ORM;  // VIOLATION !

#[ORM\Entity]
class Sale { }
```

#### Règle 2 : Collections Doctrine
Les collections OneToMany utilisent `Doctrine\Common\Collections\Collection` dans le Domain. C'est acceptable car c'est une interface de la bibliothèque `doctrine/collections` (pas l'ORM).

```php
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class Sale
{
    /** @var Collection<int, SaleLine> */
    private Collection $lines;
    
    public function __construct()
    {
        $this->lines = new ArrayCollection();
    }
}
```

#### Règle 3 : Constructeurs Privés + Factory Methods
```php
class Sale
{
    private function __construct() {}
    
    public static function create(
        Store $store,
        string $receiptNumber,
        string $operatorCode
    ): self {
        $sale = new self();
        $sale->store = $store;
        $sale->receiptNumber = $receiptNumber;
        $sale->operatorCode = $operatorCode;
        $sale->status = SaleStatus::DRAFT;
        $sale->createdAt = new \DateTimeImmutable();
        $sale->lines = new ArrayCollection();
        $sale->payments = new ArrayCollection();
        return $sale;
    }
}
```

#### Règle 4 : Logique Métier dans les Entités
```php
class Sale
{
    public function addLine(SaleLine $line): void
    {
        if ($this->status !== SaleStatus::DRAFT) {
            throw SaleException::cannotModifyNonDraftSale();
        }
        
        $line->setSale($this);
        $this->lines->add($line);
        $this->recalculateTotals();
    }
    
    public function finalize(): void
    {
        if ($this->lines->isEmpty()) {
            throw SaleException::cannotFinalizeEmptySale();
        }
        
        $this->status = SaleStatus::PENDING_PAYMENT;
    }
    
    private function recalculateTotals(): void
    {
        $totalHt = Money::zero('EUR');
        $totalTax = Money::zero('EUR');
        
        foreach ($this->lines as $line) {
            $totalHt = $totalHt->add($line->getTotalHt());
            $totalTax = $totalTax->add($line->getTaxAmount());
        }
        
        $this->totalHt = $totalHt;
        $this->totalTax = $totalTax;
        $this->totalTtc = $totalHt->add($totalTax);
    }
}
```

### 3.4 Exemple de Mapping XML Complet

```xml
<!-- src/Infrastructure/Persistence/Doctrine/Mapping/Sale.orm.xml -->
<?xml version="1.0" encoding="UTF-8"?>
<doctrine-mapping xmlns="http://doctrine-project.org/schemas/orm/doctrine-mapping"
                  xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                  xsi:schemaLocation="http://doctrine-project.org/schemas/orm/doctrine-mapping
                                      https://www.doctrine-project.org/schemas/orm/doctrine-mapping.xsd">

    <entity name="App\Domain\Sale\Entity\Sale" table="sales">
        
        <id name="id" type="integer" column="id">
            <generator strategy="AUTO"/>
        </id>
        
        <field name="receiptNumber" type="string" column="receipt_number" length="50" unique="true"/>
        
        <field name="status" type="sale_status" column="status"/>
        
        <field name="operatorCode" type="string" column="operator_code" length="20"/>
        
        <field name="createdAt" type="datetime_immutable" column="created_at"/>
        
        <field name="certifiedAt" type="datetime_immutable" column="certified_at" nullable="true"/>
        
        <!-- Value Objects Embedded -->
        <embedded name="totalHt" class="App\Domain\Shared\ValueObject\Money" column-prefix="total_ht_"/>
        <embedded name="totalTax" class="App\Domain\Shared\ValueObject\Money" column-prefix="total_tax_"/>
        <embedded name="totalTtc" class="App\Domain\Shared\ValueObject\Money" column-prefix="total_ttc_"/>
        
        <!-- Relations -->
        <many-to-one field="store" target-entity="App\Domain\Store\Entity\Store">
            <join-column name="store_id" referenced-column-name="id" nullable="false"/>
        </many-to-one>
        
        <one-to-many field="lines" target-entity="App\Domain\Sale\Entity\SaleLine" mapped-by="sale" orphan-removal="true">
            <cascade>
                <cascade-persist/>
                <cascade-remove/>
            </cascade>
            <order-by>
                <order-by-field name="lineNumber" direction="ASC"/>
            </order-by>
        </one-to-many>
        
        <one-to-many field="payments" target-entity="App\Domain\Sale\Entity\Payment" mapped-by="sale" orphan-removal="true">
            <cascade>
                <cascade-persist/>
                <cascade-remove/>
            </cascade>
        </one-to-many>
        
    </entity>

</doctrine-mapping>
```

```xml
<!-- src/Infrastructure/Persistence/Doctrine/Mapping/Money.orm.xml -->
<?xml version="1.0" encoding="UTF-8"?>
<doctrine-mapping xmlns="http://doctrine-project.org/schemas/orm/doctrine-mapping"
                  xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                  xsi:schemaLocation="http://doctrine-project.org/schemas/orm/doctrine-mapping
                                      https://www.doctrine-project.org/schemas/orm/doctrine-mapping.xsd">

    <embeddable name="App\Domain\Shared\ValueObject\Money">
        <field name="cents" type="integer" column="cents"/>
        <field name="currency" type="string" column="currency" length="3"/>
    </embeddable>

</doctrine-mapping>
```

---

## 4. Tests à Implémenter

### 4.1 Tests Unitaires (Domain)

```php
// tests/Unit/Domain/MoneyTest.php
class MoneyTest extends TestCase
{
    public function test_can_add_two_money_objects(): void
    {
        $a = Money::fromCents(1000, 'EUR');
        $b = Money::fromCents(500, 'EUR');
        
        $result = $a->add($b);
        
        $this->assertEquals(1500, $result->getCents());
    }
    
    public function test_cannot_add_different_currencies(): void
    {
        $eur = Money::fromCents(1000, 'EUR');
        $usd = Money::fromCents(1000, 'USD');
        
        $this->expectException(\InvalidArgumentException::class);
        $eur->add($usd);
    }
}
```

```php
// tests/Unit/Domain/SaleTest.php
class SaleTest extends TestCase
{
    public function test_can_add_line_to_draft_sale(): void
    {
        $sale = $this->createDraftSale();
        $line = $this->createSaleLine();
        
        $sale->addLine($line);
        
        $this->assertCount(1, $sale->getLines());
    }
    
    public function test_cannot_add_line_to_finalized_sale(): void
    {
        $sale = $this->createFinalizedSale();
        $line = $this->createSaleLine();
        
        $this->expectException(SaleException::class);
        $sale->addLine($line);
    }
    
    public function test_totals_are_recalculated_when_adding_line(): void
    {
        $sale = $this->createDraftSale();
        
        // Ligne: 2 x 10€ HT, TVA 20%
        $line = SaleLine::create(
            lineNumber: 1,
            productSku: 'PRD001',
            productName: 'Test Product',
            quantity: 2,
            unitPriceHt: Money::fromCents(1000, 'EUR'),
            taxRate: 20.00
        );
        
        $sale->addLine($line);
        
        $this->assertEquals(2000, $sale->getTotalHt()->getCents());  // 20€
        $this->assertEquals(400, $sale->getTotalTax()->getCents());  // 4€
        $this->assertEquals(2400, $sale->getTotalTtc()->getCents()); // 24€
    }
}
```

### 4.2 Tests d'Intégration (Infrastructure)

```php
// tests/Integration/Persistence/SaleRepositoryTest.php
class SaleRepositoryTest extends KernelTestCase
{
    private SaleRepositoryInterface $repository;
    private EntityManagerInterface $em;
    
    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $this->em = $kernel->getContainer()->get('doctrine')->getManager();
        $this->repository = $kernel->getContainer()->get(SaleRepositoryInterface::class);
        
        // Clean database
        $this->em->getConnection()->executeStatement('DELETE FROM payments');
        $this->em->getConnection()->executeStatement('DELETE FROM sale_lines');
        $this->em->getConnection()->executeStatement('DELETE FROM sales');
        $this->em->getConnection()->executeStatement('DELETE FROM stores');
    }
    
    public function test_can_persist_and_retrieve_sale(): void
    {
        // Arrange
        $store = Store::create('MAG001', 'Boutique Paris', Address::create(
            '123 rue de Paris', '75001', 'Paris', 'FR'
        ));
        $this->em->persist($store);
        
        $sale = Sale::create($store, 'T20260203001', 'VEN001');
        $sale->addLine(SaleLine::create(
            lineNumber: 1,
            productSku: 'PRD001',
            productName: 'Chemise',
            quantity: 2,
            unitPriceHt: Money::fromCents(2500, 'EUR'),
            taxRate: 20.00
        ));
        
        // Act
        $this->repository->save($sale);
        $this->em->clear();
        
        $retrieved = $this->repository->findByReceiptNumber('T20260203001');
        
        // Assert
        $this->assertNotNull($retrieved);
        $this->assertEquals('T20260203001', $retrieved->getReceiptNumber());
        $this->assertCount(1, $retrieved->getLines());
        $this->assertEquals(5000, $retrieved->getTotalHt()->getCents());
    }
    
    public function test_lazy_loading_works(): void
    {
        // Arrange
        $store = $this->createStoreWithSales(5);
        $this->em->clear();
        
        // Act - Charger uniquement le store
        $loadedStore = $this->em->find(Store::class, $store->getId());
        
        // Assert - Les ventes ne sont pas encore chargées
        $this->assertFalse($loadedStore->getSales()->isInitialized());
        
        // Déclencher le lazy loading
        $salesCount = $loadedStore->getSales()->count();
        
        $this->assertTrue($loadedStore->getSales()->isInitialized());
        $this->assertEquals(5, $salesCount);
    }
    
    public function test_query_builder_works(): void
    {
        // Arrange
        $store = $this->createStoreWithSales(10);
        $this->em->clear();
        
        // Act - Query avec QueryBuilder
        $sales = $this->repository->findByStoreAndDateRange(
            $store->getId(),
            new \DateTimeImmutable('-1 day'),
            new \DateTimeImmutable('+1 day')
        );
        
        // Assert
        $this->assertCount(10, $sales);
    }
    
    public function test_cascade_remove_works(): void
    {
        // Arrange
        $store = Store::create('MAG001', 'Test', Address::create('...', '75001', 'Paris', 'FR'));
        $this->em->persist($store);
        
        $sale = Sale::create($store, 'T001', 'VEN001');
        $sale->addLine(SaleLine::create(1, 'PRD001', 'Test', 1, Money::fromCents(1000, 'EUR'), 20.00));
        $sale->addPayment(Payment::create(PaymentMethod::CASH, Money::fromCents(1200, 'EUR')));
        $this->em->persist($sale);
        $this->em->flush();
        
        $saleId = $sale->getId();
        
        // Act - Supprimer la vente
        $this->em->remove($sale);
        $this->em->flush();
        $this->em->clear();
        
        // Assert - Les lignes et paiements sont supprimés (cascade)
        $linesCount = $this->em->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM sale_lines WHERE sale_id = ?',
            [$saleId]
        );
        $paymentsCount = $this->em->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM payments WHERE sale_id = ?',
            [$saleId]
        );
        
        $this->assertEquals(0, $linesCount);
        $this->assertEquals(0, $paymentsCount);
    }
}
```

---

## 5. Commandes de Validation

### 5.1 Création du Projet

```bash
# Créer le projet Symfony
composer create-project symfony/skeleton poc-clean-architecture

# Installer les dépendances
cd poc-clean-architecture
composer require symfony/orm-pack
composer require --dev symfony/maker-bundle
composer require --dev phpunit/phpunit
composer require --dev symfony/test-pack
```

### 5.2 Validation Doctrine

```bash
# Valider le mapping XML
php bin/console doctrine:mapping:info

# Vérifier la correspondance avec la BDD
php bin/console doctrine:schema:validate

# Générer une migration (PREUVE CLÉ !)
php bin/console make:migration

# Exécuter la migration
php bin/console doctrine:migrations:migrate
```

### 5.3 Exécution des Tests

```bash
# Tests unitaires
php bin/phpunit tests/Unit

# Tests d'intégration
php bin/phpunit tests/Integration

# Tous les tests
php bin/phpunit
```

---

## 6. Critères d'Acceptation Détaillés

### 6.1 Migrations Automatiques

| # | Critère | Commande | Résultat Attendu |
|---|---------|----------|------------------|
| 1 | Mapping valide | `doctrine:mapping:info` | Liste toutes les entités |
| 2 | Schéma valide | `doctrine:schema:validate` | "OK" ou warnings acceptables |
| 3 | Migration générée | `make:migration` | Fichier créé dans `migrations/` |
| 4 | Migration exécutable | `doctrine:migrations:migrate` | Tables créées |

### 6.2 Relations Doctrine

| # | Relation | Test | Résultat Attendu |
|---|----------|------|------------------|
| 1 | ManyToOne (Sale→Store) | Persist Sale avec Store | FK correcte |
| 2 | OneToMany (Sale→Lines) | Ajouter lignes à Sale | Cascade persist |
| 3 | Lazy Loading | Charger Sale sans Lines | Lines non chargées |
| 4 | Eager Loading | Query avec JOIN | Lines chargées |
| 5 | Orphan Removal | Retirer ligne de Sale | Ligne supprimée |

### 6.3 Value Objects

| # | VO | Test | Résultat Attendu |
|---|-----|------|------------------|
| 1 | Money embedded | Persist Sale | Colonnes `total_ht_cents`, `total_ht_currency` |
| 2 | Address embedded | Persist Store | Colonnes `address_*` |
| 3 | Hydratation | Charger depuis BDD | VO reconstruit correctement |

### 6.4 Query Builder

| # | Query | Test | Résultat Attendu |
|---|-------|------|------------------|
| 1 | Simple | `findById` | Entité retournée |
| 2 | Avec filtre | `findByStatus` | Liste filtrée |
| 3 | Avec JOIN | `findWithLines` | Relations chargées |
| 4 | Agrégation | `countByStore` | Résultat numérique |

---

## 7. Livrables Attendus

### 7.1 Fichiers à Créer

```
poc-clean-architecture/
├── src/
│   ├── Domain/
│   │   ├── Store/Entity/Store.php
│   │   ├── Sale/Entity/Sale.php
│   │   ├── Sale/Entity/SaleLine.php
│   │   ├── Sale/Entity/Payment.php
│   │   ├── Sale/Entity/SaleStatus.php
│   │   ├── Sale/Entity/PaymentMethod.php
│   │   ├── Sale/Exception/SaleException.php
│   │   └── Shared/ValueObject/Money.php
│   │   └── Shared/ValueObject/Address.php
│   ├── Application/
│   │   └── Sale/Port/SaleRepositoryInterface.php
│   │   └── Sale/Port/StoreRepositoryInterface.php
│   └── Infrastructure/
│       └── Persistence/Doctrine/
│           ├── Mapping/Store.orm.xml
│           ├── Mapping/Sale.orm.xml
│           ├── Mapping/SaleLine.orm.xml
│           ├── Mapping/Payment.orm.xml
│           ├── Mapping/Money.orm.xml
│           ├── Mapping/Address.orm.xml
│           ├── Type/SaleStatusType.php
│           ├── Type/PaymentMethodType.php
│           ├── Repository/DoctrineSaleRepository.php
│           └── Repository/DoctrineStoreRepository.php
├── config/packages/doctrine.yaml
├── tests/
│   ├── Unit/Domain/MoneyTest.php
│   ├── Unit/Domain/SaleTest.php
│   └── Integration/Persistence/SaleRepositoryTest.php
└── README.md (instructions d'exécution)
```

### 7.2 Documentation

Le README.md doit inclure :
1. Instructions d'installation
2. Configuration de la base de données
3. Commandes pour valider le POC
4. Résultats attendus
5. Conclusion sur la viabilité de l'approche

---

## 8. Notes pour Claude Code

### 8.1 Priorités d'Implémentation

1. **D'abord** : Entités Domain + Value Objects (sans Doctrine)
2. **Ensuite** : Mapping XML
3. **Puis** : Configuration Doctrine
4. **Après** : Repositories Infrastructure
5. **Enfin** : Tests

### 8.2 Points d'Attention

- Utiliser `Doctrine\Common\Collections\Collection` (accepté dans Domain)
- Les enums PHP 8.1+ nécessitent des Doctrine Types custom
- Le mapping `embeddable` pour Money et Address
- Tester avec SQLite pour simplifier (ou MySQL si préféré)

### 8.3 Validation Continue

Après chaque étape majeure, exécuter :
```bash
php bin/console doctrine:mapping:info
php bin/console doctrine:schema:validate
```

---

## 9. Ressources de Référence

- [Doctrine XML Mapping Reference](https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/xml-mapping.html)
- [Symfony Doctrine Configuration](https://symfony.com/doc/current/doctrine.html)
- [Clean Architecture - Robert C. Martin](https://blog.cleancoder.com/uncle-bob/2012/08/13/the-clean-architecture.html)
- [Domain-Driven Design in PHP](https://leanpub.com/ddd-in-php)

---

**Fin du PRD**
