# TTE-Ticketing QA

QA-only refactor. No application code, database schema, routes, UI, or release
version is changed.

## Regression tests (Pest)

Use a separate local test database and test configuration; never point tests at
the production database. Verify phpunit.xml and .env.testing first.

From the project root:

```sh
php artisan config:clear
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
php artisan test --profile
```

Run the full suite before release. Use `php artisan test --coverage` when a PHP
coverage driver is available. Failures are investigated, not skipped just to
make the suite green.

## Browser smoke tests (optional, Chromium)

Run a dedicated local instance with test-only data and disabled real messaging.
In a separate terminal, from the project root:

```sh
php artisan serve --host=127.0.0.1 --port=8765
```

Then from the project root in another terminal:

```sh
cd tests/Browser
npm install
npx playwright install chromium
npm test
```

The browser suite uses desktop/mobile viewports. It checks progressive form
state, email notice, terms scroll/consent gate, white modal text in both themes,
and modal bounds. It never submits a ticket or uses real NIK. A loopback URL
guard and request interception prevent ordinary external requests and POSTs.
Only use an isolated application instance; the guard is not a server sandbox.
Commit the generated package-lock.json after a successful npm install for
reproducible CI; subsequent runs can use npm ci.

## QA priorities

- Keep authorization, privacy, input validation, duplicate ticket prevention,
  certificate/AMS workflow, state transitions, and notification assertions.
- Prefer business outcomes, stable element IDs, and accessible roles over
  exact copy, CSS comments, cosmetic classes, or total asset counts.
- Pure certificate state/date rules live in Unit; integrations stay in Feature.
- Keep formal letterhead and legal consent copy when they are requirements.
- Browser tests check actual rendering and interactions, not just HTML strings.
- Existing middleware/transport test shortcuts are unchanged. Extend separate
  isolated integration tests for actual CSRF and queue worker behavior; do not
  send real WhatsApp messages in automated tests.
- Before release, manually check authenticated desktop/mobile AMS flow,
  keyboard accessibility, ticket assignment, and notification retries until
  authenticated browser fixtures and isolated worker tests are available.
