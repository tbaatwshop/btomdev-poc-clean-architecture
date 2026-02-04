# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

PHP 8.2+ proof-of-concept demonstrating Clean Architecture with Bounded Contexts using Symfony 7.4, Doctrine ORM 3.x with external XML mapping, and SQLite. The key architectural goal is **domain purity** — domain entities contain zero framework imports.

## Commands

### Installation & Server

```bash
make install          # composer install + db-migrate
make start            # Start dev server on port 8000
make stop             # Stop dev server
```

### Testing (PHPUnit 12.5)

```bash
make test                # All tests
make test-unit           # Unit tests only (tests/Unit/)
make test-integration    # Integration tests only (tests/Integration/)
make test-functional     # Functional tests only (tests/Functional/)
make test-coverage       # Coverage report (requires Xdebug)

# Run a single test file
php bin/phpunit tests/Unit/Sale/Domain/SaleTest.php

# Run a single test method
php bin/phpunit tests/Unit/Sale/Domain/SaleTest.php --filter test_sale_is_created_in_draft_status
```

### Database

```bash
make db-migrate       # Run migrations
make db-reset         # Drop + re-migrate
make db-validate      # Validate Doctrine mapping and schema
make db-diff          # Generate migration from entity changes
```

### Quality Checks

```bash
make check-domain-purity   # Verify no Doctrine ORM imports in Domain layer
make routes                # Display all API routes
```

No dedicated linter or formatter is configured. Code follows PSR-12 with `declare(strict_types=1)` on all files.

## Architecture

### Clean Architecture with Bounded Contexts

```
src/
├── Sale/                          # Bounded Context
│   ├── Application/Port/          # Interfaces (SaleRepositoryInterface, StoreRepositoryInterface)
│   ├── Domain/                    # Pure PHP — NO framework imports allowed
│   │   ├── Entity/                # Sale (aggregate root), SaleLine, Payment, Store
│   │   └── Exception/            # Domain exceptions
│   └── Infrastructure/
│       ├── Http/                  # Symfony controllers (REST API)
│       └── Persistence/Doctrine/
│           ├── Mapping/           # XML mapping files (no annotations)
│           ├── Type/              # Custom Doctrine types for enums
│           └── Repository/        # Doctrine implementations of Application ports
└── Shared/                        # Shared Kernel
    ├── Domain/ValueObject/        # Money (cent-based), Address (embeddable)
    └── Infrastructure/Persistence/Doctrine/Mapping/
```

**Dependency rule**: Infrastructure → Application → Domain. Never the reverse.

### Key Patterns

- **Domain Purity**: Domain layer has zero Doctrine/Symfony imports. ORM mapping is done via external XML files in `Infrastructure/Persistence/Doctrine/Mapping/`. Verify with `make check-domain-purity`.
- **XML Mapping Convention**: Filenames strip the namespace prefix — `App\Sale\Domain\Entity\Sale` maps to `Entity.Sale.orm.xml`.
- **Port/Adapter**: Application layer defines repository interfaces (ports); Infrastructure layer provides Doctrine implementations (adapters). Bindings are in `config/services.yaml`.
- **Aggregate Root**: `Sale` is the aggregate root. Child entities (`SaleLine`, `Payment`) are managed through it with cascade persist/remove and orphan removal.
- **Value Objects**: `Money` (immutable, stores cents as int, prevents cross-currency ops) and `Address` (embeddable) live in the Shared Kernel.
- **Custom Doctrine Types**: `SaleStatusType` and `PaymentMethodType` bridge PHP enums (`SaleStatus`, `PaymentMethod`) to the database. Registered in `config/packages/doctrine.yaml`.

### Sale State Machine

```
DRAFT → (finalize) → PENDING_PAYMENT → (fully paid) → PENDING_CERTIFICATION → (certify) → CERTIFIED
  ↓                        ↓
  cancel()               cancel()
  ↓                        ↓
CANCELLED              CANCELLED
```

### API Endpoints (prefix: `/api`)

- **Stores**: CRUD at `/api/stores`
- **Sales**: `/api/sales` (list, create), `/api/sales/{id}` (get)
- **Sale Actions**: `/api/sales/{id}/lines`, `/api/sales/{id}/finalize`, `/api/sales/{id}/payments`, `/api/sales/{id}/certify`, `/api/sales/{id}/cancel`

### Test Pyramid

- **Unit** (`tests/Unit/`): Pure domain logic — Sale lifecycle, Money value object
- **Integration** (`tests/Integration/`): Doctrine persistence, Value Object hydration, cascades
- **Functional** (`tests/Functional/`): Full HTTP API workflow via Symfony's test client

Test environment uses a separate SQLite database (`var/test.db`) configured in `.env.test`.
