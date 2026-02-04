# POC Clean Architecture - UniFy POS

> **1 Entite Domain pure + Mapping XML externe Doctrine**, organise par Bounded Context.

| Stack | PHP 8.3+, Symfony 7.4, Doctrine ORM 3.x, SQLite |
|-------|--------------------------------------------------|
| Architecture | Clean Architecture + Bounded Contexts |

---

## 1. Objectif

Prouver que l'approche **"1 Entite Domain + Mapping XML"** permet :

- Migrations automatiques (`make:migration`)
- Relations Doctrine (OneToMany, ManyToOne), Lazy Loading, QueryBuilder
- Value Objects embedded (Money, Address)
- Cascades (persist, remove, orphanRemoval)
- **Zero dependance `Doctrine\ORM` dans le Domain**

---

## 2. Architecture

### Bounded Contexts

Chaque module metier est un **Bounded Context** autonome avec ses 3 couches :

```
src/
├── Sale/                        <-- Bounded Context "Sale"
│   ├── Application/                 Ports (interfaces)
│   ├── Domain/                      Entites, Enums, Exceptions (PHP pur)
│   └── Infrastructure/              Doctrine, HTTP controllers
│
├── Shared/                      <-- Shared Kernel
│   ├── Domain/                      Value Objects partages
│   └── Infrastructure/              Mapping XML des embeddables
│
└── Kernel.php
```

### Regle de dependance

```
Infrastructure ──▶ Application ──▶ Domain
     🔵                🟢            🟡

Le Domain ne depend de RIEN (PHP pur).
L'Infrastructure implemente les interfaces de l'Application.
```

### Dependency Inversion

```
Application                          Infrastructure
┌────────────────────────┐           ┌──────────────────────────────┐
│ SaleRepositoryInterface │◄──────── │ DoctrineSaleRepository       │
│ (contrat)               │  implements  │ (Doctrine ORM)          │
└────────────────────────┘           └──────────────────────────────┘
```

Le Domain definit le **quoi**, l'Infrastructure fournit le **comment**.

---

## 3. Structure detaillee

```
src/
├── Sale/
│   ├── Application/
│   │   └── Port/
│   │       ├── SaleRepositoryInterface.php      Port repository ventes
│   │       └── StoreRepositoryInterface.php     Port repository magasins
│   ├── Domain/
│   │   ├── Entity/
│   │   │   ├── Sale.php                         Aggregate Root (cycle de vie vente)
│   │   │   ├── SaleLine.php                     Ligne de vente (calculs HT/TTC)
│   │   │   ├── Payment.php                      Paiement (mixte supporte)
│   │   │   ├── Store.php                        Magasin
│   │   │   ├── SaleStatus.php                   Enum statuts
│   │   │   └── PaymentMethod.php                Enum moyens de paiement
│   │   └── Exception/
│   │       └── SaleException.php                Exceptions metier
│   └── Infrastructure/
│       ├── Http/
│       │   ├── SaleController.php               API REST ventes
│       │   └── StoreController.php              API REST magasins
│       └── Persistence/Doctrine/
│           ├── Mapping/                         6 fichiers XML
│           ├── Type/                            SaleStatusType, PaymentMethodType
│           └── Repository/                      DoctrineSaleRepository, DoctrineStoreRepository
│
├── Shared/
│   ├── Domain/
│   │   └── ValueObject/
│   │       ├── Money.php                        Montant (centimes + devise)
│   │       └── Address.php                      Adresse postale
│   └── Infrastructure/Persistence/Doctrine/
│       └── Mapping/                             Money.orm.xml, Address.orm.xml
```

---

## 4. Mapping XML : le pont Domain ↔ BDD

Le mapping XML permet de garder le Domain pur tout en definissant
comment Doctrine persiste les donnees :

```
DOMAIN (PHP pur)                           BDD (SQL)
────────────────                           ────────
Sale::$totalHt (Money)        ◄── XML ──▶ total_ht_cents INT
                                           total_ht_currency VARCHAR(3)

Sale::$status (SaleStatus)    ◄── XML ──▶ status VARCHAR(30)
                                           (via SaleStatusType)

Sale::$store (Store)          ◄── XML ──▶ store_id INT FK

Sale::$lines (Collection)     ◄── XML ──▶ table sale_lines (FK, cascade)
```

Convention de nommage des fichiers XML (prefixe retire) :
- `App\Sale\Domain\Entity\Sale` → `Entity.Sale.orm.xml`
- `App\Shared\Domain\ValueObject\Money` → `ValueObject.Money.orm.xml`

---

## 5. Parcours d'une requete

```
POST /api/sales/1/lines  { "productSku": "TSH001", "quantity": 2, ... }
                │
                ▼
        SaleController::addLine()              ← Infrastructure (HTTP)
                │
                ├── $saleRepository->findById()     ← Port (interface)
                │       └── DoctrineSaleRepository   ← Infrastructure (Doctrine)
                │               └── SELECT FROM sales WHERE id = 1
                │
                ├── SaleLine::create(...)            ← Domain (factory method)
                │       └── calculateTotals()        ← Domain (calcul HT/TTC)
                │
                ├── $sale->addLine($line)            ← Domain (regle metier)
                │       ├── verifie status == DRAFT
                │       └── recalculateTotals()
                │
                └── $saleRepository->save($sale)     ← Port (interface)
                        └── DoctrineSaleRepository    ← Infrastructure (Doctrine)
                                ├── XML Mapping → INSERT sale_lines
                                └── XML Mapping → UPDATE sales SET totals...
                │
                ▼
        JsonResponse 200  { "totalHt": 50.00, "totalTtc": 60.00, ... }
```

---

## 6. Cycle de vie d'une vente

```
 DRAFT ──finalize()──▶ PENDING_PAYMENT ──addPayment()──▶ PENDING_CERTIFICATION ──certify()──▶ CERTIFIED
   │                        │                                                                     ✖
   └── cancel() ──▶ CANCELLED ◄── cancel() ─┘                                          (immuable)
```

---

## 7. Installation et lancement

### Prerequis

- PHP 8.3+ avec extensions `sqlite3` et `pdo_sqlite`
- Composer

### Installation

```bash
make install        # composer install + BDD + migrations
make start          # serveur PHP sur http://localhost:8000
```

### Installation manuelle

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php -S localhost:8000 -t public
```

---

## 8. Tester avec Postman

### Import

1. Ouvrir Postman → **Import** → selectionner `postman_collection.json`
2. Variable `{{baseUrl}}` = `http://localhost:8000`

### Workflow de test

Executer dans l'ordre (dossier **"Sales - Workflow Complet"**) :

| # | Requete | Resultat |
|---|---------|----------|
| 1 | `POST /api/stores` | Store cree (201) |
| 2 | `POST /api/sales` | Sale en "draft" (201) |
| 3 | `POST /api/sales/1/lines` | Ligne ajoutee, totaux calcules |
| 4 | `POST /api/sales/1/finalize` | → "pending_payment" |
| 5 | `POST /api/sales/1/payments` | Paiement carte |
| 6 | `POST /api/sales/1/payments` | Paiement especes → "pending_certification" |
| 7 | `POST /api/sales/1/certify` | → "certified" + date |

### Cas d'erreur

| Test | Resultat attendu |
|------|-----------------|
| Ajouter ligne a vente finalisee | 400 - "not in DRAFT status" |
| Annuler vente certifiee | 400 - "Cannot cancel a certified sale" |
| Finaliser vente vide | 400 - "no lines" |

### Endpoints

**Stores** : `GET/POST /api/stores`, `GET/PUT/DELETE /api/stores/{id}`

**Sales** : `GET/POST /api/sales`, `GET /api/sales/{id}`, `POST /api/sales/{id}/lines`, `/finalize`, `/payments`, `/certify`, `/cancel`

---

## 9. Commandes Makefile

```bash
make help               # Liste toutes les commandes
make install            # Installation complete
make start / stop       # Serveur PHP
make db-reset           # Reset BDD (drop + create + migrate)
make db-validate        # Valide mapping + synchro BDD
make test               # Tous les tests
make check-domain-purity  # Verifie 0 dependance Doctrine\ORM dans le Domain
make demo               # Workflow complet en CLI
```
