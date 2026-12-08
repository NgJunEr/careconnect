import 'package:careconnect/features/appointments/data/api_appointment_repository.dart';
import 'package:careconnect/features/appointments/domain/appointment.dart';
import 'package:careconnect/features/appointments/domain/appointment_repository.dart';
import 'package:careconnect/features/appointments/presentation/appointment_routes.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

class _FakeRepository implements AppointmentRepository {
  String? cancelledId;
  String? requestedReason;
  DateTime? requestedStart;

  @override
  Future<List<Appointment>> list() async => [
        Appointment(
          id: '1',
          status: AppointmentStatus.fulfilled,
          start: DateTime.now().subtract(const Duration(days: 30)),
          reason: 'Flu vaccination',
        ),
        Appointment(
          id: '2',
          status: AppointmentStatus.booked,
          start: DateTime.now().add(const Duration(days: 2)),
          reason: 'Wellness check',
        ),
      ];

  @override
  Future<List<Practitioner>> practitioners() async => const [
        Practitioner(id: '9', name: 'Dr. Chen'),
      ];

  @override
  Future<void> request({
    required DateTime start,
    required String reason,
    String? practitionerId,
  }) async {
    requestedStart = start;
    requestedReason = reason;
  }

  @override
  Future<void> cancel(String id) async => cancelledId = id;
}

void main() {
  Future<_FakeRepository> pumpApp(WidgetTester tester) async {
    await tester.binding.setSurfaceSize(const Size(430, 1000));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    final repo = _FakeRepository();
    await tester.pumpWidget(
      ProviderScope(
        overrides: [appointmentRepositoryProvider.overrideWithValue(repo)],
        child: MaterialApp.router(
          routerConfig: GoRouter(initialLocation: '/home', routes: [appointmentRoutes]),
        ),
      ),
    );
    await tester.pumpAndSettle();
    return repo;
  }

  testWidgets('lists upcoming and past appointments', (tester) async {
    await pumpApp(tester);

    expect(find.text('Upcoming'), findsOneWidget);
    expect(find.text('Past'), findsOneWidget);
    expect(find.text('Wellness check'), findsOneWidget);
    expect(find.text('Flu vaccination'), findsOneWidget);
  });

  testWidgets('cancelling asks first, then cancels', (tester) async {
    final repo = await pumpApp(tester);

    await tester.tap(find.text('Wellness check'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Cancel appointment'));
    await tester.pumpAndSettle();
    expect(repo.cancelledId, isNull);

    await tester.tap(find.text('Yes, cancel'));
    await tester.pumpAndSettle();

    expect(repo.cancelledId, '2');
  });

  testWidgets('a past appointment cannot be cancelled', (tester) async {
    await pumpApp(tester);

    await tester.tap(find.text('Flu vaccination'));
    await tester.pumpAndSettle();

    expect(find.text('Cancel appointment'), findsNothing);
  });

  testWidgets('the request form needs a date and a reason', (tester) async {
    final repo = await pumpApp(tester);

    await tester.tap(find.text('Request'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Send request'));
    await tester.pump();

    expect(find.text('Choose a date'), findsOneWidget);
    expect(find.text('Tell us the reason for your visit'), findsOneWidget);
    expect(repo.requestedReason, isNull);
  });

  testWidgets('a filled form sends the request', (tester) async {
    final repo = await pumpApp(tester);

    await tester.tap(find.text('Request'));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('date-field')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('OK')); // accepts tomorrow
    await tester.pumpAndSettle();
    await tester.enterText(find.byKey(const Key('reason-field')), 'Headache');
    await tester.tap(find.text('Send request'));
    await tester.pumpAndSettle();

    expect(repo.requestedReason, 'Headache');
    expect(repo.requestedStart!.hour, 9);
    expect(find.text('Upcoming'), findsOneWidget);
  });
}
