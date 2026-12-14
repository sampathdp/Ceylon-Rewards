import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/tokens.dart';
import '../../../core/widgets/discovery.dart';
import '../../../core/widgets/states.dart';
import '../../offers/data/catalogue_repository.dart';
import '../data/partner.dart';
import 'partner_card.dart';

/// Partner directory for the member's organization (or the whole network for platform members).
class PartnersScreen extends ConsumerStatefulWidget {
  const PartnersScreen({super.key});

  @override
  ConsumerState<PartnersScreen> createState() => _PartnersScreenState();
}

class _PartnersScreenState extends ConsumerState<PartnersScreen> {
  String? _search;
  String? _category;

  PartnerQuery get _query => PartnerQuery(search: _search, category: _category);

  @override
  Widget build(BuildContext context) {
    final categories = ref.watch(categoriesProvider).valueOrNull ?? const [];
    final list = ref.watch(partnerListProvider(_query));
    final controller = ref.read(partnerListProvider(_query).notifier);

    return Scaffold(
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(categoriesProvider);
          await controller.refresh();
        },
        child: CustomScrollView(
          slivers: [
            SliverAppBar(
              pinned: true,
              title: const Text('Partners'),
              bottom: PreferredSize(
                preferredSize: const Size.fromHeight(124),
                child: Column(
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(CrSpace.page, 0, CrSpace.page, CrSpace.xs),
                      child: DebouncedSearchField(hint: 'Search partners', minLength: 3, onChanged: (v) => setState(() => _search = v)),
                    ),
                    CategoryChips(categories: categories, selected: _category, onSelected: (c) => setState(() => _category = c)),
                    const SizedBox(height: CrSpace.xs),
                  ],
                ),
              ),
            ),
            const SliverToBoxAdapter(child: SizedBox(height: CrSpace.xs)),
            PagedSliverList<Partner>(
              state: list,
              separated: true,
              skeletonHeight: 72,
              itemBuilder: (_, p) => PartnerTile(partner: p),
              onLoadMore: controller.loadMore,
              onRetry: controller.refresh,
              empty: EmptyState(
                icon: Icons.storefront_outlined,
                title: _query.isDefault ? 'No partners yet' : 'No matching partners',
                message: _query.isDefault ? 'Partners available to your membership will appear here.' : 'Try another search or category.',
              ),
            ),
          ],
        ),
      ),
    );
  }
}
