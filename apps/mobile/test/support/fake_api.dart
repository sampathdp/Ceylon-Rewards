import 'dart:convert';
import 'dart:typed_data';

import 'package:ceylon_rewards/core/api/api_client.dart';
import 'package:dio/dio.dart';

typedef Handler = FakeResponse Function(RequestOptions request);

class FakeResponse {
  const FakeResponse(this.status, [this.body]);
  final int status;
  final Object? body;
}

/// Answers Dio requests from a table of `METHOD /path` handlers, and records every request,
/// so tests exercise the real ApiClient (envelope, errors, auth header) without a network.
class FakeAdapter implements HttpClientAdapter {
  final Map<String, Handler> routes = {};
  final List<RequestOptions> requests = [];
  bool offline = false;

  void on(String method, String path, Handler h) => routes['$method $path'] = h;
  void json(String method, String path, int status, [Object? body]) => on(method, path, (_) => FakeResponse(status, body));

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    requests.add(options);
    if (offline) {
      throw DioException.connectionError(requestOptions: options, reason: 'offline');
    }
    final path = options.uri.path.replaceFirst('/api/v1', '');
    final handler = routes['${options.method} $path'];
    final r = handler == null ? const FakeResponse(404, {'success': false, 'code': 'not_found', 'detail': 'Not found'}) : handler(options);
    final bytes = r.body == null ? Uint8List(0) : Uint8List.fromList(utf8.encode(jsonEncode(r.body)));
    return ResponseBody.fromBytes(
      bytes,
      r.status,
      headers: {
        Headers.contentTypeHeader: [r.status >= 400 ? 'application/problem+json' : 'application/json'],
      },
    );
  }

  @override
  void close({bool force = false}) {}

  RequestOptions? last(String method, String path) =>
      requests.lastWhere((r) => r.method == method && r.uri.path.endsWith(path), orElse: () => RequestOptions(path: '__none__'));
}

ApiClient fakeClient(FakeAdapter adapter) {
  final dio = Dio(BaseOptions(baseUrl: 'https://api.test/api/v1', headers: {'Accept': 'application/json'}))..httpClientAdapter = adapter;
  return ApiClient(dio: dio);
}

Map<String, dynamic> envelope(Object? data, [Map<String, dynamic>? meta]) => {'success': true, 'data': data, 'meta': ?meta};

const customerJson = {
  'id': '01JCUSTOMER0000000000000000',
  'type': 'customer',
  'email': 'nimal@example.test',
  'email_verified': true,
  'phone': '+94771234567',
  'first_name': 'Nimal',
  'last_name': 'Perera',
  'date_of_birth': null,
  'address_line': null,
  'district': null,
  'has_photo': false,
  'marketing_opt_in': false,
  'created_at': '2026-01-10T08:00:00Z',
};

Map<String, dynamic> membershipJson({String status = 'active', int days = 200, String number = 'CR-000123'}) => {
  'id': '01JMEMBERSHIP00000000000000',
  'membership_number': number,
  'status': status,
  'starts_at': '2026-06-01T00:00:00Z',
  'expires_at': '2027-06-01T00:00:00Z',
  'days_remaining': days,
  'plan': {'name': 'Gold', 'description': 'Member pricing across the network.'},
  'organization': {
    'name': 'Ceylon Rewards',
    'slug': 'ceylon-rewards',
    'is_platform': true,
    'primary_color': '#DFB74A',
    'secondary_color': '#060608',
    'logo_url': null,
  },
};

Map<String, dynamic> offerJson(String id, String title, {bool featured = false}) => {
  'id': id,
  'title': title,
  'summary': 'Summary of $title',
  'description': 'Full description of $title.',
  'cta_label': null,
  'cta_url': null,
  'is_featured': featured,
  'starts_at': '2026-12-01T00:00:00Z',
  'ends_at': '2027-01-31T00:00:00Z',
  'partner': {'slug': 'lotus-spa', 'name': 'Lotus Spa', 'cover': null, 'categories': []},
  'discount': {
    'id': 'd1',
    'title': 'Member discount',
    'description': null,
    'type': 'percentage',
    'percent': 15.0,
    'fixed': null,
    'benefit': null,
    'ends_at': null,
  },
};

Map<String, dynamic> page(List<Object> items, {int current = 1, int last = 1, Map<String, dynamic> extra = const {}}) => {
  'success': true,
  'data': items,
  'meta': {'current_page': current, 'last_page': last, 'total': items.length, ...extra},
};

/// Routes a signed-in customer's typical session needs, with sensible defaults.
void stubSignedInBackend(FakeAdapter api, {List<Map<String, dynamic>>? memberships, Map<String, dynamic>? card}) {
  final ms = memberships ?? [membershipJson()];
  api.json('GET', '/me', 200, envelope(customerJson));
  api.json('GET', '/me/memberships', 200, envelope(ms));
  api.json(
    'GET',
    '/me/card',
    200,
    envelope(
      card ??
          (ms.isEmpty
              ? null
              : {
                  'holder_name': 'Nimal Perera',
                  'membership_number': ms.first['membership_number'],
                  'plan': 'Gold',
                  'status': ms.first['status'],
                  'expires_at': '2027-06-01T00:00:00Z',
                  'qr_available': ms.first['status'] == 'active',
                  'organization': ms.first['organization'],
                }),
    ),
  );
  api.json('GET', '/me/organization', 200, envelope({'id': 'o1', 'slug': 'ceylon-rewards', 'name': 'Ceylon Rewards', 'is_platform': true}));
  api.json('GET', '/me/notifications', 200, page([], extra: {'unread_count': 0}));
  api.json('GET', '/me/organization/offers', 200, page([offerJson('01JOFFER1', 'Spa day', featured: true), offerJson('01JOFFER2', 'Coffee club')]));
  api.json('GET', '/me/organization/partners', 200, page([]));
  api.json('GET', '/public/categories', 200, envelope([]));
  api.json('DELETE', '/auth/tokens/current', 204);
}
