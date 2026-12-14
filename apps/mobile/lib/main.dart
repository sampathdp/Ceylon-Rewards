import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'app.dart';
import 'core/providers.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await SystemChrome.setPreferredOrientations([DeviceOrientation.portraitUp]);
  final prefs = await SharedPreferences.getInstance();
  // The bundled fonts are OFL-licensed; their notice must ship with the app (shown on the licences page).
  LicenseRegistry.addLicense(() async* {
    yield LicenseEntryWithLineBreaks(['Manrope', 'Cormorant Garamond'], await rootBundle.loadString('assets/fonts/OFL.txt'));
  });

  final container = ProviderContainer(overrides: [sharedPreferencesProvider.overrideWithValue(prefs)]);
  // Network state for the offline banner, reported by the API client.
  container.read(apiClientProvider).onConnectivity = (offline) {
    if (container.read(offlineProvider) != offline) container.read(offlineProvider.notifier).state = offline;
  };

  runApp(UncontrolledProviderScope(container: container, child: const CeylonRewardsApp()));
}
