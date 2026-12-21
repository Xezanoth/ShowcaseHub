# ShowcaseHub — Laravel

ShowcaseHub is a Laravel web-based information management system for creative
project publishing and discovery. Public visitors can browse, search, and
filter projects. Creators can register, authenticate, publish projects, edit
or delete their own projects, like projects, save favorites, comment, and report
comments. Administrators can manage creator accounts, projects, and comment
reports.

## Requirements

- PHP 8.3 or newer
- Composer
- MySQL 8 or compatible MariaDB
- PDO MySQL, Fileinfo, OpenSSL, and mbstring
- A local web server such as XAMPP Apache

## Installation

1. Copy the project to `C:\xampp\htdocs\ShowcaseHub`.
2. Configure `.env` for the `showcasehub` MySQL database.
3. Run:

```powershell
composer install
php artisan key:generate
php artisan migrate
```

4. Serve the application:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

5. Open `http://127.0.0.1:8000`.

The Laravel application uses `public/uploads` for project images. The directory
must be writable by the web server.

## Database

The Laravel migration creates the final ShowcaseHub schema when the tables do
not already exist. The existing `database.sql` file remains available as a
reference for the original schema.

The database contains:

- `users`
- `projects`
- `project_tags`
- `project_likes`
- `project_favorites`
- `project_comments`
- `comment_reports`

## Main Laravel Structure

- `routes/web.php` — application routes
- `app/Http/Controllers` — authentication, gallery, project, social, and admin logic
- `app/Http/Middleware` — administrator and temporary-password checks
- `app/Models` — Eloquent models and relationships
- `database/migrations` — schema migration
- `resources/views` — Blade templates
- `public/assets` — compiled CSS and browser JavaScript
- `public/uploads` — project image uploads

## Verification

Run:

```powershell
php artisan route:list
php artisan test
```
