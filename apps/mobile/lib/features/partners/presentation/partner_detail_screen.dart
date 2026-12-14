import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/widgets/detail.dart';
import '../../../core/widgets/states.dart';
import '../../../core/widgets/status_pill.dart';
import '../../offers/data/catalogue_repository.dart';
import '../../offers/presentation/offer_card.dart';
import '../data/partner.dart';
import 'partner_card.dart';

/// One partner: story, member benefits, outlets with public contact details, and its offers.
class PartnerDetailScreen extends ConsumerWidget {
  const PartnerDetailScreen({super.key, required this.slug, this.preview});
  final String slug;
  final Partner? preview;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(partnerDetailProvider(slug));
    final partner = async.valueOrNull ?? preview;
    if (partner == null) {
      return Scaffold(
        appBar: AppBar(),
        body: async.hasError
            ? ErrorPanel(error: async.error!, onRetry: () => ref.invalidate(partnerDetailProvider(slug)))
            : const SkeletonList(count: 4, itemHeight: 120),
      );
    }
    final offers = ref.watch(offerShelfProvider(OfferQuery(partner: slug, perPage: 10)));

    return Scaffold(
      body: CustomScrollView(
        slivers: [
          ImageHeaderAppBar(imageUrl: partner.cover?.url, fallbackText: partner.name),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(CrSpace.page, CrSpace.lg, CrSpace.page, 0),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  PartnerLogo(partner: partner, size: 64),
                  const SizedBox(width: CrSpace.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Semantics(header: true, child: Text(partner.name, style: context.text.headlineMedium)),
                        const SizedBox(height: CrSpace.xs),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: [
                            if (partner.isFeatured) const Tag('Featured', gold: true),
                            for (final c in partner.categories) _CategoryTag(c.name),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
          if (partner.description != null)
            SliverToBoxAdapter(
              child: DetailSection(title: 'About', child: Paragraph(partner.description!)),
            ),
          if (partner.discounts.isNotEmpty)
            SliverToBoxAdapter(
              child: DetailSection(
                title: 'Member benefits',
                icon: Icons.workspace_premium_outlined,
                child: Column(children: [for (final d in partner.discounts) _BenefitRow(discount: d)]),
              ),
            ),
          SliverToBoxAdapter(
            child: DetailSection(
              title: 'Offers',
              icon: Icons.local_offer_outlined,
              child: offers.when(
                loading: () => const Skeleton(height: 92, radius: CrRadius.lg),
                error: (e, _) => ErrorPanel(error: e, compact: true, onRetry: () => ref.invalidate(offerShelfProvider)),
                data: (list) => list.isEmpty
                    ? Text('No running offers from this partner right now. Member benefits above still apply.', style: context.text.bodySmall)
                    : Column(
                        children: [
                          for (final o in list)
                            Padding(
                              padding: const EdgeInsets.only(bottom: CrSpace.xs),
                              child: OfferTile(offer: o),
                            ),
                        ],
                      ),
              ),
            ),
          ),
          if (partner.locations.isNotEmpty)
            SliverToBoxAdapter(
              child: DetailSection(
                title: partner.locations.length == 1 ? 'Location' : 'Locations',
                icon: Icons.place_outlined,
                child: Column(children: [for (final l in partner.locations) _LocationCard(location: l)]),
              ),
            ),
          if (partner.websiteUrl != null)
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(CrSpace.page, CrSpace.xl, CrSpace.page, 0),
                child: OutlinedButton.icon(
                  onPressed: () => launchUrl(Uri.parse(partner.websiteUrl!), mode: LaunchMode.externalApplication),
                  icon: const Icon(Icons.open_in_new_rounded),
                  label: const Text('Visit website'),
                ),
              ),
            ),
          const SliverToBoxAdapter(child: SizedBox(height: CrSpace.xxxl)),
        ],
      ),
    );
  }
}

class _CategoryTag extends StatelessWidget {
  const _CategoryTag(this.label);
  final String label;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
    decoration: BoxDecoration(color: context.colors.surfaceContainer, borderRadius: CrRadius.all(CrRadius.pill)),
    child: Text(label, style: context.text.labelMedium?.copyWith(fontSize: 11.5)),
  );
}

class _BenefitRow extends StatelessWidget {
  const _BenefitRow({required this.discount});
  final Discount discount;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(bottom: CrSpace.xs),
      padding: const EdgeInsets.all(CrSpace.md),
      decoration: BoxDecoration(color: CrColors.goldMist, borderRadius: CrRadius.all(CrRadius.md)),
      child: Row(
        children: [
          Text(discount.headline, style: context.text.titleMedium?.copyWith(color: context.isDark ? CrColors.gold : CrColors.goldDeep)),
          const SizedBox(width: CrSpace.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(discount.title, style: context.text.titleSmall),
                if (discount.description != null) Text(discount.description!, style: context.text.bodySmall),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _LocationCard extends StatelessWidget {
  const _LocationCard({required this.location});
  final PartnerLocation location;

  static const _days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

  @override
  Widget build(BuildContext context) {
    final l = location;
    final mapsUri = l.latitude != null && l.longitude != null
        ? Uri.parse('https://www.google.com/maps/search/?api=1&query=${l.latitude},${l.longitude}')
        : (l.address.isEmpty ? null : Uri.parse('https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent(l.address)}'));
    return Card(
      margin: const EdgeInsets.only(bottom: CrSpace.xs),
      child: Padding(
        padding: const EdgeInsets.all(CrSpace.md),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(l.name, style: context.text.titleSmall),
            if (l.address.isNotEmpty) Text(l.address, style: context.text.bodySmall),
            if (l.hours.isNotEmpty) ...[
              const SizedBox(height: CrSpace.xs),
              for (final h in l.hours)
                Text('${h.weekday >= 1 && h.weekday <= 7 ? _days[h.weekday - 1] : ''}  ${h.opens} – ${h.closes}', style: context.text.bodySmall),
            ],
            const SizedBox(height: CrSpace.xs),
            Wrap(
              spacing: CrSpace.xs,
              children: [
                if (l.phone != null)
                  TextButton.icon(
                    onPressed: () => launchUrl(Uri(scheme: 'tel', path: l.phone)),
                    icon: const Icon(Icons.call_outlined, size: 18),
                    label: Text(l.phone!),
                  ),
                if (mapsUri != null)
                  TextButton.icon(
                    onPressed: () => launchUrl(mapsUri, mode: LaunchMode.externalApplication),
                    icon: const Icon(Icons.directions_outlined, size: 18),
                    label: const Text('Directions'),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
