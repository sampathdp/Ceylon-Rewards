import 'package:ceylon_rewards/core/auth/session_controller.dart';
import 'package:ceylon_rewards/core/errors/app_failure.dart';
import 'package:ceylon_rewards/core/providers.dart';
import 'package:ceylon_rewards/core/routing/router.dart';
import 'package:ceylon_rewards/features/profile/data/customer.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

import 'support/fake_api.dart';
import 'support/harness.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('no stored token means signed out', () async {
    final h = await Harness.create();
    final s = await h.container.read(sessionControllerProvider.future);
    expect(s.status, SessionStatus.signedOut);
  });

  test('a stored, valid token restores the session', () async {
    final h = await Harness.create(storedToken: 'crt_saved');
    stubSignedInBackend(h.api);
    final s = await h.container.read(sessionControllerProvider.future);
    expect(s.isSignedIn, isTrue);
    expect(s.customer!.firstName, 'Nimal');
    expect(h.api.requests.single.headers['Authorization'], 'Bearer crt_saved');
  });

  test('an expired or revoked token is deleted and the user signs in again', () async {
    final h = await Harness.create(storedToken: 'crt_old');
    h.api.json('GET', '/me', 401, {'code': 'unauthenticated'});
    final s = await h.container.read(sessionControllerProvider.future);
    expect(s.status, SessionStatus.signedOut);
    expect(await h.tokens.read(), isNull);
  });

  test('offline at launch keeps the token and asks to retry', () async {
    final h = await Harness.create(storedToken: 'crt_saved');
    h.api.offline = true;
    final s = await h.container.read(sessionControllerProvider.future);
    expect(s.status, SessionStatus.unreachable);
    expect(await h.tokens.read(), 'crt_saved');

    h.api.offline = false;
    stubSignedInBackend(h.api);
    await h.container.read(sessionControllerProvider.notifier).retryRestore();
    expect(h.container.read(sessionControllerProvider).value!.isSignedIn, isTrue);
  });

  test('password sign-in stores the token securely and sends a device name, never registers', () async {
    final h = await Harness.create();
    await h.container.read(sessionControllerProvider.future);
    h.api.json(
      'POST',
      '/auth/tokens',
      201,
      envelope({'token_type': 'Bearer', 'access_token': 'crt_new', 'expires_at': '2027-06-01T00:00:00Z', 'customer': customerJson}),
    );

    await h.container.read(sessionControllerProvider.notifier).signInWithPassword(' nimal@example.test ', 'secret');

    final req = h.api.requests.last;
    expect(req.data, {'email': 'nimal@example.test', 'password': 'secret', 'device_name': isA<String>()});
    expect(await h.tokens.read(), 'crt_new');
    expect(h.container.read(currentCustomerProvider)!.email, 'nimal@example.test');
    expect(h.api.requests.where((r) => r.uri.path.contains('register')), isEmpty);
  });

  test('wrong credentials surface a safe failure and store nothing', () async {
    final h = await Harness.create();
    await h.container.read(sessionControllerProvider.future);
    h.api.json('POST', '/auth/tokens', 401, {'code': 'invalid_credentials', 'detail': 'The email or password is incorrect.'});

    await expectLater(
      h.container.read(sessionControllerProvider.notifier).signInWithPassword('x@y.z', 'bad'),
      throwsA(isA<AppFailure>().having((f) => f.kind, 'kind', FailureKind.invalidCredentials)),
    );
    expect(await h.tokens.read(), isNull);
  });

  test('sign-out revokes on the server and clears local token and cache, even offline', () async {
    final h = await Harness.create(storedToken: 'crt_saved');
    stubSignedInBackend(h.api);
    await h.container.read(sessionControllerProvider.future);
    await h.container.read(cacheStoreProvider).put('categories', [1]);

    h.api.offline = true;
    await h.container.read(sessionControllerProvider.notifier).signOut();

    expect(h.container.read(sessionControllerProvider).value!.status, SessionStatus.signedOut);
    expect(await h.tokens.read(), isNull);
    expect(h.container.read(cacheStoreProvider).get('categories'), isNull);
  });

  test('a 401 mid-session signs the user out', () async {
    final h = await Harness.create(storedToken: 'crt_saved');
    stubSignedInBackend(h.api);
    await h.container.read(sessionControllerProvider.future);

    h.api.json('GET', '/me/memberships', 401, {'code': 'unauthenticated'});
    await expectLater(h.container.read(apiClientProvider).getData('/me/memberships'), throwsA(isA<AppFailure>()));
    await Future<void>.delayed(Duration.zero);

    expect(h.container.read(sessionControllerProvider).value!.status, SessionStatus.signedOut);
    expect(await h.tokens.read(), isNull);
  });

  group('router guard', () {
    const signedIn = AsyncData(Session.signedIn(Customer(id: 'c1', email: 'a@b.c')));
    test('restoring goes to splash, signed out to login, signed in away from login', () {
      expect(redirectFor(session: const AsyncLoading(), location: '/home'), '/splash');
      expect(redirectFor(session: const AsyncData(Session.signedOut()), location: '/card'), '/login');
      expect(redirectFor(session: const AsyncData(Session.signedOut()), location: '/login/forgot'), isNull);
      expect(redirectFor(session: const AsyncData(Session.unreachable()), location: '/home'), '/splash');
      expect(redirectFor(session: signedIn, location: '/login'), '/home');
      expect(redirectFor(session: signedIn, location: '/offers'), isNull);
    });
  });
}
