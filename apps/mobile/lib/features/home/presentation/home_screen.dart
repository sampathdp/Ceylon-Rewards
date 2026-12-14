import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/auth/session_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/utils/format.dart';
import '../../../core/widgets/brand.dart';
import '../../../core/widgets/states.dart';
import '../../digital_card/presentation/membership_card_view.dart';
import '../../memberships/data/membership.dart';
import '../../memberships/data/membership_repository.dart';
import '../../notifications/data/notifications_repository.dart';
import '../../offers/data/catalogue_repository.dart';
import '../../offers/presentation/offer_card.dart';
import '../../partners/presentation/partner_card.dart';

const _featuredOffers = OfferQuery(featured: true, perPage: 8);
const _latestOffers = OfferQuery(perPage: 6);
const _featuredPartners = PartnerQuery(featured: true, perPage: 8);

/// Personal dashboard: greeting, the membership that matters now, shortcuts and featured
/// content. Each section loads on its own, so a slow catalogue never blocks the membership.
class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  Future<void> _refresh(WidgetRef ref) async {
    ref.invalidate(membershipsProvider);
    ref.invalidate(myOrganizationProvider);
    ref.invalidate(unreadCountProvider);
    ref.invalidate(offerShelfProvider);
    ref.invalidate(partnerShelfProvider);
    await ref.read(membershipsProvider.future).catchError((_) => <Membership>[]);
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final customer = ref.watch(currentCustomerProvider);
    final org = ref.watch(myOrganizationProvider).valueOrNull;

    return Scaffold(
      body: RefreshIndicator(
        onRefresh: () => _refresh(ref),
        child: CustomScrollView(
          slivers: [
            SliverToBoxAdapter(
              child: SafeArea(
                bottom: false,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(CrSpace.page, CrSpace.md, CrSpace.xs, 0),
                  child: Row(
                    children: [
                      const CrLogo(size: 44, semanticLabel: null),
                      const SizedBox(width: CrSpace.sm),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Eyebrow(org != null && !org.isPlatform ? org.name : 'Ceylon Rewards'),
                            Semantics(
                              header: true,
                              child: Text(
                                '${_greeting()}, ${customer?.greetingName ?? 'Member'}',
                                style: context.text.headlineSmall,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const _Bell(),
                    ],
                  ),
                ),
              ),
            ),
            const SliverToBoxAdapter(child: _MembershipSummary()),
            const SliverToBoxAdapter(child: _QuickActions()),
            SliverToBoxAdapter(
              child: SectionHeader(
                title: 'Featured offers',
                eyebrow: 'Member privileges',
                actionLabel: 'See all',
                onAction: () => context.go('/offers'),
              ),
            ),
            const SliverToBoxAdapter(
              child: _OfferShelf(query: _featuredOffers, fallback: _latestOffers),
            ),
            SliverToBoxAdapter(
              child: SectionHeader(
                title: 'Featured partners',
                eyebrow: 'Our network',
                actionLabel: 'Explore',
                onAction: () => context.go('/partners'),
              ),
            ),
            const SliverToBoxAdapter(child: _PartnerShelf()),
            SliverToBoxAdapter(
              child: SectionHeader(title: 'Recently added', actionLabel: 'See all', onAction: () => context.go('/offers')),
            ),
            const _LatestOffers(),
            const SliverToBoxAdapter(child: SizedBox(height: CrSpace.xxl)),
          ],
        ),
      ),
    );
  }

  static String _greeting() {
    final h = DateTime.now().hour;
    if (h < 12) return 'Good morning';
    if (h < 17) return 'Good afternoon';
    return 'Good evening';
  }
}

class _Bell extends ConsumerWidget {
  const _Bell();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final unread = ref.watch(unreadCountProvider).valueOrNull ?? 0;
    return IconButton(
      tooltip: unread > 0 ? 'Notifications, $unread unread' : 'Notifications',
      onPressed: () => context.push('/notifications'),
      icon: Badge(
        isLabelVisible: unread > 0,
        backgroundColor: CrColors.gold,
        textColor: CrColors.ink,
        label: Text(unread > 9 ? '9+' : '$unread'),
        child: const Icon(Icons.notifications_none_rounded),
      ),
    );
  }
}

class _MembershipSummary extends ConsumerWidget {
  const _MembershipSummary();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final customer = ref.watch(currentCustomerProvider);
    final current = ref.watch(currentMembershipProvider);
    final count = ref.watch(membershipsProvider).valueOrNull?.length ?? 0;

    return Padding(
      padding: const EdgeInsets.fromLTRB(CrSpace.page, CrSpace.lg, CrSpace.page, 0),
      child: current.when(
        loading: () => const Skeleton(height: 210, radius: CrRadius.lg),
        error: (e, _) => Card(
          child: ErrorPanel(error: e, compact: true, onRetry: () => ref.invalidate(membershipsProvider)),
        ),
        data: (m) {
          if (m == null) {
            return Card(
              child: EmptyState(
                compact: true,
                icon: Icons.card_membership_rounded,
                title: 'No membership yet',
                message: 'Your account is active, but there is no membership on it. You can still explore partners and offers.',
                actionLabel: 'Explore offers',
                onAction: () => context.go('/offers'),
              ),
            );
          }
          return Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              GestureDetector(
                onTap: () => context.go('/card'),
                child: MembershipCardView(
                  holderName: customer?.fullName.isNotEmpty == true ? customer!.fullName : (customer?.greetingName ?? ''),
                  membershipNumber: m.membershipNumber,
                  status: m.status,
                  plan: m.planName,
                  expiresAt: m.expiresAt,
                  organization: m.organization,
                ),
              ),
              const SizedBox(height: CrSpace.sm),
              _MembershipNote(membership: m, count: count),
            ],
          );
        },
      ),
    );
  }
}

class _MembershipNote extends StatelessWidget {
  const _MembershipNote({required this.membership, required this.count});
  final Membership membership;
  final int count;

  @override
  Widget build(BuildContext context) {
    final (icon, text, color) = switch (membership.status) {
      MembershipStatus.active when membership.expiringSoon => (
        Icons.event_busy_rounded,
        'Renews or ends in ${membership.daysRemaining} days (${formatDate(membership.expiresAt)}).',
        CrColors.warning,
      ),
      MembershipStatus.active => (
        Icons.verified_rounded,
        'Active until ${formatDate(membership.expiresAt)}. Show your card at any partner.',
        CrColors.success,
      ),
      MembershipStatus.pending => (
        Icons.hourglass_top_rounded,
        'Your membership is being activated. Your card will be ready once it is active.',
        CrColors.info,
      ),
      MembershipStatus.expired => (
        Icons.history_rounded,
        'This membership ended on ${formatDate(membership.expiresAt)}. Contact us to renew.',
        CrColors.warning,
      ),
      MembershipStatus.suspended => (Icons.pause_circle_outline_rounded, 'This membership is suspended. Please contact support.', CrColors.danger),
      _ => (Icons.info_outline_rounded, 'Membership ${membership.status.label.toLowerCase()}.', CrColors.mutedOnLight),
    };
    return InkWell(
      borderRadius: CrRadius.all(CrRadius.md),
      onTap: () => context.push('/memberships'),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: CrSpace.xs, horizontal: CrSpace.xxs),
        child: Row(
          children: [
            Icon(icon, size: 18, color: color),
            const SizedBox(width: CrSpace.xs),
            Expanded(
              child: Text(text, style: context.text.bodySmall?.copyWith(color: context.colors.onSurface)),
            ),
            Text(count > 1 ? 'All ($count)' : 'Details', style: context.text.labelMedium?.copyWith(color: context.colors.secondary)),
            Icon(Icons.chevron_right_rounded, size: 18, color: context.colors.secondary),
          ],
        ),
      ),
    );
  }
}

class _QuickActions extends StatelessWidget {
  const _QuickActions();

  @override
  Widget build(BuildContext context) {
    final actions = <(IconData, String, VoidCallback)>[
      (Icons.qr_code_2_rounded, 'My QR card', () => context.go('/card')),
      (Icons.workspace_premium_outlined, 'Membership', () => context.push('/memberships')),
      (Icons.local_offer_outlined, 'Offers', () => context.go('/offers')),
      (Icons.storefront_outlined, 'Partners', () => context.go('/partners')),
      (Icons.person_outline_rounded, 'Profile', () => context.go('/profile')),
    ];
    return Padding(
      padding: const EdgeInsets.fromLTRB(CrSpace.sm, CrSpace.lg, CrSpace.sm, 0),
      child: Row(
        children: [
          for (final (icon, label, onTap) in actions)
            Expanded(
              child: Semantics(
                button: true,
                label: label,
                excludeSemantics: true,
                child: InkWell(
                  borderRadius: CrRadius.all(CrRadius.md),
                  onTap: onTap,
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: CrSpace.xs),
                    child: Column(
                      children: [
                        Container(
                          width: 52,
                          height: 52,
                          decoration: BoxDecoration(
                            color: context.colors.surface,
                            shape: BoxShape.circle,
                            border: Border.all(color: context.colors.outline),
                          ),
                          child: Icon(icon, color: context.colors.secondary, size: 24),
                        ),
                        const SizedBox(height: 6),
                        Text(label, textAlign: TextAlign.center, maxLines: 2, style: context.text.labelMedium?.copyWith(fontSize: 11.5)),
                      ],
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _OfferShelf extends ConsumerWidget {
  const _OfferShelf({required this.query, required this.fallback});
  final OfferQuery query;
  final OfferQuery fallback;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final featured = ref.watch(offerShelfProvider(query));
    // With no featured offers, show the newest ones instead of an empty shelf.
    final shown = featured.whenData((v) => v.isEmpty ? null : v);
    final value = shown.valueOrNull == null && featured.hasValue ? ref.watch(offerShelfProvider(fallback)) : featured;
    return value.when(
      loading: () => SizedBox(
        height: 292,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: CrSpace.page),
          itemCount: 3,
          separatorBuilder: (_, _) => const SizedBox(width: CrSpace.sm),
          itemBuilder: (_, _) => const Skeleton(width: 260, height: 280, radius: CrRadius.lg),
        ),
      ),
      error: (e, _) => ErrorPanel(error: e, compact: true, onRetry: () => ref.invalidate(offerShelfProvider)),
      data: (offers) => offers.isEmpty
          ? const EmptyState(
              compact: true,
              icon: Icons.local_offer_outlined,
              title: 'No offers right now',
              message: 'New member privileges appear here as partners publish them.',
            )
          : SizedBox(
              height: 292,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: CrSpace.page),
                itemCount: offers.length,
                separatorBuilder: (_, _) => const SizedBox(width: CrSpace.sm),
                itemBuilder: (_, i) => OfferCard(offer: offers[i], width: 260),
              ),
            ),
    );
  }
}

class _PartnerShelf extends ConsumerWidget {
  const _PartnerShelf();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final featured = ref.watch(partnerShelfProvider(_featuredPartners));
    final value = featured.valueOrNull?.isEmpty == true ? ref.watch(partnerShelfProvider(const PartnerQuery(perPage: 8))) : featured;
    return value.when(
      loading: () => SizedBox(
        height: 222,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: CrSpace.page),
          itemCount: 3,
          separatorBuilder: (_, _) => const SizedBox(width: CrSpace.sm),
          itemBuilder: (_, _) => const Skeleton(width: 200, height: 200, radius: CrRadius.lg),
        ),
      ),
      error: (e, _) => ErrorPanel(error: e, compact: true, onRetry: () => ref.invalidate(partnerShelfProvider)),
      data: (partners) => partners.isEmpty
          ? const EmptyState(
              compact: true,
              icon: Icons.storefront_outlined,
              title: 'No partners yet',
              message: 'Partners available to your membership will appear here.',
            )
          : SizedBox(
              height: 222,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: CrSpace.page),
                itemCount: partners.length,
                separatorBuilder: (_, _) => const SizedBox(width: CrSpace.sm),
                itemBuilder: (_, i) => PartnerCoverCard(partner: partners[i], width: 200),
              ),
            ),
    );
  }
}

class _LatestOffers extends ConsumerWidget {
  const _LatestOffers();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(offerShelfProvider(_latestOffers));
    return value.when(
      loading: () => const SliverToBoxAdapter(child: SkeletonList(count: 3, itemHeight: 92)),
      error: (e, _) => const SliverToBoxAdapter(child: SizedBox.shrink()),
      data: (offers) => SliverList.list(children: [for (final o in offers.take(5)) OfferTile(offer: o)]),
    );
  }
}
