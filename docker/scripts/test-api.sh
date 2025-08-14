#!/bin/bash

# API Testing Script for Nextcloud API Extension
# This script tests the API endpoints with sample data

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Configuration
NEXTCLOUD_URL="http://localhost:8080"
ADMIN_USER="admin"
ADMIN_PASSWORD="admin"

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
    echo -e "${BLUE}[TEST]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

# Function to make API requests
make_request() {
    local endpoint="$1"
    local description="$2"
    local method="${3:-GET}"
    local data="${4:-}"
    
    print_status "Testing: $description"
    echo "Endpoint: $method $NEXTCLOUD_URL$endpoint"
    
    if [ "$method" = "GET" ]; then
        response=$(curl -s -w "\n%{http_code}" \
            -u "$ADMIN_USER:$ADMIN_PASSWORD" \
            "$NEXTCLOUD_URL$endpoint")
    else
        response=$(curl -s -w "\n%{http_code}" \
            -u "$ADMIN_USER:$ADMIN_PASSWORD" \
            -X "$method" \
            -H "Content-Type: application/json" \
            -d "$data" \
            "$NEXTCLOUD_URL$endpoint")
    fi
    
    # Extract status code (last line)
    status_code=$(echo "$response" | tail -n1)
    # Extract response body (all lines except last)
    response_body=$(echo "$response" | head -n -1)
    
    if [ "$status_code" -ge 200 ] && [ "$status_code" -lt 300 ]; then
        print_success "Status: $status_code"
        echo "Response: $response_body" | jq '.' 2>/dev/null || echo "$response_body"
    else
        print_error "Status: $status_code"
        echo "Response: $response_body"
    fi
    
    echo ""
}

# Check if Nextcloud is accessible
print_header "Checking Nextcloud accessibility..."
if ! curl -s "$NEXTCLOUD_URL" > /dev/null; then
    print_error "Nextcloud is not accessible at $NEXTCLOUD_URL"
    print_warning "Make sure the Docker containers are running:"
    echo "  docker compose -f docker-compose.dev.yml up -d"
    exit 1
fi

print_success "Nextcloud is accessible!"

# Check if jq is available for JSON formatting
if ! command -v jq &> /dev/null; then
    print_warning "jq is not installed. JSON responses will not be formatted."
    print_warning "Install jq for better output formatting:"
    echo "  sudo apt-get install jq  # Ubuntu/Debian"
    echo "  brew install jq          # macOS"
fi

print_header "Starting API Tests"
echo "======================"
echo ""

# Test 1: Get available fields
make_request "/apps/nextcloud-api-ext/api/v1/users/fields" \
    "Get available search fields"

# Test 2: Search all users
make_request "/apps/nextcloud-api-ext/api/v1/users/search" \
    "Search all users"

# Test 3: Search with query
make_request "/apps/nextcloud-api-ext/api/v1/users/search?query=test" \
    "Search users with query 'test'"

# Test 4: Search with limit
make_request "/apps/nextcloud-api-ext/api/v1/users/search?limit=5" \
    "Search users with limit 5"

# Test 5: Search with sorting
make_request "/apps/nextcloud-api-ext/api/v1/users/search?sort=displayname&order=asc" \
    "Search users sorted by displayname ascending"

# Test 6: Count users
make_request "/apps/nextcloud-api-ext/api/v1/users/count" \
    "Count all users"

# Test 7: Count users with query
make_request "/apps/nextcloud-api-ext/api/v1/users/count?query=test" \
    "Count users with query 'test'"

# Test 8: Search by group (if groups exist)
make_request "/apps/nextcloud-api-ext/api/v1/users/search?groups[]=testgroup1" \
    "Search users in testgroup1"

# Test 9: Search enabled users only
make_request "/apps/nextcloud-api-ext/api/v1/users/search?enabled=true" \
    "Search enabled users only"

# Test 10: Search with multiple parameters
make_request "/apps/nextcloud-api-ext/api/v1/users/search?query=test&limit=3&sort=uid&order=desc" \
    "Search with multiple parameters"

print_header "API Testing Completed"
echo "========================"
print_success "All API tests completed!"

echo ""
print_status "Additional testing tips:"
echo "- Test with different user accounts (testuser1, testuser2, testuser3)"
echo "- Test with invalid parameters to check error handling"
echo "- Test rate limiting by making many requests quickly"
echo "- Test phone search if phone numbers are configured"
echo ""
print_status "To test with different users, use:"
echo "curl -u testuser1:testuser1 '$NEXTCLOUD_URL/apps/nextcloud-api-ext/api/v1/users/search'"
