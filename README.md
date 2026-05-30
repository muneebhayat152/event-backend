# Event Management System — Backend API

Laravel 12 REST API with Sanctum authentication, MySQL, and role-based admin workflows.

**Live API (sample):** [https://event-backend-production-c110.up.railway.app/api/events](https://event-backend-production-c110.up.railway.app/api/events)

## Stack

- Laravel 12
- Laravel Sanctum (API tokens)
- MySQL + Eloquent ORM
- Pest (PHPUnit) feature tests

## Setup

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed    # local demo users — see root README
php artisan serve
```

## Key routes

- `GET /api/health` — service health
- `POST /api/register`, `POST /api/login`, `POST /api/logout`
- `GET /api/events` — public approved events
- Protected: bookings, admin dashboard, approvals (see `routes/api.php`)

## Tests

```bash
php artisan test
```

## Production notes

- Set `FRONTEND_URL` for CORS (Vercel domain)
- Run migrations on deploy; avoid committing `.env`
- Rate limiting enabled on auth endpoints

See the main project README in the parent folder for full documentation.
