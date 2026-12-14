import 'dart:ui';

import '../../../core/utils/json.dart';

/// Branding the API permits the app to use for an organization (MyOrganizationController::summary,
/// MyMembershipResource::ownerView). Colours are validated hex from the admin branding form.
class OrganizationBrand {
  const OrganizationBrand({required this.name, this.slug, this.isPlatform = true, this.primaryColor, this.secondaryColor, this.logoUrl});

  final String name;
  final String? slug;
  final bool isPlatform;
  final Color? primaryColor;
  final Color? secondaryColor;
  final String? logoUrl;

  static OrganizationBrand? fromJson(Map<String, dynamic>? j) {
    if (j == null) return null;
    return OrganizationBrand(
      name: str(j['name']) ?? 'Ceylon Rewards',
      slug: str(j['slug']),
      isPlatform: j['is_platform'] == true,
      primaryColor: parseHexColor(j['primary_color']),
      secondaryColor: parseHexColor(j['secondary_color']),
      logoUrl: str(j['logo_url']),
    );
  }
}

Color? parseHexColor(Object? v) {
  if (v is! String) return null;
  final hex = v.replaceFirst('#', '');
  if (!RegExp(r'^[0-9a-fA-F]{6}$').hasMatch(hex)) return null;
  return Color(int.parse('FF$hex', radix: 16));
}
