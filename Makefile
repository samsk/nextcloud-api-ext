# Makefile for Nextcloud API Extension Development

.PHONY: help build up down restart logs clean test api-test dev-setup

# Default target
help:
	@echo "Nextcloud API Extension Development Commands"
	@echo "============================================"
	@echo ""
	@echo "Development:"
	@echo "  make dev-setup    - Set up development environment"
	@echo "  make build        - Build Docker images"
	@echo "  make up           - Start development environment"
	@echo "  make down         - Stop development environment"
	@echo "  make restart      - Restart development environment"
	@echo "  make logs         - View logs"
	@echo "  make clean        - Clean up containers and volumes"
	@echo ""
	@echo "Testing:"
	@echo "  make test         - Run PHP unit tests"
	@echo "  make api-test     - Test API endpoints"
	@echo ""
	@echo "Production:"
	@echo "  make prod-build   - Build production image"
	@echo "  make prod-up      - Start production environment"
	@echo "  make prod-down    - Stop production environment"
	@echo ""

# Development environment
dev-setup:
	@echo "Setting up development environment..."
	@chmod +x docker/scripts/dev-setup.sh
	@./docker/scripts/dev-setup.sh

build:
	@echo "Building Docker images..."
	docker compose -f docker-compose.dev.yml build

up:
	@echo "Starting development environment..."
	docker compose -f docker-compose.dev.yml up -d

down:
	@echo "Stopping development environment..."
	docker compose -f docker-compose.dev.yml down

restart:
	@echo "Restarting development environment..."
	docker compose -f docker-compose.dev.yml restart

logs:
	@echo "Viewing logs..."
	docker compose -f docker-compose.dev.yml logs -f

clean:
	@echo "Cleaning up containers and volumes..."
	docker compose -f docker-compose.dev.yml down -v
	docker system prune -f

# Testing
test:
	@echo "Running PHP unit tests..."
	docker compose -f docker-compose.dev.yml exec nextcloud \
		cd /var/www/html/apps/nextcloud-api-ext && \
		vendor/bin/phpunit

api-test:
	@echo "Testing API endpoints..."
	@chmod +x docker/scripts/test-api.sh
	@./docker/scripts/test-api.sh

# Production environment
prod-build:
	@echo "Building production image..."
	docker build -t nextcloud-api-ext:latest .

prod-up:
	@echo "Starting production environment..."
	docker compose up -d

prod-down:
	@echo "Stopping production environment..."
	docker compose down

# Utility commands
shell:
	@echo "Opening shell in Nextcloud container..."
	docker compose -f docker-compose.dev.yml exec nextcloud bash

db-shell:
	@echo "Opening shell in database container..."
	docker compose -f docker-compose.dev.yml exec db mysql -u nextcloud -pnextcloud nextcloud

redis-shell:
	@echo "Opening shell in Redis container..."
	docker compose -f docker-compose.dev.yml exec redis redis-cli

# Status commands
status:
	@echo "Checking service status..."
	docker compose -f docker-compose.dev.yml ps

health:
	@echo "Checking service health..."
	@curl -s http://localhost:8080 > /dev/null && echo "Nextcloud: OK" || echo "Nextcloud: DOWN"
	@curl -s http://localhost:8081 > /dev/null && echo "phpMyAdmin: OK" || echo "phpMyAdmin: DOWN"
	@curl -s http://localhost:8082 > /dev/null && echo "Redis Commander: OK" || echo "Redis Commander: DOWN"

# Development helpers
install-deps:
	@echo "Installing PHP dependencies..."
	docker compose -f docker-compose.dev.yml exec nextcloud \
		cd /var/www/html/apps/nextcloud-api-ext && \
		composer install

update-deps:
	@echo "Updating PHP dependencies..."
	docker compose -f docker-compose.dev.yml exec nextcloud \
		cd /var/www/html/apps/nextcloud-api-ext && \
		composer install

# Database commands
db-backup:
	@echo "Creating database backup..."
	docker compose -f docker-compose.dev.yml exec db \
		mysqldump -u nextcloud -pnextcloud nextcloud > backup_$(shell date +%Y%m%d_%H%M%S).sql

db-restore:
	@echo "Restoring database from backup..."
	@read -p "Enter backup file name: " backup_file; \
	docker compose -f docker-compose.dev.yml exec -T db \
		mysql -u nextcloud -pnextcloud nextcloud < $$backup_file
