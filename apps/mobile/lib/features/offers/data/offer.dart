import '../../../core/utils/json.dart';
import '../../partners/data/partner.dart';

class OfferPartner {
  const OfferPartner({required this.slug, required this.name, this.cover, this.categories = const []});
  final String slug;
  final String name;
  final ImageRef? cover;
  final List<Category> categories;
}

/// A running partner offer (OfferPublicResource). The image is the partner's cover: offers have no image of their own yet.
class Offer {
  const Offer({
    required this.id,
    required this.title,
    this.summary,
    this.description,
    this.ctaLabel,
    this.ctaUrl,
    this.isFeatured = false,
    this.startsAt,
    this.endsAt,
    this.partner,
    this.discount,
  });

  final String id;
  final String title;
  final String? summary;
  final String? description;
  final String? ctaLabel;
  final String? ctaUrl;
  final bool isFeatured;
  final DateTime? startsAt;
  final DateTime? endsAt;
  final OfferPartner? partner;
  final Discount? discount;

  ImageRef? get image => partner?.cover;

  bool endsWithin(Duration d, {DateTime? now}) => endsAt != null && endsAt!.difference(now ?? DateTime.now()) <= d;

  factory Offer.fromJson(Map<String, dynamic> j) {
    final p = obj(j['partner']);
    return Offer(
      id: j['id'] as String? ?? '',
      title: j['title'] as String? ?? '',
      summary: str(j['summary']),
      description: str(j['description']),
      ctaLabel: str(j['cta_label']),
      ctaUrl: str(j['cta_url']),
      isFeatured: j['is_featured'] == true,
      startsAt: parseDate(j['starts_at']),
      endsAt: parseDate(j['ends_at']),
      partner: p == null
          ? null
          : OfferPartner(
              slug: p['slug'] as String? ?? '',
              name: p['name'] as String? ?? '',
              cover: ImageRef.fromJson(p['cover']),
              categories: objList(p['categories']).map(Category.fromJson).toList(),
            ),
      discount: obj(j['discount']) == null ? null : Discount.fromJson(obj(j['discount'])!),
    );
  }
}
