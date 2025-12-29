# Laravel Business Orchestration Engine - Documentation Site

![Business Orchestration](https://img.shields.io/badge/Laravel-Business%20Orchestration-blue)
![License](https://img.shields.io/badge/license-MIT-green)

This is the official documentation website for the [Laravel Business Orchestration Engine](https://github.com/DIMITA/laravel-business-orchestration-engine) package.

## About

The documentation site provides comprehensive guides, API references, examples, and best practices for using the Laravel Business Orchestration Engine - a powerful package that provides seven integrated engines for managing complex business workflows.

## Features

- **Modern Design** - Clean, responsive design built with Tailwind CSS
- **Full-Text Search** - Real-time search across all documentation
- **Code Syntax Highlighting** - Beautiful code examples with Prism.js
- **Mobile-Friendly** - Fully responsive navigation and layout
- **Copy Code Buttons** - One-click code copying
- **Dark Mode Support** - Comfortable reading in any environment
- **SEO Optimized** - Proper meta tags and semantic HTML

## Tech Stack

- **Framework**: Laravel 11.x
- **Frontend**: Tailwind CSS 3.x, Alpine.js 3.x
- **Markdown**: CommonMark with GitHub Flavored Markdown
- **Build Tool**: Vite
- **Code Highlighting**: Prism.js
- **Fonts**: Inter, JetBrains Mono

## Installation

### Prerequisites

- PHP 8.1 or higher
- Composer 2.0+
- Node.js 18+ and npm/yarn
- Database (MySQL, PostgreSQL, or SQLite)

### Quick Start

1. **Clone the repository**

```bash
git clone https://github.com/DIMITA/laravel-business-orchestration-site.git
cd laravel-business-orchestration-site
```

2. **Install PHP dependencies**

```bash
composer install
```

3. **Install Node dependencies**

```bash
npm install
```

4. **Configure environment**

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` and configure your database:

```env
DB_CONNECTION=sqlite
# Or for MySQL/PostgreSQL, configure accordingly
```

5. **Build assets**

```bash
npm run build
# Or for development with hot reload:
npm run dev
```

6. **Start the server**

```bash
php artisan serve
```

Visit `http://localhost:8000` in your browser.

## Development

### Running in Development Mode

```bash
# Terminal 1 - Laravel server
php artisan serve

# Terminal 2 - Vite dev server (hot reload)
npm run dev
```

### Building for Production

```bash
# Build optimized assets
npm run build

# Optimize Laravel
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Project Structure

```
laravel-business-orchestration-site/
├── app/
│   ├── Http/
│   │   └── Controllers/
│   │       └── DocumentationController.php    # Main controller
│   └── Providers/
│       └── AppServiceProvider.php             # Service provider
├── config/
│   └── documentation.php                      # Navigation structure
├── resources/
│   ├── content/
│   │   └── docs/                              # Markdown documentation files
│   ├── css/
│   │   └── app.css                            # Tailwind CSS
│   ├── js/
│   │   ├── app.js                             # Alpine.js components
│   │   └── bootstrap.js                       # Bootstrap file
│   └── views/
│       ├── components/                        # Blade components
│       ├── layouts/                           # Layout files
│       ├── docs/
│       │   └── show.blade.php                 # Documentation page view
│       └── home.blade.php                     # Homepage
├── routes/
│   └── web.php                                # Web routes
└── public/                                     # Public assets
```

## Adding Documentation

### Creating a New Page

1. **Add to navigation** in `config/documentation.php`:

```php
'navigation' => [
    [
        'title' => 'Getting Started',
        'pages' => [
            ['title' => 'Your New Page', 'slug' => 'your-new-page'],
        ],
    ],
],
```

2. **Create Markdown file** at `resources/content/docs/your-new-page.md`:

```markdown
# Your New Page Title

Your content here...

## Section

More content...
```

3. The page will be automatically available at `/docs/your-new-page`

### Markdown Features

The documentation supports:

- Standard Markdown syntax
- GitHub Flavored Markdown (tables, task lists, etc.)
- Code blocks with syntax highlighting
- HTML (when needed)
- Auto-linked headings
- Automatic table of contents (via CSS)

## Customization

### Changing Theme Colors

Edit `tailwind.config.js`:

```javascript
colors: {
    primary: {
        // Your primary color palette
    },
    accent: {
        // Your accent color palette
    },
}
```

### Modifying Navigation

Edit `config/documentation.php` to change the sidebar structure.

### Updating Styles

CSS is in `resources/css/app.css`. Rebuild with:

```bash
npm run build
```

## Deployment

### Environment Configuration

For production, set these in your `.env`:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

# Use a production database
DB_CONNECTION=mysql
DB_HOST=your-db-host
DB_DATABASE=your-database
```

### Build for Production

```bash
# Install dependencies
composer install --optimize-autoloader --no-dev
npm install
npm run build

# Optimize Laravel
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize

# Set permissions
chmod -R 755 storage bootstrap/cache
```

### Deployment Platforms

#### Laravel Forge

1. Create a new site on Forge
2. Connect your Git repository
3. Set environment variables
4. Configure deployment script:

```bash
cd /home/forge/your-site
git pull origin main
composer install --no-dev --optimize-autoloader
npm install
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

#### Vercel / Netlify (Static Export)

For static hosting, you can generate static HTML:

```bash
php artisan export
# Upload dist/ directory
```

#### Docker

```dockerfile
FROM php:8.2-fpm

# Install dependencies
RUN apt-get update && apt-get install -y \
    nginx \
    nodejs \
    npm

# Copy application
COPY . /var/www/html

# Install and build
RUN composer install --no-dev --optimize-autoloader
RUN npm install && npm run build
RUN php artisan config:cache

EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]
```

## Performance Tips

1. **Enable OPcache** in production
2. **Use Redis** for cache and sessions
3. **Enable CDN** for static assets
4. **Compress images** in `/public`
5. **Use HTTP/2** with your web server
6. **Enable Gzip/Brotli** compression

## Troubleshooting

### Assets Not Loading

```bash
npm run build
php artisan storage:link
```

### 404 Errors

Ensure `.htaccess` is present in `public/` (Apache) or configure nginx properly.

### Search Not Working

Check that routes are accessible:

```bash
php artisan route:list | grep search
```

## Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Submit a pull request

## License

This documentation site is open-sourced software licensed under the [MIT license](LICENSE).

## Links

- **Package**: [laravel-business-orchestration-engine](https://github.com/DIMITA/laravel-business-orchestration-engine)
- **Packagist**: [dimita/laravel-business-orchestration-engine](https://packagist.org/packages/dimita/laravel-business-orchestration-engine)
- **Issues**: [GitHub Issues](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)

---

Built with ❤️ for the Laravel community
