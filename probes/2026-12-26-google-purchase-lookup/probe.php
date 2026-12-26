<?php

declare(strict_types=1);

/*
 * Throwaway probe for EXT-003. See README.md.
 *
 *   php probe.php watch    record purchases made in the probe app, then acknowledge or consume them
 *   php probe.php verify   after the refunds: check every observation, exit 0 only when all pass
 */

use Google\Client;
use Google\Service\AndroidPublisher;
use Google\Service\AndroidPublisher\ProductPurchasesAcknowledgeRequest;
use Google\Service\AndroidPublisher\SubscriptionPurchasesAcknowledgeRequest;
use Google\Service\Exception as GoogleException;

require __DIR__.'/../../vendor/autoload.php';

$package = getenv('IAP_GOOGLE_PACKAGE_NAME');
$credentials = getenv('IAP_GOOGLE_CREDENTIALS');
$command = $argv[1] ?? '';

if (! $package || ! $credentials || ! in_array($command, ['watch', 'verify'], true)) {
    fwrite(STDERR, "Usage: IAP_GOOGLE_PACKAGE_NAME=... IAP_GOOGLE_CREDENTIALS=... php probe.php watch|verify\n");
    exit(2);
}

$client = new Client;
$client->setAuthConfig($credentials);
$client->addScope(AndroidPublisher::ANDROIDPUBLISHER);
$publisher = new AndroidPublisher($client);

// Holds purchase tokens, so it lives outside the repository.
$statePath = getenv('PROBE_STATE') ?: getenv('HOME').'/.config/laravel-iap-probe/state.json';
if (! is_dir(dirname($statePath))) {
    mkdir(dirname($statePath), 0700, true);
}
$state = is_file($statePath)
    ? json_decode((string) file_get_contents($statePath), true, flags: JSON_THROW_ON_ERROR)
    : [];

function save(string $path, array $state): void
{
    file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    chmod($path, 0600);
}

/** Runs a Store call and returns its response or failure as plain data. */
function observe(Closure $call): array
{
    try {
        $result = $call();
        $body = is_object($result) && method_exists($result, 'toSimpleObject')
            ? json_decode((string) json_encode($result->toSimpleObject()), true)
            : null;

        return ['at' => gmdate('c'), 'ok' => true, 'body' => $body];
    } catch (GoogleException $e) {
        return ['at' => gmdate('c'), 'ok' => false, 'status' => $e->getCode(), 'errors' => $e->getErrors()];
    }
}

function isSubscription(string $productId): bool
{
    return str_starts_with($productId, 'probe_sub_');
}

function lookup(AndroidPublisher $publisher, string $package, string $productId, string $token): array
{
    return observe(fn () => isSubscription($productId)
        ? $publisher->purchases_subscriptionsv2->get($package, $token)
        : $publisher->purchases_productsv2->getproductpurchasev2($package, $token));
}

if ($command === 'watch') {
    $logcat = popen('adb logcat -v raw -s IapProbe:I', 'r');
    echo "Watching the probe app. Stop with Ctrl+C.\n";

    while (($line = fgets($logcat)) !== false) {
        if (! preg_match('/^PURCHASE (\S+) (\S+) (\S+)$/', trim($line), $match)) {
            continue;
        }
        [, $scenario, $productId, $token] = $match;
        if (isset($state[$token])) {
            continue;
        }

        $entry = ['scenario' => $scenario, 'product_id' => $productId, 'recorded_at' => gmdate('c')];
        $entry['before'] = lookup($publisher, $package, $productId, $token);

        $finish = match ($scenario) {
            'non_consumable' => fn () => $publisher->purchases_products->acknowledge(
                $package, $productId, $token, new ProductPurchasesAcknowledgeRequest),
            'consumable', 'refunded', 'partial_refund' => fn () => $publisher->purchases_products->consume(
                $package, $productId, $token),
            'subscription', 'replacement', 'refunded_subscription' => fn () => $publisher->purchases_subscriptions->acknowledge(
                $package, $productId, $token, new SubscriptionPurchasesAcknowledgeRequest),
            default => null,
        };
        if ($finish !== null) {
            $entry['finish'] = observe($finish);
            $entry['after'] = lookup($publisher, $package, $productId, $token);
        }

        $state[$token] = $entry;
        save($statePath, $state);
        printf("%s %s: lookup %s, finish %s\n", $scenario, $productId,
            $entry['before']['ok'] ? 'ok' : 'FAILED',
            isset($entry['finish']) ? ($entry['finish']['ok'] ? 'ok' : 'FAILED') : 'not run');
    }

    exit(0);
}

// verify
$latest = [];
foreach ($state as $token => $entry) {
    $state[$token]['final'] = lookup($publisher, $package, $entry['product_id'], (string) $token);
    $latest[$entry['scenario']] = (string) $token;
}
save($statePath, $state);

$voided = [];
$page = null;
do {
    $options = ['type' => 1, 'includeQuantityBasedPartialRefund' => true] + ($page ? ['token' => $page] : []);
    $response = observe(fn () => $publisher->purchases_voidedpurchases->listPurchasesVoidedpurchases($package, $options));
    if (! $response['ok']) {
        fwrite(STDERR, 'Refund list failed: '.json_encode($response)."\n");
        exit(1);
    }
    $voided = array_merge($voided, $response['body']['voidedPurchases'] ?? []);
    $page = $response['body']['tokenPagination']['nextPageToken'] ?? null;
} while ($page);
$voided = array_column($voided, null, 'purchaseToken');

$failures = [
    'unknown_token_product' => lookup($publisher, $package, 'probe_consumable', 'unknown-token'),
    'unknown_token_subscription' => lookup($publisher, $package, 'probe_sub_a', 'unknown-token'),
];
if ($other = getenv('PROBE_OTHER_TOKEN')) {
    $failures['other_application_token'] = lookup($publisher, $package, 'probe_consumable', $other);
}

$get = fn (string $scenario, string $path) => array_reduce(
    explode('.', $path),
    fn ($value, $key) => is_array($value) ? ($value[$key] ?? null) : null,
    isset($latest[$scenario]) ? $state[$latest[$scenario]] : null,
);

$purchaseState = 'body.purchaseStateContext.purchaseState';
$consumption = 'body.productLineItem.0.productOfferDetails.consumptionState';
$states = [
    $get('pending', "before.$purchaseState"),
    $get('non_consumable', "before.$purchaseState"),
    $get('refunded', "final.$purchaseState"),
];
$changed = fn (string $scenario, string $path) => $get($scenario, 'finish.ok') === true
    && $get($scenario, "after.$path") !== null
    && $get($scenario, "before.$path") !== $get($scenario, "after.$path");
$inRefundList = fn (string $scenario) => isset($latest[$scenario], $voided[$latest[$scenario]]);

$checks = [
    'pending, paid, and refunded are distinguishable' => ! in_array(null, $states, true) && count(array_unique($states)) === 3,
    'subscription returns state, expiry, and auto-renew' => $get('subscription', 'before.body.subscriptionState') !== null
        && $get('subscription', 'before.body.lineItems.0.expiryTime') !== null
        && $get('subscription', 'before.body.lineItems.0.autoRenewingPlan') !== null,
    'replacement returns the replaced token' => isset($latest['subscription'])
        && $get('replacement', 'before.body.linkedPurchaseToken') === $latest['subscription'],
    'acknowledging a non-consumable changes the lookup' => $changed('non_consumable', 'body.acknowledgementState'),
    'acknowledging a subscription changes the lookup' => $changed('subscription', 'body.acknowledgementState'),
    'consuming a consumable changes the lookup' => $changed('consumable', $consumption),
    'refund list has the refunded purchase' => $inRefundList('refunded'),
    'refund list has the partial refund' => $inRefundList('partial_refund')
        && isset($voided[$latest['partial_refund']]['voidedQuantity']),
    'refund list has the refunded subscription' => $inRefundList('refunded_subscription'),
    'unknown and other-application tokens fail' => isset($failures['other_application_token'])
        && ! in_array(true, array_column($failures, 'ok'), true),
];

/** Removes identifiers; a token of a recorded purchase becomes its scenario name. */
function redact(mixed $value, array $state, string $key = ''): mixed
{
    if (is_array($value)) {
        $result = [];
        foreach ($value as $childKey => $child) {
            $result[$childKey] = redact($child, $state, (string) $childKey);
        }

        return $result;
    }
    if (preg_match('/token|orderid|obfuscated|externalaccount|profile|email|givenname|familyname/i', $key)) {
        return isset($state[(string) $value]) ? '<token:'.$state[(string) $value]['scenario'].'>' : '<redacted>';
    }

    return $value;
}

$observations = [
    'observed_at' => gmdate('c'),
    'purchases' => array_values($state),
    'refund_list' => array_values($voided),
    'failures' => $failures,
    'checks' => $checks,
];
$out = __DIR__.'/../../.replworks/observations/2026-12-26-google-purchase-lookup.json';
if (! is_dir(dirname($out))) {
    mkdir(dirname($out), 0755, true);
}
file_put_contents($out, json_encode(redact($observations, $state), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");

foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS  ' : 'FAIL  ').$name."\n";
}

exit(in_array(false, $checks, true) ? 1 : 0);
