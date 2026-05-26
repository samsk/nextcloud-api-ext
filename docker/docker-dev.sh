#!/bin/bash

# Nextcloud API Extension Docker Development Script
# This script helps manage the Docker development environment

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
    echo -e "${BLUE}[HEADER]${NC} $1"
}

# Check if docker and docker compose are installed
check_dependencies() {
    if ! command -v docker &> /dev/null; then
        print_error "Docker is not installed. Please install Docker first."
        exit 1
    fi

    if ! docker compose version &> /dev/null; then
        print_error "Docker Compose is not available. Please install Docker Compose plugin."
        exit 1
    fi
}

# Create .data directory structure
setup_data_directories() {
    print_status "Setting up data directories..."
    
    mkdir -p .data/{mysql,redis,composer,nextcloud,config,custom_apps,themes,3rdparty,core,lib,ocs,ocs-provider,resources,settings,updater}
    
    # Set proper permissions
    chmod -R 755 .data
    print_status "Data directories created successfully"
}

# Start the development environment
start() {
    print_header "Starting Nextcloud API Extension Development Environment"
    
    check_dependencies
    setup_data_directories
    
    print_status "Building and starting containers..."
    docker compose up -d --build
    
    print_status "Waiting for services to be ready..."
    sleep 30
    
    print_status "Development environment is starting up!"
    print_status "Nextcloud will be available at: http://localhost:8080"
    print_status "Admin credentials: admin / admin_password"
    print_status "Database: nextcloud / nextcloud_password"
    
    print_warning "It may take a few minutes for Nextcloud to fully initialize."
    print_status "Check logs with: ./docker-dev.sh logs"
}

# Stop the development environment
stop() {
    print_header "Stopping Development Environment"
    
    print_status "Stopping containers..."
    docker compose down
    
    print_status "Development environment stopped"
}

# Restart the development environment
restart() {
    print_header "Restarting Development Environment"
    
    stop
    start
}

# Show logs
logs() {
    print_header "Container Logs"
    
    if [ -n "$1" ]; then
        docker compose logs -f "$1"
    else
        docker compose logs -f
    fi
}

# Run tests
test() {
    print_header "Running Tests"
    
    print_status "Running unit tests..."
    docker compose run --rm test
}

# Run integration tests (requires running nextcloud + db)
test_integration() {
    print_header "Running Integration Tests"

    print_status "Starting db, redis, nextcloud..."
    docker compose -f docker-compose.yml -f docker-compose.integration.yml up -d db redis nextcloud

    print_status "Running integration tests in container..."
    docker compose -f docker-compose.yml -f docker-compose.integration.yml --profile test run --rm test-integration

    print_status "Integration tests completed"
}

# Install dependencies
install() {
    print_header "Installing Dependencies"
    
    print_status "Installing PHP dependencies..."
    docker compose run --rm dev-tools composer install --dev
    
    print_status "Dependencies installed successfully"
}

# Shell access to container
shell() {
    print_header "Opening Shell"
    
    if [ -n "$1" ]; then
        docker compose exec "$1" bash
    else
        docker compose exec -u 33 nextcloud bash
    fi
}

# Clean up everything
clean() {
    print_header "Cleaning Up Development Environment"
    
    print_warning "This will remove all containers, volumes, and data!"
    read -p "Are you sure? (y/N): " -n 1 -r
    echo
    
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        print_status "Stopping and removing containers..."
        docker compose down -v
        
        print_status "Removing data directories..."
        rm -rf .data
        
        print_status "Removing Docker images..."
        docker rmi nextcloud_api_ext_nextcloud 2>/dev/null || true
        
        print_status "Cleanup completed"
    else
        print_status "Cleanup cancelled"
    fi
}

# Show status
status() {
    print_header "Development Environment Status"
    
    echo "Containers:"
    docker compose ps
    
    echo ""
    echo "Data directories:"
    ls -la .data/ 2>/dev/null || echo "No data directories found"
}

# Show help
help() {
    print_header "Nextcloud API Extension Docker Development Script"
    
    echo "Usage: $0 [COMMAND]"
    echo ""
    echo "Commands:"
    echo "  start     Start the development environment"
    echo "  stop      Stop the development environment"
    echo "  restart   Restart the development environment"
    echo "  logs      Show container logs (optional: service name)"
    echo "  test      Run unit tests"
    echo "  test-integration  Run integration tests (needs stack up)"
    echo "  install   Install dependencies"
    echo "  shell     Open shell in container (optional: service name)"
    echo "  clean     Clean up everything (containers, volumes, data)"
    echo "  status    Show environment status"
    echo "  help      Show this help message"
    echo ""
    echo "Examples:"
    echo "  $0 start                    # Start the environment"
    echo "  $0 logs nextcloud           # Show Nextcloud logs"
    echo "  $0 shell db                 # Open shell in database container"
    echo "  $0 test                     # Run tests"
}

# Main script logic
case "${1:-help}" in
    start)
        start
        ;;
    stop)
        stop
        ;;
    restart)
        restart
        ;;
    logs)
        logs "$2"
        ;;
    test)
        test
        ;;
    test-integration)
        test_integration
        ;;
    install)
        install
        ;;
    shell)
        shell "$2"
        ;;
    clean)
        clean
        ;;
    status)
        status
        ;;
    help|--help|-h)
        help
        ;;
    *)
        print_error "Unknown command: $1"
        echo ""
        help
        exit 1
        ;;
esac
