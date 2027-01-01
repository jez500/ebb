# Ebb

![Docker image](https://img.shields.io/docker/v/jez500/ebb?label=docker&sort=semver)

A cycle tracker that you host yourself. It runs in a container and keeps everything in one SQLite file, or in MySQL if you prefer. People sign in with a one-time link that Ebb emails to them, so there are no passwords.

- **Log a day or a whole period:** flow, pain, symptoms, moods and notes.
- **See what is likely:** the next period and the fertile window, estimated from logged periods. The fertile window is an estimate. Do not use it as contraception.
- **Add past periods in bulk:** tick days on the calendar across several months, then save them together. Ebb also suggests periods that you may have missed.
- **Get insights:** cycle lengths, common symptoms, and a summary to print for a doctor.
- **Get reminders by email**, with wording that hides the subject if you want.
- **Take your data with you:** export everything to a CSV file, import it again, or delete your account.

## Run it with Docker

You need Docker with Compose v2.

```sh
mkdir ebb && cd ebb
curl -O https://raw.githubusercontent.com/jez500/ebb/main/docker-compose.yml
curl -o .env https://raw.githubusercontent.com/jez500/ebb/main/.env.docker.example

# Copy the printed key into APP_KEY in .env
docker run --rm jez500/ebb php artisan key:generate --show

docker compose up -d
```

Open <http://localhost:8080>. Until you set up email, find your sign-in link with `docker compose logs app`.

Compose starts two containers from the same image. `app` serves the site. `scheduler` sends reminders and deletes expired sign-in links.

Anyone who can open the site can create an account. Each account sees only its own data.

### Settings

Set these in `.env`, then run `docker compose up -d` again.

| Variable | Default | Notes |
| --- | --- | --- |
| `APP_KEY` | none | Required. |
| `APP_URL` | `http://localhost:8080` | The address that people open. Links in emails use it. |
| `APP_PORT` | `8080` | The port on the host. |
| `MAIL_MAILER` | `log` | Set to `smtp` to send real email. |
| `MAIL_HOST`, `MAIL_PORT` | none, `587` | Your SMTP server. For Mailjet, use `in-v3.mailjet.com`. |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | none | For Mailjet, use the API key and the secret key. |
| `MAIL_FROM_ADDRESS` | `hello@example.com` | Your mail provider must allow this sender. |
| `TRUSTED_PROXIES` | `*` | The proxies that may set `X-Forwarded-*` headers, as a comma-separated list. |

The container serves plain HTTP. For HTTPS, put it behind a reverse proxy that sends `X-Forwarded-Proto`, and set `APP_URL` to the public address.

### Install on a phone

Phones can install Ebb as an app. Serve it over HTTPS and sign in first.

- **Android (Chrome):** open the menu, then choose **Add to Home screen** or **Install app**.
- **iPhone (Safari):** choose **Share**, then **Add to Home Screen**.

Ebb still needs a connection to your server. It does not work offline. On an iPhone, sign-in links open in Safari and not in the installed app.

### Use MySQL

SQLite is the default. To use a MySQL server that you already have, create an empty database and set these in `.env`:

```sh
DB_CONNECTION=mysql
DB_HOST=mysql.example.com
DB_DATABASE=ebb
DB_USERNAME=ebb
DB_PASSWORD=secret
```

The containers must be able to reach `DB_HOST`. Ebb creates its tables when it starts. It does not copy data from SQLite, so export to CSV first and import the file afterwards.

### Back up and update

With SQLite, the data is in the `ebb-data` volume. Stop Ebb before you copy the file, so that the copy is complete.

```sh
# Back up
docker compose stop
docker compose cp app:/app/database/data/database.sqlite ./ebb-backup.sqlite
docker compose start

# Update. The database migrates when the app starts.
docker compose pull && docker compose up -d
```

## Develop

### With Lando

You need [Lando](https://lando.dev) and Docker.

```sh
lando start
lando setup     # .env, app key, database, assets
lando vite      # dev server with hot reload, in a second terminal
```

Open <https://ebb.lndo.site>. Other commands are `lando artisan`, `lando composer`, `lando npm`, `lando test`, `lando check` and `lando pint`. After you change `.lando.yml`, run `lando rebuild -y`.

### Without Lando

You need PHP 8.4 or later, Composer, and Node 24.

```sh
composer setup
composer dev
```

Open <http://localhost:8000>. If you use another port, change `APP_URL` in `.env` too, because sign-in links use it.

In both cases, new checkouts write emails to `storage/logs/laravel.log`, so look there for the sign-in link. To send reminders locally, run `php artisan schedule:work`.

### Checks

```sh
composer ci:check    # code style, types and tests, the same as CI
```

### Where things live

Ebb uses Laravel 13, Inertia v3, Vue 3 and Tailwind CSS 4.

- `app/Cycle/` holds the rules:
  - `Forecast` estimates the usual cycle, the next period and the fertile window, and suggests periods that nobody logged.
  - `Journal` records logs and keeps periods in step with logged flow. Light flow or more starts a period, or joins one within 2 days. Spotting never does.
  - `Insights` builds the cycle chart, common symptoms and the doctor's summary.
  - `CsvFile` writes and reads the CSV export.
  - `Undo` keeps the rows that each change replaced, for the Undo button.
  - `Day` stores dates as whole days and formats them for display.
- `app/Http/Controllers/` contains one thin controller per screen or action.
- `resources/js/pages/` contains one Vue page per screen. `resources/js/components/` holds the sheets and pickers.

## Release

GitHub Actions runs the checks on every pull request and every push to `main`. A tag such as `v1.0.0` runs the checks again, then publishes `jez500/ebb` to Docker Hub for amd64 and arm64. The repository needs the secrets `DOCKERHUB_USERNAME` and `DOCKERHUB_TOKEN`.

```sh
git tag v1.0.0 && git push origin v1.0.0
```
