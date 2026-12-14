import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../providers.dart';
import '../theme/tokens.dart';

/// A slim banner shown while the last request failed for lack of network.
class OfflineBanner extends ConsumerWidget {
  const OfflineBanner({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final offline = ref.watch(offlineProvider);
    return AnimatedSize(
      duration: CrMotion.base,
      curve: CrMotion.curve,
      child: offline
          ? Semantics(
              liveRegion: true,
              child: Container(
                width: double.infinity,
                color: CrColors.inkRaised,
                padding: const EdgeInsets.symmetric(horizontal: CrSpace.page, vertical: CrSpace.xs),
                child: const Row(
                  children: [
                    Icon(Icons.wifi_off_rounded, size: 16, color: CrColors.champagne),
                    SizedBox(width: CrSpace.xs),
                    Expanded(
                      child: Text(
                        'Offline. Showing saved partners and offers where available.',
                        style: TextStyle(fontFamily: CrFonts.body, fontSize: 12.5, fontWeight: FontWeight.w600, color: CrColors.textOnDark),
                      ),
                    ),
                  ],
                ),
              ),
            )
          : const SizedBox(width: double.infinity),
    );
  }
}
