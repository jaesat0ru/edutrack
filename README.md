<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Firestore

Firestore is the source of truth for users, subjects, classes, workgroups, tasks, reports, plagiarism checks, progress trends, history events and academic records (collections `app_*` and `workgroup_tasks`). There is no SQL-to-Firestore mirror any more. The only seeder is `DemoSeeder`; see `docs/development-seeding.md`.

All application data, sessions and password-reset tokens are in Firestore (REST transport); see `CLAUDE.md` for the collection list and `docs/development-seeding.md` for seeding.

### Setup for a new machine

1. `composer install`, then copy `.env.example` to `.env` and run `php artisan key:generate`.
2. Create the empty SQLite file `database/database.sqlite` (Laravel needs a default connection; no domain data is stored in it), then `php artisan migrate`.
3. Put the Firebase service-account JSON at the path in `FIREBASE_CREDENTIALS` (get it from the team privately; it is gitignored).
4. Everyone who uses the same Firebase project shares the same data. For a private copy, use your own Firebase project, or the emulator, and run `php artisan db:seed --class=DemoSeeder` (needs `APP_ENV=local`).
5. Each Firestore call takes about 0.3-1.5 s, so pages can take several seconds. Raise `max_execution_time` in `php.ini` to at least 120 to avoid a 500 on slow pages.
6. Uploaded files use `UPLOADS_DISK` / `UPLOADS_PUBLIC_DISK` (default: the local disk of the machine), so uploads are not shared between machines.
Keep `.env` and `storage/app/firebase/service-account.json` out of version control. Use environment-specific service-account credentials in deployment secret storage, and never use the local seed password or demo accounts in production.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
