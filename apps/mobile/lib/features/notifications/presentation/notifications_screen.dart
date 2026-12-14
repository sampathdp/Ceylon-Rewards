import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/utils/format.dart';
import '../../../core/widgets/discovery.dart';
import '../../../core/widgets/states.dart';
import '../data/app_notification.dart';
import '../data/notifications_repository.dart';

/// The in-app inbox: membership, card and offer updates the backend has sent to this member.
class NotificationsScreen extends ConsumerWidget {
  const NotificationsScreen({super.key});

  IconData _icon(String type) {
    if (type.startsWith('membership')) return Icons.workspace_premium_outlined;
    if (type.startsWith('card')) return Icons.credit_card_rounded;
    if (type.startsWith('offer')) return Icons.local_offer_outlined;
    if (type.startsWith('partner')) return Icons.storefront_outlined;
    if (type.startsWith('application')) return Icons.assignment_outlined;
    return Icons.campaign_outlined;
  }

  Future<void> _open(BuildContext context, WidgetRef ref, AppNotification n) async {
    if (!n.read) {
      final controller = ref.read(notificationsProvider.notifier);
      final items = ref.read(notificationsProvider).items;
      controller.replace([for (final x in items) x.id == n.id ? x.copyWith(read: true) : x]);
      ref.read(notificationsRepositoryProvider).markRead(n.id).then((_) => ref.invalidate(unreadCountProvider)).catchError((_) {});
    }
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(CrSpace.page, 0, CrSpace.page, CrSpace.xl),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(formatRelative(n.createdAt), style: context.text.bodySmall),
              const SizedBox(height: CrSpace.xs),
              Text(n.subject, style: context.text.headlineSmall),
              const SizedBox(height: CrSpace.sm),
              Text(n.body, style: context.text.bodyLarge),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(notificationsProvider);
    final controller = ref.read(notificationsProvider.notifier);
    final unread = (state.extra['unread_count'] as num?)?.toInt() ?? 0;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Notifications'),
        actions: [
          if (unread > 0)
            TextButton(
              onPressed: () async {
                try {
                  await ref.read(notificationsRepositoryProvider).markAllRead();
                  controller.replace([for (final n in state.items) n.copyWith(read: true)]);
                  ref.invalidate(unreadCountProvider);
                } catch (e) {
                  if (context.mounted) showFailure(context, e);
                }
              },
              child: const Text('Mark all read'),
            ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(unreadCountProvider);
          await controller.refresh();
        },
        child: CustomScrollView(
          slivers: [
            PagedSliverList<AppNotification>(
              state: state,
              separated: true,
              skeletonHeight: 64,
              onLoadMore: controller.loadMore,
              onRetry: controller.refresh,
              empty: const EmptyState(
                icon: Icons.notifications_none_rounded,
                title: 'You are all caught up',
                message: 'Updates about your membership, card and new offers will appear here.',
              ),
              itemBuilder: (context, n) => ListTile(
                onTap: () => _open(context, ref, n),
                leading: CircleAvatar(
                  backgroundColor: n.read ? context.colors.surfaceContainer : CrColors.goldMist,
                  child: Icon(_icon(n.type), color: n.read ? context.colors.onSurfaceVariant : context.colors.secondary, size: 20),
                ),
                title: Text(
                  n.subject,
                  style: n.read ? context.text.bodyMedium : context.text.titleSmall,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                subtitle: Text(n.body, maxLines: 2, overflow: TextOverflow.ellipsis),
                trailing: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Text(formatRelative(n.createdAt), style: context.text.bodySmall),
                    if (!n.read) ...[
                      const SizedBox(height: 6),
                      Semantics(
                        label: 'Unread',
                        child: Container(
                          width: 8,
                          height: 8,
                          decoration: const BoxDecoration(color: CrColors.gold, shape: BoxShape.circle),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
