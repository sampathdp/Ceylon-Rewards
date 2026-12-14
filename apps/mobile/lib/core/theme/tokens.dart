import 'package:flutter/material.dart';

/// Ceylon Rewards design tokens. Every colour, size and radius used by a widget comes from here
/// (see docs/MOBILE_APP_ARCHITECTURE.md §Design system). Brand gold matches the website (#DFB74A).
abstract final class CrColors {
  // Ink: deep navy, near black.
  static const ink = Color(0xFF0B0E17);
  static const inkSoft = Color(0xFF131826);
  static const inkRaised = Color(0xFF1B2132);
  static const inkLine = Color(0xFF272E42);

  // Ivory: warm light surfaces.
  static const paper = Color(0xFFFBF8F2);
  static const ivory = Color(0xFFF4EEE2);
  static const ivoryDeep = Color(0xFFE9E0CE);
  static const ivoryLine = Color(0xFFE2D8C4);

  // Champagne gold, used sparingly: accents, active states, the card.
  static const gold = Color(0xFFDFB74A);
  static const champagne = Color(0xFFCDB077);
  static const goldDeep = Color(0xFF8E6C1C);
  static const goldMist = Color(0x1FDFB74A);

  // Text.
  static const textOnLight = Color(0xFF151A26);
  static const mutedOnLight = Color(0xFF5E6474);
  static const textOnDark = Color(0xFFF4EEE2);
  static const mutedOnDark = Color(0xFF9AA0AE);

  // Status.
  static const success = Color(0xFF2F7D5B);
  static const warning = Color(0xFFB7791F);
  static const danger = Color(0xFFB0443A);
  static const info = Color(0xFF4767A0);
}

abstract final class CrSpace {
  static const xxs = 4.0;
  static const xs = 8.0;
  static const sm = 12.0;
  static const md = 16.0;
  static const lg = 20.0;
  static const xl = 24.0;
  static const xxl = 32.0;
  static const xxxl = 48.0;

  /// Horizontal page gutter.
  static const page = 20.0;
}

abstract final class CrRadius {
  static const sm = 8.0;
  static const md = 14.0;
  static const lg = 20.0;
  static const xl = 28.0;
  static const pill = 999.0;

  static BorderRadius all(double r) => BorderRadius.circular(r);
}

abstract final class CrShadow {
  /// The only elevation in the app: a soft, low shadow for floating surfaces.
  static const soft = [BoxShadow(color: Color(0x14000000), blurRadius: 24, offset: Offset(0, 8))];
  static const card = [BoxShadow(color: Color(0x33000000), blurRadius: 30, offset: Offset(0, 14))];
}

abstract final class CrFonts {
  static const display = 'CormorantGaramond';
  static const body = 'Manrope';
}

abstract final class CrMotion {
  static const fast = Duration(milliseconds: 160);
  static const base = Duration(milliseconds: 260);
  static const slow = Duration(milliseconds: 420);
  static const curve = Curves.easeOutCubic;
}

/// Minimum tap target (Material and Apple HIG).
const double kMinTapTarget = 48;
