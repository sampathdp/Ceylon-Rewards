import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/widgets/net_image.dart';
import '../data/partner.dart';

class PartnerLogo extends StatelessWidget {
  const PartnerLogo({super.key, required this.partner, this.size = 56});
  final Partner partner;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: CrRadius.all(size * 0.28),
        border: Border.all(color: context.colors.outline),
      ),
      clipBehavior: Clip.antiAlias,
      padding: EdgeInsets.all(partner.logo == null ? 0 : size * 0.1),
      child: NetImage(url: partner.logo?.url, fallbackText: partner.name, fit: BoxFit.contain),
    );
  }
}

/// List row: logo, name, category, top benefit.
class PartnerTile extends StatelessWidget {
  const PartnerTile({super.key, required this.partner});
  final Partner partner;

  @override
  Widget build(BuildContext context) {
    final benefit = partner.bestDiscount?.headline;
    return Semantics(
      button: true,
      label: [partner.name, partner.primaryCategory, benefit, if (partner.isFeatured) 'Featured partner'].whereType<String>().join(', '),
      excludeSemantics: true,
      child: InkWell(
        onTap: () => context.push('/partner/${partner.slug}', extra: partner),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: CrSpace.page, vertical: CrSpace.sm),
          child: Row(
            children: [
              PartnerLogo(partner: partner),
              const SizedBox(width: CrSpace.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Flexible(
                          child: Text(partner.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: context.text.titleSmall),
                        ),
                        if (partner.isFeatured) ...[const SizedBox(width: 6), const Icon(Icons.verified_rounded, size: 15, color: CrColors.gold)],
                      ],
                    ),
                    if (partner.primaryCategory != null)
                      Text(partner.primaryCategory!, style: context.text.bodySmall, maxLines: 1, overflow: TextOverflow.ellipsis),
                    if (partner.description != null) ...[
                      const SizedBox(height: 2),
                      Text(partner.description!, style: context.text.bodySmall, maxLines: 1, overflow: TextOverflow.ellipsis),
                    ],
                  ],
                ),
              ),
              if (benefit != null) ...[
                const SizedBox(width: CrSpace.xs),
                Container(
                  constraints: const BoxConstraints(maxWidth: 110),
                  padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
                  decoration: BoxDecoration(color: CrColors.goldMist, borderRadius: CrRadius.all(CrRadius.sm)),
                  child: Text(
                    benefit,
                    maxLines: 2,
                    textAlign: TextAlign.center,
                    overflow: TextOverflow.ellipsis,
                    style: context.text.labelMedium?.copyWith(color: context.isDark ? CrColors.gold : CrColors.goldDeep),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

/// Cover card for horizontal shelves.
class PartnerCoverCard extends StatelessWidget {
  const PartnerCoverCard({super.key, required this.partner, this.width = 220});
  final Partner partner;
  final double width;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: width,
      child: Semantics(
        button: true,
        label: [partner.name, partner.primaryCategory].whereType<String>().join(', '),
        excludeSemantics: true,
        child: InkWell(
          borderRadius: CrRadius.all(CrRadius.lg),
          onTap: () => context.push('/partner/${partner.slug}', extra: partner),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ClipRRect(
                borderRadius: CrRadius.all(CrRadius.lg),
                child: AspectRatio(
                  aspectRatio: 4 / 3,
                  child: Stack(
                    fit: StackFit.expand,
                    children: [
                      NetImage(url: partner.cover?.url, fallbackText: partner.name),
                      Positioned(left: 10, bottom: 10, child: PartnerLogo(partner: partner, size: 44)),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: CrSpace.xs),
              Text(partner.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: context.text.titleSmall),
              if (partner.primaryCategory != null) Text(partner.primaryCategory!, style: context.text.bodySmall, maxLines: 1),
            ],
          ),
        ),
      ),
    );
  }
}
