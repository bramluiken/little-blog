#!/bin/bash

# Little Blog Setup Script
# This script helps with the initial setup of Little Blog

set -e

echo "================================"
echo "Little Blog Setup Script"
echo "================================"
echo ""

# Check if running as root
if [ "$EUID" -eq 0 ]; then
    echo "Please do not run this script as root."
    exit 1
fi

# Check for required commands
command -v php >/dev/null 2>&1 || { echo "PHP is required but not installed. Aborting." >&2; exit 1; }
command -v psql >/dev/null 2>&1 || { echo "PostgreSQL client is required but not installed. Aborting." >&2; exit 1; }

# Get PHP version
PHP_VERSION=$(php -r "echo PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;")
echo "Detected PHP version: $PHP_VERSION"

if [ "$(echo "$PHP_VERSION < 8.0" | bc)" -eq 1 ]; then
    echo "PHP 8.0 or higher is required. Current version: $PHP_VERSION"
    exit 1
fi

echo ""
echo "Step 1: Environment Configuration"
echo "-----------------------------------"

if [ -f .env ]; then
    echo ".env file already exists. Skipping..."
else
    echo "Creating .env file from .env.example..."
    cp .env.example .env
    echo "Please edit .env file with your database credentials."
    read -p "Press enter to continue after editing .env..."
fi

# Load environment variables
if [ -f .env ]; then
    export $(cat .env | grep -v '^#' | xargs)
fi

echo ""
echo "Step 2: Database Setup"
echo "----------------------"

read -p "Do you want to create the database? (y/n) " -n 1 -r
echo ""

if [[ $REPLY =~ ^[Yy]$ ]]; then
    echo "Creating database: $DB_NAME"

    # Try to create database
    PGPASSWORD=$DB_PASS psql -h $DB_HOST -p $DB_PORT -U $DB_USER -d postgres -c "CREATE DATABASE $DB_NAME;" 2>/dev/null || echo "Database may already exist, continuing..."

    echo "Importing schema..."
    PGPASSWORD=$DB_PASS psql -h $DB_HOST -p $DB_PORT -U $DB_USER -d $DB_NAME -f database/schema.sql

    echo "Database setup complete!"
else
    echo "Skipping database setup."
fi

echo ""
echo "Step 3: Directory Permissions"
echo "------------------------------"

# Create logs directory if it doesn't exist
if [ ! -d "logs" ]; then
    echo "Creating logs directory..."
    mkdir -p logs
fi

# Set permissions
echo "Setting directory permissions..."
chmod -R 755 .
chmod -R 775 logs

echo ""
echo "Step 4: Nginx Configuration (Optional)"
echo "---------------------------------------"

read -p "Do you want to install Nginx configuration? (y/n) " -n 1 -r
echo ""

if [[ $REPLY =~ ^[Yy]$ ]]; then
    read -p "Enter the full path to your little-blog installation (e.g., /var/www/little-blog): " INSTALL_PATH

    # Update nginx config with correct path
    sed "s|/var/www/little-blog|$INSTALL_PATH|g" nginx/site.conf > /tmp/little-blog.conf

    echo "Installing Nginx configuration..."
    sudo cp /tmp/little-blog.conf /etc/nginx/sites-available/little-blog.conf
    sudo ln -sf /etc/nginx/sites-available/little-blog.conf /etc/nginx/sites-enabled/little-blog.conf

    echo "Testing Nginx configuration..."
    sudo nginx -t

    read -p "Reload Nginx? (y/n) " -n 1 -r
    echo ""
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        sudo systemctl reload nginx
        echo "Nginx reloaded successfully!"
    fi
else
    echo "Skipping Nginx configuration."
fi

echo ""
echo "================================"
echo "Setup Complete!"
echo "================================"
echo ""
echo "Default admin credentials:"
echo "  Username: admin"
echo "  Password: admin123"
echo ""
echo "IMPORTANT: Change the default password after first login!"
echo ""
echo "Next steps:"
echo "1. Ensure PHP-FPM is running"
echo "2. Access your site at the configured URL"
echo "3. Login and change the default password"
echo ""
echo "For more information, see README.md"
