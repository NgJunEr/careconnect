import 'package:careconnect/features/medications/data/api_dose_repository.dart';
import 'package:careconnect/features/medications/data/api_medication_repository.dart';
import 'package:careconnect/features/medications/domain/dose.dart';
import 'package:careconnect/features/medications/domain/dose_repository.dart';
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

class _FakeDoses implements DoseRepository {
  _FakeDoses([List<TakenDose>? initial]) : items = initial ?? [];

  final List<TakenDose> items;

  @override
  Future<List<TakenDose>> today() async => List.of(items);

  @override
  Future<TakenDose> markTaken({required String medicationId, required String time}) async {
    final dose = TakenDose(id: '${items.length + 1}', medicationId: medicationId, time: time);
    items.add(dose);
    return dose;
  }

  @override
  Future<void> undo(String doseId) async => items.removeWhere((d) => d.id == doseId);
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
  Future<void> pumpScreen(
    WidgetTester tester,
    List<Medication> items, {
    _FakeDoses? doses,
  }) async {
    await tester.binding.setSurfaceSize(const Size(430, 1400));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          medicationRepositoryProvider.overrideWithValue(_FakeRepository(items)),
          doseRepositoryProvider.overrideWithValue(doses ?? _FakeDoses()),
        ],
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

  testWidgets('a dose can be marked as taken', (tester) async {
    final doses = _FakeDoses();
    await pumpScreen(tester, [_medication('Current')], doses: doses);

    await tester.tap(find.byKey(const Key('take-Current-08:00')));
    await tester.pumpAndSettle();

    expect(doses.items.single.time, '08:00');
    expect(find.textContaining('Marked as taken'), findsOneWidget);
    // The evening dose is still waiting.
    expect(find.byKey(const Key('take-Current-20:00')), findsOneWidget);
  });

  testWidgets('a taken dose can be undone', (tester) async {
    final doses = _FakeDoses([const TakenDose(id: '1', medicationId: 'Current', time: '08:00')]);
    await pumpScreen(tester, [_medication('Current')], doses: doses);
    expect(find.textContaining('Marked as taken'), findsOneWidget);

    await tester.tap(find.byKey(const Key('undo-Current-08:00')));
    await tester.pumpAndSettle();

    expect(doses.items, isEmpty);
    expect(find.textContaining('Marked as taken'), findsNothing);
    expect(find.byKey(const Key('take-Current-08:00')), findsOneWidget);
  });
}