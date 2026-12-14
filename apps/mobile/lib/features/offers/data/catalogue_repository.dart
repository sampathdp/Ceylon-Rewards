import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/page.dart';
import '../../../core/api/paged_controller.dart';
import '../../../core/errors/app_failure.dart';
import '../../../core/providers.dart';
import '../../../core/storage/cache_store.dart';
import '../../memberships/data/membership_repository.dart';
import '../../partners/data/partner.dart';
import 'offer.dart';

class OfferQuery {
  const OfferQuery({this.search, this.category, this.partner, this.featured, this.expiringWithinDays, this.perPage = 20});
  final String? search;
  final String? category;
  final String? partner;
  final bool? featured;
  final int? expiringWithinDays;
  final int perPage;

  Map<String, dynamic> toQuery(int page) => {
    'page': page,
    'per_page': perPage,
    'q': (search?.trim().length ?? 0) >= 2 ? search!.trim() : null,
    'category': category,
    'partner': partner,
    'featured': featured,
    'expiring_within_days': expiringWithinDays,
  };

  bool get isDefault => search == null && category == null && partner == null && featured == null && expiringWithinDays == null;

  @override
  bool operator ==(Object other) =>
      other is OfferQuery &&
      other.search == search &&
      other.category == category &&
      other.partner == partner &&
      other.featured == featured &&
      other.expiringWithinDays == expiringWithinDays &&
      other.perPage == perPage;

  @override
  int get hashCode => Object.hash(search, category, partner, featured, expiringWithinDays, perPage);
}

class PartnerQuery {
  const PartnerQuery({this.search, this.category, this.featured, this.perPage = 20});
  final String? search;
  final String? category;
  final bool? featured;
  final int perPage;

  Map<String, dynamic> toQuery(int page) => {
    'page': page,
    'per_page': perPage,
    'q': (search?.trim().length ?? 0) >= 3 ? search!.trim() : null,
    'category': category,
    'featured': featured,
  };

  bool get isDefault => search == null && category == null && featured == null;

  @override
  bool operator ==(Object other) =>
      other is PartnerQuery && other.search == search && other.category == category && other.featured == featured && other.perPage == perPage;

  @override
  int get hashCode => Object.hash(search, category, featured, perPage);
}

/// Partners and offers the customer's organization may see (`/me/organization/*`). The server
/// decides visibility from the token; the app never sends an organization id. Unfiltered first
/// pages and categories are public information and are cached for offline browsing.
class CatalogueRepository {
  CatalogueRepository(this._api, this._cache);
  final ApiClient _api;
  final CacheStore _cache;

  Future<PageOf<Offer>> offers(OfferQuery q, {int page = 1}) => _page(
    '/me/organization/offers',
    q.toQuery(page),
    Offer.fromJson,
    cacheKey: page == 1 && q.search == null && q.category == null && q.partner == null
        ? 'offers.${q.featured}.${q.expiringWithinDays}.${q.perPage}'
        : null,
  );

  Future<PageOf<Partner>> partners(PartnerQuery q, {int page = 1}) => _page(
    '/me/organization/partners',
    q.toQuery(page),
    Partner.fromJson,
    cacheKey: page == 1 && q.search == null && q.category == null ? 'partners.${q.featured}.${q.perPage}' : null,
  );

  Future<Offer> offer(String id) async => Offer.fromJson((await _api.getData('/me/organization/offers/$id')) as Map<String, dynamic>);

  Future<Partner> partner(String slug) async => Partner.fromJson((await _api.getData('/me/organization/partners/$slug')) as Map<String, dynamic>);

  Future<List<Category>> categories() async {
    dynamic data;
    try {
      data = await _api.getData('/public/categories');
      await _cache.put('categories', data);
    } on AppFailure catch (f) {
      data = f.isOffline ? _cache.get('categories') : null;
      if (data == null) rethrow;
    }
    return (data as List? ?? const []).whereType<Map<String, dynamic>>().map(Category.fromJson).where((c) => (c.partnersCount ?? 1) > 0).toList();
  }

  Future<PageOf<T>> _page<T>(String path, Map<String, dynamic> query, T Function(Map<String, dynamic>) decode, {String? cacheKey}) async {
    try {
      final body = await _api.getBody(path, query: query);
      if (cacheKey != null) await _cache.put(cacheKey, body);
      return PageOf.fromJson(body, decode);
    } on AppFailure catch (f) {
      final cached = cacheKey == null ? null : _cache.get(cacheKey);
      if (f.isOffline && cached is Map<String, dynamic>) return PageOf.fromJson(cached, decode);
      rethrow;
    }
  }
}

final catalogueRepositoryProvider = Provider((ref) => CatalogueRepository(ref.watch(apiClientProvider), ref.watch(cacheStoreProvider)));

final categoriesProvider = FutureProvider<List<Category>>((ref) {
  ref.watch(sessionKeyProvider);
  return ref.watch(catalogueRepositoryProvider).categories();
});

/// Small, fixed lists for the home screen and the offers landing sections.
final offerShelfProvider = FutureProvider.family<List<Offer>, OfferQuery>((ref, q) async {
  ref.watch(sessionKeyProvider);
  return (await ref.watch(catalogueRepositoryProvider).offers(q)).items;
});

final partnerShelfProvider = FutureProvider.family<List<Partner>, PartnerQuery>((ref, q) async {
  ref.watch(sessionKeyProvider);
  return (await ref.watch(catalogueRepositoryProvider).partners(q)).items;
});

final offerDetailProvider = FutureProvider.autoDispose.family<Offer, String>((ref, id) => ref.watch(catalogueRepositoryProvider).offer(id));

final partnerDetailProvider = FutureProvider.autoDispose.family<Partner, String>((ref, slug) => ref.watch(catalogueRepositoryProvider).partner(slug));

final offerListProvider = StateNotifierProvider.autoDispose.family<PagedController<Offer>, PagedState<Offer>, OfferQuery>((ref, q) {
  ref.watch(sessionKeyProvider);
  final repo = ref.watch(catalogueRepositoryProvider);
  return PagedController((page) => repo.offers(q, page: page));
});

final partnerListProvider = StateNotifierProvider.autoDispose.family<PagedController<Partner>, PagedState<Partner>, PartnerQuery>((ref, q) {
  ref.watch(sessionKeyProvider);
  final repo = ref.watch(catalogueRepositoryProvider);
  return PagedController((page) => repo.partners(q, page: page));
});
