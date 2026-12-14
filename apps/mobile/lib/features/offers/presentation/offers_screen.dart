import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/tokens.dart';
import '../../../core/widgets/brand.dart';
import '../../../core/widgets/discovery.dart';
import '../../../core/widgets/states.dart';
import '../data/catalogue_repository.dart';
import '../data/offer.dart';
import 'offer_card.dart';

const _featured = OfferQuery(featured: true, perPage: 10);
const _expiring = OfferQuery(expiringWithinDays: 14, perPage: 10);

/// Offer discovery: featured and expiring-soon shelves, then every running offer. Searching or
/// picking a category switches to a single filtered list. Only offers the server says are running
/// and visible to the member's organization ever appear.
class OffersScreen extends ConsumerStatefulWidget {
  const OffersScreen({super.key});

  @override
  ConsumerState<OffersScreen> createState() => _OffersScreenState();
}

class _OffersScreenState extends ConsumerState<OffersScreen> {
  String? _search;
  String? _category;

  OfferQuery get _query => OfferQuery(search: _search, category: _category);

  @override
  Widget build(BuildContext context) {
    final categories = ref.watch(categoriesProvider).valueOrNull ?? const [];
    final list = ref.watch(offerListProvider(_query));
    final controller = ref.read(offerListProvider(_query).notifier);
    final filtering = !_query.isDefault;

    return Scaffold(
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(offerShelfProvider);
          ref.invalidate(categoriesProvider);
          await controller.refresh();
        },
        child: CustomScrollView(
          slivers: [
            SliverAppBar(
              pinned: true,
              title: const Text('Offers'),
              bottom: PreferredSize(
                preferredSize: const Size.fromHeight(124),
                child: Column(
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(CrSpace.page, 0, CrSpace.page, CrSpace.xs),
                      child: DebouncedSearchField(hint: 'Search offers or partners', onChanged: (v) => setState(() => _search = v)),
                    ),
                    CategoryChips(categories: categories, selected: _category, onSelected: (c) => setState(() => _category = c)),
                    const SizedBox(height: CrSpace.xs),
                  ],
                ),
              ),
            ),
            if (!filtering) ...[
              const SliverToBoxAdapter(
                child: SectionHeader(title: 'Featured', eyebrow: 'Hand-picked'),
              ),
              const SliverToBoxAdapter(child: _Shelf(query: _featured)),
              const SliverToBoxAdapter(
                child: SectionHeader(title: 'Ending soon', eyebrow: 'Last chance'),
              ),
              const SliverToBoxAdapter(child: _Shelf(query: _expiring, emptyHidden: true)),
              const SliverToBoxAdapter(child: SectionHeader(title: 'All offers')),
            ] else
              const SliverToBoxAdapter(child: SizedBox(height: CrSpace.sm)),
            PagedSliverList<Offer>(
              state: list,
              itemBuilder: (_, o) => OfferTile(offer: o),
              onLoadMore: controller.loadMore,
              onRetry: controller.refresh,
              empty: EmptyState(
                icon: Icons.search_off_rounded,
                title: filtering ? 'No matching offers' : 'No offers right now',
                message: filtering ? 'Try another search or category.' : 'New privileges appear here as partners publish them.',
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Shelf extends ConsumerWidget {
  const _Shelf({required this.query, this.emptyHidden = false});
  final OfferQuery query;
  final bool emptyHidden;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(offerShelfProvider(query));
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
      error: (e, _) => ErrorPanel(error: e, compact: true, onRetry: () => ref.invalidate(offerShelfProvider(query))),
      data: (offers) => offers.isEmpty
          ? (emptyHidden
                ? Padding(
                    padding: const EdgeInsets.symmetric(horizontal: CrSpace.page),
                    child: Text('Nothing is ending in the next two weeks.', style: Theme.of(context).textTheme.bodySmall),
                  )
                : const EmptyState(
                    compact: true,
                    icon: Icons.local_offer_outlined,
                    title: 'No featured offers',
                    message: 'Browse every offer below.',
                  ))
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
