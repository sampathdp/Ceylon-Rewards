import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:screen_brightness/screen_brightness.dart';

import '../../../core/auth/session_controller.dart';
import '../../../core/errors/app_failure.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/utils/format.dart';
import '../../../core/widgets/states.dart';
import '../../../core/widgets/status_pill.dart';
import '../../memberships/data/membership.dart';
import '../../memberships/data/membership_repository.dart';
import '../data/card_face.dart';
import 'membership_card_view.dart';

/// The member's digital card and its QR code.
///
/// The QR is issued by the backend (POST /me/card/qr) using the existing credential mechanism
/// (ADR-0008): the app never builds an identifier of its own, never stores the payload, and the
/// payload contains no personal data (a verification URL with a random token in its fragment).
/// Issuing a QR replaces the previous one, so it is only requested when the member asks for it.
class CardScreen extends ConsumerStatefulWidget {
  const CardScreen({super.key});

  @override
  ConsumerState<CardScreen> createState() => _CardScreenState();
}

class _CardScreenState extends ConsumerState<CardScreen> {
  String? _qr;
  DateTime? _issuedAt;
  bool _issuing = false;
  AppFailure? _qrError;

  Future<void> _issue() async {
    setState(() {
      _issuing = true;
      _qrError = null;
    });
    try {
      final payload = await ref.read(membershipRepositoryProvider).issueQr();
      if (!mounted) return;
      setState(() {
        _qr = payload;
        _issuedAt = DateTime.now();
      });
    } on AppFailure catch (f) {
      if (!mounted) return;
      setState(() {
        _qr = null;
        _qrError = f;
      });
      if (f.kind == FailureKind.conflict) ref.invalidate(cardFaceProvider); // the status changed server-side
    } finally {
      if (mounted) setState(() => _issuing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    // A different account must never see the previous account's QR.
    ref.listen(sessionKeyProvider, (_, _) => setState(() => _qr = null));
    final card = ref.watch(cardFaceProvider);
    final customer = ref.watch(currentCustomerProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('My card')),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(cardFaceProvider);
          await ref.read(cardFaceProvider.future).catchError((_) => null);
        },
        child: ListView(
          padding: const EdgeInsets.fromLTRB(CrSpace.page, CrSpace.xs, CrSpace.page, CrSpace.xxl),
          children: [
            card.when(
              loading: () => const Column(
                children: [
                  Skeleton(height: 210, radius: CrRadius.lg),
                  SizedBox(height: CrSpace.lg),
                  Skeleton(height: 260, radius: CrRadius.lg),
                ],
              ),
              error: (e, _) => ErrorPanel(error: e, onRetry: () => ref.invalidate(cardFaceProvider)),
              data: (face) {
                if (face == null) {
                  return const EmptyState(
                    icon: Icons.credit_card_off_outlined,
                    title: 'No membership card',
                    message: 'A digital card appears here once you have a membership. You can still browse partners and offers.',
                  );
                }
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    MembershipCardView(
                      holderName: face.holderName.isNotEmpty ? face.holderName : (customer?.fullName ?? ''),
                      membershipNumber: face.membershipNumber,
                      status: face.status,
                      plan: face.plan,
                      expiresAt: face.expiresAt,
                      organization: face.organization,
                    ),
                    const SizedBox(height: CrSpace.lg),
                    _qrPanel(context, face),
                    const SizedBox(height: CrSpace.lg),
                    _Details(face: face),
                  ],
                );
              },
            ),
          ],
        ),
      ),
    );
  }

  Widget _qrPanel(BuildContext context, CardFace face) {
    if (!face.qrAvailable) {
      return _Notice(icon: Icons.qr_code_2_rounded, title: 'QR code unavailable', message: _unavailableReason(face));
    }
    if (_qrError != null) {
      return Column(
        children: [
          _Notice(
            icon: _qrError!.isOffline ? Icons.wifi_off_rounded : Icons.error_outline_rounded,
            title: _qrError!.isOffline ? 'Connect to show your QR code' : 'QR code unavailable',
            message: _qrError!.isOffline
                ? 'For your security the QR code is created fresh by Ceylon Rewards each time and is never stored on this phone.'
                : _qrError!.message,
          ),
          const SizedBox(height: CrSpace.sm),
          OutlinedButton.icon(onPressed: _issuing ? null : _issue, icon: const Icon(Icons.refresh_rounded), label: const Text('Try again')),
        ],
      );
    }
    if (_qr == null) {
      return Card(
        child: Padding(
          padding: const EdgeInsets.all(CrSpace.lg),
          child: Column(
            children: [
              Icon(Icons.qr_code_2_rounded, size: 44, color: context.colors.secondary),
              const SizedBox(height: CrSpace.xs),
              Text('Show your QR code at a partner', style: context.text.titleMedium, textAlign: TextAlign.center),
              const SizedBox(height: CrSpace.xxs),
              Text(
                'The partner scans it to confirm your membership. A new code replaces the previous one.',
                style: context.text.bodySmall,
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: CrSpace.md),
              SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  onPressed: _issuing ? null : _issue,
                  icon: _issuing
                      ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                      : const Icon(Icons.qr_code_rounded),
                  label: const Text('Show my QR code'),
                ),
              ),
            ],
          ),
        ),
      );
    }
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(CrSpace.lg),
        child: Column(
          children: [
            GestureDetector(
              onTap: () => _openFullScreen(face),
              child: _QrBox(payload: _qr!, size: 220),
            ),
            const SizedBox(height: CrSpace.sm),
            Text('Issued ${formatRelative(_issuedAt)}', style: context.text.bodySmall),
            const SizedBox(height: CrSpace.md),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: _issuing ? null : _issue,
                    icon: const Icon(Icons.refresh_rounded),
                    label: const Text('New code'),
                  ),
                ),
                const SizedBox(width: CrSpace.sm),
                Expanded(
                  child: FilledButton.icon(
                    onPressed: () => _openFullScreen(face),
                    icon: const Icon(Icons.fullscreen_rounded),
                    label: const Text('Full screen'),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  void _openFullScreen(CardFace face) => context.push(
    '/card/qr',
    extra: QrFullScreenArgs(payload: _qr!, face: face),
  );

  static String _unavailableReason(CardFace face) => switch (face.status) {
    MembershipStatus.pending => 'Your membership is not active yet. Your QR code will be available once it is activated.',
    MembershipStatus.expired => 'Your membership has expired, so the card cannot be shown. Contact us to renew.',
    MembershipStatus.suspended => 'Your membership is suspended, so the card cannot be shown. Please contact support.',
    MembershipStatus.cancelled => 'This membership was cancelled.',
    _ => 'Your card is not available for digital use right now. Please contact support or use your physical card.',
  };
}

class _Details extends StatelessWidget {
  const _Details({required this.face});
  final CardFace face;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Column(
        children: [
          ListTile(title: const Text('Status'), trailing: StatusPill(face.status)),
          const Divider(),
          ListTile(
            title: const Text('Membership number'),
            trailing: SelectableText(face.membershipNumber, style: context.text.titleSmall),
          ),
          const Divider(),
          ListTile(
            title: const Text('Plan'),
            trailing: Text(face.plan ?? '—', style: context.text.titleSmall),
          ),
          const Divider(),
          ListTile(
            title: const Text('Valid until'),
            trailing: Text(formatDate(face.expiresAt), style: context.text.titleSmall),
          ),
        ],
      ),
    );
  }
}

class _Notice extends StatelessWidget {
  const _Notice({required this.icon, required this.title, required this.message});
  final IconData icon;
  final String title;
  final String message;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(CrSpace.lg),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, color: context.colors.secondary),
            const SizedBox(width: CrSpace.sm),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: context.text.titleSmall),
                  const SizedBox(height: 4),
                  Text(message, style: context.text.bodySmall),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _QrBox extends StatelessWidget {
  const _QrBox({required this.payload, required this.size});
  final String payload;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      label: 'Membership QR code. Show this to the partner to scan.',
      image: true,
      excludeSemantics: true,
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: CrRadius.all(CrRadius.md),
          border: Border.all(color: CrColors.ivoryLine),
        ),
        child: QrImageView(
          data: payload,
          size: size,
          backgroundColor: Colors.white,
          errorCorrectionLevel: QrErrorCorrectLevel.M,
          eyeStyle: const QrEyeStyle(eyeShape: QrEyeShape.square, color: CrColors.ink),
          dataModuleStyle: const QrDataModuleStyle(dataModuleShape: QrDataModuleShape.square, color: CrColors.ink),
        ),
      ),
    );
  }
}

class QrFullScreenArgs {
  const QrFullScreenArgs({required this.payload, required this.face});
  final String payload;
  final CardFace face;
}

/// Full-screen QR on white, at full screen brightness for the scanner. Brightness is restored on exit.
class QrFullScreen extends StatefulWidget {
  const QrFullScreen({super.key, required this.args});
  final QrFullScreenArgs args;

  @override
  State<QrFullScreen> createState() => _QrFullScreenState();
}

class _QrFullScreenState extends State<QrFullScreen> {
  @override
  void initState() {
    super.initState();
    ScreenBrightness.instance.setApplicationScreenBrightness(1.0).catchError((_) {});
  }

  @override
  void dispose() {
    ScreenBrightness.instance.resetApplicationScreenBrightness().catchError((_) {});
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final face = widget.args.face;
    final side = MediaQuery.sizeOf(context).shortestSide * 0.72;
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: CrColors.ink,
        leading: IconButton(tooltip: 'Close', icon: const Icon(Icons.close_rounded), onPressed: () => Navigator.of(context).maybePop()),
      ),
      body: SafeArea(
        child: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                face.holderName,
                style: const TextStyle(fontFamily: CrFonts.display, fontSize: 28, fontWeight: FontWeight.w600, color: CrColors.ink),
              ),
              const SizedBox(height: 4),
              Text(
                face.membershipNumber,
                style: const TextStyle(
                  fontFamily: CrFonts.body,
                  fontSize: 15,
                  letterSpacing: 2,
                  fontWeight: FontWeight.w600,
                  color: CrColors.mutedOnLight,
                ),
              ),
              const SizedBox(height: CrSpace.xl),
              _QrBox(payload: widget.args.payload, size: side),
              const SizedBox(height: CrSpace.lg),
              StatusPill(face.status),
              const SizedBox(height: CrSpace.xs),
              Text(
                'Valid until ${formatDate(face.expiresAt)}',
                style: const TextStyle(fontFamily: CrFonts.body, fontSize: 13, color: CrColors.mutedOnLight),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
