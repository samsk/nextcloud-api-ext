#!/bin/bash

# Nextcloud API Extension Installation Script
# This script helps install the Nextcloud API Extension app

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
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

# Check if we're in the right directory
if [ ! -f "appinfo/info.xml" ]; then
    print_error "This script must be run from the nextcloud_api_ext directory"
    exit 1
fi

print_status "Starting Nextcloud API Extension installation..."

# Check if composer is installed
if ! command -v composer &> /dev/null; then
    print_error "Composer is not installed. Please install Composer first."
    print_warning "Visit https://getcomposer.org/download/ for installation instructions"
    exit 1
fi

# Install PHP dependencies
print_status "Installing PHP dependencies..."
composer install --no-dev --optimize-autoloader

if [ $? -eq 0 ]; then
    print_status "PHP dependencies installed successfully"
else
    print_error "Failed to install PHP dependencies"
    exit 1
fi

# Check if we're in a Nextcloud apps directory
if [ -d "../../config" ] && [ -f "../../config/config.php" ]; then
    print_status "Detected Nextcloud installation"
    NEXTCLOUD_ROOT="../../"
elif [ -d "../config" ] && [ -f "../config/config.php" ]; then
    print_status "Detected Nextcloud installation"
    NEXTCLOUD_ROOT="../"
else
    print_warning "Nextcloud installation not detected in parent directories"
    print_status "Please ensure this app is placed in your Nextcloud apps directory"
    print_status "Example: /path/to/nextcloud/apps/nextcloud_api_ext/"
fi

# Set proper permissions
print_status "Setting file permissions..."
find . -type f -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;
chmod +x install.sh

print_status "Installation completed successfully!"
echo ""
print_status "Next steps:"
echo "1. Go to your Nextcloud admin interface"
echo "2. Navigate to Settings → Apps"
echo "3. Find 'Nextcloud API Extension' and click 'Enable'"
echo "4. Go to Settings → Admin → Nextcloud API Extension to configure the app"
echo ""
print_status "For more information, see the README.md file"
