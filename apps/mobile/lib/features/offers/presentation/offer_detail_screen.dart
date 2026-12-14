import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/errors/app_failure.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/utils/format.dart';
import '../../../core/widgets/brand.dart';
import '../../../core/widgets/detail.dart';
import '../../../core/widgets/states.dart';
import '../../../core/widgets/status_pill.dart';
import '../../partners/presentation/partner_card.dart';
import '../data/catalogue_repository.dart';
import '../data/offer.dart';

/// Offer details with honest redemption instructions. The backend has no in-app redemption, so
/// the app never claims one happened: the member shows their card and the partner verifies it.
class OfferDetailScreen extends ConsumerWidget {
  const OfferDetailScreen({super.key, required this.id, this.preview});
  final String id;
  final Offer? preview;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(offerDetailProvider(id));
    final offer = async.valueOrNull ?? preview;

    if (offer == null) {
      return Scaffold(
        appBar: AppBar(),
        body: async.hasError
            ? ErrorPanel(error: async.error!, onRetry: () => ref.invalidate(offerDetailProvider(id)))
            : const SkeletonList(count: 4, itemHeight: 120),
      );
    }

    final partnerSlug = offer.partner?.slug;
    final partner = partnerSlug == null ? null : ref.watch(partnerDetailProvider(partnerSlug)).valueOrNull;

    return Scaffold(
      body: CustomScrollView(
        slivers: [
          ImageHeaderAppBar(imageUrl: offer.image?.url, fallbackText: offer.partner?.name ?? offer.title),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(CrSpace.page, CrSpace.lg, CrSpace.page, 0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      if (offer.partner != null) Flexible(child: Eyebrow(offer.partner!.name)),
                      if (offer.isFeatured) ...[const SizedBox(width: CrSpace.xs), const Tag('Featured', gold: true)],
                    ],
                  ),
                  const SizedBox(height: CrSpace.xs),
                  Semantics(header: true, child: Text(offer.title, style: context.text.headlineMedium)),
                  if (offer.summary != null) ...[
                    const SizedBox(height: CrSpace.xs),
                    Text(offer.summary!, style: context.text.bodyLarge?.copyWith(color: context.colors.onSurfaceVariant)),
                  ],
                  if (async.error case final AppFailure f) ...[
                    const SizedBox(height: CrSpace.md),
                    _InlineNotice(text: f.kind == FailureKind.notFound ? 'This offer has ended or is no longer available.' : f.message),
                  ],
                ],
              ),
            ),
          ),
          if (offer.discount != null)
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(CrSpace.page, CrSpace.lg, CrSpace.page, 0),
                child: Container(
                  padding: const EdgeInsets.all(CrSpace.lg),
                  decoration: BoxDecoration(
                    color: CrColors.ink,
                    borderRadius: CrRadius.all(CrRadius.lg),
                    border: Border.all(color: CrColors.gold.withValues(alpha: 0.35)),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.workspace_premium_rounded, color: CrColors.gold, size: 30),
                      const SizedBox(width: CrSpace.md),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text(
                              'MEMBER BENEFIT',
                              style: TextStyle(
                                fontFamily: CrFonts.body,
                                fontSize: 10.5,
                                fontWeight: FontWeight.w700,
                                letterSpacing: 1.6,
                                color: CrColors.champagne,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              offer.discount!.headline,
                              style: const TextStyle(
                                fontFamily: CrFonts.display,
                                fontSize: 26,
                                fontWeight: FontWeight.w600,
                                color: CrColors.textOnDark,
                              ),
                            ),
                            if (offer.discount!.description != null)
                              Text(
                                offer.discount!.description!,
                                style: const TextStyle(fontFamily: CrFonts.body, fontSize: 13, color: CrColors.mutedOnDark),
                              ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          SliverToBoxAdapter(
            child: DetailSection(
              title: 'Validity',
              icon: Icons.event_available_rounded,
              child: Text(
                offer.endsAt == null
                    ? 'From ${formatDate(offer.startsAt)}, until further notice.'
                    : '${formatDate(offer.startsAt)} to ${formatDate(offer.endsAt)} (${offerValidity(offer.endsAt).toLowerCase()}).',
                style: context.text.bodyLarge,
              ),
            ),
          ),
          if (offer.description != null)
            SliverToBoxAdapter(
              child: DetailSection(title: 'About this offer', icon: Icons.notes_rounded, child: Paragraph(offer.description!)),
            ),
          const SliverToBoxAdapter(
            child: DetailSection(
              title: 'How to redeem',
              icon: Icons.qr_code_scanner_rounded,
              child: _Steps(
                steps: [
                  'Visit the partner during the offer period.',
                  'Before you pay, open My Card in this app and show your QR code (or your physical Ceylon Rewards card).',
                  'The partner scans it to confirm your membership is active, then applies the benefit.',
                ],
              ),
            ),
          ),
          SliverToBoxAdapter(
            child: DetailSection(
              title: 'Terms',
              icon: Icons.gavel_rounded,
              child: Text(
                'Available to members with an active membership while the offer runs. '
                '${offer.discount?.endsAt != null ? 'The benefit ends on ${formatDate(offer.discount!.endsAt)}. ' : ''}'
                'Partner conditions apply; confirm details with the partner before purchase.',
                style: context.text.bodyMedium?.copyWith(color: context.colors.onSurfaceVariant),
              ),
            ),
          ),
          if (partner != null)
            SliverToBoxAdapter(
              child: DetailSection(
                title: 'Partner',
                icon: Icons.storefront_outlined,
                child: Card(child: PartnerTile(partner: partner)),
              ),
            ),
          const SliverToBoxAdapter(child: SizedBox(height: 120)),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(CrSpace.page, CrSpace.xs, CrSpace.page, CrSpace.sm),
          child: Row(
            children: [
              if (offer.ctaUrl != null) ...[
                Expanded(
                  child: OutlinedButton(
                    onPressed: () => launchUrl(Uri.parse(offer.ctaUrl!), mode: LaunchMode.externalApplication),
                    child: Text(offer.ctaLabel ?? 'Learn more', maxLines: 1, overflow: TextOverflow.ellipsis),
                  ),
                ),
                const SizedBox(width: CrSpace.sm),
              ],
              Expanded(
                child: FilledButton.icon(
                  onPressed: () => context.go('/card'),
                  icon: const Icon(Icons.qr_code_2_rounded),
                  label: const Text('Show my card'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Steps extends StatelessWidget {
  const _Steps({required this.steps});
  final List<String> steps;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        for (var i = 0; i < steps.length; i++)
          Padding(
            padding: const EdgeInsets.only(bottom: CrSpace.sm),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 26,
                  height: 26,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(color: context.colors.surfaceContainer, shape: BoxShape.circle),
                  child: Text('${i + 1}', style: context.text.labelMedium?.copyWith(color: context.colors.secondary)),
                ),
                const SizedBox(width: CrSpace.sm),
                Expanded(
                  child: Padding(
                    padding: const EdgeInsets.only(top: 3),
                    child: Text(steps[i], style: context.text.bodyMedium),
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }
}

class _InlineNotice extends StatelessWidget {
  const _InlineNotice({required this.text});
  final String text;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(CrSpace.sm),
    decoration: BoxDecoration(color: CrColors.warning.withValues(alpha: 0.12), borderRadius: CrRadius.all(CrRadius.md)),
    child: Text(text, style: context.text.bodySmall?.copyWith(color: context.colors.onSurface)),
  );
}
