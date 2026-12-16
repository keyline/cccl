# Miami Dance Fundraiser

Website for GoodTakesACrowd.org/miami-dance. Plan and design rules are in [docs](docs).

## Start it on this computer

1. Start MySQL in XAMPP.
2. In this folder, run `php artisan serve`.
3. Open http://localhost:8000

| Page | Address |
|---|---|
| Public holding page | http://localhost:8000/miami-dance |
| Admin | http://localhost:8000/admin |
| Design parts (local only) | http://localhost:8000/design |

Test logins, made only on a local computer. The password for both is `dance-miami-2027`:

- Super admin: `super@example.com`
- Admin: `admin@example.com`

## First setup on another computer

Needs PHP 8.3+, Composer, Node 22 and MySQL.

    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan storage:link
    npm install
    npm run build

Create two empty databases, `donation` and `donation_test`, then:

    php artisan migrate --seed

## Useful commands

| Command | What it does |
|---|---|
| `npm run dev` | Updates styles while you work |
| `php artisan test` | Runs all tests |
| `php artisan queue:work` | Sends waiting emails. On a local computer they are written to `storage/logs/laravel.log`. |
| `php artisan staff:invite-super-admin "Name" email` | Makes a super admin and emails a link to set a password |
