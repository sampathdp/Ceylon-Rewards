import '../../../core/utils/json.dart';
import '../../memberships/data/membership.dart';
import '../../organization/data/organization.dart';

/// What the card face may show (MyCardController::show): no email, phone, address or card number.
class CardFace {
  const CardFace({
    required this.holderName,
    required this.membershipNumber,
    required this.status,
    required this.qrAvailable,
    this.plan,
    this.expiresAt,
    this.organization,
  });

  final String holderName;
  final String membershipNumber;
  final MembershipStatus status;
  final bool qrAvailable;
  final String? plan;
  final DateTime? expiresAt;
  final OrganizationBrand? organization;

  factory CardFace.fromJson(Map<String, dynamic> j) => CardFace(
    holderName: j['holder_name'] as String? ?? '',
    membershipNumber: j['membership_number'] as String? ?? '',
    status: MembershipStatus.parse(j['status']),
    qrAvailable: j['qr_available'] == true,
    plan: str(j['plan']),
    expiresAt: parseDate(j['expires_at']),
    organization: OrganizationBrand.fromJson(obj(j['organization'])),
  );
}
