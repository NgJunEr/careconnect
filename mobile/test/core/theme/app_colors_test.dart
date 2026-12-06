import 'package:careconnect/core/theme/app_colors.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('light scheme matches the design tokens', () {
    expect(AppColors.light.primary, const Color(0xFF005C55));
    expect(AppColors.light.surface, const Color(0xFFFAF9F6));
    expect(AppColors.light.error, const Color(0xFFBA1A1A));
  });

  test('dark scheme matches the design tokens', () {
    expect(AppColors.dark.primary, const Color(0xFF80D5CB));
    expect(AppColors.dark.surface, const Color(0xFF121714));
    expect(AppColors.dark.error, const Color(0xFFFFB4AB));
  });
}