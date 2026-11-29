# TA (Tugas Akhir)

Final year project (**Tugas Akhir**) web application built with **Laravel 11 + Livewire 3 + Flux UI**, a multi role academic platform with breadcrumbs, Excel/PDF reporting, and realtime updates via Mercure.

## Features

- Five user roles: `SUPERADMIN`, `ADMIN`, `TENAGA-PENGAJAR` (teaching staff), `GKMP`, and `KAPRODI` (study program head), each with badge components (`app/Enums/RolesEnum.php`)
- Dynamic form building primitives (`app/Dynamics/`: Column, Dialog, Field, Step)
- Report exports with status tracking (`ExportEnum`, `ReportStatusEnum`)
- Excel exports (`maatwebsite/excel`) and PDF (`spatie/laravel-pdf`)
- Realtime broadcasting over Mercure (`mvanduijker/laravel-mercure-broadcaster`, `symfony/mercure`)
- Breadcrumbs (`diglactic/laravel-breadcrumbs`), Lucide blade icons
- Redis backed cache/queues (predis)
- Caddyfile included for deployment

## Tech Stack

| Component | Technology |
|---|---|
| Framework | Laravel 11, PHP ^8.2 |
| UI | Livewire 3 + Flux + luvi-ui + Blade Lucide icons |
| Permissions | spatie/laravel-permission |
| Realtime | Mercure |
| Reports | Excel, PDF |
| Server | Caddy (Caddyfile) |

## Installation

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run dev
php artisan serve
```

Mercure hub settings go in `.env` (see `symfony/mercure` configuration).

## License

MIT (per `composer.json`).
