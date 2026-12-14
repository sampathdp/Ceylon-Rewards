import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/utils/format.dart';
import '../../../core/widgets/net_image.dart';
import '../../../core/widgets/status_pill.dart';
import '../data/offer.dart';

/// Image-led offer card for carousels and grids.
class OfferCard extends StatelessWidget {
  const OfferCard({super.key, required this.offer, this.width});
  final Offer offer;
  final double? width;

  @override
  Widget build(BuildContext context) {
    final benefit = offer.discount?.headline;
    return SizedBox(
      width: width,
      child: Semantics(
        button: true,
        label: '${offer.title}, ${offer.partner?.name ?? ''}, ${offerValidity(offer.endsAt)}',
        excludeSemantics: true,
        child: Material(
          color: context.colors.surface,
          borderRadius: CrRadius.all(CrRadius.lg),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: () => context.push('/offer/${offer.id}', extra: offer),
            child: DecoratedBox(
              decoration: BoxDecoration(
                borderRadius: CrRadius.all(CrRadius.lg),
                border: Border.all(color: context.colors.outline),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  AspectRatio(
                    aspectRatio: 16 / 10,
                    child: Stack(
                      fit: StackFit.expand,
                      children: [
                        NetImage(url: offer.image?.url, fallbackText: offer.partner?.name ?? offer.title),
                        if (offer.isFeatured) const Positioned(left: 10, top: 10, child: Tag('Featured', gold: true)),
                        if (benefit != null)
                          Positioned(
                            left: 10,
                            bottom: 10,
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                              decoration: BoxDecoration(color: CrColors.ink.withValues(alpha: 0.86), borderRadius: CrRadius.all(CrRadius.sm)),
                              child: Text(
                                benefit,
                                style: const TextStyle(fontFamily: CrFonts.body, fontWeight: FontWeight.w700, fontSize: 12.5, color: CrColors.gold),
                              ),
                            ),
                          ),
                      ],
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(CrSpace.md, CrSpace.sm, CrSpace.md, CrSpace.md),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (offer.partner != null)
                          Text(
                            offer.partner!.name.toUpperCase(),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: context.text.labelSmall?.copyWith(color: context.colors.secondary),
                          ),
                        const SizedBox(height: 4),
                        Text(offer.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: context.text.titleMedium),
                        const SizedBox(height: 6),
                        Row(
                          children: [
                            Icon(Icons.schedule_rounded, size: 14, color: context.colors.onSurfaceVariant),
                            const SizedBox(width: 4),
                            Flexible(
                              child: Text(offerValidity(offer.endsAt), style: context.text.bodySmall, maxLines: 1, overflow: TextOverflow.ellipsis),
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
        ),
      ),
    );
  }
}

/// Compact row for long offer lists.
class OfferTile extends StatelessWidget {
  const OfferTile({super.key, required this.offer});
  final Offer offer;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: '${offer.title}, ${offer.partner?.name ?? ''}, ${offerValidity(offer.endsAt)}',
      excludeSemantics: true,
      child: InkWell(
        onTap: () => context.push('/offer/${offer.id}', extra: offer),
        borderRadius: CrRadius.all(CrRadius.lg),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: CrSpace.page, vertical: CrSpace.xs),
          child: Row(
            children: [
              ClipRRect(
                borderRadius: CrRadius.all(CrRadius.md),
                child: SizedBox(
                  width: 92,
                  height: 92,
                  child: NetImage(url: offer.image?.url, fallbackText: offer.partner?.name ?? offer.title),
                ),
              ),
              const SizedBox(width: CrSpace.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        if (offer.partner != null)
                          Flexible(
                            child: Text(
                              offer.partner!.name.toUpperCase(),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: context.text.labelSmall?.copyWith(color: context.colors.secondary),
                            ),
                          ),
                        if (offer.isFeatured) ...[const SizedBox(width: 6), const Icon(Icons.star_rounded, size: 14, color: CrColors.gold)],
                      ],
                    ),
                    const SizedBox(height: 3),
                    Text(offer.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: context.text.titleSmall),
                    if (offer.summary != null) ...[
                      const SizedBox(height: 3),
                      Text(offer.summary!, maxLines: 1, overflow: TextOverflow.ellipsis, style: context.text.bodySmall),
                    ],
                    const SizedBox(height: 6),
                    Text(
                      [if (offer.discount != null) offer.discount!.headline, offerValidity(offer.endsAt)].join('  ·  '),
                      style: context.text.labelMedium?.copyWith(color: context.colors.onSurfaceVariant),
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
}
