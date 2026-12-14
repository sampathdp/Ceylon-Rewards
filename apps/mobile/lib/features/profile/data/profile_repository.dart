import 'dart:typed_data';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/providers.dart';
import '../../memberships/data/membership_repository.dart';
import 'customer.dart';

/// Self-service profile changes, limited to what UpdateProfileRequest allows: names, phone,
/// date of birth, address, district and marketing consent. Email, status and verification are
/// never sent from the app.
class ProfileRepository {
  ProfileRepository(this._api);
  final ApiClient _api;

  static const editableFields = {'first_name', 'last_name', 'phone', 'date_of_birth', 'address_line', 'district', 'marketing_opt_in'};

  Future<Customer> update(Map<String, Object?> changes) async {
    final body = Map.fromEntries(changes.entries.where((e) => editableFields.contains(e.key)));
    return Customer.fromJson((await _api.patch('/me', data: body)) as Map<String, dynamic>);
  }

  Future<void> changePassword(String current, String next) =>
      _api.put('/me/password', data: {'current_password': current, 'password': next, 'password_confirmation': next});

  Future<Uint8List?> photo() async {
    final bytes = await _api.getBytes('/me/photo');
    return bytes == null ? null : Uint8List.fromList(bytes);
  }
}

final profileRepositoryProvider = Provider((ref) => ProfileRepository(ref.watch(apiClientProvider)));

final profilePhotoProvider = FutureProvider<Uint8List?>((ref) {
  ref.watch(sessionKeyProvider);
  return ref.watch(profileRepositoryProvider).photo();
});
