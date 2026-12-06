import 'package:material_ui/material_ui.dart';
import 'package:google_fonts/google_fonts.dart';

import 'app_colors.dart';

/// Builds the Modern-Noble theme (see docs/design/design-system).
class AppTheme {
  const AppTheme._();

  static ThemeData light() => _build(AppColors.light);
  static ThemeData dark() => _build(AppColors.dark);

  static TextStyle _style(
    Color color,
    double size,
    FontWeight weight,
    double lineHeight,
    double letterSpacing,
  ) {
    return GoogleFonts.plusJakartaSans(
      color: color,
      fontSize: size,
      fontWeight: weight,
      height: lineHeight / size,
      letterSpacing: letterSpacing,
    );
  }

  static ThemeData _build(ColorScheme scheme) {
    final c = scheme.onSurface;

    final textTheme = TextTheme(
      displayMedium: _style(c, 30, FontWeight.w800, 36, -0.35), // display-lg-mobile
      headlineLarge: _style(c, 28, FontWeight.w700, 36, -0.25),
      headlineMedium: _style(c, 22, FontWeight.w700, 28, 0),
      titleLarge: _style(c, 18, FontWeight.w700, 26, 0),
      titleMedium: _style(c, 16, FontWeight.w600, 24, 0),
      bodyLarge: _style(c, 16, FontWeight.w400, 24, 0),
      bodyMedium: _style(c, 14, FontWeight.w400, 20, 0.1),
      labelLarge: _style(c, 14, FontWeight.w600, 20, 0.1),
      labelMedium: _style(c, 12, FontWeight.w600, 16, 0.25),
    );

    OutlineInputBorder border(Color color, [double width = 1]) {
      return OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: color, width: width),
      );
    }

    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      scaffoldBackgroundColor: scheme.surface,
      textTheme: textTheme,
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: scheme.brightness == Brightness.light
            ? scheme.surface
            : scheme.surfaceContainer,
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        border: border(scheme.outlineVariant),
        enabledBorder: border(scheme.outlineVariant),
        focusedBorder: border(scheme.primary, 2),
        errorBorder: border(scheme.error),
        focusedErrorBorder: border(scheme.error, 2),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          minimumSize: const Size.fromHeight(48),
          shape: const StadiumBorder(),
          textStyle: textTheme.labelLarge,
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          minimumSize: const Size(44, 44),
          textStyle: textTheme.labelMedium,
        ),
      ),
      cardTheme: CardThemeData(
        color: scheme.surfaceContainerLowest,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: BorderSide(color: scheme.outlineVariant),
        ),
      ),
    );
  }
}