# Laravel IAP

Verify, record, and track App Store and Google Play in-app purchases in Laravel.

> This package is under development and has no release yet.

## Requirements

- PHP 8.3 or later
- Laravel 12 or 13

## Installation

Create the tables:

```bash
php artisan migrate
```

To change the migrations first, publish them with `php artisan vendor:publish --tag=iap-migrations`.

## Configuration

Publish the configuration file:

```bash
php artisan vendor:publish --tag=iap-config
```

Set the credentials of the stores you use in `.env`:

```dotenv
IAP_APPLE_BUNDLE_ID=
IAP_APPLE_ISSUER_ID=
IAP_APPLE_KEY_ID=
IAP_APPLE_PRIVATE_KEY=

IAP_GOOGLE_PACKAGE_NAME=
IAP_GOOGLE_CREDENTIALS=
IAP_GOOGLE_PUBSUB_AUDIENCE=
IAP_GOOGLE_PUBSUB_SERVICE_ACCOUNT=
```

## Reduce the size of the Google client

`google/apiclient` installs the classes of every Google API. This package uses only
`AndroidPublisher`. To remove the others, add this to the `composer.json` of your application:

```json
{
    "scripts": {
        "pre-autoload-dump": "Google\\Task\\Composer::cleanup"
    },
    "extra": {
        "google/apiclient-services": [
            "AndroidPublisher"
        ]
    }
}
```

If your application uses other Google APIs, add their service names to the list.

## License

MIT
