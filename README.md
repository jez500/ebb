# Ebb

A cycle tracker. Laravel 13, Inertia v3 and Vue 3, with Tailwind CSS 4. People sign in with a one-time link that Ebb emails to them. There are no passwords.

## Set up

```sh
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate
npm install && npm run build
php artisan serve
```

Mail goes to `storage/logs/laravel.log` until you set a real `MAIL_MAILER`. Run the scheduler (`php artisan schedule:work`) for reminders and for pruning expired sign-in links.

## Where things live

- `app/Cycle/` holds the rules from the design prototype:
  - `Forecast` estimates the usual cycle and period, the next period, the fertile window, and what each day is likely to be.
  - `Journal` records logs and keeps periods in step with logged flow. Light flow or more starts a period, or joins one within 2 days. Spotting never does.
  - `Insights` builds the cycle chart, common symptoms and the doctor's summary.
  - `Undo` keeps the rows that each change replaced, for the Undo button on the toast.
  - `Day` stores dates as whole days and formats them for display.
- `app/Http/Controllers/` contains one thin controller per screen or action.
- `resources/js/pages/` contains one Vue page per screen. `resources/js/components/` holds the sheets and pickers.

## Checks

```sh
php artisan test
vendor/bin/pint --test
npm run types:check
```
