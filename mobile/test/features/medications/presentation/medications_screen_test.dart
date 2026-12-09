import 'package:careconnect/features/medications/data/api_medication_repository.dart';
import 'package:careconnect/features/medications/domain/medication.dart';
import 'package:careconnect/features/medications/domain/medication_repository.dart';
import 'package:careconnect/features/medications/presentation/medications_screen.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

class _FakeRepository implements MedicationRepository {
  _FakeRepository(this.items);

  final List<Medication> items;

  @override
  Future<List<Medication>> list() async => items;
}

Medication _medication(String name, {bool active = true, DateTime? start}) => Medication(
      id: name,
      name: name,
      directions: 'Take 1 tablet.',
      doseTimes: const ['08:00', '20:00'],
      startDate: start ?? DateTime(2026, 1, 15),
      isActive: active,
    );

void main() {
  Future<void> pumpScreen(WidgetTester tester, List<Medication> items) async {
    await tester.binding.setSurfaceSize(const Size(430, 1400));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    await tester.pumpWidget(
      ProviderScope(
        overrides: [medicationRepositoryProvider.overrideWithValue(_FakeRepository(items))],
        child: const MaterialApp(home: MedicationsScreen()),
      ),
    );
    await tester.pumpAndSettle();
  }

  testWidgets('only current medications are in the schedule', (tester) async {
    await pumpScreen(tester, [
      _medication('Current'),
      _medication('Future', start: DateTime(2099)),
      _medication('Old', active: false),
    ]);

    expect(find.text('8:00 AM'), findsOneWidget);
    expect(find.text('8:00 PM'), findsOneWidget);
    // Two schedule slots plus the list.
    expect(find.text('Current'), findsNWidgets(3));
    // The list only.
    expect(find.text('Future'), findsOneWidget);
    expect(find.text('Old'), findsOneWidget);
  });

  testWidgets('shows a message when there are no medications', (tester) async {
    await pumpScreen(tester, []);

    expect(find.text('No medications yet.'), findsOneWidget);
  });
}