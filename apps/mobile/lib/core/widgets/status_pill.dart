import 'package:flutter/material.dart';

import '../../features/memberships/data/membership.dart';
import '../theme/tokens.dart';

/// Membership status as a coloured dot and label. Colour is never the only signal: the label is always present.
class StatusPill extends StatelessWidget {
  const StatusPill(this.status, {super.key, this.onDark = false});
  final MembershipStatus status;
  final bool onDark;

  Color get _color => switch (status) {
    MembershipStatus.active => CrColors.success,
    MembershipStatus.pending => CrColors.info,
    MembershipStatus.expired => CrColors.warning,
    MembershipStatus.suspended || MembershipStatus.cancelled => CrColors.danger,
    MembershipStatus.unknown => CrColors.mutedOnLight,
  };

  @override
  Widget build(BuildContext context) {
    final c = onDark ? Color.lerp(_color, Colors.white, 0.35)! : _color;
    return Semantics(
      label: 'Status: ${status.label}',
      excludeSemantics: true,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(
          color: c.withValues(alpha: onDark ? 0.16 : 0.10),
          borderRadius: CrRadius.all(CrRadius.pill),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 7,
              height: 7,
              decoration: BoxDecoration(color: c, shape: BoxShape.circle),
            ),
            const SizedBox(width: 6),
            Text(
              status.label,
              style: TextStyle(fontFamily: CrFonts.body, fontSize: 12, fontWeight: FontWeight.w700, color: c, letterSpacing: 0.3),
            ),
          ],
        ),
      ),
    );
  }
}

/// Small neutral tag ("Featured", a category).
class Tag extends StatelessWidget {
  const Tag(this.label, {super.key, this.gold = false});
  final String label;
  final bool gold;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(color: gold ? CrColors.gold : scheme.surface.withValues(alpha: 0.92), borderRadius: CrRadius.all(CrRadius.pill)),
      child: Text(
        label,
        style: TextStyle(
          fontFamily: CrFonts.body,
          fontSize: 11,
          fontWeight: FontWeight.w700,
          letterSpacing: 0.4,
          color: gold ? CrColors.ink : scheme.onSurface,
        ),
      ),
    );
  }
}
