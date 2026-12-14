import '../../../core/utils/json.dart';

class AppNotification {
  const AppNotification({required this.id, required this.type, required this.subject, required this.body, required this.read, this.createdAt});
  final String id;
  final String type;
  final String subject;
  final String body;
  final bool read;
  final DateTime? createdAt;

  AppNotification copyWith({bool? read}) =>
      AppNotification(id: id, type: type, subject: subject, body: body, read: read ?? this.read, createdAt: createdAt);

  factory AppNotification.fromJson(Map<String, dynamic> j) => AppNotification(
    id: j['id'] as String? ?? '',
    type: j['type'] as String? ?? '',
    subject: j['subject'] as String? ?? '',
    body: j['body'] as String? ?? '',
    read: j['read'] == true,
    createdAt: parseDate(j['created_at']),
  );
}
