import 'package:flutter/material.dart';

import '../theme/app_theme.dart';
import '../theme/tokens.dart';
import 'net_image.dart';

/// Collapsing image header for detail screens.
class ImageHeaderAppBar extends StatelessWidget {
  const ImageHeaderAppBar({super.key, required this.imageUrl, required this.fallbackText, this.actions});
  final String? imageUrl;
  final String fallbackText;
  final List<Widget>? actions;

  @override
  Widget build(BuildContext context) {
    final image = NetImage(url: imageUrl, fallbackText: fallbackText);
    return SliverAppBar(
      pinned: true,
      stretch: true,
      expandedHeight: 280,
      backgroundColor: context.colors.surfaceContainerLowest,
      foregroundColor: Colors.white,
      actions: actions,
      leading: Padding(
        padding: const EdgeInsets.all(6),
        child: CircleAvatar(
          backgroundColor: CrColors.ink.withValues(alpha: 0.55),
          child: BackButton(color: Colors.white, onPressed: () => Navigator.of(context).maybePop()),
        ),
      ),
      flexibleSpace: FlexibleSpaceBar(
        stretchModes: const [StretchMode.zoomBackground],
        background: Stack(
          fit: StackFit.expand,
          children: [
            image,
            const DecoratedBox(
              decoration: BoxDecoration(
                gradient: LinearGradient(begin: Alignment.topCenter, end: Alignment.center, colors: [Color(0x66000000), Color(0x00000000)]),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// A titled block of content inside a detail page.
class DetailSection extends StatelessWidget {
  const DetailSection({super.key, required this.title, required this.child, this.icon});
  final String title;
  final Widget child;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(CrSpace.page, CrSpace.xl, CrSpace.page, 0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              if (icon != null) ...[Icon(icon, size: 18, color: context.colors.secondary), const SizedBox(width: CrSpace.xs)],
              Semantics(header: true, child: Text(title, style: context.text.titleMedium)),
            ],
          ),
          const SizedBox(height: CrSpace.sm),
          child,
        ],
      ),
    );
  }
}

class Paragraph extends StatelessWidget {
  const Paragraph(this.text, {super.key});
  final String text;

  @override
  Widget build(BuildContext context) =>
      Text(text, style: context.text.bodyLarge?.copyWith(color: context.colors.onSurface.withValues(alpha: 0.86), height: 1.6));
}
