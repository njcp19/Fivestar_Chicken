# Five Star Chicken Shop POS

Point-of-sale web app built with Laravel: Dashboard, Sales, POS, Products, Inventory, Transactions, Reports, Users and Settings.

## Roles
- Administrator: full access.
- Cashier: sales, POS and transactions only.

The first account registered at /register becomes the administrator. Later sign-ups are cashiers and need administrator approval before they can log in.

## Setup
    composer install
    cp .env.example .env
    php artisan key:generate
    touch database/database.sqlite
    php artisan migrate
    php artisan storage:link
    php artisan serve

Open http://127.0.0.1:8000 and register the first account.

## Notes
- Data is stored in database/database.sqlite. Back up that file.
- Set APP_DEBUG=false in .env before real use.
- Run tests with: php artisan test
