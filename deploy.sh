#!/bin/bash

# Laravel Business Orchestration Documentation Site Deployment Script
# This script prepares the application for production deployment

set -e

echo "🚀 Laravel Business Orchestration Docs - Deployment Script"
echo "=============================================="
echo ""

# Check if we're in the right directory
if [ ! -f "artisan" ]; then
    echo "❌ Error: artisan file not found. Are you in the project root?"
    exit 1
fi

# Parse arguments
ENVIRONMENT=${1:-production}
echo "📦 Deploying for environment: $ENVIRONMENT"
echo ""

# Step 1: Git pull (if applicable)
if [ -d ".git" ]; then
    echo "📥 Pulling latest code from Git..."
    git pull origin main || git pull origin master
    echo "✅ Code updated"
    echo ""
fi

# Step 2: Install Composer dependencies
echo "📦 Installing Composer dependencies..."
if [ "$ENVIRONMENT" == "production" ]; then
    composer install --optimize-autoloader --no-dev --no-interaction
else
    composer install --optimize-autoloader --no-interaction
fi
echo "✅ Composer dependencies installed"
echo ""

# Step 3: Install NPM dependencies
echo "📦 Installing NPM dependencies..."
npm ci
echo "✅ NPM dependencies installed"
echo ""

# Step 4: Build assets
echo "🏗️  Building frontend assets..."
npm run build
echo "✅ Assets built"
echo ""

# Step 5: Clear caches
echo "🧹 Clearing caches..."
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
echo "✅ Caches cleared"
echo ""

# Step 6: Run migrations (optional, with confirmation)
read -p "🗄️  Run database migrations? (y/N) " -n 1 -r
echo ""
if [[ $REPLY =~ ^[Yy]$ ]]; then
    php artisan migrate --force
    echo "✅ Migrations completed"
else
    echo "⏭️  Skipping migrations"
fi
echo ""

# Step 7: Optimize for production
if [ "$ENVIRONMENT" == "production" ]; then
    echo "⚡ Optimizing for production..."
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan optimize
    echo "✅ Optimization completed"
    echo ""
fi

# Step 8: Set permissions
echo "🔐 Setting permissions..."
chmod -R 755 storage
chmod -R 755 bootstrap/cache
echo "✅ Permissions set"
echo ""

# Step 9: Create storage link (if needed)
if [ ! -L "public/storage" ]; then
    echo "🔗 Creating storage symlink..."
    php artisan storage:link
    echo "✅ Symlink created"
else
    echo "✅ Storage symlink already exists"
fi
echo ""

# Step 10: Run queue workers (info only)
echo "📋 Post-deployment checklist:"
echo "   - Restart queue workers: php artisan queue:restart"
echo "   - Restart web server (Nginx/Apache)"
echo "   - Check logs: tail -f storage/logs/laravel.log"
echo "   - Test the application"
echo ""

echo "✨ Deployment completed successfully!"
echo ""
echo "🌐 Visit your site to verify everything works correctly."
