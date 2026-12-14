/// One page of a Laravel paginated collection (`data` + `meta.current_page/last_page/total`).
class PageOf<T> {
  const PageOf({required this.items, required this.currentPage, required this.lastPage, required this.total, this.extra = const {}});

  final List<T> items;
  final int currentPage;
  final int lastPage;
  final int total;

  /// Any additional `meta` keys, e.g. `unread_count` on notifications.
  final Map<String, dynamic> extra;

  bool get hasMore => currentPage < lastPage;

  static PageOf<T> fromJson<T>(Map<String, dynamic> body, T Function(Map<String, dynamic>) item) {
    final data = (body['data'] as List? ?? const []).cast<Map<String, dynamic>>();
    final meta = body['meta'] is Map<String, dynamic> ? body['meta'] as Map<String, dynamic> : const <String, dynamic>{};
    final items = data.map(item).toList(growable: false);
    return PageOf<T>(
      items: items,
      currentPage: (meta['current_page'] as num?)?.toInt() ?? 1,
      lastPage: (meta['last_page'] as num?)?.toInt() ?? 1,
      total: (meta['total'] as num?)?.toInt() ?? items.length,
      extra: meta,
    );
  }
}
