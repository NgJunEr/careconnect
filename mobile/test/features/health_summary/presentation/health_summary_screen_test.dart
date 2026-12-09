import 'package:careconnect/features/health_summary/data/api_health_repository.dart';
import 'package:careconnect/features/health_summary/domain/health_repository.dart';
import 'package:careconnect/features/health_summary/domain/health_summary.dart';
import 'package:careconnect/features/health_summary/presentation/health_summary_screen.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

class _FakeRepository implements HealthRepository {
  _FakeRepository(this.summary);

  final HealthSummary summary;

  @override
  Future<HealthSummary> load() async => summary;
}

void main() {
  Future<void> pumpScreen(WidgetTester tester, HealthSummary summary) async {
    await tester.binding.setSurfaceSize(const Size(430, 1400));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    await tester.pumpWidget(
      ProviderScope(
        overrides: [healthRepositoryProvider.overrideWithValue(_FakeRepository(summary))],
        child: const MaterialApp(home: HealthSummaryScreen()),
      ),
    );
    await tester.pumpAndSettle();
  }

  testWidgets('shows allergies, conditions and the latest vitals', (tester) async {
    await pumpScreen(
      tester,
      HealthSummary(
        allergies: const [
          AllergyItem(substance: 'Penicillin', reaction: 'Skin rash', isHighRisk: true, isActive: true),
        ],
        conditions: [
          HealthCondition(name: 'Hypertension', onset: DateTime(2024, 3, 1), isActive: true),
        ],
        vitals: [
          Vital(label: 'Heart rate', value: '72 /min', measuredAt: DateTime(2026, 12, 1, 10)),
        ],
      ),
    );

    expect(find.text('Penicillin'), findsOneWidget);
    expect(find.text('High risk'), findsOneWidget);
    expect(find.text('Hypertension'), findsOneWidget);
    expect(find.text('Heart rate'), findsOneWidget);
    expect(find.text('72 /min'), findsOneWidget);
  });

  testWidgets('shows a message for each empty section', (tester) async {
    await pumpScreen(tester, const HealthSummary(allergies: [], conditions: [], vitals: []));

    expect(find.text('None recorded.'), findsNWidgets(3));
  });
}