import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api/api_client.dart';
import 'auth/token_store.dart';
import 'storage/cache_store.dart';

/// Overridden in main() once SharedPreferences has loaded.
final sharedPreferencesProvider = Provider<SharedPreferences>((ref) => throw UnimplementedError('override in main'));

final cacheStoreProvider = Provider<CacheStore>((ref) => CacheStore(ref.watch(sharedPreferencesProvider)));

final tokenStoreProvider = Provider<TokenStore>((ref) => SecureTokenStore());

final apiClientProvider = Provider<ApiClient>((ref) => ApiClient());

/// True while the last request failed for lack of network; drives the offline banner.
final offlineProvider = StateProvider<bool>((ref) => false);

/// Light, dark or system. Persisted (a display preference, not personal data).
final themeModeProvider = StateNotifierProvider<ThemeModeController, String>((ref) => ThemeModeController(ref.watch(sharedPreferencesProvider)));

class ThemeModeController extends StateNotifier<String> {
  ThemeModeController(this._prefs) : super(_prefs.getString(_key) ?? 'system');
  final SharedPreferences _prefs;
  static const _key = 'pref.theme_mode';

  void set(String mode) {
    state = mode;
    _prefs.setString(_key, mode);
  }
}
