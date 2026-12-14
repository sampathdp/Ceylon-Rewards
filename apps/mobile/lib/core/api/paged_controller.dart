import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../errors/app_failure.dart';
import 'page.dart';

/// State of an incrementally loaded list: items so far, whether more exist, and any error.
class PagedState<T> {
  const PagedState({this.items = const [], this.page = 0, this.hasMore = true, this.loading = false, this.error, this.extra = const {}});

  final List<T> items;
  final int page;
  final bool hasMore;
  final bool loading;
  final AppFailure? error;
  final Map<String, dynamic> extra;

  bool get isInitialLoading => loading && items.isEmpty;
  bool get isEmpty => !loading && error == null && items.isEmpty && !hasMore;

  PagedState<T> copyWith({
    List<T>? items,
    int? page,
    bool? hasMore,
    bool? loading,
    AppFailure? error,
    bool clearError = false,
    Map<String, dynamic>? extra,
  }) => PagedState(
    items: items ?? this.items,
    page: page ?? this.page,
    hasMore: hasMore ?? this.hasMore,
    loading: loading ?? this.loading,
    error: clearError ? null : (error ?? this.error),
    extra: extra ?? this.extra,
  );
}

/// Loads page after page from [fetch]; [refresh] starts over (pull to refresh).
class PagedController<T> extends StateNotifier<PagedState<T>> {
  PagedController(this._fetch) : super(PagedState<T>()) {
    loadMore();
  }

  final Future<PageOf<T>> Function(int page) _fetch;
  int _generation = 0;

  Future<void> loadMore() async {
    if (state.loading || !state.hasMore) return;
    final generation = _generation;
    state = state.copyWith(loading: true, clearError: true);
    try {
      final next = await _fetch(state.page + 1);
      if (!mounted || generation != _generation) return;
      state = state.copyWith(
        items: [...state.items, ...next.items],
        page: next.currentPage,
        hasMore: next.hasMore,
        loading: false,
        extra: next.extra,
      );
    } on AppFailure catch (f) {
      if (!mounted || generation != _generation) return;
      state = state.copyWith(loading: false, error: f);
    }
  }

  Future<void> refresh() async {
    _generation++;
    state = PagedState<T>(loading: false);
    await loadMore();
  }

  void replace(List<T> items) => state = state.copyWith(items: items);
}
