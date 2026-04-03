#!/bin/bash

# Exit on any error
set -e

# Navigate to your application directory
cd /home/ploi/staging.eventlink.dev

# Step 1: Enable maintenance mode
echo "🔒 Enabling maintenance mode..."
php artisan down || true

# Step 2: Pull the latest code from dev branch
echo "📥 Pulling latest code..."
git pull origin dev

# Step 3: Install/update PHP dependencies (including dev dependencies for staging)
echo "📦 Installing composer dependencies..."
composer install --no-interaction --prefer-dist --optimize-autoloader

# Step 4: Run database migrations (preserve existing data)
echo "🗄️ Running database migrations..."
php artisan migrate --force

# Step 5: Clear all caches
echo "🧹 Clearing caches..."
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan event:clear

# Step 6: Install pnpm if not available and install dependencies
echo "📦 Checking for pnpm..."
if ! command -v pnpm &> /dev/null; then
    echo "📦 Installing pnpm globally..."
    npm install -g pnpm
fi

echo "📦 Installing dependencies with pnpm..."
pnpm install --frozen-lockfile

echo "🏗️ Building frontend assets..."
pnpm run build

# Step 7: Optimize Laravel
echo "⚡ Optimizing Laravel..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Step 8: Ensure storage is linked
echo "🔗 Ensuring storage link..."
php artisan storage:link || true

# Step 9: Restart queue workers (critical for Stripe webhooks)
echo "♻️ Restarting queue workers..."
php artisan queue:restart

# Step 10: Reload PHP-FPM
echo "🔄 Reloading PHP-FPM..."
echo "" | sudo -S service php8.4-fpm reload

# Step 11: Disable maintenance mode
echo "🔓 Disabling maintenance mode..."
php artisan up

echo "✅ Staging application deployed successfully!"
