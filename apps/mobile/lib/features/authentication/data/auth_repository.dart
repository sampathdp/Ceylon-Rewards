import 'dart:io' show Platform;

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/providers.dart';
import '../../profile/data/customer.dart';

class SignInResult {
  const SignInResult(this.token, this.customer);
  final String token;
  final Customer customer;
}

/// Customer sign-in against the existing accounts (POST /auth/tokens*). There is deliberately
/// no registration call anywhere in the app.
class AuthRepository {
  AuthRepository(this._api);
  final ApiClient _api;

  static String get deviceName {
    try {
      if (Platform.isIOS) return 'iOS app';
      if (Platform.isAndroid) return 'Android app';
    } catch (_) {}
    return 'Mobile app';
  }

  Future<SignInResult> signInWithPassword(String email, String password) async {
    final data = await _api.post('/auth/tokens', data: {'email': email.trim(), 'password': password, 'device_name': deviceName});
    return _result(data);
  }

  Future<void> requestOtp(String phone) => _api.post('/auth/tokens/otp/request', data: {'phone': phone.trim()});

  Future<SignInResult> signInWithOtp(String phone, String code) async {
    final data = await _api.post('/auth/tokens/otp', data: {'phone': phone.trim(), 'code': code.trim(), 'device_name': deviceName});
    return _result(data);
  }

  Future<void> forgotPassword(String email) => _api.post('/auth/tokens/forgot-password', data: {'email': email.trim()});

  /// Revokes this device's token on the server. Best effort: local sign-out happens regardless.
  Future<void> revokeCurrent() => _api.delete('/auth/tokens/current');

  Future<Customer> me() async => Customer.fromJson((await _api.getData('/me')) as Map<String, dynamic>);

  SignInResult _result(dynamic data) {
    final m = data as Map<String, dynamic>;
    return SignInResult(m['access_token'] as String, Customer.fromJson(m['customer'] as Map<String, dynamic>));
  }
}

final authRepositoryProvider = Provider<AuthRepository>((ref) => AuthRepository(ref.watch(apiClientProvider)));
