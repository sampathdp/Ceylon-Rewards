import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/auth/session_controller.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/widgets/brand.dart';

/// Shown while a stored session is checked at launch, and when the server cannot be reached
/// to confirm it (the token is kept; nothing personal is shown until the server confirms it).
class SplashScreen extends ConsumerWidget {
  const SplashScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final session = ref.watch(sessionControllerProvider);
    final unreachable = session.valueOrNull?.status == SessionStatus.unreachable;
    return Scaffold(
      backgroundColor: CrColors.ink,
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(CrSpace.xl),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const CrLogo(size: 140),
                const SizedBox(height: CrSpace.xl),
                if (!unreachable)
                  const SizedBox(width: 26, height: 26, child: CircularProgressIndicator(strokeWidth: 2, color: CrColors.gold))
                else ...[
                  const Text(
                    'Cannot reach Ceylon Rewards',
                    style: TextStyle(fontFamily: CrFonts.display, fontSize: 26, fontWeight: FontWeight.w600, color: CrColors.textOnDark),
                  ),
                  const SizedBox(height: CrSpace.xs),
                  const Text(
                    'Check your connection. You are still signed in.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontFamily: CrFonts.body, fontSize: 14, color: CrColors.mutedOnDark),
                  ),
                  const SizedBox(height: CrSpace.lg),
                  FilledButton(
                    style: FilledButton.styleFrom(backgroundColor: CrColors.gold, foregroundColor: CrColors.ink),
                    onPressed: () => ref.read(sessionControllerProvider.notifier).retryRestore(),
                    child: const Text('Try again'),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }
}
