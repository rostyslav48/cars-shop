# Cars shop

A Laravel 13 REST API (`backend/`) and a React single-page app (`frontend/`) that manage manufacturers, dealers and cars, and the stock each dealer holds. It was written as a test task: each manufacturer has several dealers, each dealer sells cars of several manufacturers, cars differ by size, colour and fuel, dealers have a location and a number of employees, every entity has CRUD, and the "All cars" and "All dealers" pages filter live on any combination of filters.

## Stack

- Backend: PHP 8.3+, Laravel 13, MySQL 8.4, PHPUnit, Pint. Code is organised in modules (`backend/app/Modules/<Module>`: routing, one invokable action per endpoint, form requests, models).
- Frontend: React, TypeScript, Vite, React Router (data mode), MUI + Sass, TanStack Query, React Hook Form.
- Development database: MySQL in Docker. The two apps run directly on the machine.

## Requirements

PHP >= 8.3 (with `pdo_mysql`), Composer, Node.js 20.19+ with npm, Docker (for MySQL only).

## Run it

Database (from the repository root):

```bash
docker compose up -d   # MySQL 8.4 on localhost:3307, database cars_shop, user cars_shop / secret, root password root
```

Backend (API on http://localhost:8000):

```bash
cd backend
composer install
cp .env.example .env          # already points at 127.0.0.1:3307 and the frontend origin http://localhost:5174
php artisan key:generate
php artisan migrate --seed    # tables plus demo data
php artisan serve             # http://localhost:8000
```

Frontend (http://localhost:5174):

```bash
cd frontend
npm install
cp .env.example .env          # VITE_API_URL=http://localhost:8000/api
npm run dev
```

The backend allows CORS from `FRONTEND_URL` (default `http://localhost:5174`, the port Vite is configured with). If you change the Vite port or the API port, change `FRONTEND_URL` in `backend/.env` or `VITE_API_URL` in `frontend/.env` to match. Other frontend scripts: `npm run build` (type-check and production build), `npm run lint`.

To reset the data: `php artisan migrate:fresh --seed`.

### Demo data

The seeder is deterministic. It creates 8 brands, 40 cars (every size, all four engine types, many colours), 15 dealers in the United States, Canada and Germany, and about 150 stock rows. It includes the cases that are worth clicking through: one model (Toyota Corolla) stocked by seven dealers at different prices (open the dealers list with `car_id` and sort by price or stock), several rows with count 0 (shown as "Sold out" in a car's dealer list), a dealer with contracts but no stock at all, and a dealer under contract with a brand it has no stock of (so unlinking that brand works without a conflict).

## Using the app

Open http://localhost:5174; it starts on the cars page.

- **Cars** (`/cars`): cards with size, colour and engine type, the number of dealers holding the car and the lowest price. A car that dealers hold but all at count 0 gets a red "Sold out" sticker and a greyed-out card (its buttons still work); a car no dealer holds just says "Not in stock". Filters: search, manufacturer, dealer, size, colour, engine type, in stock, price range; one "Sort by" control. Create, edit (the manufacturer is fixed once created) and delete.
- **Dealers that sell this**: a button on every car card opens `/dealers?car_id=…&sort=-stock_count`, the dealers holding that car with the most units first (equal stock: cheapest first). An "In stock" column shows each dealer's units of that car; dealers at count 0 come last, greyed out with a "Sold out" chip (still clickable). Any other sort, such as price, can be picked from "Sort by".
- **Dealers** (`/dealers`): filters for country, then city, manufacturer, number of cars, and the car filters (size, colour, engine type, in stock, price) that must all match one stocked car. Deleting a dealer warns that its contracts and stock go with it.
- **Dealer detail** (`/dealers/{id}`): the dealer's data, its contracts (link or unlink a brand) and its stock (add a car of a linked brand, edit count and price, remove), with its own search and pages.
- **Manufacturers** (`/manufacturers`): name list with create, edit and delete, and links to that brand's dealers and cars.
- **Filters live in the URL.** Every change refetches the list; a filtered, sorted page can be reloaded, bookmarked or shared, and back/forward step through the filter changes. Active filters show as chips that can be removed one by one.
- **Blocked deletes.** When stock blocks a delete or an unlink, a popup lists the blocking stock with one section per dealer. It can delete those rows in one go and then retry the original action.

## Tests

```bash
cd backend
php artisan test
vendor/bin/pint --test
```

Tests run on MySQL, not SQLite, because the filters rely on MySQL behaviour. They use a separate database `cars_shop_testing`. The app user cannot create databases, so `tests/bootstrap.php` connects once as MySQL root (password from `DB_ROOT_PASSWORD`, `root` in `docker-compose.yml`), creates the database and grants the app user access. The Docker MySQL must therefore be running.

The frontend has no automated tests. Its checks are the type check, ESLint and the production build (`npx tsc --noEmit -p tsconfig.app.json`, `npm run lint`, `npm run build`); the flows were checked by hand in a browser.

## API in short

All paths are under `/api`, JSON in and out. Lists are paginated (`page`, `per_page`, default 20, max 100) and return Laravel's paginator as it is (`{ data, current_page, last_page, per_page, total, … }`); single objects and `/options` lists are returned bare, without a `{ data }` envelope; delete returns `204`.

| Resource | Endpoints |
|---|---|
| Manufacturers | `GET/POST /manufacturers`, `GET /manufacturers/options`, `GET/PUT/DELETE /manufacturers/{id}` |
| Cars | `GET/POST /cars`, `GET/PUT/DELETE /cars/{id}` |
| Dealers | `GET/POST /dealers`, `GET /dealers/locations`, `GET /dealers/options`, `GET/PUT/DELETE /dealers/{id}` |
| Dealer contracts | `POST /dealers/{id}/manufacturers`, `DELETE /dealers/{id}/manufacturers/{manufacturerId}` |
| Stock | `GET/POST /dealers/{id}/stock`, `PATCH/DELETE /stock/{id}`, `POST /stock/bulk-delete` |

- `/manufacturers/options` and `/dealers/options` are unpaginated lists.
- `APP_DEBUG=true` in `backend/.env.example` is for development only (error bodies include stack traces); set it to `false` when deploying.
- Filters (all combinable, AND, one value each, validated before querying):
  - Cars: `search`, `manufacturer_id`, `dealer_id`, `size`, `color`, `engine_type`, `in_stock`, `price_min_cents`, `price_max_cents`.
  - Dealers: `search`, `country`, `city`, `manufacturer_id`, `cars_min`, `cars_max`, plus the car filters `car_id`, `car_size`, `car_color`, `car_engine_type`, `in_stock`, `price_min_cents`, `price_max_cents`.
- Sorting: `sort=<field>` ascending, `sort=-<field>` descending, one field at a time. Cars: `name`, `price`, `created_at`. Dealers: `name`, `price`, `city`, `country`, `cars_count`, `employees_count`, `stock_count`. Sorting by price uses the lowest matching dealer price; entries without stock come last. `stock_count` sorts by units in the matching stock rows, ties by lowest price; in ascending order a dealer with no matching stock rows comes before one whose rows add up to 0 units.
- Errors: `422` with Laravel's `{ message, errors }`; `404`; `409` when a delete or unlink is blocked by stock. The `409` body lists the blocking stock rows grouped by dealer: `{ message, blocking: [ { dealer: { id, name }, stock: [ { id, count, price_cents, car } ] } ] }`. The ids can be sent to `POST /stock/bulk-delete` to clear the block.

The full request and response shapes are in the code under `backend/app/Modules/*` (form requests for input, the models' `#[Hidden]` attributes and casts for output).

## Data model

| Table | Columns of note | Keys |
|---|---|---|
| `manufacturers` | `name` | unique `name` |
| `cars` | `manufacturer_id`, `name`, `size`, `color`, `engine_type` | unique (`manufacturer_id`, `name`, `color`, `engine_type`) |
| `dealers` | `name`, `city`, `country`, `employees_count` | none besides the id (dealer names are not unique) |
| `dealer_manufacturer` | contract between a dealer and a brand | unique (`manufacturer_id`, `dealer_id`) |
| `car_dealer` | stock: `dealer_id`, `car_id`, `count`, `price_cents` | unique (`dealer_id`, `car_id`) |

Delete rules:

- A dealer can always be deleted; its contracts and stock rows go with it.
- A car cannot be deleted while it is in stock anywhere (`409`).
- A manufacturer cannot be deleted while any of its cars is in stock (`409`); otherwise its cars and contracts are removed.
- A brand cannot be unlinked from a dealer while that dealer stocks a car of the brand (`409`), even with count 0.

## Design decisions

- **A car is a model configuration, not a physical car.** A `cars` row is a model in one colour with one engine (for example "Corolla, white, petrol"). What a dealer actually holds is a row in `car_dealer` with a `count` and the dealer's own `price_cents`. This lets many dealers hold many units of the same model and makes "who sells it cheapest" a plain query.
- **"Amount of cars" is derived.** Nothing is stored on the dealer. `cars_count` is the number of distinct cars in the dealer's stock, rows with count 0 included. If the intended meaning is units rather than models, it is a one-line change to sum `count` instead; worth confirming.
- **Contracts and stock are separate.** Manufacturers and dealers are many-to-many through `dealer_manufacturer`. A dealer can only stock a car whose manufacturer it has a contract with; this is checked in code when stock is added, and a car's manufacturer cannot be changed after creation. Stock points at the dealer directly, not through the contract, and a contract cannot be dropped while stock of that brand exists, so ending a contract never silently erases stock.
- **No database ENUM columns.** Size, colour and engine type are string columns cast to PHP backed enums (`CarSize` S/M/L, `EngineType` petrol/diesel/electric/hybrid, `CarColor` using NCIC vehicle colour codes such as `WHI`, `BLK`). The frontend keeps the same values and their labels in `frontend/src/lib/carEnums.ts`; the two are kept in step by hand.
- **Unique keys** stop duplicates: brand names, a model with the same colour and engine under one brand, one stock row per dealer and car, one contract per dealer and brand. Size is not in the car key because it belongs to the model; keeping it consistent between colour variants would need a separate models table.
- **Deletes and conflicts.** See the rules above. A blocked delete answers `409` with the blocking stock grouped by dealer, and the UI shows it as a popup with one accordion per dealer and an option to delete those rows in bulk (`POST /stock/bulk-delete`, atomic).
- **Filters are server-side and live.** All filters combine with AND. The car filters on the dealers list (and the stock filters on the cars list) must all match one and the same stock row: "sells a black electric car under $50,000 and has it in stock" means one car that is all of those at that dealer, not three different cars. `in_stock` means `count > 0`. Filters live in the URL and the list refetches on every change. There is no employees filter.
- **Sorting** is one field at a time through a single "Sort by" control; price sorts by the lowest price among the matching stock rows, stock by the units in them.
- **Money** is an integer number of cents in USD in `*_cents` fields; only the frontend formats it. All dealers, including the Canadian and German ones, price in USD.
- **Cars list numbers.** `dealers_count` counts all of the car's stock rows and ignores the filters; `min_price_cents` uses only the rows that match them; `stock_count` sums `count` over all of the car's rows (a car with rows but `stock_count` 0 is sold out). On dealers, `cars_count` is likewise never narrowed by the car filters, while `min_price_cents` and `stock_count` (units) use the rows that match them, so with `car_id` they are that dealer's price and count for the car.
- **Backend structure.** Feature modules under `app/Modules/<Module>` (Manufacturer, Car, Dealer, Stock): a routing file, one invokable action per endpoint in `Actions/` (logic used by one endpoint lives in its action, list filters and sorting in their own methods), form requests for all validation (including filter parameters), and the module's models and enums in `Models/`. The JSON shape is defined on the model (`#[Hidden]`, casts, aggregates selected under their API names); there are no API resource classes. Every action extends `App\Http\Action` and returns plain data: nothing becomes `204`, anything else JSON (`201` for creates). Queries use Eloquent only (`withCount`, `withMin`, `withSum`, `withExists`, `whereHas`), no raw SQL, and lazy loading is switched off everywhere (`Model::preventLazyLoading()`), so every relation is eager-loaded.
- **Frontend.** A separate React SPA talking to the API over CORS, deployed independently (`VITE_API_URL`). TypeScript, React Router in data mode, MUI for components with Sass for layout, TanStack Query for server state, React Hook Form with server `422` errors mapped onto the fields.

## What a real system would add

- A `car_models` table (name, size, body) with colours and engines as their own tables, instead of one row per configuration; this also removes the size-consistency caveat above.
- Authentication and roles (for instance, a dealer editing only its own stock).
- A locations table (countries and cities) instead of free-text columns, with currencies per country.
- Individual units (VIN) if single cars need to be tracked.
- Optimistic locking (an `updated_at` or version check) on edits, and locking around the delete checks.
- Real NCIC colour codes verified against the standard.

## Known limitations

- Race on manufacturer delete: the stock check and the delete are not locked together, so a stock row inserted at that exact moment hits the foreign key and the API answers 500 instead of 409. The database still refuses the delete, so no data is lost.
- Some `CarColor` codes differ from the real NCIC list (for example Brown is `BRN` where NCIC uses `BRO`, and Bronze uses `BRO`; `BUR` is not an NCIC code; NCIC codes such as `TPE` and `CAM` are missing). The set is meant for the demo; see "What a real system would add".
- Currency is fixed to USD.
- No authentication: anyone who reaches the API can change data.
- Provisional decisions made without confirmation: none.
