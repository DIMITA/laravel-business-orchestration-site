# Installation Guide - Laravel Business Orchestration Docs Site

Quick guide to get the documentation site running locally.

## Prerequisites

- PHP 8.1+
- Composer 2.0+
- Node.js 18+ with npm
- Database (MySQL, PostgreSQL, or SQLite)

## Quick Install

### 1. Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install Node dependencies
npm install
```

### 2. Setup Environment

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

### 3. Configure Database

Edit `.env`:

```env
# For SQLite (easiest for development)
DB_CONNECTION=sqlite

# Or for MySQL
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=business_orchestration_docs
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

If using SQLite, create the database file:

```bash
touch database/database.sqlite
```

### 4. Build Assets

```bash
# Build for production
npm run build

# OR for development with hot reload
npm run dev
```

### 5. Start Server

```bash
php artisan serve
```

Visit: http://localhost:8000

## Development

### With Hot Reload

Run in two terminals:

```bash
# Terminal 1 - Laravel server
php artisan serve

# Terminal 2 - Vite dev server
npm run dev
```

### Clear Caches

```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

## Troubleshooting

### Assets Not Loading

```bash
npm run build
php artisan config:clear
```

### Permission Errors

```bash
chmod -R 755 storage bootstrap/cache
```

### Port 8000 In Use

```bash
php artisan serve --port=8001
```

## Next Steps

- Add new documentation pages in `resources/content/docs/`
- Update navigation in `config/documentation.php`
- Customize theme in `tailwind.config.js`
- See [README.md](README.md) for complete documentation
