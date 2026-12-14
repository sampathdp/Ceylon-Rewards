import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

/// A small JSON cache for PUBLIC, non-sensitive data only: categories and catalogue pages
/// (partner and offer listings that are also on the public website). Membership details,
/// card data and QR payloads are never written here (docs/MOBILE_APP_ARCHITECTURE.md §Caching).
class CacheStore {
  CacheStore(this._prefs);
  final SharedPreferences _prefs;

  static const _prefix = 'cache.v1.';
  static const maxAge = Duration(days: 7);

  Future<void> put(String key, Object? json) async {
    await _prefs.setString('$_prefix$key', jsonEncode({'at': DateTime.now().toIso8601String(), 'v': json}));
  }

  /// The cached value, or null when absent or older than [maxAge].
  dynamic get(String key) {
    final raw = _prefs.getString('$_prefix$key');
    if (raw == null) return null;
    try {
      final m = jsonDecode(raw) as Map<String, dynamic>;
      final at = DateTime.tryParse(m['at'] as String? ?? '');
      if (at == null || DateTime.now().difference(at) > maxAge) return null;
      return m['v'];
    } catch (_) {
      return null;
    }
  }

  /// Removes everything this cache wrote (on sign-out, so the next account starts clean).
  Future<void> clear() async {
    for (final k in _prefs.getKeys().where((k) => k.startsWith(_prefix)).toList()) {
      await _prefs.remove(k);
    }
  }
}
