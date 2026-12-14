import '../../../core/utils/json.dart';
import '../../organization/data/organization.dart';

/// Effective membership status as the API reports it (MembershipStatus).
enum MembershipStatus {
  pending,
  active,
  expired,
  suspended,
  cancelled,
  unknown;

  static MembershipStatus parse(Object? v) => MembershipStatus.values.firstWhere((s) => s.name == v, orElse: () => MembershipStatus.unknown);

  String get label => switch (this) {
    MembershipStatus.pending => 'Pending',
    MembershipStatus.active => 'Active',
    MembershipStatus.expired => 'Expired',
    MembershipStatus.suspended => 'Suspended',
    MembershipStatus.cancelled => 'Cancelled',
    MembershipStatus.unknown => 'Unknown',
  };

  bool get isLive => this == MembershipStatus.active || this == MembershipStatus.pending || this == MembershipStatus.suspended;
}

class Membership {
  const Membership({
    required this.id,
    required this.membershipNumber,
    required this.status,
    this.startsAt,
    this.expiresAt,
    this.daysRemaining = 0,
    this.planName,
    this.planDescription,
    this.organization,
  });

  final String id;
  final String membershipNumber;
  final MembershipStatus status;
  final DateTime? startsAt;
  final DateTime? expiresAt;
  final int daysRemaining;
  final String? planName;
  final String? planDescription;
  final OrganizationBrand? organization;

  bool get expiringSoon => status == MembershipStatus.active && daysRemaining <= 30;

  factory Membership.fromJson(Map<String, dynamic> j) => Membership(
    id: j['id'] as String? ?? '',
    membershipNumber: j['membership_number'] as String? ?? '',
    status: MembershipStatus.parse(j['status']),
    startsAt: parseDate(j['starts_at']),
    expiresAt: parseDate(j['expires_at']),
    daysRemaining: (j['days_remaining'] as num?)?.toInt() ?? 0,
    planName: str(obj(j['plan'])?['name']),
    planDescription: str(obj(j['plan'])?['description']),
    organization: OrganizationBrand.fromJson(obj(j['organization'])),
  );
}
