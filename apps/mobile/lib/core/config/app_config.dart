/// Build-time configuration. Values come from `--dart-define` (see docs/MOBILE_APP_ARCHITECTURE.md),
/// so one codebase can target local, staging and production APIs without code changes.
class AppConfig {
  const AppConfig._();

  /// Laravel API origin, without the `/api/v1` prefix. Android emulators reach the host at 10.0.2.2.
  static const String apiOrigin = String.fromEnvironment('API_ORIGIN', defaultValue: 'http://10.0.2.2:8000');

  /// Public website origin, used for privacy, terms, help and the password-reset page.
  static const String webOrigin = String.fromEnvironment('WEB_ORIGIN', defaultValue: 'https://ceylonrewards.lk');

  static const String supportEmail = String.fromEnvironment('SUPPORT_EMAIL', defaultValue: 'support@ceylonrewards.lk');

  static String get apiBaseUrl => '$apiOrigin/api/v1';

  static Uri web(String path) => Uri.parse('$webOrigin$path');

  /// Sign-in by SMS code is offered only where the backend has an SMS provider configured.
  static const bool smsLoginEnabled = bool.fromEnvironment('SMS_LOGIN_ENABLED', defaultValue: true);
}
