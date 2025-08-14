#!/bin/bash

# Nextcloud API Extension Development Setup Script
# This script sets up the development environment with Docker

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Function to print colored output
print_status() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

print_header() {
    echo -e "${BLUE}[SETUP]${NC} $1"
}

# Check if Docker is installed
if ! command -v docker &> /dev/null; then
    print_error "Docker is not installed. Please install Docker first."
    exit 1
fi

print_header "Setting up Nextcloud API Extension Development Environment"

# Create necessary directories
print_status "Creating directories..."
mkdir -p docker/nextcloud/config
mkdir -p docker/mysql/init

# Set proper permissions
print_status "Setting file permissions..."
chmod +x docker/scripts/dev-setup.sh

# Build and start the development environment
print_status "Building and starting Docker containers..."
docker compose -f docker-compose.dev.yml up -d --build

# Wait for services to be ready
print_status "Waiting for services to be ready..."
sleep 30

# Check if Nextcloud is accessible
print_status "Checking Nextcloud accessibility..."
until curl -s http://localhost:8080 > /dev/null; do
    print_warning "Waiting for Nextcloud to be ready..."
    sleep 10
done

print_status "Nextcloud is ready!"

# Display development information
echo ""
print_header "Development Environment Information"
echo "=========================================="
echo ""
echo -e "${GREEN}Services:${NC}"
echo "- Nextcloud: http://localhost:8080"
echo "  - Admin: admin/admin"
echo "- phpMyAdmin: http://localhost:8081"
echo "  - Database: nextcloud/nextcloud"
echo "- Redis Commander: http://localhost:8082"
echo "- MailHog: http://localhost:8025"
echo "- Elasticsearch: http://localhost:9200"
echo "- Kibana: http://localhost:5601"
echo ""
echo -e "${GREEN}API Endpoints:${NC}"
echo "- Search: http://localhost:8080/apps/nextcloud-api-ext/api/v1/users/search"
echo "- Count: http://localhost:8080/apps/nextcloud-api-ext/api/v1/users/count"
echo "- Fields: http://localhost:8080/apps/nextcloud-api-ext/api/v1/users/fields"
echo ""
echo -e "${GREEN}Test Users:${NC}"
echo "- testuser1 (password: testuser1)"
echo "- testuser2 (password: testuser2)"
echo "- testuser3 (password: testuser3)"
echo ""
echo -e "${GREEN}Test Groups:${NC}"
echo "- testgroup1 (testuser1, testuser2)"
echo "- testgroup2 (testuser2, testuser3)"
echo ""
echo -e "${GREEN}Useful Commands:${NC}"
echo "- View logs: docker compose -f docker-compose.dev.yml logs -f"
echo "- Stop services: docker compose -f docker-compose.dev.yml down"
echo "- Restart services: docker compose -f docker-compose.dev.yml restart"
echo "- Access container: docker compose -f docker-compose.dev.yml exec nextcloud bash"
echo ""
print_status "Development environment setup completed successfully!"
