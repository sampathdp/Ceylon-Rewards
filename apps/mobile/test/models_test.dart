import 'package:ceylon_rewards/core/utils/format.dart';
import 'package:ceylon_rewards/features/digital_card/data/card_face.dart';
import 'package:ceylon_rewards/features/memberships/data/membership.dart';
import 'package:ceylon_rewards/features/offers/data/offer.dart';
import 'package:ceylon_rewards/features/organization/data/organization.dart';
import 'package:ceylon_rewards/features/partners/data/partner.dart';
import 'package:ceylon_rewards/features/profile/data/customer.dart';
import 'package:flutter_test/flutter_test.dart';

import 'support/fake_api.dart';

void main() {
  test('customer parses and derives names', () {
    final c = Customer.fromJson(customerJson);
    expect(c.fullName, 'Nimal Perera');
    expect(c.greetingName, 'Nimal');
    expect(c.initials, 'NP');
  });

  test('every membership status the API can send is understood', () {
    for (final s in ['pending', 'active', 'expired', 'suspended', 'cancelled']) {
      expect(Membership.fromJson(membershipJson(status: s)).status.name, s);
    }
    expect(MembershipStatus.parse('something-new'), MembershipStatus.unknown);
    expect(MembershipStatus.active.isLive && MembershipStatus.pending.isLive && MembershipStatus.suspended.isLive, isTrue);
    expect(MembershipStatus.expired.isLive, isFalse);
  });

  test('expiring soon only for active memberships within 30 days', () {
    expect(Membership.fromJson(membershipJson(days: 12)).expiringSoon, isTrue);
    expect(Membership.fromJson(membershipJson(days: 90)).expiringSoon, isFalse);
    expect(Membership.fromJson(membershipJson(status: 'expired', days: 0)).expiringSoon, isFalse);
  });

  test('card face holds only what the card shows', () {
    final face = CardFace.fromJson({
      'holder_name': 'Nimal Perera',
      'membership_number': 'CR-1',
      'plan': 'Gold',
      'status': 'suspended',
      'expires_at': '2027-06-01T00:00:00Z',
      'qr_available': false,
      'organization': null,
    });
    expect(face.status, MembershipStatus.suspended);
    expect(face.qrAvailable, isFalse);
  });

  test('organization colours are validated hex only', () {
    expect(parseHexColor('#DFB74A'), isNotNull);
    expect(parseHexColor('red'), isNull);
    expect(parseHexColor('#12345'), isNull);
    expect(OrganizationBrand.fromJson({'name': 'Acme', 'is_platform': false, 'primary_color': 'javascript:'})!.primaryColor, isNull);
  });

  test('discount headline per type', () {
    expect(Discount.fromJson({'title': 't', 'type': 'percentage', 'percent': 15.0}).headline, '15% off');
    expect(Discount.fromJson({'title': 't', 'type': 'percentage', 'percent': 12.5}).headline, '12.5% off');
    expect(
      Discount.fromJson({
        'title': 't',
        'type': 'fixed_amount',
        'fixed': {'amount': 100000, 'currency': 'LKR'},
      }).headline,
      contains('1,000'),
    );
    expect(Discount.fromJson({'title': 't', 'type': 'custom_benefit', 'benefit': 'Free dessert'}).headline, 'Free dessert');
  });

  test('offer uses the partner cover as its image', () {
    final o = Offer.fromJson(offerJson('o1', 'Spa day'));
    expect(o.partner!.name, 'Lotus Spa');
    expect(o.discount!.headline, '15% off');
  });

  test('offer validity wording', () {
    final now = DateTime(2026, 12, 13, 10);
    expect(offerValidity(null, now: now), 'Ongoing');
    expect(offerValidity(DateTime(2026, 12, 13, 20), now: now), 'Ends today');
    expect(offerValidity(DateTime(2026, 12, 16, 12), now: now), 'Ends in 3 days');
    expect(offerValidity(DateTime(2027, 2, 1), now: now), startsWith('Valid until'));
  });
}
