# ==============================================================================
# Makefile - POC Clean Architecture UniFy POS
# ==============================================================================
# Usage : make <commande>
# Aide  : make help
# ==============================================================================

# Variables
PHP       = php
CONSOLE   = $(PHP) bin/console
COMPOSER  = composer
PORT      = 8000
DB_FILE   = var/data.db
PID_FILE  = var/server.pid

# Couleurs (via printf pour compatibilite Windows/PowerShell)
GREEN  = \033[0;32m
YELLOW = \033[0;33m
CYAN   = \033[0;36m
RED    = \033[0;31m
NC     = \033[0m

.DEFAULT_GOAL := help

# ==============================================================================
# AIDE
# ==============================================================================

.PHONY: help
help: ## Affiche cette aide
	@printf "\n"
	@printf "$(CYAN)POC Clean Architecture - UniFy POS$(NC)\n"
	@printf "$(CYAN)===================================$(NC)\n"
	@printf "\n"
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | \
		awk 'BEGIN {FS = ":.*?## "}; {printf "  $(GREEN)%-20s$(NC) %s\n", $$1, $$2}'
	@printf "\n"

# ==============================================================================
# INSTALLATION
# ==============================================================================

.PHONY: install
install: ## Installe le projet (dependances + BDD + migration)
	@printf "$(CYAN)>>> Installation du projet...$(NC)\n"
	$(COMPOSER) install
	@$(MAKE) db-migrate
	@printf "$(GREEN)>>> Installation terminee !$(NC)\n"

.PHONY: composer-install
composer-install: ## Installe les dependances Composer
	$(COMPOSER) install

# ==============================================================================
# SERVEUR
# ==============================================================================

.PHONY: start
start: ## Demarre le serveur PHP sur le port 8000
	@printf "$(CYAN)>>> Demarrage du serveur sur http://localhost:$(PORT)$(NC)\n"
	@$(PHP) -S localhost:$(PORT) -t public & echo $$! > $(PID_FILE)
	@printf "$(GREEN)>>> Serveur demarre (PID: $$(cat $(PID_FILE)))$(NC)\n"
	@printf "$(YELLOW)>>> Pour arreter : make stop$(NC)\n"

.PHONY: stop
stop: ## Arrete le serveur PHP
	@if [ -f $(PID_FILE) ]; then \
		kill $$(cat $(PID_FILE)) 2>/dev/null && \
		rm -f $(PID_FILE) && \
		printf "$(GREEN)>>> Serveur arrete$(NC)\n"; \
	else \
		printf "$(YELLOW)>>> Aucun serveur en cours$(NC)\n"; \
	fi

.PHONY: restart
restart: stop start ## Redemarre le serveur PHP

# ==============================================================================
# BASE DE DONNEES
# ==============================================================================

.PHONY: db-create
db-create: ## Cree la base de donnees SQLite (auto-creee par la migration)
	@printf "$(CYAN)>>> SQLite : la BDD est creee automatiquement par la migration$(NC)\n"
	@mkdir -p var

.PHONY: db-drop
db-drop: ## Supprime la base de donnees SQLite
	@printf "$(RED)>>> Suppression de la base de donnees...$(NC)\n"
	@rm -f $(DB_FILE)
	@printf "$(YELLOW)>>> Base de donnees supprimee$(NC)\n"

.PHONY: db-migrate
db-migrate: ## Execute les migrations
	@printf "$(CYAN)>>> Execution des migrations...$(NC)\n"
	$(CONSOLE) doctrine:migrations:migrate --no-interaction
	@printf "$(GREEN)>>> Migrations executees$(NC)\n"

.PHONY: db-validate
db-validate: ## Valide le mapping Doctrine et la synchro BDD
	@printf "$(CYAN)>>> Validation du mapping et du schema...$(NC)\n"
	$(CONSOLE) doctrine:mapping:info
	@printf "\n"
	$(CONSOLE) doctrine:schema:validate

.PHONY: db-reset
db-reset: db-drop db-migrate ## Reset complet de la BDD (drop + migrate)
	@printf "$(GREEN)>>> Base de donnees reinitialisee$(NC)\n"

.PHONY: db-diff
db-diff: ## Genere une nouvelle migration a partir des differences
	$(CONSOLE) make:migration

# ==============================================================================
# TESTS
# ==============================================================================

.PHONY: test
test: ## Lance tous les tests
	@printf "$(CYAN)>>> Lancement de tous les tests...$(NC)\n"
	$(PHP) bin/phpunit
	@printf "$(GREEN)>>> Tests termines$(NC)\n"

.PHONY: test-unit
test-unit: ## Lance les tests unitaires
	@printf "$(CYAN)>>> Tests unitaires...$(NC)\n"
	$(PHP) bin/phpunit tests/Unit

.PHONY: test-integration
test-integration: ## Lance les tests d'integration
	@printf "$(CYAN)>>> Tests d'integration...$(NC)\n"
	$(PHP) bin/phpunit tests/Integration

.PHONY: test-functional
test-functional: ## Lance les tests fonctionnels
	@printf "$(CYAN)>>> Tests fonctionnels...$(NC)\n"
	$(PHP) bin/phpunit tests/Functional

.PHONY: test-coverage
test-coverage: ## Lance les tests avec couverture de code
	@printf "$(CYAN)>>> Tests avec couverture...$(NC)\n"
	XDEBUG_MODE=coverage $(PHP) bin/phpunit --coverage-text

# ==============================================================================
# QUALITE
# ==============================================================================

.PHONY: mapping-info
mapping-info: ## Affiche les entites mappees par Doctrine
	$(CONSOLE) doctrine:mapping:info

.PHONY: routes
routes: ## Affiche toutes les routes de l'API
	$(CONSOLE) debug:router --show-controllers

.PHONY: cache-clear
cache-clear: ## Vide le cache Symfony
	$(CONSOLE) cache:clear

# ==============================================================================
# VERIFICATION CLEAN ARCHITECTURE
# ==============================================================================

.PHONY: check-domain-purity
check-domain-purity: ## Verifie que le Domain ne depend pas de Doctrine ORM
	@printf "$(CYAN)>>> Verification de la purete du Domain...$(NC)\n"
	@if grep -r "Doctrine\\\\ORM" src/Sale/Domain/ src/Shared/Domain/ 2>/dev/null; then \
		printf "$(RED)>>> VIOLATION ! Le Domain depend de Doctrine ORM$(NC)\n"; \
		exit 1; \
	else \
		printf "$(GREEN)>>> OK - Le Domain ne contient aucune dependance Doctrine ORM$(NC)\n"; \
	fi

# ==============================================================================
# DEMO WORKFLOW COMPLET
# ==============================================================================

.PHONY: demo
demo: ## Execute le workflow complet de demo (cree store + sale + payment + certify)
	@printf "$(CYAN)>>> Demo du workflow complet$(NC)\n"
	@printf "\n"
	@printf "$(YELLOW)1. Creation d'un magasin...$(NC)\n"
	@curl -s -X POST http://localhost:$(PORT)/api/stores \
		-H "Content-Type: application/json" \
		-d '{"code":"DEMO01","name":"Boutique Demo","address":{"street":"1 rue de la Demo","postalCode":"75001","city":"Paris","country":"FR"}}'
	@printf "\n\n"
	@printf "$(YELLOW)2. Creation d'une vente...$(NC)\n"
	@curl -s -X POST http://localhost:$(PORT)/api/sales \
		-H "Content-Type: application/json" \
		-d '{"storeId":1,"operatorCode":"VEN001"}'
	@printf "\n\n"
	@printf "$(YELLOW)3. Ajout d'une ligne (2x T-Shirt 25EUR HT, TVA 20%%)...$(NC)\n"
	@curl -s -X POST http://localhost:$(PORT)/api/sales/1/lines \
		-H "Content-Type: application/json" \
		-d '{"productSku":"TSH001","productName":"T-Shirt Noir","quantity":2,"unitPriceHt":25.00,"taxRate":20.00}'
	@printf "\n\n"
	@printf "$(YELLOW)4. Finalisation de la vente...$(NC)\n"
	@curl -s -X POST http://localhost:$(PORT)/api/sales/1/finalize
	@printf "\n\n"
	@printf "$(YELLOW)5. Paiement par carte (60 EUR)...$(NC)\n"
	@curl -s -X POST http://localhost:$(PORT)/api/sales/1/payments \
		-H "Content-Type: application/json" \
		-d '{"method":"card","amount":60.00,"reference":"TXN-DEMO-001"}'
	@printf "\n\n"
	@printf "$(YELLOW)6. Certification de la vente...$(NC)\n"
	@curl -s -X POST http://localhost:$(PORT)/api/sales/1/certify
	@printf "\n\n"
	@printf "$(GREEN)>>> Demo terminee ! La vente est certifiee.$(NC)\n"
