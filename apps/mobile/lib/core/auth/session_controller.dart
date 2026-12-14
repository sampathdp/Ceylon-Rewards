import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../features/authentication/data/auth_repository.dart';
import '../../features/profile/data/customer.dart';
import '../errors/app_failure.dart';
import '../providers.dart';

enum SessionStatus { signedOut, signedIn, unreachable }

class Session {
  const Session._(this.status, [this.customer]);
  const Session.signedOut() : this._(SessionStatus.signedOut);
  const Session.signedIn(Customer c) : this._(SessionStatus.signedIn, c);

  /// A token is stored but the server could not be reached to confirm it.
  const Session.unreachable() : this._(SessionStatus.unreachable);

  final SessionStatus status;
  final Customer? customer;
  bool get isSignedIn => status == SessionStatus.signedIn;
}

/// Owns the sign-in state. Loading = restoring a stored session at launch.
class SessionController extends AsyncNotifier<Session> {
  @override
  Future<Session> build() async {
    final api = ref.read(apiClientProvider);
    api.onSessionExpired = _expired;

    final token = await ref.read(tokenStoreProvider).read();
    if (token == null) return const Session.signedOut();

    api.token = token;
    try {
      return Session.signedIn(await ref.read(authRepositoryProvider).me());
    } on AppFailure catch (f) {
      if (f.isOffline || f.kind == FailureKind.server) return const Session.unreachable();
      await _forget();
      return const Session.signedOut();
    }
  }

  Future<void> retryRestore() async {
    state = const AsyncLoading();
    state = await AsyncValue.guard(build);
  }

  Future<void> signInWithPassword(String email, String password) async {
    final r = await ref.read(authRepositoryProvider).signInWithPassword(email, password);
    await _signedIn(r);
  }

  Future<void> signInWithOtp(String phone, String code) async {
    final r = await ref.read(authRepositoryProvider).signInWithOtp(phone, code);
    await _signedIn(r);
  }

  void updateCustomer(Customer c) {
    if (state.valueOrNull?.isSignedIn ?? false) state = AsyncData(Session.signedIn(c));
  }

  Future<void> refreshCustomer() async {
    final c = await ref.read(authRepositoryProvider).me();
    updateCustomer(c);
  }

  Future<void> signOut() async {
    try {
      await ref.read(authRepositoryProvider).revokeCurrent();
    } catch (_) {
      // Offline or already revoked: the local token is removed either way.
    }
    await _forget();
    state = const AsyncData(Session.signedOut());
  }

  Future<void> _signedIn(SignInResult r) async {
    await ref.read(tokenStoreProvider).write(r.token);
    ref.read(apiClientProvider).token = r.token;
    state = AsyncData(Session.signedIn(r.customer));
  }

  void _expired() {
    if (!(state.valueOrNull?.isSignedIn ?? false)) return;
    _forget();
    state = const AsyncData(Session.signedOut());
  }

  Future<void> _forget() async {
    ref.read(apiClientProvider).token = null;
    await ref.read(tokenStoreProvider).clear();
    await ref.read(cacheStoreProvider).clear();
  }
}

final sessionControllerProvider = AsyncNotifierProvider<SessionController, Session>(SessionController.new);

/// The signed-in customer, or null.
final currentCustomerProvider = Provider<Customer?>((ref) => ref.watch(sessionControllerProvider).valueOrNull?.customer);
