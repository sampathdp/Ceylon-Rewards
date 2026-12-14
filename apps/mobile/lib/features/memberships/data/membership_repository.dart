import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/auth/session_controller.dart';
import '../../../core/providers.dart';
import '../../digital_card/data/card_face.dart';
import '../../organization/data/organization.dart';
import 'membership.dart';

/// Membership, card and organization reads. Always the signed-in customer's own (the API has no
/// ids to choose here). Nothing from this repository is written to disk.
class MembershipRepository {
  MembershipRepository(this._api);
  final ApiClient _api;

  Future<List<Membership>> all() async {
    final data = await _api.getData('/me/memberships');
    return (data as List? ?? const []).whereType<Map<String, dynamic>>().map(Membership.fromJson).toList();
  }

  Future<CardFace?> card() async {
    final data = await _api.getData('/me/card');
    return data is Map<String, dynamic> ? CardFace.fromJson(data) : null;
  }

  /// Issues a fresh QR credential (POST /me/card/qr). The payload is the existing verification
  /// URL with the token in its fragment; it replaces any earlier QR and is kept in memory only.
  Future<String> issueQr() async {
    final data = await _api.post('/me/card/qr');
    return (data as Map<String, dynamic>)['qr_payload'] as String;
  }

  Future<OrganizationBrand?> organization() async {
    final data = await _api.getData('/me/organization');
    return OrganizationBrand.fromJson(data is Map<String, dynamic> ? data : null);
  }
}

final membershipRepositoryProvider = Provider((ref) => MembershipRepository(ref.watch(apiClientProvider)));

/// Rebuilt whenever a different customer signs in, so one account never sees another's data.
final sessionKeyProvider = Provider<String?>((ref) => ref.watch(currentCustomerProvider.select((c) => c?.id)));

final membershipsProvider = FutureProvider<List<Membership>>((ref) {
  ref.watch(sessionKeyProvider);
  return ref.watch(membershipRepositoryProvider).all();
});

/// The membership that matters now: the live one (active, pending or suspended), else the most recent.
/// The API allows one live membership per customer; history is kept for earlier ones.
final currentMembershipProvider = Provider<AsyncValue<Membership?>>((ref) {
  return ref.watch(membershipsProvider).whenData((list) {
    if (list.isEmpty) return null;
    return list.firstWhere((m) => m.status.isLive, orElse: () => list.first);
  });
});

final cardFaceProvider = FutureProvider<CardFace?>((ref) {
  ref.watch(sessionKeyProvider);
  return ref.watch(membershipRepositoryProvider).card();
});

final myOrganizationProvider = FutureProvider<OrganizationBrand?>((ref) {
  ref.watch(sessionKeyProvider);
  return ref.watch(membershipRepositoryProvider).organization();
});
