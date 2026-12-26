# TECH_STACK.md

## 1. Languages / runtimes / frameworks / libraries

- PHP `^8.3`
- PHP extensions: `ext-json`, `ext-openssl`
- Laravel components `^12.0 || ^13.0`: `illuminate/bus`, `illuminate/console`, `illuminate/contracts`, `illuminate/database`, `illuminate/http`, `illuminate/queue`, `illuminate/routing`, `illuminate/support`, `illuminate/validation`
- `google/apiclient` `^2.20`: Google Play Developer API and Google ID token verification
- `readdle/app-store-server-api` `^3.19`: App Store Server API and App Store Server Notifications V2
- Composer 2: package manager
- Dev: `orchestra/testbench` `^10.11 || ^11.0`
- Dev: `phpunit/phpunit` `^11.5 || ^12.0`
- Dev: `laravel/pint` `^1.0`
- Dev: `larastan/larastan` `^3.0`

## 2. Framework- or tool-mandated paths and file names only

- `composer.json`
- `src/`: PSR-4 root of `Cable8mm\LaravelIap\`
- `tests/`: PSR-4 root of `Cable8mm\LaravelIap\Tests\`
- `config/iap.php`
- `database/migrations/`
- `routes/`
- `phpunit.xml.dist`
- `phpstan.neon.dist`
- `pint.json`
- `testbench.yaml`
- `.github/workflows/`
- `composer.lock` MUST NOT be committed.

## 3. Coding conventions specific to the chosen stack

- Every PHP file MUST start with `declare(strict_types=1);`.
- Code MUST follow the Pint `laravel` preset.
- Closed value sets MUST be backed enums.
- Immutable data carriers MUST be `final readonly` classes.
- The service provider MUST be registered through Laravel package discovery.
- Table names MUST start with `iap_`.
- The Customer relation MUST be a nullable polymorphic Eloquent relation.
- Timestamps received from a Store MUST be stored in UTC.
- Schema changes after the first release MUST be new migrations.
- Asynchronous work MUST use Laravel queued jobs.
- Jobs MUST be dispatched after the database transaction commits.
- Purchase row changes MUST use database transactions with row locks.
- Mutual exclusion outside a database transaction MUST use Laravel cache locks.
- One-time Google purchases MUST be read with `purchases.productsv2.getproductpurchasev2`.
- Google subscriptions MUST be read with `purchases.subscriptionsv2.get`.
- Google consumption MUST use `purchases.products.consume`.
- Google acknowledgement of one-time products MUST use `purchases.products.acknowledge`.
- Google acknowledgement of subscriptions MUST use `purchases.subscriptions.acknowledge`.
- Google refunds MUST be read with `purchases.voidedpurchases.list`, `type=1`, and `includeQuantityBasedPartialRefund=true`.
- Google notification payloads MUST be decoded with native base64 and JSON functions.
- Unknown JSON fields in Store payloads MUST be ignored.
- Types from `google/apiclient` and `readdle/app-store-server-api` MUST NOT appear in public method signatures, events, or models.

## 4. Testing rules

- Tests MUST use PHPUnit with Orchestra Testbench.
- Test classes MUST end with `Test`.
- Tests MUST run on SQLite in-memory databases by default.
- Row lock and concurrency tests MUST run on MySQL 8 in CI.
- Default tests MUST NOT make network requests.
- Google API responses MUST be faked with a Guzzle mock handler passed to `Google\Client`.
- App Store Server API responses MUST be faked through `Readdle\AppStoreServerAPI\AppStoreServerAPIInterface`.
- Signature verification tests MUST use a certificate chain generated in the test and MUST NOT disable verification.
- Tests against real Stores MUST carry the PHPUnit group `live`.
- The `live` group MUST be excluded from the default test run and from CI.
- The `live` group MUST run locally against the Apple sandbox and a Google Play test track.
- `composer test` MUST run `phpunit`.
- `composer test:live` MUST run `phpunit --group live`.
- `composer format` MUST run `pint`.
- `composer format:check` MUST run `pint --test`.
- `composer analyse` MUST run `phpstan analyse --no-progress`.
- Larastan MUST run at level 8.
- Coverage is not used.

## 5. Configuration rules

- All settings MUST be in `config/iap.php`.
- `env()` MUST be called only in `config/iap.php`.
- `config/iap.php` and the migrations MUST be publishable with `vendor:publish`.
- Migrations MUST load without being published.
- Secrets MUST be supplied through environment variables and MUST NOT be committed.
- Environment variables:
  - `IAP_APPLE_BUNDLE_ID`
  - `IAP_APPLE_ISSUER_ID`
  - `IAP_APPLE_KEY_ID`
  - `IAP_APPLE_PRIVATE_KEY`: contents of the `.p8` key
  - `IAP_GOOGLE_PACKAGE_NAME`
  - `IAP_GOOGLE_CREDENTIALS`: path to the service account JSON file
  - `IAP_GOOGLE_PUBSUB_AUDIENCE`
  - `IAP_GOOGLE_PUBSUB_SERVICE_ACCOUNT`: expected sender email
  - `IAP_QUEUE_CONNECTION`: defaults to the Host Application's default connection
  - `IAP_QUEUE`: defaults to the connection's default queue
- Config-only keys:
  - `products`: map of Store to product ID to Product Type
  - `routes.prefix`: default `iap`
  - `routes.purchase_middleware`: default `['api', 'auth']`
  - `routes.notification_middleware`: default `['api']`

## 6. Build, packaging, and release rules

- Package name: `cable8mm/laravel-iap`
- Composer type: `library`
- License: MIT
- Distribution: public GitHub repository and Packagist
- Versioning: Semantic Versioning, git tags in the form `vX.Y.Z`, starting at `v0.1.0`
- `.gitattributes` MUST exclude `tests/`, `.github/`, `.replworks/`, `probes/`, and `AGENTS.md` from the distribution archive.
- CI MUST run on GitHub Actions for every pull request and every push to `main`.
- CI MUST run `composer format:check`, `composer analyse`, and `composer test`.
- CI test matrix: PHP 8.3, 8.4, 8.5 with Laravel 12 and 13, on lowest and highest dependencies.
- `README.md` MUST document `Google\Task\Composer::cleanup` with `AndroidPublisher` as the retained service.

## 7. Security rules tied to the chosen stack

- Every call that verifies an Apple payload MUST pass the root certificate argument.
- The root certificate MUST be Apple Root CA - G3, shipped with the package in PEM format.
- `Readdle\AppStoreServerAPI\Util\JWT::unsafeMode()` MUST NOT be called.
- Google Store Notification tokens MUST be verified with `Google\Client::verifyIdToken()`.
- `Google\Auth\AccessToken::verify()` MUST NOT be used.
- `aud` MUST be present in the token and equal `IAP_GOOGLE_PUBSUB_AUDIENCE`.
- `email` MUST be present in the token and equal `IAP_GOOGLE_PUBSUB_SERVICE_ACCOUNT`.
- `email_verified` MUST be boolean true.
- An exception thrown during token or signature verification MUST be handled as a failed verification.
- Google certificates used for token verification MUST be cached with the Laravel cache.
- The Google client MUST request only the `https://www.googleapis.com/auth/androidpublisher` scope.
- Private keys, service account credentials, purchase tokens, and signed payloads MUST NOT be written to logs.
- Purchase tokens and signed payloads MUST be hidden from Eloquent model serialization.

## 8. Non-goals

- `imdhemy/laravel-purchases`
- `imdhemy/google-play-billing`
- `imdhemy/appstore-iap`
- `google/cloud-pubsub`
- `phpseclib/phpseclib`
- Laravel Sanctum as a package dependency
- Apple `verifyReceipt`
- App Store Server Notifications V1
- Pub/Sub pull subscriptions
- Pest
- Frontend tooling
