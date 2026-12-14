import 'package:intl/intl.dart';

final _date = DateFormat('d MMM yyyy');
final _short = DateFormat('d MMM');
final _time = DateFormat('h:mm a');

String formatDate(DateTime? d) => d == null ? '—' : _date.format(d);
String formatShortDate(DateTime? d) => d == null ? '—' : _short.format(d);

/// "Just now", "3 h ago", "Yesterday", or a date.
String formatRelative(DateTime? d, {DateTime? now}) {
  if (d == null) return '';
  final n = now ?? DateTime.now();
  final diff = n.difference(d);
  if (diff.inMinutes < 1) return 'Just now';
  if (diff.inMinutes < 60) return '${diff.inMinutes} min ago';
  if (diff.inHours < 24 && n.day == d.day) return '${diff.inHours} h ago';
  if (diff.inDays < 2) return 'Yesterday, ${_time.format(d)}';
  if (diff.inDays < 7) return '${diff.inDays} days ago';
  return _date.format(d);
}

/// "Valid until 12 Jan 2027", "Ends in 3 days", "Ongoing".
String offerValidity(DateTime? endsAt, {DateTime? now}) {
  if (endsAt == null) return 'Ongoing';
  final n = now ?? DateTime.now();
  final days = endsAt.difference(n).inDays;
  if (days <= 0) return 'Ends today';
  if (days == 1) return 'Ends tomorrow';
  if (days <= 7) return 'Ends in $days days';
  return 'Valid until ${_date.format(endsAt)}';
}

String money(int minor, String currency) {
  final f = NumberFormat.currency(name: '$currency ', decimalDigits: minor % 100 == 0 ? 0 : 2);
  return f.format(minor / 100);
}
