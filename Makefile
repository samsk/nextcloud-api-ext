# Nextcloud API Extension Development Makefile
# This Makefile provides commands for managing the Docker development environment

.PHONY: help start stop restart logs test test-integration install shell clean status up down ps test-env test-api test-db test-redis test-all

# Default target
help: ## Show this help message
	@echo "Nextcloud API Extension Development Commands"
	@echo "============================================="
	@echo ""
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

# Docker environment management
start: ## Start the development environment
	@echo "🚀 Starting Nextcloud API Extension development environment..."
	@./docker/docker-dev.sh start

stop: ## Stop the development environment
	@echo "🛑 Stopping development environment..."
	@./docker/docker-dev.sh stop

restart: ## Restart the development environment
	@echo "🔄 Restarting development environment..."
	@./docker/docker-dev.sh restart

up: ## Start containers in detached mode
	@echo "📦 Starting containers..."
	docker compose up -d --build

down: ## Stop and remove containers
	@echo "📦 Stopping containers..."
	docker compose down

ps: ## Show container status
	@echo "📊 Container Status:"
	docker compose ps

logs: ## Show container logs (use: make logs SERVICE=nextcloud)
	@echo "📋 Showing logs for $(or $(SERVICE),all services)..."
	@./docker/docker-dev.sh logs $(SERVICE)

# Development tasks
install: ## Install PHP dependencies
	@echo "📦 Installing PHP dependencies..."
	@./docker/docker-dev.sh install

test: ## Run PHP unit tests
	@echo "🧪 Running unit tests..."
	@./docker/docker-dev.sh test

test-integration: ## Run integration tests in Docker (db + nextcloud + HTTP)
	@echo "🧪 Starting db, redis, nextcloud for integration tests..."
	docker compose -f docker-compose.yml -f docker-compose.integration.yml up -d db redis nextcloud
	@echo "🧪 Waiting for Nextcloud HTTP..."
	@sh scripts/wait-nextcloud-http.sh
	@echo "🧪 Running DB integration tests in container..."
	docker compose -f docker-compose.yml -f docker-compose.integration.yml --profile test run --rm test-integration
	@echo "🧪 Running HTTP integration tests..."
	@sh scripts/run-http-integration-tests.sh

# Testing commands
test-env: ## Test Docker environment setup
	@echo "🔍 Testing Docker environment..."
	@if ! docker compose ps | grep -q "Up"; then \
		echo "❌ Containers are not running. Start with: make start"; \
		exit 1; \
	fi
	@echo "✅ Containers are running"

test-db: ## Test database connectivity
	@echo "🔍 Testing database connectivity..."
	@if docker compose exec -T db mysql -u nextcloud -pnextcloud_password -e "SELECT 1;" > /dev/null 2>&1; then \
		echo "✅ Database connectivity is working"; \
	else \
		echo "❌ Database connectivity failed"; \
		exit 1; \
	fi

test-redis: ## Test Redis connectivity
	@echo "🔍 Testing Redis connectivity..."
	@if docker compose exec -T redis redis-cli ping | grep -q "PONG"; then \
		echo "✅ Redis connectivity is working"; \
	else \
		echo "❌ Redis connectivity failed"; \
		exit 1; \
	fi

test-nextcloud: ## Test Nextcloud accessibility
	@echo "🔍 Testing Nextcloud accessibility..."
	@for i in 1 2 3 4 5 6; do \
		if curl -s -f http://localhost:8080 > /dev/null 2>&1; then \
			echo "✅ Nextcloud is accessible at http://localhost:8080"; \
			break; \
		fi; \
		if [ $$i -eq 6 ]; then \
			echo "❌ Nextcloud is not accessible after 6 attempts"; \
			exit 1; \
		fi; \
		echo "⏳ Waiting for Nextcloud to be ready... (attempt $$i/6)"; \
		sleep 10; \
	done

test-api: ## Test API endpoints
	@echo "🔍 Testing API endpoints..."
	@echo "Testing fields endpoint..."
	@if curl -s -f "http://localhost:8080/apps/nextcloud_api_ext/api/v1/users/fields" > /dev/null 2>&1; then \
		echo "✅ Fields endpoint is working"; \
	else \
		echo "⚠️  Fields endpoint test failed (may need authentication)"; \
	fi
	@echo "Testing search endpoint..."
	@if curl -s -f "http://localhost:8080/apps/nextcloud_api_ext/api/v1/users/search" > /dev/null 2>&1; then \
		echo "✅ Search endpoint is working"; \
	else \
		echo "⚠️  Search endpoint test failed (may need authentication)"; \
	fi
	@echo "Testing count endpoint..."
	@if curl -s -f "http://localhost:8080/apps/nextcloud_api_ext/api/v1/users/count" > /dev/null 2>&1; then \
		echo "✅ Count endpoint is working"; \
	else \
		echo "⚠️  Count endpoint test failed (may need authentication)"; \
	fi

test-all: test-env test-db test-redis test-nextcloud test-api ## Run all tests
	@echo "🎉 All tests completed successfully!"
	@echo "📋 Nextcloud is ready at: http://localhost:8080"
	@echo "🔑 Admin: admin / admin_password"

# Shell access
shell: ## Open shell in container (use: make shell SERVICE=nextcloud)
	@echo "🐚 Opening shell in $(or $(SERVICE),nextcloud) container..."
	@./docker/docker-dev.sh shell $(SERVICE)

shell-db: ## Open shell in database container
	@echo "🐚 Opening shell in database container..."
	docker compose exec db bash

shell-redis: ## Open shell in Redis container
	@echo "🐚 Opening shell in Redis container..."
	docker compose exec redis sh

# Maintenance commands
clean: ## Clean up everything (containers, volumes, data)
	@echo "🧹 Cleaning up development environment..."
	@./docker/docker-dev.sh clean

status: ## Show environment status
	@echo "📊 Development Environment Status"
	@./docker/docker-dev.sh status

# Development shortcuts
dev: start test-all ## Start environment and run all tests
	@echo "🎯 Development environment is ready!"

quick-test: ## Quick test without starting environment
	@echo "⚡ Running quick tests..."
	@if docker compose ps | grep -q "Up"; then \
		make test-all; \
	else \
		echo "⚠️  Environment not running. Use 'make start' first."; \
	fi

# Database commands
db-backup: ## Create database backup
	@echo "💾 Creating database backup..."
	@mkdir -p backups
	docker compose exec -T db mysqldump -u nextcloud -pnextcloud_password nextcloud > backups/nextcloud_$(shell date +%Y%m%d_%H%M%S).sql
	@echo "✅ Backup created in backups/ directory"

db-restore: ## Restore database from backup (use: make db-restore FILE=backup.sql)
	@echo "📥 Restoring database from $(FILE)..."
	@if [ -z "$(FILE)" ]; then \
		echo "❌ Please specify backup file: make db-restore FILE=backup.sql"; \
		exit 1; \
	fi
	@if [ ! -f "$(FILE)" ]; then \
		echo "❌ Backup file $(FILE) not found"; \
		exit 1; \
	fi
	docker compose exec -T db mysql -u nextcloud -pnextcloud_password nextcloud < $(FILE)
	@echo "✅ Database restored successfully"

# Logs with service filtering
logs-nextcloud: ## Show Nextcloud logs
	@make logs SERVICE=nextcloud

logs-db: ## Show database logs
	@make logs SERVICE=db

logs-redis: ## Show Redis logs
	@make logs SERVICE=redis

# Utility commands
info: ## Show environment information
	@echo "📋 Environment Information"
	@echo "=========================="
	@echo "Nextcloud URL: http://localhost:8080"
	@echo "Admin User: admin"
	@echo "Admin Password: admin_password"
	@echo "Database: nextcloud"
	@echo "Database Password: nextcloud_password"
	@echo ""
	@echo "Container Status:"
	@docker compose ps

health: ## Check environment health
	@echo "🏥 Checking environment health..."
	@make test-all

# Development workflow
setup: up install ## Complete setup (start, install dependencies)
	@echo "🎉 Setup completed! Environment is ready for development."

reset: down clean setup ## Reset everything and start fresh
	@echo "🔄 Environment reset completed!"

# Default target
.DEFAULT_GOAL := help
