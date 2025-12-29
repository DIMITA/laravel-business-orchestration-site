# Deployment Guide

This guide covers deploying the Laravel Business Orchestration Engine documentation site to production.

## Pre-Deployment Checklist

- [ ] All dependencies are listed in `composer.json` and `package.json`
- [ ] `.env.example` is up to date
- [ ] Database migrations are tested
- [ ] Assets compile without errors (`npm run build`)
- [ ] All tests pass (`php artisan test`)
- [ ] Security vulnerabilities are checked (`composer audit`)

## Server Requirements

### Minimum Requirements

- **PHP**: 8.1 or higher
- **Web Server**: Nginx or Apache
- **Database**: MySQL 5.7+, PostgreSQL 10+, or SQLite 3.8+
- **Memory**: 512MB RAM minimum (1GB+ recommended)
- **Disk Space**: 500MB minimum

### PHP Extensions

Ensure these PHP extensions are installed:

```bash
php -m | grep -E 'pdo|mbstring|openssl|tokenizer|xml|ctype|json|bcmath'
```

Required extensions:
- PDO
- mbstring
- OpenSSL
- Tokenizer
- XML
- ctype
- JSON
- BCMath

## Deployment Methods

### Method 1: Laravel Forge (Recommended)

Laravel Forge provides the easiest deployment experience.

#### Setup

1. **Create Server on Forge**
   - Choose your cloud provider (DigitalOcean, AWS, etc.)
   - Select PHP 8.1+ with Nginx
   - Configure server size (minimum 1GB RAM)

2. **Create Site**
   - Add your domain
   - Set web directory to `/public`
   - Enable SSL certificate (Let's Encrypt)

3. **Connect Repository**
   - Link GitHub/GitLab repository
   - Set branch to deploy (usually `main` or `master`)

4. **Configure Environment**
   - Add environment variables in Forge dashboard
   - Set `APP_ENV=production`
   - Set `APP_DEBUG=false`
   - Configure database credentials

5. **Deployment Script**

Update the deployment script in Forge:

```bash
cd /home/forge/your-site
git pull origin main

# Install dependencies
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build

# Run migrations
php artisan migrate --force

# Clear and cache
php artisan config:clear
php artisan cache:clear
php artisan view:clear

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize

# Restart services
php artisan queue:restart
```

6. **Deploy**
   - Click "Deploy Now" in Forge dashboard

### Method 2: Manual VPS Deployment

#### 1. Server Setup

**Install PHP 8.1+:**

```bash
# Ubuntu/Debian
sudo apt update
sudo apt install -y php8.2 php8.2-fpm php8.2-cli php8.2-common \
    php8.2-mysql php8.2-mbstring php8.2-xml php8.2-curl \
    php8.2-zip php8.2-bcmath php8.2-sqlite3

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install Node.js
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt install -y nodejs
```

**Install Nginx:**

```bash
sudo apt install -y nginx
```

**Install MySQL (optional):**

```bash
sudo apt install -y mysql-server
sudo mysql_secure_installation
```

#### 2. Clone Repository

```bash
cd /var/www
sudo git clone https://github.com/your-repo/laravel-business-orchestration-site.git
cd laravel-business-orchestration-site
```

#### 3. Set Permissions

```bash
sudo chown -R www-data:www-data /var/www/laravel-business-orchestration-site
sudo chmod -R 755 /var/www/laravel-business-orchestration-site/storage
sudo chmod -R 755 /var/www/laravel-business-orchestration-site/bootstrap/cache
```

#### 4. Install Dependencies

```bash
composer install --optimize-autoloader --no-dev
npm ci
npm run build
```

#### 5. Configure Environment

```bash
cp .env.example .env
php artisan key:generate

# Edit .env file
nano .env
```

Set production values:

```env
APP_NAME="Business Orchestration Docs"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

#### 6. Run Migrations

```bash
php artisan migrate --force
```

#### 7. Optimize Application

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

#### 8. Configure Nginx

Create Nginx configuration:

```bash
sudo nano /etc/nginx/sites-available/business-orchestration-docs
```

Add configuration:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name your-domain.com www.your-domain.com;
    root /var/www/laravel-business-orchestration-site/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable site:

```bash
sudo ln -s /etc/nginx/sites-available/business-orchestration-docs /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

#### 9. SSL Certificate (Let's Encrypt)

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d your-domain.com -d www.your-domain.com
```

### Method 3: Docker Deployment

#### Dockerfile

Create `Dockerfile`:

```dockerfile
FROM php:8.2-fpm

# Install dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    nginx \
    supervisor \
    nodejs \
    npm

# Install PHP extensions
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www

# Copy application files
COPY . /var/www

# Install dependencies
RUN composer install --optimize-autoloader --no-dev
RUN npm ci && npm run build

# Set permissions
RUN chown -R www-data:www-data /var/www
RUN chmod -R 755 /var/www/storage
RUN chmod -R 755 /var/www/bootstrap/cache

# Copy Nginx configuration
COPY docker/nginx.conf /etc/nginx/sites-available/default

# Copy supervisor configuration
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Expose port
EXPOSE 80

# Start supervisor
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
```

#### docker-compose.yml

```yaml
version: '3.8'

services:
  app:
    build:
      context: .
      dockerfile: Dockerfile
    container_name: business-orchestration-docs
    ports:
      - "80:80"
    volumes:
      - ./storage:/var/www/storage
      - ./bootstrap/cache:/var/www/bootstrap/cache
    environment:
      - APP_ENV=production
      - APP_DEBUG=false
    networks:
      - app-network

  db:
    image: mysql:8.0
    container_name: business-orchestration-db
    environment:
      MYSQL_ROOT_PASSWORD: secret
      MYSQL_DATABASE: business_orchestration
      MYSQL_USER: laravel
      MYSQL_PASSWORD: password
    volumes:
      - dbdata:/var/lib/mysql
    networks:
      - app-network

networks:
  app-network:
    driver: bridge

volumes:
  dbdata:
```

#### Deploy with Docker

```bash
# Build and start containers
docker-compose up -d --build

# Run migrations
docker-compose exec app php artisan migrate --force

# Optimize
docker-compose exec app php artisan optimize
```

### Method 4: Serverless (Vapor)

For Laravel Vapor (AWS Lambda):

1. **Install Vapor CLI**

```bash
composer require laravel/vapor-cli --dev
```

2. **Configure vapor.yml**

```yaml
id: 12345
name: business-orchestration-docs
environments:
    production:
        memory: 1024
        cli-memory: 512
        runtime: 'php-8.2'
        build:
            - 'composer install --optimize-autoloader --no-dev'
            - 'npm ci && npm run build'
            - 'php artisan config:cache'
            - 'php artisan route:cache'
            - 'php artisan view:cache'
        deploy:
            - 'php artisan migrate --force'
```

3. **Deploy**

```bash
vapor deploy production
```

## Post-Deployment

### 1. Verify Installation

```bash
# Check PHP version
php -v

# Check Laravel installation
php artisan --version

# Check database connection
php artisan tinker
>>> DB::connection()->getPdo();
```

### 2. Test Application

- Visit homepage: `https://your-domain.com`
- Check documentation: `https://your-domain.com/docs/introduction`
- Test search functionality
- Verify navigation works
- Check mobile responsiveness

### 3. Monitor Logs

```bash
# Laravel logs
tail -f storage/logs/laravel.log

# Nginx logs
sudo tail -f /var/log/nginx/error.log
sudo tail -f /var/log/nginx/access.log

# PHP-FPM logs
sudo tail -f /var/log/php8.2-fpm.log
```

### 4. Performance Optimization

**Enable OPcache:**

```bash
sudo nano /etc/php/8.2/fpm/php.ini
```

Add:

```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=8
opcache.max_accelerated_files=10000
opcache.revalidate_freq=2
opcache.fast_shutdown=1
```

**Configure Nginx Caching:**

```nginx
location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2)$ {
    expires 1y;
    add_header Cache-Control "public, immutable";
}
```

**Use Redis for Caching:**

```env
CACHE_DRIVER=redis
SESSION_DRIVER=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### 5. Backup Strategy

**Database Backups:**

```bash
# Create backup script
nano /usr/local/bin/backup-db.sh
```

```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
mysqldump -u username -p password database_name > /backups/db_$DATE.sql
find /backups -name "db_*.sql" -mtime +7 -delete
```

**Schedule with Cron:**

```bash
crontab -e
```

```
0 2 * * * /usr/local/bin/backup-db.sh
```

### 6. Monitoring

Set up monitoring with:

- **Laravel Horizon** (for queues)
- **Laravel Telescope** (for debugging)
- **New Relic** or **Datadog** (for application performance)
- **Sentry** (for error tracking)

### 7. Security Hardening

```bash
# Disable PHP version in headers
sudo nano /etc/php/8.2/fpm/php.ini
# Set: expose_php = Off

# Update firewall rules
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable

# Keep system updated
sudo apt update && sudo apt upgrade -y
```

## Rollback Procedure

If deployment fails:

```bash
# Restore from Git
git reset --hard HEAD~1
git pull origin main

# Restore database from backup
mysql -u username -p database_name < /backups/db_YYYYMMDD_HHMMSS.sql

# Clear caches
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

## Continuous Deployment

### GitHub Actions

Create `.github/workflows/deploy.yml`:

```yaml
name: Deploy

on:
  push:
    branches: [ main ]

jobs:
  deploy:
    runs-on: ubuntu-latest

    steps:
    - uses: actions/checkout@v2

    - name: Setup PHP
      uses: shivammathur/setup-php@v2
      with:
        php-version: '8.2'

    - name: Install Composer dependencies
      run: composer install --prefer-dist --no-progress --no-suggest --optimize-autoloader --no-dev

    - name: Setup Node.js
      uses: actions/setup-node@v2
      with:
        node-version: '18'

    - name: Install NPM dependencies
      run: npm ci

    - name: Build assets
      run: npm run build

    - name: Deploy to server
      uses: appleboy/ssh-action@master
      with:
        host: ${{ secrets.HOST }}
        username: ${{ secrets.USERNAME }}
        key: ${{ secrets.SSH_KEY }}
        script: |
          cd /var/www/laravel-business-orchestration-site
          git pull origin main
          composer install --no-dev --optimize-autoloader
          npm ci && npm run build
          php artisan migrate --force
          php artisan config:cache
          php artisan route:cache
          php artisan view:cache
```

## Troubleshooting

### Issue: 500 Internal Server Error

**Solution:**
```bash
# Check logs
tail -f storage/logs/laravel.log

# Check permissions
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 755 storage bootstrap/cache

# Clear caches
php artisan config:clear
php artisan cache:clear
```

### Issue: Assets Not Loading

**Solution:**
```bash
# Rebuild assets
npm run build

# Check public directory permissions
sudo chmod -R 755 public

# Verify Nginx configuration
sudo nginx -t
```

### Issue: Database Connection Failed

**Solution:**
```bash
# Test database connection
php artisan tinker
>>> DB::connection()->getPdo();

# Check credentials in .env
# Verify database exists
mysql -u username -p -e "SHOW DATABASES;"
```

## Support

For deployment issues:

- Check the [GitHub Issues](https://github.com/DIMITA/laravel-business-orchestration-site/issues)
- Review [Laravel Deployment Documentation](https://laravel.com/docs/deployment)
- Contact support at dimiriomorales01@gmail.com

---

**Happy Deploying! 🚀**
