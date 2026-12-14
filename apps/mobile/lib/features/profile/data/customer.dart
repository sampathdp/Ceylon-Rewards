import '../../../core/utils/json.dart';

/// The signed-in customer's own account (CustomerResource). No internal ids or status internals.
class Customer {
  const Customer({
    required this.id,
    required this.email,
    this.emailVerified = false,
    this.phone,
    this.firstName,
    this.lastName,
    this.dateOfBirth,
    this.addressLine,
    this.district,
    this.hasPhoto = false,
    this.marketingOptIn = false,
    this.createdAt,
  });

  final String id;
  final String email;
  final bool emailVerified;
  final String? phone;
  final String? firstName;
  final String? lastName;
  final String? dateOfBirth;
  final String? addressLine;
  final String? district;
  final bool hasPhoto;
  final bool marketingOptIn;
  final DateTime? createdAt;

  String get fullName => [firstName, lastName].whereType<String>().join(' ').trim();
  String get greetingName => firstName ?? (fullName.isEmpty ? 'Member' : fullName);
  String get initials {
    final parts = [firstName, lastName].whereType<String>().where((s) => s.isNotEmpty).toList();
    if (parts.isEmpty) return email.isNotEmpty ? email[0].toUpperCase() : '?';
    return parts.map((p) => p[0].toUpperCase()).take(2).join();
  }

  factory Customer.fromJson(Map<String, dynamic> j) => Customer(
    id: j['id'] as String? ?? '',
    email: j['email'] as String? ?? '',
    emailVerified: j['email_verified'] == true,
    phone: str(j['phone']),
    firstName: str(j['first_name']),
    lastName: str(j['last_name']),
    dateOfBirth: str(j['date_of_birth']),
    addressLine: str(j['address_line']),
    district: str(j['district']),
    hasPhoto: j['has_photo'] == true,
    marketingOptIn: j['marketing_opt_in'] == true,
    createdAt: parseDate(j['created_at']),
  );
}
