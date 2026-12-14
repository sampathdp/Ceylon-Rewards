import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/page.dart';
import '../../../core/api/paged_controller.dart';
import '../../../core/providers.dart';
import '../../memberships/data/membership_repository.dart';
import 'app_notification.dart';

/// The customer's in-app inbox (`/me/notifications`). Only what the backend has actually sent:
/// the app never fabricates a notification.
class NotificationsRepository {
  NotificationsRepository(this._api);
  final ApiClient _api;

  Future<PageOf<AppNotification>> page(int page) => _api.getPage('/me/notifications', AppNotification.fromJson, query: {'page': page});

  Future<void> markRead(String id) => _api.post('/me/notifications/$id/read');

  Future<void> markAllRead() => _api.post('/me/notifications/read-all');
}

final notificationsRepositoryProvider = Provider((ref) => NotificationsRepository(ref.watch(apiClientProvider)));

final notificationsProvider = StateNotifierProvider.autoDispose<PagedController<AppNotification>, PagedState<AppNotification>>((ref) {
  ref.watch(sessionKeyProvider);
  final repo = ref.watch(notificationsRepositoryProvider);
  return PagedController(repo.page);
});

/// Unread count for the bell badge, from the inbox `meta.unread_count`.
final unreadCountProvider = FutureProvider<int>((ref) async {
  ref.watch(sessionKeyProvider);
  final page = await ref.watch(notificationsRepositoryProvider).page(1);
  return (page.extra['unread_count'] as num?)?.toInt() ?? page.items.where((n) => !n.read).length;
});
