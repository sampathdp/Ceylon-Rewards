/// Tolerant JSON readers: the API is the authority, so a missing optional field never crashes a screen.
DateTime? parseDate(Object? v) => v is String ? DateTime.tryParse(v)?.toLocal() : null;

String? str(Object? v) => v is String && v.isNotEmpty ? v : null;

Map<String, dynamic>? obj(Object? v) => v is Map<String, dynamic> ? v : null;

List<Map<String, dynamic>> objList(Object? v) => v is List ? v.whereType<Map<String, dynamic>>().toList() : const [];
