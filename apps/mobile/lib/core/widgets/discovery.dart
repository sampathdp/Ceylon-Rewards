import 'dart:async';

import 'package:flutter/material.dart';

import '../../features/partners/data/partner.dart';
import '../api/paged_controller.dart';
import '../theme/app_theme.dart';
import '../theme/tokens.dart';
import 'states.dart';

/// Search field that reports its text after a short pause, so typing does not fire a request per key.
class DebouncedSearchField extends StatefulWidget {
  const DebouncedSearchField({super.key, required this.hint, required this.onChanged, this.minLength = 2});
  final String hint;
  final ValueChanged<String?> onChanged;
  final int minLength;

  @override
  State<DebouncedSearchField> createState() => _DebouncedSearchFieldState();
}

class _DebouncedSearchFieldState extends State<DebouncedSearchField> {
  final _controller = TextEditingController();
  Timer? _debounce;

  void _changed(String v) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), () {
      final t = v.trim();
      widget.onChanged(t.length >= widget.minLength ? t : null);
    });
    setState(() {});
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return TextField(
      controller: _controller,
      onChanged: _changed,
      textInputAction: TextInputAction.search,
      decoration: InputDecoration(
        hintText: widget.hint,
        prefixIcon: const Icon(Icons.search_rounded),
        suffixIcon: _controller.text.isEmpty
            ? null
            : IconButton(
                tooltip: 'Clear search',
                icon: const Icon(Icons.close_rounded),
                onPressed: () {
                  _controller.clear();
                  _changed('');
                },
              ),
        contentPadding: const EdgeInsets.symmetric(vertical: 12),
        border: OutlineInputBorder(
          borderRadius: CrRadius.all(CrRadius.pill),
          borderSide: BorderSide(color: context.colors.outline),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: CrRadius.all(CrRadius.pill),
          borderSide: BorderSide(color: context.colors.outline),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: CrRadius.all(CrRadius.pill),
          borderSide: BorderSide(color: context.colors.secondary, width: 1.4),
        ),
      ),
    );
  }
}

/// Horizontal category filter. `null` = all.
class CategoryChips extends StatelessWidget {
  const CategoryChips({super.key, required this.categories, required this.selected, required this.onSelected});
  final List<Category> categories;
  final String? selected;
  final ValueChanged<String?> onSelected;

  @override
  Widget build(BuildContext context) {
    if (categories.isEmpty) return const SizedBox.shrink();
    return SizedBox(
      height: 48,
      child: ListView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: CrSpace.page),
        children: [
          _chip(context, 'All', selected == null, () => onSelected(null)),
          for (final c in categories) _chip(context, c.name, selected == c.slug, () => onSelected(selected == c.slug ? null : c.slug)),
        ],
      ),
    );
  }

  Widget _chip(BuildContext context, String label, bool on, VoidCallback onTap) => Padding(
    padding: const EdgeInsets.only(right: CrSpace.xs),
    child: ChoiceChip(label: Text(label), selected: on, showCheckmark: false, onSelected: (_) => onTap()),
  );
}

/// Sliver list over a [PagedState]: loads the next page near the end, shows skeletons, errors and empty states.
class PagedSliverList<T> extends StatelessWidget {
  const PagedSliverList({
    super.key,
    required this.state,
    required this.itemBuilder,
    required this.onLoadMore,
    required this.onRetry,
    required this.empty,
    this.skeletonHeight = 92,
    this.separated = false,
  });

  final PagedState<T> state;
  final Widget Function(BuildContext, T) itemBuilder;
  final VoidCallback onLoadMore;
  final VoidCallback onRetry;
  final Widget empty;
  final double skeletonHeight;
  final bool separated;

  @override
  Widget build(BuildContext context) {
    if (state.isInitialLoading || (state.items.isEmpty && state.error == null && state.hasMore)) {
      return SliverToBoxAdapter(child: SkeletonList(count: 5, itemHeight: skeletonHeight));
    }
    if (state.items.isEmpty && state.error != null) {
      return SliverToBoxAdapter(
        child: ErrorPanel(error: state.error!, onRetry: onRetry),
      );
    }
    if (state.items.isEmpty) return SliverToBoxAdapter(child: empty);

    final count = state.items.length + 1;
    return SliverList.builder(
      itemCount: count,
      itemBuilder: (context, i) {
        if (i == state.items.length) {
          if (state.error != null) {
            return Padding(
              padding: const EdgeInsets.all(CrSpace.md),
              child: Center(
                child: TextButton.icon(onPressed: onLoadMore, icon: const Icon(Icons.refresh_rounded), label: const Text('Load more')),
              ),
            );
          }
          if (state.hasMore) {
            WidgetsBinding.instance.addPostFrameCallback((_) => onLoadMore());
            return const Padding(
              padding: EdgeInsets.all(CrSpace.lg),
              child: Center(child: CircularProgressIndicator(strokeWidth: 2)),
            );
          }
          return const SizedBox(height: CrSpace.xxl);
        }
        final child = itemBuilder(context, state.items[i]);
        return separated && i > 0
            ? Column(
                children: [
                  const Divider(indent: CrSpace.page, endIndent: CrSpace.page),
                  child,
                ],
              )
            : child;
      },
    );
  }
}
