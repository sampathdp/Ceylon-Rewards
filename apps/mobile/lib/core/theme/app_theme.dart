import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'tokens.dart';

/// Light ("Ivory") and dark ("Ink") themes built from the tokens.
abstract final class AppTheme {
  static ThemeData light() => _build(
    brightness: Brightness.light,
    background: CrColors.paper,
    surface: Colors.white,
    surfaceAlt: CrColors.ivory,
    line: CrColors.ivoryLine,
    text: CrColors.textOnLight,
    muted: CrColors.mutedOnLight,
    primary: CrColors.ink,
    onPrimary: CrColors.textOnDark,
    accent: CrColors.goldDeep,
  );

  static ThemeData dark() => _build(
    brightness: Brightness.dark,
    background: CrColors.ink,
    surface: CrColors.inkSoft,
    surfaceAlt: CrColors.inkRaised,
    line: CrColors.inkLine,
    text: CrColors.textOnDark,
    muted: CrColors.mutedOnDark,
    primary: CrColors.gold,
    onPrimary: CrColors.ink,
    accent: CrColors.gold,
  );

  static ThemeData _build({
    required Brightness brightness,
    required Color background,
    required Color surface,
    required Color surfaceAlt,
    required Color line,
    required Color text,
    required Color muted,
    required Color primary,
    required Color onPrimary,
    required Color accent,
  }) {
    final scheme = ColorScheme(
      brightness: brightness,
      primary: primary,
      onPrimary: onPrimary,
      secondary: accent,
      onSecondary: brightness == Brightness.dark ? CrColors.ink : Colors.white,
      tertiary: CrColors.champagne,
      onTertiary: CrColors.ink,
      error: CrColors.danger,
      onError: Colors.white,
      surface: surface,
      onSurface: text,
      onSurfaceVariant: muted,
      surfaceContainerLowest: background,
      surfaceContainerLow: surface,
      surfaceContainer: surfaceAlt,
      surfaceContainerHigh: surfaceAlt,
      surfaceContainerHighest: surfaceAlt,
      outline: line,
      outlineVariant: line,
      shadow: Colors.black,
      inverseSurface: brightness == Brightness.dark ? CrColors.ivory : CrColors.ink,
      onInverseSurface: brightness == Brightness.dark ? CrColors.ink : CrColors.ivory,
    );

    TextStyle body(double size, FontWeight w, {double height = 1.45, Color? color, double spacing = 0}) =>
        TextStyle(fontFamily: CrFonts.body, fontSize: size, fontWeight: w, height: height, color: color ?? text, letterSpacing: spacing);
    TextStyle display(double size, {FontWeight w = FontWeight.w600, double height = 1.1}) =>
        TextStyle(fontFamily: CrFonts.display, fontSize: size, fontWeight: w, height: height, color: text, letterSpacing: -0.2);

    final textTheme = TextTheme(
      displayLarge: display(44),
      displayMedium: display(36),
      displaySmall: display(30),
      headlineLarge: display(28),
      headlineMedium: display(25),
      headlineSmall: display(22),
      titleLarge: body(18, FontWeight.w700, height: 1.3),
      titleMedium: body(16, FontWeight.w600, height: 1.35),
      titleSmall: body(14, FontWeight.w600, height: 1.35),
      bodyLarge: body(16, FontWeight.w400),
      bodyMedium: body(14, FontWeight.w400),
      bodySmall: body(12.5, FontWeight.w400, color: muted),
      labelLarge: body(15, FontWeight.w600, height: 1.2, spacing: 0.2),
      labelMedium: body(13, FontWeight.w600, height: 1.2, spacing: 0.2),
      labelSmall: body(11, FontWeight.w700, height: 1.2, spacing: 1.1, color: muted),
    );

    final fieldBorder = OutlineInputBorder(
      borderRadius: CrRadius.all(CrRadius.md),
      borderSide: BorderSide(color: line),
    );

    return ThemeData(
      useMaterial3: true,
      brightness: brightness,
      colorScheme: scheme,
      fontFamily: CrFonts.body,
      textTheme: textTheme,
      scaffoldBackgroundColor: background,
      canvasColor: background,
      splashFactory: InkSparkle.splashFactory,
      dividerTheme: DividerThemeData(color: line, thickness: 1, space: 1),
      appBarTheme: AppBarTheme(
        backgroundColor: background,
        foregroundColor: text,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        titleTextStyle: body(17, FontWeight.w700, color: text),
        systemOverlayStyle: brightness == Brightness.dark ? SystemUiOverlayStyle.light : SystemUiOverlayStyle.dark,
      ),
      cardTheme: CardThemeData(
        color: surface,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: CrRadius.all(CrRadius.lg),
          side: BorderSide(color: line),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: primary,
          foregroundColor: onPrimary,
          disabledBackgroundColor: line,
          minimumSize: const Size(64, 52),
          padding: const EdgeInsets.symmetric(horizontal: CrSpace.xl),
          shape: RoundedRectangleBorder(borderRadius: CrRadius.all(CrRadius.md)),
          textStyle: textTheme.labelLarge,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: text,
          minimumSize: const Size(64, 52),
          side: BorderSide(color: line),
          padding: const EdgeInsets.symmetric(horizontal: CrSpace.xl),
          shape: RoundedRectangleBorder(borderRadius: CrRadius.all(CrRadius.md)),
          textStyle: textTheme.labelLarge,
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(foregroundColor: accent, minimumSize: const Size(48, kMinTapTarget), textStyle: textTheme.labelLarge),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: surface,
        contentPadding: const EdgeInsets.symmetric(horizontal: CrSpace.md, vertical: CrSpace.md),
        border: fieldBorder,
        enabledBorder: fieldBorder,
        focusedBorder: fieldBorder.copyWith(borderSide: BorderSide(color: accent, width: 1.6)),
        errorBorder: fieldBorder.copyWith(borderSide: const BorderSide(color: CrColors.danger)),
        focusedErrorBorder: fieldBorder.copyWith(borderSide: const BorderSide(color: CrColors.danger, width: 1.6)),
        labelStyle: body(14, FontWeight.w500, color: muted),
        floatingLabelStyle: body(14, FontWeight.w600, color: accent),
        hintStyle: body(14, FontWeight.w400, color: muted),
      ),
      chipTheme: ChipThemeData(
        backgroundColor: surface,
        selectedColor: primary,
        side: BorderSide(color: line),
        shape: RoundedRectangleBorder(borderRadius: CrRadius.all(CrRadius.pill)),
        labelStyle: body(13, FontWeight.w600),
        secondaryLabelStyle: body(13, FontWeight.w600, color: onPrimary),
        checkmarkColor: onPrimary,
        padding: const EdgeInsets.symmetric(horizontal: CrSpace.xs, vertical: CrSpace.xxs),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: surface,
        indicatorColor: brightness == Brightness.dark ? CrColors.goldMist : CrColors.ivoryDeep,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        height: 68,
        labelTextStyle: WidgetStateProperty.resolveWith(
          (s) => body(
            11.5,
            s.contains(WidgetState.selected) ? FontWeight.w700 : FontWeight.w500,
            color: s.contains(WidgetState.selected) ? text : muted,
            height: 1.1,
          ),
        ),
        iconTheme: WidgetStateProperty.resolveWith((s) => IconThemeData(size: 24, color: s.contains(WidgetState.selected) ? accent : muted)),
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: scheme.inverseSurface,
        contentTextStyle: body(14, FontWeight.w500, color: scheme.onInverseSurface),
        shape: RoundedRectangleBorder(borderRadius: CrRadius.all(CrRadius.md)),
      ),
      bottomSheetTheme: BottomSheetThemeData(
        backgroundColor: surface,
        surfaceTintColor: Colors.transparent,
        shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(CrRadius.xl))),
        showDragHandle: true,
      ),
      listTileTheme: ListTileThemeData(
        contentPadding: const EdgeInsets.symmetric(horizontal: CrSpace.md),
        iconColor: muted,
        titleTextStyle: textTheme.titleSmall,
        subtitleTextStyle: textTheme.bodySmall,
        minVerticalPadding: CrSpace.sm,
      ),
      progressIndicatorTheme: ProgressIndicatorThemeData(color: accent),
      switchTheme: SwitchThemeData(
        thumbColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? onPrimary : muted),
        trackColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? primary : line),
        trackOutlineColor: WidgetStateProperty.all(Colors.transparent),
      ),
      pageTransitionsTheme: const PageTransitionsTheme(
        builders: {TargetPlatform.android: PredictiveBackPageTransitionsBuilder(), TargetPlatform.iOS: CupertinoPageTransitionsBuilder()},
      ),
    );
  }
}

extension CrThemeX on BuildContext {
  ThemeData get theme => Theme.of(this);
  ColorScheme get colors => Theme.of(this).colorScheme;
  TextTheme get text => Theme.of(this).textTheme;
  bool get isDark => Theme.of(this).brightness == Brightness.dark;
}
