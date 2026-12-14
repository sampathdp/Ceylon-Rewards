import 'package:ceylon_rewards/core/api/api_client.dart';
import 'package:ceylon_rewards/core/errors/app_failure.dart';
import 'package:flutter_test/flutter_test.dart';

import 'support/fake_api.dart';

void main() {
  group('problem+json mapping', () {
    test('wrong credentials and wrong code map to invalidCredentials with the API detail', () {
      final f = ApiClient.failureFromResponse(401, {'code': 'invalid_credentials', 'detail': 'The email or password is incorrect.'}, null);
      expect(f.kind, FailureKind.invalidCredentials);
      expect(f.message, 'The email or password is incorrect.');
      expect(ApiClient.failureFromResponse(401, {'code': 'invalid_otp'}, null).kind, FailureKind.invalidCredentials);
    });

    test('any other 401 is an ended session', () {
      expect(ApiClient.failureFromResponse(401, {'code': 'unauthenticated'}, null).kind, FailureKind.unauthenticated);
    });

    test('429 carries Retry-After for a useful message', () {
      final f = ApiClient.failureFromResponse(429, {'code': 'too_many_requests'}, '120');
      expect(f.kind, FailureKind.rateLimited);
      expect(f.retryAfter, const Duration(seconds: 120));
      expect(f.message, contains('2 minutes'));
    });

    test('422 exposes field errors', () {
      final f = ApiClient.failureFromResponse(422, {
        'code': 'validation_failed',
        'errors': {
          'phone': ['The phone is invalid.'],
        },
      }, null);
      expect(f.kind, FailureKind.validation);
      expect(f.fieldErrors['phone'], ['The phone is invalid.']);
      expect(f.message, 'The phone is invalid.');
    });

    test('409 keeps the business code (e.g. membership_not_active)', () {
      final f = ApiClient.failureFromResponse(409, {'code': 'membership_not_active', 'detail': 'Your membership is not active.'}, null);
      expect(f.kind, FailureKind.conflict);
      expect(f.code, 'membership_not_active');
    });

    test('5xx is a server failure with a generic message', () {
      final f = ApiClient.failureFromResponse(503, {'detail': 'SQLSTATE secret'}, null);
      expect(f.kind, FailureKind.server);
      expect(f.message, isNot(contains('SQLSTATE')));
    });
  });

  group('requests', () {
    test('sends the bearer token, unwraps the envelope, and reports offline', () async {
      final api = FakeAdapter()..json('GET', '/me', 200, envelope({'email': 'a@b.c'}));
      final client = fakeClient(api)..token = 'crt_abc';
      var offline = <bool>[];
      client.onConnectivity = offline.add;

      final data = await client.getData('/me') as Map<String, dynamic>;
      expect(data['email'], 'a@b.c');
      expect(api.requests.single.headers['Authorization'], 'Bearer crt_abc');

      api.offline = true;
      await expectLater(client.getData('/me'), throwsA(isA<AppFailure>().having((f) => f.isOffline, 'offline', isTrue)));
      expect(offline, [false, true]);
    });

    test('a 401 on an authenticated request reports the session as expired', () async {
      final api = FakeAdapter()..json('GET', '/me', 401, {'code': 'unauthenticated'});
      final client = fakeClient(api)..token = 'crt_abc';
      var expired = 0;
      client.onSessionExpired = () => expired++;

      await expectLater(client.getData('/me'), throwsA(isA<AppFailure>()));
      expect(expired, 1);
    });

    test('query helpers drop empty values and send booleans as 1/0', () async {
      final api = FakeAdapter()..json('GET', '/me/organization/offers', 200, page([]));
      await fakeClient(api).getPage('/me/organization/offers', (j) => j, query: {'q': '  ', 'featured': true, 'category': null, 'page': 2});
      expect(api.requests.single.queryParameters, {'featured': 1, 'page': 2});
    });
  });
}
