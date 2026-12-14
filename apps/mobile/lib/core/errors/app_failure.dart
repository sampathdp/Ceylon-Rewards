/// Every failure the UI can show, decided from the API's RFC 9457 problem+json `code` and the
/// HTTP status. Screens branch on [kind] and [code], never on message text.
enum FailureKind { network, timeout, unauthenticated, invalidCredentials, validation, notFound, conflict, forbidden, rateLimited, server, unknown }

class AppFailure implements Exception {
  const AppFailure(this.kind, {this.code, this.detail, this.fieldErrors = const {}, this.retryAfter});

  final FailureKind kind;

  /// The API's machine-readable problem code, e.g. `membership_not_active`.
  final String? code;

  /// The API's human-readable detail. Safe to show: the API never puts secrets in it.
  final String? detail;
  final Map<String, List<String>> fieldErrors;
  final Duration? retryAfter;

  bool get isOffline => kind == FailureKind.network || kind == FailureKind.timeout;

  /// A short message suitable for a snackbar or an error panel.
  String get message {
    switch (kind) {
      case FailureKind.network:
        return 'You appear to be offline. Check your connection and try again.';
      case FailureKind.timeout:
        return 'The server took too long to respond. Please try again.';
      case FailureKind.unauthenticated:
        return 'Your session has ended. Please sign in again.';
      case FailureKind.invalidCredentials:
        return detail ?? 'The details you entered are incorrect.';
      case FailureKind.rateLimited:
        final seconds = retryAfter?.inSeconds;
        return seconds != null && seconds > 0
            ? 'Too many attempts. Try again in ${_humanSeconds(seconds)}.'
            : 'Too many attempts. Please wait a moment and try again.';
      case FailureKind.validation:
        final first = fieldErrors.values.expand((e) => e).cast<String?>().firstWhere((_) => true, orElse: () => null);
        return first ?? detail ?? 'Please check the highlighted fields.';
      case FailureKind.notFound:
        return detail ?? 'This item is no longer available.';
      case FailureKind.conflict:
      case FailureKind.forbidden:
        return detail ?? 'This action is not available right now.';
      case FailureKind.server:
        return 'Something went wrong on our side. Please try again shortly.';
      case FailureKind.unknown:
        return 'Something went wrong. Please try again.';
    }
  }

  static String _humanSeconds(int s) => s < 90 ? '$s seconds' : '${(s / 60).ceil()} minutes';

  @override
  String toString() => 'AppFailure($kind, code: $code)';
}
