import 'package:ceylon_rewards/core/auth/token_store.dart';
import 'package:ceylon_rewards/core/providers.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fake_api.dart';

class Harness {
  Harness._(this.container, this.api, this.tokens);
  final ProviderContainer container;
  final FakeAdapter api;
  final MemoryTokenStore tokens;

  static Future<Harness> create({String? storedToken, FakeAdapter? api}) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final adapter = api ?? FakeAdapter();
    final tokens = MemoryTokenStore(storedToken);
    final client = fakeClient(adapter);
    final container = ProviderContainer(
      overrides: [
        sharedPreferencesProvider.overrideWithValue(prefs),
        apiClientProvider.overrideWithValue(client),
        tokenStoreProvider.overrideWithValue(tokens),
      ],
    );
    return Harness._(container, adapter, tokens);
  }

  List<Override> get overrides => [
    sharedPreferencesProvider.overrideWithValue(container.read(sharedPreferencesProvider)),
    apiClientProvider.overrideWithValue(container.read(apiClientProvider)),
    tokenStoreProvider.overrideWithValue(tokens),
  ];
}
