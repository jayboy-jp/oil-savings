# Oil Savings Portal: documentation

A login and frying-oil savings calculator. Signed-in users work out how much oil, money and CO₂ they would save each year by filtering their fryer oil, and keep their calculations.

This is a practice project modelled on the public calculator of [vito.ag](https://vito.ag/en-int). It is not affiliated with VITO AG.

**Built with** PHP 8.4 on Apache, MySQL 8.4, HTML, CSS and plain JavaScript. No frameworks and no Composer packages. Docker Compose runs the app, the database and phpMyAdmin.

## Contents

- [Run it](#run-it)
- [Demo videos](#demo-videos)
- [Pages and features](#pages-and-features)
- [How the savings are calculated](#how-the-savings-are-calculated)
- [Database](#database)
- [Dummy data](#dummy-data)
- [How the code is organised](#how-the-code-is-organised)
- [Security](#security)
- [Tests](#tests)
- [Assumptions and limits](#assumptions-and-limits)

## Run it

You need Docker with Compose.

```bash
docker compose up -d --build
```

| What       | Where                 | Sign in with                                  |
|------------|-----------------------|-----------------------------------------------|
| App        | http://localhost:8080 | a demo account below, or register a new one   |
| phpMyAdmin | http://localhost:8081 | `app` / `app_dev_password`                    |

| Demo account           | Password   | Business         | Saved calculations |
|------------------------|------------|------------------|--------------------|
| `demo@example.com`     | `demo1234` | Demo Diner       | 4                  |
| `hotel@example.com`    | `demo1234` | Seaside Hotel    | 3                  |
| `snackbar@example.com` | `demo1234` | Corner Snack Bar | 2                  |

The first start takes a little longer, while MySQL creates the tables and loads the dummy data. Both ports listen on `127.0.0.1` only, and the passwords are for local development.

```bash
docker compose down       # stop, keep the data
docker compose down -v    # stop and wipe the database; the dummy data is loaded again next time
```

**Ports already in use?** Copy `.env.example` to `.env` and change `APP_PORT` or `PMA_PORT`.

**Pages show "403 Forbidden", or the database stops with "Permission denied"?** A restrictive `umask` on the machine can make the cloned files unreadable inside the containers. Run `chmod -R a+rX public src database`, then `docker compose up -d` again.

## Demo videos

Recorded from the running app with the dummy data. The blue circle is the mouse pointer and the black bar is a caption added for the recording. Each clip is also available as MP4.

### Register and save a first calculation

![Registering an account and saving a calculation](docs/videos/1-register.gif)

[MP4](docs/videos/1-register.mp4)

### Log in

![Logging in, with a wrong password first](docs/videos/2-login.gif)

[MP4](docs/videos/2-login.mp4)

### Add, edit and delete a calculation

![Adding, editing and deleting a calculation](docs/videos/3-calculations.gif)

[MP4](docs/videos/3-calculations.mp4). The browser's "Delete?" question is a native dialog, so it is described by the caption instead of being visible.

### Products and % saved

![Scrolling the products page](docs/videos/4-products.gif)

[MP4](docs/videos/4-products.mp4)

### Yellow and black theme

![Switching between the yellow and black themes](docs/videos/5-theme.gif)

[MP4](docs/videos/5-theme.mp4)

### On a phone

<img src="docs/videos/6-phone.gif" width="300" alt="The app on a phone-sized screen">

[MP4](docs/videos/6-phone.mp4)

## Pages and features

```mermaid
flowchart LR
    login[Log in] -->|no account yet| register[Register]
    login --> list[My savings]
    register --> calc[New calculation]
    calc -->|save| list
    list -->|new| calc
    list -->|edit| edit[Edit calculation]
    edit -->|save changes| list
    list -->|delete| list
    list <--> products["Products and % saved"]
```

| Page | Address | Needs login |
|---|---|---|
| Log in | `/login.php` | no |
| Register | `/register.php` | no |
| My savings | `/dashboard.php` | yes |
| New / edit calculation | `/calculator.php`, `/calculator.php?id=N` | yes |
| Delete (form post only) | `/calculation-delete.php` | yes |
| Products and % saved | `/products.php` | yes |
| Log out (form post only) | `/logout.php` | yes |

`/` sends you to My savings when you are signed in, and to the login page when you are not.

### Log in

![Login page](docs/screenshots/01-login.png)

- Email and password, with a **Show** button to check what was typed.
- A wrong password and an unknown email give the same message, so the page does not reveal which accounts exist.
- A signed-in visitor is sent straight to My savings.

![Login page after a wrong password](docs/screenshots/02-login-wrong-password.png)

### Register

![Registration page](docs/screenshots/03-register.png)

| Field | Rule |
|---|---|
| Your name | required, up to 100 characters |
| Restaurant or company | optional, up to 150 characters |
| Email | required, a valid address, not already registered |
| Password | at least 8 characters, at most 72 bytes (the limit of bcrypt) |
| Repeat password | must match |

Problems are listed above the form, and what you typed is kept (apart from the passwords).

![Registration page showing an error](docs/screenshots/04-register-error.png)

A new account is signed in and goes straight to its first calculation.

![First calculation after registering](docs/screenshots/05-after-register.png)

### My savings

![My savings with four calculations](docs/screenshots/07-dashboard.png)

- Three yearly totals: money saved, oil saved and CO₂ avoided.
- Every saved calculation, newest first, with its usage, % saved, yearly results and payback time.
- **Payback** shows "–" when no purchase price was entered, and "Not recovered" when the filter costs use up the whole saving.
- **Edit** and **Delete** on each row. Delete asks for confirmation and names the calculation.

A new account starts empty:

![My savings with no calculations](docs/screenshots/06-dashboard-empty.png)

### New calculation

![Calculator with the payback section open](docs/screenshots/08-calculator-new.png)

| Field | Rule |
|---|---|
| Name | required, up to 100 characters |
| Oil used per week | 1 to 10,000 litres |
| Oil price per litre | €0.10 to €100 |
| What are you mostly frying? | Potato products (50 %) or Fish & meat (30 %) |
| Purchase price of the filter unit | optional, €0 to €1,000,000 |
| Filter inserts per year | optional, €0 to €1,000,000 |

Amounts take up to two decimals, typed with a dot or a comma. The result panel updates while you type. On saving, the server checks every field and calculates the figures again; numbers sent by the browser are never trusted.

![Saved calculation in the list](docs/screenshots/09-calculation-saved.png)

### Edit and delete

![Editing a calculation](docs/screenshots/11-calculator-edit.png)

Editing keeps the percentage the calculation was saved with, unless you change the product type. So a later change to the percentages does not rewrite old results when you only rename something.

![List after deleting a calculation](docs/screenshots/10-calculation-deleted.png)

### Error handling

Invalid values are rejected with a message for each field:

![Calculator showing validation errors](docs/screenshots/12-calculator-errors.png)

Each user can only reach their own calculations. Asking for someone else's by its number gives the same "Not found" page as a number that does not exist:

![Not found page](docs/screenshots/14-other-users-calculation.png)

A form sent without its security token is refused with "Your form expired", and an unexpected server error shows a plain "Something went wrong" message without technical details.

### Products and % saved

![Products page](docs/screenshots/13-products.png)

- The saving percentage for each product type, with a worked example (100 L a week at €2.00).
- The VITO range from the database: 4 portable filters, 3 mobile filters, 2 testing devices and 3 accessories.

### Yellow and black theme

The sun / moon button in the header swaps the yellow and the black. The choice is kept in the browser and applied before the page is drawn, so pages do not flash the wrong colours. Where the browser supports it, the new colours wipe in from the top; with "reduce motion" switched on they change at once.

![My savings in the black theme](docs/screenshots/15-dark-dashboard.png)

![Calculator in the black theme](docs/screenshots/16-dark-calculator.png)

![Products in the black theme](docs/screenshots/17-dark-products.png)

![Login in the black theme](docs/screenshots/18-dark-login.png)

### On a phone

The header moves to two rows, and wide tables turn into one card per row.

<p>
  <img src="docs/screenshots/19-phone-login.png" width="240" alt="Login on a phone">
  <img src="docs/screenshots/20-phone-dashboard.png" width="240" alt="My savings on a phone">
  <img src="docs/screenshots/21-phone-calculator.png" width="240" alt="Calculator on a phone">
</p>
<p>
  <img src="docs/screenshots/22-phone-products.png" width="240" alt="Products on a phone">
  <img src="docs/screenshots/23-phone-dashboard-dark.png" width="240" alt="My savings on a phone, black theme">
</p>

## How the savings are calculated

```
oil used per year    = litres per week × 52
oil saved per year   = oil used per year × saving %
money saved per year = oil saved × price per litre
CO₂ saved per year   = oil saved × 0.25 kg
payback in months    = purchase price ÷ (money saved − filter inserts per year) × 12
```

**Example** (the demo account's "Lunch line fries": 60 L a week, €1.85 per litre, potato products, unit €2,500, inserts €200 a year):

| Step | Result |
|---|---|
| Oil used per year | 60 × 52 = 3,120 L |
| Oil saved | 3,120 × 50 % = 1,560 L |
| Money saved | 1,560 × €1.85 = €2,886.00 |
| CO₂ saved | 1,560 × 0.25 = 390 kg |
| Payback | 2,500 ÷ (2,886 − 200) × 12 = 11.2 months |

- The percentages, the 52 weeks and the 0.25 kg of CO₂ are those of the public calculator on vito.ag.
- The payback line is an addition of this project.
- Money, litres and kilograms are worked out in whole hundredths and rounded half up, in the same way in PHP and in JavaScript.
- The percentages are stored in the `product_types` table, so they can be changed, or types added, without touching code. VITO's [US shop](https://shop.vitofryfilter.com/) lists a different set (fries 50 %, fish, meat and vegetables 40 %, breaded products 35 %).

## Database

Four tables. `calculations` belongs to a user and points to a product type; `products` is a stand-alone reference list.

```mermaid
erDiagram
    users ||--o{ calculations : saves
    product_types ||--o{ calculations : "is used by"
    users {
        int id PK
        varchar name
        varchar email UK
        varchar company "optional"
        varchar password_hash
        timestamp created_at
    }
    product_types {
        smallint id PK
        varchar name UK
        varchar description
        decimal saving_percent
        smallint sort_order
    }
    calculations {
        int id PK
        int user_id FK
        smallint product_type_id FK
        varchar label
        decimal weekly_litres
        decimal price_per_litre
        decimal saving_percent "copied when saved"
        decimal litres_saved
        decimal money_saved
        decimal co2_saved_kg
        decimal device_price "optional"
        decimal yearly_filter_cost "optional"
        timestamp created_at
        timestamp updated_at
    }
    products {
        smallint id PK
        varchar name UK
        enum category
        varchar description
        smallint filtration_lpm "optional"
        varchar suits
        smallint sort_order
    }
```

The schema is in [database/01-schema.sql](database/01-schema.sql) and the dummy data in [database/02-seed.sql](database/02-seed.sql). MySQL runs both automatically when the database is first created.

![The four tables in phpMyAdmin](docs/screenshots/db-01-tables.png)

### users

| Column | Type | Required | Notes |
|---|---|---|---|
| `id` | int unsigned | yes | primary key |
| `name` | varchar(100) | yes |  |
| `email` | varchar(190) | yes | unique; used to log in |
| `company` | varchar(150) | no | restaurant or company |
| `password_hash` | varchar(255) | yes | bcrypt hash, never the password |
| `created_at` | timestamp | yes | set by the database |

![users structure in phpMyAdmin](docs/screenshots/db-02-structure-users.png)

### product_types

The "product type and % saved" table that drives the calculator. A check constraint keeps the percentage above 0 and at most 100.

| Column | Type | Required | Notes |
|---|---|---|---|
| `id` | smallint unsigned | yes | primary key |
| `name` | varchar(80) | yes | unique |
| `description` | varchar(160) | yes | shown on the products page |
| `saving_percent` | decimal(5,2) | yes | % of oil saved by filtering |
| `sort_order` | smallint unsigned | yes | display order |

![product_types structure in phpMyAdmin](docs/screenshots/db-02-structure-product_types.png)

### calculations

One row per saved calculation. The results are stored together with the percentage used, so changing `product_types` later does not silently rewrite what people saved. Deleting a user deletes their calculations (`ON DELETE CASCADE`), and a product type that is in use cannot be deleted. There is an index on (`user_id`, `created_at`) for the list page.

| Column | Type | Required | Notes |
|---|---|---|---|
| `id` | int unsigned | yes | primary key |
| `user_id` | int unsigned | yes | owner, references `users.id` |
| `product_type_id` | smallint unsigned | yes | references `product_types.id` |
| `label` | varchar(100) | yes | name given by the user |
| `weekly_litres` | decimal(9,2) | yes | input |
| `price_per_litre` | decimal(7,2) | yes | input, € |
| `saving_percent` | decimal(5,2) | yes | copied from the product type when saved |
| `litres_saved` | decimal(12,2) | yes | result, per year |
| `money_saved` | decimal(14,2) | yes | result, € per year |
| `co2_saved_kg` | decimal(12,2) | yes | result, per year |
| `device_price` | decimal(9,2) | no | optional, €, for payback |
| `yearly_filter_cost` | decimal(9,2) | no | optional, €, for payback |
| `created_at` | timestamp | yes | set by the database |
| `updated_at` | timestamp | yes | set on every change |

![calculations structure in phpMyAdmin](docs/screenshots/db-02-structure-calculations.png)

### products

Reference data shown on the products page.

| Column | Type | Required | Notes |
|---|---|---|---|
| `id` | smallint unsigned | yes | primary key |
| `name` | varchar(80) | yes | unique |
| `category` | enum('Portable filter','Mobile filter','Testing device','Accessory') | yes | groups the products page |
| `description` | varchar(255) | yes |  |
| `filtration_lpm` | smallint unsigned | no | published maximum, litres per minute |
| `suits` | varchar(160) | yes | fryer size, range or details |
| `sort_order` | smallint unsigned | yes | display order |

![products structure in phpMyAdmin](docs/screenshots/db-02-structure-products.png)

## Dummy data

Everything below is loaded by [database/02-seed.sql](database/02-seed.sql). The accounts are invented, and the purchase prices and filter costs are example figures, not a VITO price list.

### Users

All three use the password `demo1234`. Only the bcrypt hash is stored.

| id | Name | Email | Company | Created |
|---|---|---|---|---|
| 1 | Demo Chef | demo@example.com | Demo Diner | 2026-11-28 |
| 2 | Hotel Kitchen | hotel@example.com | Seaside Hotel | 2026-11-29 |
| 3 | Snack Bar Owner | snackbar@example.com | Corner Snack Bar | 2026-11-30 |

![users rows in phpMyAdmin](docs/screenshots/db-03-data-users.png)

### Product types

| id | Name | Description | % saved | Order |
|---|---|---|---|---|
| 1 | Potato products | Mostly fries and other potato items | 50.00 | 1 |
| 2 | Fish & meat | Mostly fish, poultry or meat | 30.00 | 2 |

![product_types rows in phpMyAdmin](docs/screenshots/db-03-data-product_types.png)

### Calculations

| id | Account | Name | Type | L / week | € / L | % | Oil saved (L) | Money saved (€) | CO₂ (kg) | Unit price (€) | Inserts / year (€) | Created |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | Demo Chef | Main kitchen fryers | Potato products | 80.00 | 2.00 | 50.00 | 2,080.00 | 4,160.00 | 520.00 |  |  | 2026-12-01 |
| 2 | Demo Chef | Fish counter | Fish & meat | 40.00 | 2.20 | 30.00 | 624.00 | 1,372.80 | 156.00 |  |  | 2026-12-03 |
| 3 | Demo Chef | Lunch line fries | Potato products | 60.00 | 1.85 | 50.00 | 1,560.00 | 2,886.00 | 390.00 | 2,500.00 | 200.00 | 2026-12-10 |
| 4 | Demo Chef | Weekend grill | Fish & meat | 30.00 | 1.90 | 30.00 | 468.00 | 889.20 | 117.00 |  |  | 2026-12-18 |
| 5 | Hotel Kitchen | Banquet kitchen | Potato products | 150.00 | 1.75 | 50.00 | 3,900.00 | 6,825.00 | 975.00 | 3,500.00 | 300.00 | 2026-12-05 |
| 6 | Hotel Kitchen | Poolside bar | Potato products | 40.00 | 1.95 | 50.00 | 1,040.00 | 2,028.00 | 260.00 |  |  | 2026-12-12 |
| 7 | Hotel Kitchen | Seafood station | Fish & meat | 70.00 | 2.10 | 30.00 | 1,092.00 | 2,293.20 | 273.00 |  |  | 2026-12-15 |
| 8 | Snack Bar Owner | Counter fryer | Potato products | 30.00 | 1.60 | 50.00 | 780.00 | 1,248.00 | 195.00 | 2,000.00 | 100.00 | 2026-12-08 |
| 9 | Snack Bar Owner | Chicken wings | Fish & meat | 20.00 | 1.80 | 30.00 | 312.00 | 561.60 | 78.00 |  |  | 2026-12-20 |

Yearly totals per account, as shown on My savings:

| Account | Calculations | Money saved (€) | Oil saved (L) | CO₂ (kg) |
|---|---|---|---|---|
| Demo Chef | 4 | 9,308.00 | 4,732.00 | 1,183.00 |
| Hotel Kitchen | 3 | 11,146.20 | 6,032.00 | 1,508.00 |
| Snack Bar Owner | 2 | 1,809.60 | 1,092.00 | 273.00 |

![calculations rows in phpMyAdmin](docs/screenshots/db-03-data-calculations.png)

### Products

Model data as published on [vito.ag](https://vito.ag/en-int/products) in December 2026.

| id | Name | Category | Description | L / min | Suits | Order |
|---|---|---|---|---|---|---|
| 1 | VITO VS | Portable filter | Compact in-fryer filter for small kitchens with light sediment. | 40 | 1–3 fryers up to 12 L | 10 |
| 2 | VITO VM | Portable filter | Mid-size in-fryer filter that logs its use through VITOconnect. | 60 | 1–4 fryers up to 20 L | 20 |
| 3 | VITO VM battery | Portable filter | Cordless version of the VM that moves from fryer to fryer. | 60 | 1–3 fryers up to 20 L | 30 |
| 4 | VITO VL | Portable filter | Largest in-fryer filter, for heavy frying with a lot of sediment. | 100 | Fryers from 20 L, heavy duty | 40 |
| 5 | VITO XS | Mobile filter | Mobile vacuum filter with its own tank. | 30 | Larger fryers, high volume · 40 L tank | 50 |
| 6 | VITO XM | Mobile filter | Mobile vacuum filter for large kitchens and bakeries. | 30 | Larger fryers, high volume · 100 L tank | 60 |
| 7 | VITO XL | Mobile filter | Mobile vacuum filter with the biggest tank, for high-volume frying. | 30 | Larger fryers, high volume · 120 L tank | 70 |
| 8 | VITO FT 440 | Testing device | Handheld probe that reads total polar materials (TPM) and oil temperature. |  | Oil from 50 to 200 °C | 80 |
| 9 | VITO FT Connect | Testing device | Rechargeable Bluetooth tester that can record readings for HACCP logs. |  | Oil from 50 to 200 °C | 90 |
| 10 | VITO tabs | Accessory | Boil-out cleaning tablets for commercial deep fryers. Corrosive: not for aluminium or household fryers. |  | 1 tab for 6–15 L, 2 tabs for 15–25 L | 100 |
| 11 | VITO particle filters | Accessory | Disposable cellulose inserts that catch crumbs and suspended solids. |  | Up to 10 filtration cycles each | 110 |
| 12 | VITO cart | Accessory | Stainless-steel trolley for storing and moving a portable filter. |  | Loads up to 50 kg | 120 |

![products rows in phpMyAdmin](docs/screenshots/db-03-data-products.png)

## How the code is organised

```
public/                      web root, one PHP file per page
  index.php                  sends you to My savings or to Log in
  login.php  register.php  logout.php
  dashboard.php              My savings: totals and list
  calculator.php             new and edit
  calculation-delete.php     delete (POST only)
  products.php               % saved and the VITO range
  assets/css/style.css       all styling, including both themes and the phone layout
  assets/js/theme-init.js    applies the saved theme before the page is drawn
  assets/js/app.js           password toggle, theme button, delete confirmation
  assets/js/calculator.js    live preview, same arithmetic as the server
src/                         shared PHP, outside the web root
  bootstrap.php              loaded first by every page: includes, session, error handler
  db.php                     one PDO connection
  auth.php                   register, log in, log out
  csrf.php                   form tokens
  calculator.php             formulas and validation (no database)
  calculations.php           queries for saved calculations, always by user
  catalogue.php              product types and products
  layout.php                 header, footer, theme button
  helpers.php                escaping, formatting, redirects
database/                    schema and dummy data
docker/php/                  Dockerfile, Apache and PHP settings
docker-compose.yml           web, db and phpMyAdmin
tests/                       unit and end-to-end tests
docs/                        screenshots and videos for this document
```

A request goes like this: the page file loads `src/bootstrap.php`, checks that you are signed in, checks the form token on a post, reads or writes through the functions in `src/`, and prints the page between `render_header()` and `render_footer()`.

## Security

- Passwords are stored with `password_hash` (bcrypt, cost 12). Unknown emails take as long to reject as wrong passwords.
- The session ID changes at login, and the session cookie is `HttpOnly` and `SameSite=Lax` (`Secure` over HTTPS).
- Every form carries a CSRF token.
- All queries use prepared statements, and all output is escaped.
- Every read and write of a calculation is filtered by the signed-in user.
- A Content-Security-Policy allows only the site's own scripts and styles, and framing is refused.
- Errors are logged, not shown, and passwords are kept out of the logs.
- `src/` and `database/` are not reachable from the web.

Not included, and needed before putting this on the internet: HTTPS, login rate limiting, email verification, password reset, and your own database passwords.

## Tests

```bash
# Calculation and validation in PHP
docker compose run --rm --no-deps -v "$PWD:/app:ro" web php /app/tests/calculator_test.php

# The browser preview gives the same numbers as PHP (Node 18 or newer)
node --test

# Login, access control, create, edit and delete against the running app
tests/smoke.sh
```

| Test | Last result |
|---|---|
| PHP unit checks | 26 passed |
| JavaScript tests | 12 passed |
| End-to-end checks | 40 passed |

The PHP and JavaScript tests read the same cases from `tests/cases.json`, so the two calculations cannot drift apart unnoticed. The layout was also checked in headless Chrome at widths from 320 to 1280 pixels, and text contrast in both themes.

## Assumptions and limits

- The calculator follows vito.ag's two product types. Payback time, the products page and the theme switch go beyond that calculator.
- Dummy purchase prices and filter costs are examples only.
- Tested in Chrome on a desktop, including phone-sized windows. Not tested on a real phone or in Safari.
- The card layout for tables needs a recent browser; older ones show the table with sideways scrolling.
- There is no page for changing your account or password, and no administrator area. Percentages and products are edited in phpMyAdmin.
