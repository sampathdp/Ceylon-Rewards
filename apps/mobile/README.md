# Ceylon Rewards customer app

Flutter app for existing Ceylon Rewards members: sign in, see the membership card and QR code, browse partners and offers, read notifications and manage the profile. There is no registration in the app.

Architecture and design system: [docs/MOBILE_APP_ARCHITECTURE.md](../../docs/MOBILE_APP_ARCHITECTURE.md). API contract: [docs/api/openapi-mobile.yaml](../../docs/api/openapi-mobile.yaml).

## Requirements

- Flutter 3.41.x (Dart 3.11). CI pins 3.41.4.
- Android: Android Studio or the command-line SDK, JDK 17, an emulator or device on Android 6.0 (API 23) or newer.
- iOS: macOS with Xcode 16 or newer and CocoaPods. iOS builds cannot be produced on Windows.
- A running Ceylon Rewards API (`apps/api`) with the migration `2026_12_13_000300_create_customer_access_tokens_table` applied.

## Configuration

All environment values are compile-time `--dart-define`s; nothing secret is compiled in.

| Name | Default | Example |
| --- | --- | --- |
| `API_ORIGIN` | `http://10.0.2.2:8000` (host machine from the Android emulator) | `https://api.ceylonrewards.lk` |
| `WEB_ORIGIN` | `https://ceylonrewards.lk` | `https://staging.ceylonrewards.lk` |
| `SUPPORT_EMAIL` | `support@ceylonrewards.lk` | |
| `SMS_LOGIN_ENABLED` | `true` | `false` where no SMS provider is configured |

Keep per-environment values in a file and pass it with `--dart-define-from-file`, for example `env/staging.json`:

```json
{ "API_ORIGIN": "https://api.staging.ceylonrewards.lk", "WEB_ORIGIN": "https://staging.ceylonrewards.lk" }
```

Local development: run the API with `php artisan serve --host=0.0.0.0` from `apps/api`. The emulator reaches it at `http://10.0.2.2:8000`; a physical device needs your machine's LAN address (`--dart-define=API_ORIGIN=http://192.168.x.x:8000`). Plain HTTP works only in debug builds (Android debug manifest; iOS local-networking exception).

## Run and test

```sh
flutter pub get
flutter run                                   # debug, default API origin
flutter run --dart-define=API_ORIGIN=http://192.168.1.20:8000

dart format --line-length 150 lib test        # project line length
flutter analyze
flutter test
```

Tests use a fake HTTP adapter and in-memory token store (`test/support`). Backend behaviour is covered by `apps/api/tests/Feature/Api/MobileApiTest.php`.

## Android release build

1. Create an upload keystore once and keep it out of git:

   ```sh
   keytool -genkey -v -keystore ~/ceylon-rewards-upload.jks -keyalg RSA -keysize 2048 -validity 10000 -alias upload
   ```

2. Create `android/key.properties` (git-ignored):

   ```properties
   storeFile=C:/Users/you/ceylon-rewards-upload.jks
   storePassword=...
   keyAlias=upload
   keyPassword=...
   ```

   Without this file release builds fall back to the debug key, which is fine for local testing and **not** accepted by Google Play.

3. Build:

   ```sh
   flutter build appbundle --release --dart-define-from-file=env/production.json   # Play Store
   flutter build apk --release --split-per-abi --dart-define-from-file=env/production.json   # direct installs
   ```

   Outputs: `build/app/outputs/bundle/release/app-release.aab`, `build/app/outputs/flutter-apk/`.

Application id: `lk.ceylonrewards.app`. Version: `version:` in `pubspec.yaml` (`name+build`); raise the build number for every upload.

## iOS release build (macOS)

```sh
flutter pub get
cd ios && pod install && cd ..
open ios/Runner.xcworkspace   # set the Team under Signing & Capabilities
flutter build ipa --release --dart-define-from-file=env/production.json
```

Bundle id: `lk.ceylonrewards.app`. Upload the `.ipa` from `build/ios/ipa` with Xcode Organizer or Transporter. Before submission, complete the App Store privacy questionnaire (the app stores an access token on the device and sends account data to the Ceylon Rewards API; no tracking, no third-party analytics).

## Store checklist (not done; needs authorization)

- Confirm the production API host, support email and the application/bundle ids.
- Production keystore (Android) and Apple Developer team (iOS).
- Store listing text, screenshots, privacy policy URL, data-safety / privacy forms.
- A test account for store review (an existing customer with an active membership), since the app has no registration.

## Assets

- `assets/brand/logo.png`: the Ceylon Rewards logo from `apps/web/public/brand`.
- `assets/fonts`: Manrope and Cormorant Garamond, SIL Open Font License 1.1 (see `assets/fonts/OFL.txt`).
- Launcher icons were generated from the logo on the Ink background. Replace them with designer-made icons before release if available.
