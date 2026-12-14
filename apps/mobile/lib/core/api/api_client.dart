import 'dart:async';
import 'dart:io';

import 'package:dio/dio.dart';

import '../config/app_config.dart';
import '../errors/app_failure.dart';
import 'page.dart';

/// Thin wrapper over Dio for the Ceylon Rewards API.
///
/// - Sends the bearer token on every request when signed in (never in a URL or a log).
/// - Unwraps the `{"success": true, "data": ...}` envelope.
/// - Maps problem+json errors to [AppFailure] by `code` and status.
/// - Reports a 401 on an authenticated request through [onSessionExpired], so the app signs
///   out locally when the server has revoked or expired the token.
class ApiClient {
  ApiClient({Dio? dio, String? baseUrl})
    : _dio =
          dio ??
          Dio(
            BaseOptions(
              baseUrl: baseUrl ?? AppConfig.apiBaseUrl,
              connectTimeout: const Duration(seconds: 10),
              receiveTimeout: const Duration(seconds: 20),
              sendTimeout: const Duration(seconds: 20),
              headers: {'Accept': 'application/json'},
              responseType: ResponseType.json,
            ),
          );

  final Dio _dio;
  String? _token;
  void Function()? onSessionExpired;

  /// Called with `true` when a request fails for lack of network and `false` when one succeeds.
  void Function(bool offline)? onConnectivity;

  Dio get dio => _dio;

  set token(String? value) => _token = value;
  bool get hasToken => _token != null;

  Map<String, String> get authHeaders => _token == null ? const {} : {'Authorization': 'Bearer $_token'};

  Future<dynamic> getData(String path, {Map<String, dynamic>? query}) async {
    final body = await _send(() => _dio.get<dynamic>(path, queryParameters: _clean(query), options: _options()));
    return body is Map<String, dynamic> ? body['data'] : null;
  }

  Future<PageOf<T>> getPage<T>(String path, T Function(Map<String, dynamic>) item, {Map<String, dynamic>? query}) async =>
      PageOf.fromJson(await getBody(path, query: query), item);

  /// The whole response body (`data` plus `meta`), e.g. to cache a page exactly as received.
  Future<Map<String, dynamic>> getBody(String path, {Map<String, dynamic>? query}) async {
    final body = await _send(() => _dio.get<dynamic>(path, queryParameters: _clean(query), options: _options()));
    return body is Map<String, dynamic> ? body : const {};
  }

  Future<dynamic> post(String path, {Object? data}) async {
    final body = await _send(() => _dio.post<dynamic>(path, data: data, options: _options()));
    return body is Map<String, dynamic> ? body['data'] : null;
  }

  Future<dynamic> patch(String path, {Object? data}) async {
    final body = await _send(() => _dio.patch<dynamic>(path, data: data, options: _options()));
    return body is Map<String, dynamic> ? body['data'] : null;
  }

  Future<void> put(String path, {Object? data}) async {
    await _send(() => _dio.put<dynamic>(path, data: data, options: _options()));
  }

  Future<void> delete(String path) async {
    await _send(() => _dio.delete<dynamic>(path, options: _options()));
  }

  /// Raw bytes of a private file (the profile photo), fetched with the bearer token.
  Future<List<int>?> getBytes(String path) async {
    try {
      final r = await _dio.get<List<int>>(path, options: _options(responseType: ResponseType.bytes));
      return r.data;
    } on DioException catch (e) {
      if (e.response?.statusCode == 404) return null;
      throw _map(e);
    }
  }

  Options _options({ResponseType? responseType}) => Options(headers: authHeaders, responseType: responseType);

  Map<String, dynamic>? _clean(Map<String, dynamic>? q) {
    if (q == null) return null;
    final out = <String, dynamic>{};
    q.forEach((k, v) {
      if (v == null || (v is String && v.trim().isEmpty)) return;
      out[k] = v is bool ? (v ? 1 : 0) : v;
    });
    return out;
  }

  Future<dynamic> _send(Future<Response<dynamic>> Function() call) async {
    final hadToken = _token != null;
    try {
      final response = await call();
      onConnectivity?.call(false);
      return response.data;
    } on DioException catch (e) {
      final failure = _map(e);
      if (failure.isOffline) onConnectivity?.call(true);
      if (e.response != null) onConnectivity?.call(false);
      if (failure.kind == FailureKind.unauthenticated && hadToken) {
        onSessionExpired?.call();
      }
      throw failure;
    }
  }

  AppFailure _map(DioException e) {
    switch (e.type) {
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.sendTimeout:
      case DioExceptionType.receiveTimeout:
        return const AppFailure(FailureKind.timeout);
      case DioExceptionType.connectionError:
        return const AppFailure(FailureKind.network);
      case DioExceptionType.unknown:
        if (e.error is SocketException || e.error is HandshakeException) {
          return const AppFailure(FailureKind.network);
        }
        break;
      default:
        break;
    }
    return failureFromResponse(e.response?.statusCode, e.response?.data, e.response?.headers.value('retry-after'));
  }

  static AppFailure failureFromResponse(int? status, dynamic body, String? retryAfterHeader) {
    final map = body is Map<String, dynamic> ? body : const <String, dynamic>{};
    final code = map['code'] as String?;
    final detail = map['detail'] as String?;
    final errors = <String, List<String>>{};
    if (map['errors'] is Map) {
      (map['errors'] as Map).forEach((k, v) {
        errors['$k'] = (v is List ? v : [v]).map((e) => '$e').toList();
      });
    }
    final retry = int.tryParse(retryAfterHeader ?? '');

    switch (status) {
      case 401:
        if (code == 'invalid_credentials' || code == 'invalid_otp') {
          return AppFailure(FailureKind.invalidCredentials, code: code, detail: detail);
        }
        return AppFailure(FailureKind.unauthenticated, code: code, detail: detail);
      case 403:
        return AppFailure(FailureKind.forbidden, code: code, detail: detail);
      case 404:
        return AppFailure(FailureKind.notFound, code: code, detail: detail);
      case 409:
        return AppFailure(FailureKind.conflict, code: code, detail: detail);
      case 422:
        return AppFailure(FailureKind.validation, code: code, detail: detail, fieldErrors: errors);
      case 429:
        return AppFailure(
          FailureKind.rateLimited,
          code: code,
          detail: detail,
          retryAfter: retry == null ? null : Duration(seconds: retry),
        );
    }
    if (status != null && status >= 500) {
      return AppFailure(FailureKind.server, code: code, detail: detail);
    }
    return AppFailure(FailureKind.unknown, code: code, detail: detail);
  }
}
