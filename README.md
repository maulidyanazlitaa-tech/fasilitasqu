<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## FasilitasQu Setup

### Production migration checklist

Before applying migrations in production:

1. Take and verify a restorable database backup.
2. Check database health, free disk space, table sizes, indexes, foreign keys, and active long-running transactions.
3. Test the migration and rollback procedure against a restored copy with representative schema and data volume. Do not infer production duration from a small development database.
4. Schedule a maintenance window when the table size or DDL behavior could cause blocking. Column nullability changes on MariaDB 10.4 can rebuild or lock a table and may wait for metadata locks; this release does not force `ALGORITHM=INSTANT` or promise online DDL.
5. Apply the migration, inspect the migration result and schema, and verify legacy priority values, manual priorities, audit history, and application workflows before reopening traffic.

MariaDB 10.4 reached the end of community maintenance on 18 June 2024. Upgrade planning should target a MariaDB release that is still supported by the project operator and deployment platform; MariaDB 11.4 is currently listed as community-maintained through 29 May 2029. Recheck the vendor lifecycle before scheduling an upgrade. See the [MariaDB maintenance policy](https://mariadb.org/about/).

The manual-priority migration changes nullability for legacy score columns. Its rollback refuses to proceed if a manual priority, audit row, or legacy `NULL` exists; no score is fabricated, and rollback must then be handled through a forward migration or a separately planned data migration. DDL behavior varies by MariaDB version and table size, so use a maintenance window if representative staging results do not establish an acceptable operational plan.

### Production installation

1. Install PHP and JavaScript dependencies for the deployment environment.
2. Configure production environment values, including the production database, `APP_ENV=production`, and `APP_DEBUG=false`.
3. Generate `APP_KEY` with `php artisan key:generate` only when the deployment does not already have a key.
4. Apply schema migrations with `php artisan migrate --force`.
5. Seed only the standard facility categories with `php artisan db:seed --class=CategorySeeder --force`. The default `DatabaseSeeder` also runs `FacilitySeeder`, which inserts 14 example facilities; do not run it for production data.
6. Create the first administrator from an interactive terminal with `php artisan fasilitasqu:bootstrap-admin`. The command requests a name and email, then asks for a password twice using hidden input. It refuses to run if an admin already exists or the email belongs to another account.
7. Sign in as the administrator and add the real campus facilities through the admin dashboard.

Do not run demo seeders on a production database. The admin bootstrap command requires a cache store that supports atomic locks; the standard database, file, and Redis cache stores support this.

### Presentation database

Use a separate database containing only presentation data:

1. Apply migrations, then run `php artisan db:seed --class=CategorySeeder`.
2. Run `php artisan db:seed --class=FacilitySeeder` to add 14 example facilities. It depends on the category seeder and does not overwrite an existing facility with the same name and building.
3. Provide `FASILITASQU_DEMO_PASSWORD` to the process through a protected environment or secret manager. Use a password of at least 12 characters; do not put the value in source control, command arguments, shell history, or logs.
4. Run `php artisan db:seed --class=RoleUserSeeder` explicitly. The seeder creates all four demo accounts in one transaction. It is safe to rerun: matching demo accounts are left unchanged, while a reserved email or NIM used by different account data stops the seeder before any writes. It does not display the configured password.
5. Remove the password from the process environment after seeding and verify each account's role access before the presentation.

Demo account emails are:

| Role | Email |
| --- | --- |
| Admin | `admin@fasilitasqu.test` |
| Koordinator | `koordinator@fasilitasqu.test` |
| Petugas | `petugas@fasilitasqu.test` |
| Masyarakat | `masyarakat@fasilitasqu.test` |

All demo accounts use the operator-supplied presentation password. The demo masyarakat account is approved so it can submit reports. The seeder is never called by the standard `DatabaseSeeder`; do not use it with production data.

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

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
