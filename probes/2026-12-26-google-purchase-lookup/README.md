# Probe: Google purchase lookup (T-004, EXT-003)

Uses a new application. Do not use Drift.

## 1. Signing key (once)

```bash
keytool -genkeypair -keystore ~/.config/laravel-iap-probe.keystore -alias upload -keyalg RSA -keysize 2048 -validity 10000
```

## 2. Build

In `app/` (`local.properties` needs `sdk.dir`):

```bash
PROBE_KEYSTORE=$HOME/.config/laravel-iap-probe.keystore PROBE_KEYSTORE_PASSWORD=... ./gradlew :app:bundleRelease
```

The bundle is `app/app/build/outputs/bundle/release/app-release.aab`.

## 3. Play Console

1. Create an app (package `com.cable8mm.iapprobe`), upload the bundle to internal testing, and add yourself as tester.
2. Add your account under Settings > License testing.
3. Create one-time products `probe_non_consumable`, `probe_consumable` (allow multiple quantity),
   `probe_pending`, `probe_unacked`.
4. Create subscriptions `probe_sub_a` and `probe_sub_b`, each with one auto-renewing base plan.
5. Second application for the "other application" check: build with
   `-PappId=com.cable8mm.iapprobe.other`, set it up the same way with `probe_consumable` only,
   buy once, and copy the token from `adb logcat -s IapProbe`.

## 4. Service account

Create it in Google Cloud, enable the Google Play Android Developer API, invite it in Play Console
(Users and permissions) with "View financial data" and "Manage orders and subscriptions".
Keep the JSON key outside this repository.

## 5. Run

Connect the device with USB debugging, install the app from the internal testing link, then:

```bash
IAP_GOOGLE_PACKAGE_NAME=com.cable8mm.iapprobe IAP_GOOGLE_CREDENTIALS=/path/key.json php probe.php watch
```

Press buttons 1 to 9 in order while `watch` runs: a license tester's purchase that is not
acknowledged is refunded after a few minutes. For button 5 choose quantity 3.

Then in Play Console > Order management, refund: the order of button 4, one of the three units of
button 5, and the order of button 9. Wait a few minutes and run:

```bash
IAP_GOOGLE_PACKAGE_NAME=com.cable8mm.iapprobe IAP_GOOGLE_CREDENTIALS=/path/key.json PROBE_OTHER_TOKEN=... php probe.php verify
```

`verify` writes the redacted responses to `.replworks/observations/` and exits 0 only when every
check passes.
