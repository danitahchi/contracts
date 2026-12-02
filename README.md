# contracts

A simple contract manager written in plain PHP (8.1+) and MySQL/MariaDB, using PDO with prepared statements.

## Features

- Dashboard with totals, contracts ending in the next 90 days, and active contracts past their end date
- "Needs attention" list: active contracts whose notice deadline (end date minus notice period) is within 30 days or already passed
- Create, view, edit and delete contracts: title, counterparty, type, owner, value and currency, start and end dates, notice period, auto-renew, status, notes
- Search by title, counterparty, owner or type; filter by status; sort by end date, title, value or last update
- CSRF protection on all forms, and all output escaped

## Setup

1. Create the database and table:
   ```bash
   mysql -u root -p < schema.sql
   ```
2. Create a database user:
   ```sql
   CREATE USER 'contracts'@'localhost' IDENTIFIED BY 'your-password';
   GRANT ALL ON contracts.* TO 'contracts'@'localhost';
   ```
3. Copy `config.example.php` to `config.php` and fill in your credentials. You can also use the environment variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS`.
4. Run it:
   ```bash
   php -S localhost:8080 -t public
   ```
   Then open http://localhost:8080. On Apache or Nginx, point the document root at `public/`.

## Layout

```
public/      web root (index, contract, edit, delete pages and style.css)
src/         db.php (PDO connection), contracts.php (queries and validation), bootstrap.php (helpers and layout)
schema.sql   database schema
```

The app has no login. If it will be reachable beyond your own machine, put it behind authentication, such as HTTP basic auth on the web server.
