# CarLog

CarLog is a tiny log for your cars. It records only the four things that matter day to day — refueling, servicing, tyre changes and tyre inflation — in a mobile-first, installable PWA. Built with Laravel and SQLite, it runs in one small container and is published on loopback only.

## Access

- UI: <http://localhost:8091> (or your `PORT_UI`)
- Tailscale: `https://carlog.<tailnet>.ts.net` when the Tailscale Service is configured (see Tailscale below)
- Published on `127.0.0.1` only.
- App state inside the container: `/data`.

## What it records

| Record | Fields |
| --- | --- |
| Refueling | Date, odometer (km), litres, total cost, optional full-tank tick (on by default), note |
| Servicing | Date, odometer (km), total cost, free-text note (for example "40,000 km service") |
| Tyre change | Date, odometer (km), total cost, free-text note (for example "swapped to winter tyres") |
| Tyre inflating | Date, tyre pressure (psi, bar or kPa), note |

Every record belongs to a car (`cars`: `id` and `name`). The active car is shown in a card at the top of the home screen. Tapping the card opens the Garage, where you can switch to another car or add a new one; the pencil button renames the active car. Entry dialogs repeat the active car's name above the title, and the history, filters and totals always belong to the selected car. Settings (currency and pressure unit) are shared across all cars. There is no delete-car action yet.

There are no parts, components, documents, reminders, accounts or reports. Settings hold the currency (default `EUR`) and pressure unit (default `psi`). Tapping any entry in the history lets you edit or delete it, and the filter chips narrow the list to one record type.

Fuel economy is calculated full tank to full tank: a partial fill rolls into the next full tank, and the first full tank only starts the chain. Each refuel row in the history shows the fuel economy achieved by the tank filled there, keyed by the refill that started it — so a tank's figure appears on that row once the next full refill closes the interval, and the latest full tank has no figure until it is followed by another full refill. The history shows 20 entries per numbered page. The home screen shows the latest odometer, average km/L and the cost logged this year.

## First run

1. Copy the environment template and set the data folder:

   ```sh
   cp -n .env.example .env
   ```

   `DATA_ROOT` is the host folder for the SQLite database; it accepts an absolute path and defaults to `./data`. `HOST_UID` and `HOST_GID` must match the account that owns it; make sure the folder exists and is writable by that account.

2. Start it in ComposeDeck, or from this folder:

   ```sh
   podman compose up -d --build
   ```

   The entrypoint syncs `src/vendor` from the image, creates the database if needed, runs Laravel migrations, and serves the app on container port 8080.

3. Open <http://localhost:8091>. Tap the car card at the top of the home screen to switch cars or add another one; tap its pencil button to rename the active car. The settings button (top right) holds the shared currency (default `EUR`) and pressure unit (default `psi`).

4. Install it on your phone from the Tailscale HTTPS address (see below).

## Install on Android or iPhone (PWA)

The installable PWA needs a secure HTTPS address; the Tailscale Service provides it. Open `https://carlog.<your-tailnet>.ts.net/` in your phone's browser, then use the browser's **Install app** / **Add to Home Screen** action (or the in-app **Install** button when the browser offers it). Long-pressing the installed icon on Android shows shortcuts for Refuel, Service, Tyre change and Tyre inflate.

The app shell and the last loaded data are cached, so the installed app opens and shows your last saved history without a connection. Saving changes needs the server. There are no accounts or sign-in: anyone who can reach the URL can read and change the log.

## Configuration

`.env` at the repo root is gitignored; `.env.example` is its template. Compose reads the deployment variables from this root `.env` and interpolates them into `compose.yaml`. The Laravel project lives in `src/`, with its own `src/.env.example` and untracked `src/.env` for running locally without Compose; the container gets its environment from `compose.yaml` instead.

| Variable | Default | Purpose |
| --- | --- | --- |
| `DATA_ROOT` | `./data` | Host folder for the SQLite database, mounted at `/data`. |
| `HOST_UID` | `1000` | Host UID that runs CarLog and owns `DATA_ROOT`. |
| `HOST_GID` | `1000` | Host GID for the same account. |
| `PORT_UI` | `8091` | Host port for the web UI and API, published on loopback. |

Inside the container `compose.yaml` sets `CARLOG_DATA=/data`, `DB_CONNECTION=sqlite`, `DB_DATABASE=/data/carlog.sqlite`, file cache and file sessions, and production mode (`APP_ENV=production`, `APP_DEBUG=false`). The PWA shell and API are stateless: they need no session, cookies or `APP_KEY`. `src/.env` and its `APP_KEY` are only for local Laravel development.

## Live source mounts

`compose.yaml` bind-mounts the whole Laravel project directory `./src` to `/app`, so edits to PHP, routes, config, migrations, Blade, CSS/JS and other PWA assets on the host take effect on the next request without rebuilding.

Because mounting `src/` hides the image's `/app/vendor`, the image keeps a production vendor copy at `/opt/carlog-vendor` (stamped with the `composer.lock` hash). On startup `docker-entrypoint.sh` copies it into `src/vendor` when `autoload.php` is missing or the image was rebuilt with a different lockfile. `src/vendor` is gitignored and container-managed: a container start may replace a local dev vendor tree with the image's production dependencies.

Laravel's `src/bootstrap/cache` is shared through the mount and gitignored via its own `.gitignore`. Since local development can leave manifests there that reference dev-only packages (which are not in the production vendor), the entrypoint removes `bootstrap/cache/*.php` on every start so Laravel regenerates them from the image's vendor. Compiled views, logs and file cache are written under the gitignored `src/storage`.

A few changes still need a container action:

- **Dependencies (`src/composer.json` / `src/composer.lock`):** rebuild with `podman compose up -d --build`; the next start refreshes `src/vendor`.
- **New or changed migrations:** run `podman compose exec carlog php artisan migrate --force`, or restart the container (`podman compose restart carlog`) so the entrypoint migrates.
- **`Dockerfile`, `compose.yaml` or `docker-entrypoint.sh`:** recreate the container, rebuilding if needed.
- **PWA shell assets:** bump `CACHE` in `src/public/sw.js` so installed PWAs refresh their cached shell.

## Data and backups

- `DATA_ROOT` (default `./data`) → `/data` — `carlog.sqlite` plus its `-wal` and `-shm` companions while the container runs. Back up the folder with the container stopped, or use `sqlite3 carlog.sqlite ".backup backup.sqlite"`. Deleting it resets CarLog's own state; nothing else is touched.
- The schema lives in `src/database/migrations/` and is applied automatically on every container start.

## HTTP API

All endpoints are JSON under `/api` and need no authentication beyond reaching the app.

Entries and summary are scoped to `car_id`; settings are shared by every car.

| Method | Path | Purpose |
| --- | --- | --- |
| `GET` | `/api/health` | Health check, returns `{"status":"ok"}`. |
| `GET` | `/api/cars` | All cars in id order (creates the default `My car` when none exist). |
| `POST` | `/api/cars` | Add a car (`name`, up to 60 characters). |
| `PUT` | `/api/cars/{id}` | Rename a car (`name`, up to 60 characters). |
| `GET` | `/api/entries?car_id={id}` | Paginated entries for that car, newest first (`date` descending, then `id`); each carries `car_id`. Supports `page` (default 1), `per_page` (default 20, max 100) and optional `kind` filter. |
| `POST` | `/api/entries` | Create an entry for `car_id` (`kind` is `refuel`, `service`, `tyre_change` or `tyre_inflate`). |
| `PUT` | `/api/entries/{id}` | Replace an entry (its car does not change). |
| `DELETE` | `/api/entries/{id}` | Delete an entry. |
| `GET` | `/api/summary?car_id={id}` | Latest odometer, average km/L, total spend and spend this year for that car. |
| `GET` | `/api/settings` | Currency and pressure unit (global). |
| `PUT` | `/api/settings` | Save currency and pressure unit. |

`GET /api/entries` returns `{ "entries": [...], "meta": { "current_page", "per_page", "total", "last_page", "has_more" } }`; each entry also includes `km_per_litre`, keyed by the refill that started the tank (computed against the car's full refuel history; `null` until the next full refill closes the interval). Invalid payloads and query parameters return `422` with Laravel's `message` and `errors` fields; a missing or unknown `car_id` is rejected the same way.

## Security

- The web UI and API are published on `127.0.0.1` only.
- CarLog has no login of its own; it relies on the tailnet boundary. Anyone who can reach it can read, add, edit and delete entries. Use Tailscale ACLs and do not enable Funnel.
- The PWA shell, manifest, service worker and API are same-origin and session-free: no cookies, no CSRF tokens, no CORS headers. Notes and the car name are escaped as text in the UI.

## Tailscale

CarLog can be published through a Tailscale Service, which gives it the stable address `https://carlog.<your-tailnet>.ts.net/` with no port or path. This uses the host's Tailscale client and the existing `127.0.0.1:8091` port. The HTTPS address is what makes the PWA installable.

A Tailscale Service host must authenticate with a tagged identity (not a user account) and run Tailscale 1.86 or later. Adding a tag to a node removes the associated user account, so use a server or another node you are comfortable tagging.

1. In the Tailscale admin console, open **Services**, choose **Advertise** → **Define a Service**, and create a service named `carlog` with endpoint `tcp:443`. Its CLI name is `svc:carlog`.
2. Verify the host is tagged (`sudo tailscale status --json | jq '.Self.Tags'`) and advertise CarLog on the service:

   ```sh
   sudo tailscale serve --service=svc:carlog --https=443 http://127.0.0.1:8091
   ```

3. Approve the host under **Services** → **svc:carlog** → **Service hosts** if it is not auto-approved. If tailnet ACLs restrict access, allow the phone to reach `svc:carlog` on port 443.
4. Use `https://carlog.<your-tailnet>.ts.net` in Chrome on the phone and install the PWA. Replace `8091` if you changed `PORT_UI`.

Tailscale Serve reaches CarLog over host loopback at the root path, so no reverse proxy or base-path setting is required.

## Troubleshooting

`Permission denied` while writing to `DATA_ROOT` means `HOST_UID`/`HOST_GID` do not match the folder owner, the folder does not exist, or Podman's `keep-id` mapping is missing. Run Compose as the folder owner. Under Docker, remove `userns_mode` (Docker rejects Podman's `keep-id` mode) and make sure the folder is writable by `HOST_UID:HOST_GID` (or set those variables to the folder owner).

`Address already in use` at startup means `PORT_UI` collides with another app. Change it in `.env` and recreate.

Logs: `podman compose logs -f carlog`.

## Upgrade

Rebuild and recreate; `DATA_ROOT` survives and migrations run automatically at startup. Source-only edits are live-mounted and do not need this — run it after dependency, image or Compose changes:

```sh
podman compose build --no-cache
podman compose up -d --force-recreate
```

## Development

The app is a Laravel 13 project (PHP 8.4, SQLite, Blade shell, static PWA assets, Pest tests) in `src/`, with no Node build step. With PHP 8.4 and Composer installed locally:

```sh
cd src
composer install
cp -n .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve --port=8091
```

Run the test suite and the formatter from `src/`:

```sh
php artisan test     # or vendor/bin/pest
vendor/bin/pint --test
```

The front-end lives in `src/resources/views/app.blade.php` (the shell) and `src/public/app.js`, `src/public/styles.css`, `src/public/manifest.webmanifest`, `src/public/sw.js` and `src/public/icons/`. If you change a cached shell asset, bump the `CACHE` name in `src/public/sw.js` so installed PWAs pick it up.

## Image and credits

Built on the official `php:8.4-cli` image with Composer from the `composer:2` image, using Laravel 13, Pest and Pint. The CarLog icon is original to this project. License: MIT.
