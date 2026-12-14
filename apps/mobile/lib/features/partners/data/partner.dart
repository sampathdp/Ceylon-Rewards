import '../../../core/utils/json.dart';
import '../../../core/utils/format.dart';

class ImageRef {
  const ImageRef({required this.url, this.width, this.height, this.alt});
  final String url;
  final int? width;
  final int? height;
  final String? alt;

  static ImageRef? fromJson(Object? v) {
    final j = obj(v);
    final url = str(j?['url']);
    if (j == null || url == null) return null;
    return ImageRef(url: url, width: (j['width'] as num?)?.toInt(), height: (j['height'] as num?)?.toInt(), alt: str(j['alt']));
  }
}

class Category {
  const Category({required this.slug, required this.name, this.isPrimary = false, this.partnersCount});
  final String slug;
  final String name;
  final bool isPrimary;
  final int? partnersCount;

  factory Category.fromJson(Map<String, dynamic> j) => Category(
    slug: j['slug'] as String? ?? '',
    name: j['name'] as String? ?? '',
    isPrimary: j['is_primary'] == true,
    partnersCount: (j['partners_count'] as num?)?.toInt(),
  );
}

/// A member benefit (PublicDiscountResource).
class Discount {
  const Discount({
    required this.title,
    required this.type,
    this.description,
    this.percent,
    this.fixedMinor,
    this.currency,
    this.benefit,
    this.endsAt,
  });
  final String title;
  final String type;
  final String? description;
  final double? percent;
  final int? fixedMinor;
  final String? currency;
  final String? benefit;
  final DateTime? endsAt;

  /// "15% off", "LKR 1,000 off", or the custom benefit text.
  String get headline {
    if (percent != null) {
      final p = percent!;
      return '${p == p.roundToDouble() ? p.toInt() : p}% off';
    }
    if (fixedMinor != null && currency != null) return '${money(fixedMinor!, currency!)} off';
    return benefit ?? title;
  }

  factory Discount.fromJson(Map<String, dynamic> j) => Discount(
    title: j['title'] as String? ?? '',
    type: j['type'] as String? ?? '',
    description: str(j['description']),
    percent: (j['percent'] as num?)?.toDouble(),
    fixedMinor: (obj(j['fixed'])?['amount'] as num?)?.toInt(),
    currency: str(obj(j['fixed'])?['currency']),
    benefit: str(j['benefit']),
    endsAt: parseDate(j['ends_at']),
  );
}

class OpeningHours {
  const OpeningHours(this.weekday, this.opens, this.closes);
  final int weekday;
  final String opens;
  final String closes;
}

class PartnerLocation {
  const PartnerLocation({
    required this.name,
    this.addressLine,
    this.city,
    this.district,
    this.phone,
    this.latitude,
    this.longitude,
    this.isPrimary = false,
    this.hours = const [],
  });
  final String name;
  final String? addressLine;
  final String? city;
  final String? district;
  final String? phone;
  final double? latitude;
  final double? longitude;
  final bool isPrimary;
  final List<OpeningHours> hours;

  String get address => [addressLine, city, district].whereType<String>().where((s) => s.isNotEmpty).join(', ');

  factory PartnerLocation.fromJson(Map<String, dynamic> j) => PartnerLocation(
    name: j['name'] as String? ?? '',
    addressLine: str(j['address_line']),
    city: str(j['city']),
    district: str(obj(j['district'])?['name']),
    phone: str(j['phone']),
    latitude: double.tryParse('${j['latitude']}'),
    longitude: double.tryParse('${j['longitude']}'),
    isPrimary: j['is_primary'] == true,
    hours: objList(j['hours']).map((h) => OpeningHours((h['weekday'] as num?)?.toInt() ?? 0, '${h['opens_at']}', '${h['closes_at']}')).toList(),
  );
}

class Partner {
  const Partner({
    required this.id,
    required this.slug,
    required this.name,
    this.description,
    this.websiteUrl,
    this.isFeatured = false,
    this.logo,
    this.cover,
    this.categories = const [],
    this.discounts = const [],
    this.locations = const [],
  });

  final String id;
  final String slug;
  final String name;
  final String? description;
  final String? websiteUrl;
  final bool isFeatured;
  final ImageRef? logo;
  final ImageRef? cover;
  final List<Category> categories;
  final List<Discount> discounts;
  final List<PartnerLocation> locations;

  String? get primaryCategory => categories.isEmpty ? null : categories.first.name;
  Discount? get bestDiscount => discounts.isEmpty ? null : discounts.first;

  factory Partner.fromJson(Map<String, dynamic> j) => Partner(
    id: j['id'] as String? ?? '',
    slug: j['slug'] as String? ?? '',
    name: j['name'] as String? ?? '',
    description: str(j['description']),
    websiteUrl: str(j['website_url']),
    isFeatured: j['is_featured'] == true,
    logo: ImageRef.fromJson(j['logo']),
    cover: ImageRef.fromJson(j['cover']),
    categories: objList(j['categories']).map(Category.fromJson).toList(),
    discounts: objList(j['discounts']).map(Discount.fromJson).toList(),
    locations: objList(j['locations']).map(PartnerLocation.fromJson).toList(),
  );
}
