# Oil Savings Portal

A login and frying-oil savings calculator in plain PHP, MySQL, HTML, CSS and JavaScript, with no frameworks. Signed-in users work out how much oil, money and CO₂ they would save by filtering their fryer oil, and keep their calculations.

This is a practice project modelled on the public calculator of [vito.ag](https://vito.ag/en-int). It is not affiliated with VITO AG.

**[Full documentation](DOCUMENTATION.md)**: every page with screenshots and demo videos, the database structure and the dummy data.

## Run it

You need Docker with Compose.

```bash
docker compose up -d --build
```

| What        | Where                   | Sign in with                    |
|-------------|-------------------------|---------------------------------|
| App         | http://localhost:8080   | `demo@example.com` / `demo1234` |
| phpMyAdmin  | http://localhost:8081   | `app` / `app_dev_password`      |

Two more demo accounts have their own data: `hotel@example.com` and `snackbar@example.com`, also with `demo1234`.

The first start takes a little longer while MySQL creates the tables and loads the seed data. To use other ports or passwords, copy `.env.example` to `.env`.

```bash
docker compose down       # stop, keep the data
docker compose down -v    # stop and wipe the database (schema and seed run again next time)
```

The passwords above are for local development only, and both ports listen on `127.0.0.1` only.

If pages show "403 Forbidden" or the database stops with "Permission denied", a restrictive `umask` has made the cloned files unreadable inside the containers: run `chmod -R a+rX public src database`, then `docker compose up -d` again.

## What it does

- Register, log in and log out.
- **My savings:** yearly totals and a list of your calculations, with edit and delete.
- **Calculator:** results update as you type, and can be saved.
- Optional payback time from a purchase price and yearly filter costs.
- A sun / moon button that swaps the yellow and the black. The choice is remembered in the browser.
- **Products & % saved:** the saving percentage per product type, and the VITO model range.

Each user sees only their own calculations.

## The formulas

The same as `js/calculator.js` on vito.ag:

```
oil saved per year   = litres per week × 52 × saving %
money saved per year = oil saved × price per litre
CO₂ saved per year   = oil saved × 0.25 kg
payback in months    = purchase price ÷ (money saved − filter costs) × 12
```

The payback line is an addition and is not part of vito.ag's calculator.

| Product type    | Oil saved |
|-----------------|-----------|
| Potato products | 50 %      |
| Fish & meat     | 30 %      |

The percentages live in the `product_types` table, so you can change them or add types in phpMyAdmin without touching code. Saved calculations keep the percentage they were made with.

## Database

| Table           | Holds                                                        |
|-----------------|--------------------------------------------------------------|
| `users`         | accounts, with bcrypt password hashes                        |
| `product_types` | product type and % saved                                     |
| `calculations`  | each user's inputs and yearly results                        |
| `products`      | VITO filters, oil testers and accessories (reference data)   |

The schema is in [database/01-schema.sql](database/01-schema.sql) and the seed data in [database/02-seed.sql](database/02-seed.sql).

## Layout

```
public/    web root: one PHP file per page, plus CSS and JavaScript
src/       shared PHP (auth, CSRF, database, calculations); not reachable from the web
database/  schema and seed, run automatically on first start
docker/    PHP + Apache image
tests/     unit tests and end-to-end checks
docs/      screenshots and videos for DOCUMENTATION.md
```

## Tests

```bash
# PHP calculation and validation
docker compose run --rm --no-deps -v "$PWD:/app:ro" web php /app/tests/calculator_test.php

# Browser preview gives the same numbers as PHP (needs Node 18 or newer)
node --test

# Login, access control, create/edit/delete against the running app
tests/smoke.sh
```

## Security

- Passwords are stored with `password_hash`, and the session ID changes at login.
- All queries are prepared statements, and all output is escaped.
- Every form carries a CSRF token.
- Every read and write of a calculation is filtered by the signed-in user.
- A Content-Security-Policy allows only the site's own scripts and styles.

Not included, and needed before putting this on the internet: HTTPS, login rate limiting, email verification, password reset, and your own database passwords.
