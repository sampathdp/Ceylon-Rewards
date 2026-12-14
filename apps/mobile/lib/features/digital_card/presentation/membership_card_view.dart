import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../../core/theme/tokens.dart';
import '../../../core/utils/format.dart';
import '../../../core/widgets/brand.dart';
import '../../../core/widgets/net_image.dart';
import '../../../core/widgets/status_pill.dart';
import '../../memberships/data/membership.dart';
import '../../organization/data/organization.dart';

/// The membership card face: a dark, credit-card-proportioned surface with a fine gold border.
/// Organization branding (permitted colours and logo from the API) replaces the platform
/// identity for organization members.
class MembershipCardView extends StatelessWidget {
  const MembershipCardView({
    super.key,
    required this.holderName,
    required this.membershipNumber,
    required this.status,
    this.plan,
    this.expiresAt,
    this.organization,
  });

  final String holderName;
  final String membershipNumber;
  final MembershipStatus status;
  final String? plan;
  final DateTime? expiresAt;
  final OrganizationBrand? organization;

  bool get _branded => organization != null && !organization!.isPlatform;

  @override
  Widget build(BuildContext context) {
    final accent = _branded ? (organization!.primaryColor ?? CrColors.gold) : CrColors.gold;
    final base = _branded ? (organization!.secondaryColor ?? CrColors.ink) : CrColors.ink;
    final dimmed = status != MembershipStatus.active;

    return Semantics(
      container: true,
      label:
          'Membership card. $holderName. Number $membershipNumber. ${status.label}. '
          '${expiresAt == null ? '' : 'Valid until ${formatDate(expiresAt)}.'}',
      excludeSemantics: true,
      child: AspectRatio(
        aspectRatio: 1.586, // ISO/IEC 7810 ID-1
        child: Container(
          decoration: BoxDecoration(
            borderRadius: CrRadius.all(CrRadius.lg),
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [Color.lerp(base, Colors.white, 0.07)!, base, Color.lerp(base, Colors.black, 0.35)!],
            ),
            boxShadow: CrShadow.card,
          ),
          foregroundDecoration: BoxDecoration(
            borderRadius: CrRadius.all(CrRadius.lg),
            border: Border.all(color: accent.withValues(alpha: 0.38), width: 1),
          ),
          clipBehavior: Clip.antiAlias,
          child: Stack(
            children: [
              Positioned.fill(child: CustomPaint(painter: _GuillochePainter(accent.withValues(alpha: 0.07)))),
              Padding(
                padding: const EdgeInsets.fromLTRB(22, 18, 22, 18),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        SizedBox(
                          width: 40,
                          height: 40,
                          child: _branded && organization!.logoUrl != null
                              ? ClipRRect(
                                  borderRadius: CrRadius.all(CrRadius.sm),
                                  child: NetImage(url: organization!.logoUrl, fallbackText: organization!.name, fit: BoxFit.contain),
                                )
                              : const CrLogo(size: 40, semanticLabel: null),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                (_branded ? organization!.name : 'Ceylon Rewards').toUpperCase(),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontFamily: CrFonts.body,
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w700,
                                  letterSpacing: 2.2,
                                  color: accent,
                                ),
                              ),
                              Text(
                                plan ?? 'Membership',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  fontFamily: CrFonts.display,
                                  fontSize: 17,
                                  fontWeight: FontWeight.w600,
                                  color: CrColors.textOnDark,
                                ),
                              ),
                            ],
                          ),
                        ),
                        StatusPill(status, onDark: true),
                      ],
                    ),
                    const Spacer(),
                    FittedBox(
                      fit: BoxFit.scaleDown,
                      alignment: Alignment.centerLeft,
                      child: Text(
                        _spaced(membershipNumber),
                        style: TextStyle(
                          fontFamily: CrFonts.body,
                          fontSize: 21,
                          fontWeight: FontWeight.w600,
                          letterSpacing: 2.4,
                          color: dimmed ? CrColors.mutedOnDark : CrColors.textOnDark,
                          fontFeatures: const [FontFeature.tabularFigures()],
                        ),
                      ),
                    ),
                    const SizedBox(height: 12),
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Expanded(
                          child: _Field(label: 'Member', value: holderName.toUpperCase()),
                        ),
                        _Field(
                          label: 'Valid thru',
                          value: expiresAt == null ? '—' : '${_two(expiresAt!.month)}/${_two(expiresAt!.year % 100)}',
                          alignEnd: true,
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  static String _two(int v) => v.toString().padLeft(2, '0');

  /// Groups an alphanumeric number for legibility without changing it.
  static String _spaced(String n) => n.contains('-') || n.contains(' ') ? n : n.replaceAllMapped(RegExp(r'.{4}(?!$)'), (m) => '${m[0]} ');
}

class _Field extends StatelessWidget {
  const _Field({required this.label, required this.value, this.alignEnd = false});
  final String label;
  final String value;
  final bool alignEnd;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: alignEnd ? CrossAxisAlignment.end : CrossAxisAlignment.start,
      children: [
        Text(
          label.toUpperCase(),
          style: const TextStyle(fontFamily: CrFonts.body, fontSize: 9, fontWeight: FontWeight.w700, letterSpacing: 1.6, color: CrColors.mutedOnDark),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(fontFamily: CrFonts.body, fontSize: 13, fontWeight: FontWeight.w600, letterSpacing: 1.1, color: CrColors.textOnDark),
        ),
      ],
    );
  }
}

/// Fine concentric arcs, like the engraved security pattern on a printed card.
class _GuillochePainter extends CustomPainter {
  _GuillochePainter(this.color);
  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final p = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 0.8;
    final centre = Offset(size.width * 1.05, size.height * -0.1);
    for (var r = size.height * 0.4; r < size.width * 1.4; r += 9) {
      canvas.drawArc(Rect.fromCircle(center: centre, radius: r), math.pi * 0.45, math.pi * 0.7, false, p);
    }
  }

  @override
  bool shouldRepaint(_GuillochePainter old) => old.color != color;
}
