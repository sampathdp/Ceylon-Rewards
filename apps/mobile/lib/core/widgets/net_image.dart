import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';

import '../theme/app_theme.dart';
import '../theme/tokens.dart';

/// A network image with disk caching, a quiet placeholder and a branded fallback (the name's
/// initial on an ink-to-navy field) when there is no image or it fails to load.
class NetImage extends StatelessWidget {
  const NetImage({super.key, required this.url, required this.fallbackText, this.fit = BoxFit.cover, this.semanticLabel});
  final String? url;
  final String fallbackText;
  final BoxFit fit;
  final String? semanticLabel;

  @override
  Widget build(BuildContext context) {
    final fallback = _Fallback(text: fallbackText);
    if (url == null) return fallback;
    return Semantics(
      image: semanticLabel != null,
      label: semanticLabel,
      excludeSemantics: true,
      child: CachedNetworkImage(
        imageUrl: url!,
        fit: fit,
        fadeInDuration: CrMotion.fast,
        placeholder: (_, _) => ColoredBox(color: context.colors.surfaceContainer),
        errorWidget: (_, _, _) => fallback,
      ),
    );
  }
}

class _Fallback extends StatelessWidget {
  const _Fallback({required this.text});
  final String text;

  @override
  Widget build(BuildContext context) {
    final initial = text.trim().isEmpty ? '·' : text.trim()[0].toUpperCase();
    return DecoratedBox(
      decoration: const BoxDecoration(
        gradient: LinearGradient(begin: Alignment.topLeft, end: Alignment.bottomRight, colors: [CrColors.inkRaised, CrColors.ink]),
      ),
      child: Center(
        child: ExcludeSemantics(
          child: Text(
            initial,
            style: const TextStyle(fontFamily: CrFonts.display, fontSize: 40, fontWeight: FontWeight.w600, color: CrColors.champagne),
          ),
        ),
      ),
    );
  }
}
