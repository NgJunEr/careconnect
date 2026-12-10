import 'package:careconnect/features/auth/data/api_registration_repository.dart';
import 'package:careconnect/features/auth/domain/registration_repository.dart';
import 'package:careconnect/features/auth/presentation/register_screen.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

class _FakeRepository implements RegistrationRepository {
  String? registeredName;
  DateTime? registeredBirthDate;

  @override
  Future<void> register({
    required String name,
    required String email,
    String? phone,
    required DateTime dateOfBirth,
    required String password,
  }) async {
    registeredName = name;
    registeredBirthDate = dateOfBirth;
  }
}

void main() {
  Future<_FakeRepository> pumpScreen(WidgetTester tester) async {
    await tester.binding.setSurfaceSize(const Size(430, 1600));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    final repo = _FakeRepository();
    await tester.pumpWidget(
      ProviderScope(
        overrides: [registrationRepositoryProvider.overrideWithValue(repo)],
        child: MaterialApp.router(
          routerConfig: GoRouter(
            routes: [
              GoRoute(path: '/', builder: (context, state) => const RegisterScreen()),
              GoRoute(path: '/home', builder: (context, state) => const Text('You are signed in')),
              GoRoute(path: '/sign-in', builder: (context, state) => const Text('Sign-in page')),
            ],
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    return repo;
  }

  Finder createButton() => find.widgetWithText(FilledButton, 'Create account');

  testWidgets('an empty form shows validation messages', (tester) async {
    final repo = await pumpScreen(tester);

    await tester.tap(createButton());
    await tester.pump();

    expect(find.text('Enter your full name'), findsOneWidget);
    expect(find.text('Enter your email address'), findsOneWidget);
    expect(find.text('Choose your date of birth'), findsOneWidget);
    expect(find.text('Use at least 12 characters'), findsOneWidget);
    expect(repo.registeredName, isNull);
  });

  testWidgets('the two passwords must match', (tester) async {
    await pumpScreen(tester);

    await tester.enterText(find.byKey(const Key('password-field')), 'correct-horse-battery');
    await tester.enterText(find.byKey(const Key('confirm-field')), 'something-different');
    await tester.tap(createButton());
    await tester.pump();

    expect(find.text('The passwords do not match'), findsOneWidget);
  });

  testWidgets('a filled form creates the account and opens the app', (tester) async {
    final repo = await pumpScreen(tester);

    await tester.enterText(find.byKey(const Key('name-field')), 'Maya Lin');
    await tester.enterText(find.byKey(const Key('email-field')), 'maya@example.test');
    await tester.tap(find.byKey(const Key('dob-field')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byKey(const Key('password-field')), 'correct-horse-battery');
    await tester.enterText(find.byKey(const Key('confirm-field')), 'correct-horse-battery');
    await tester.tap(createButton());
    await tester.pumpAndSettle();

    expect(repo.registeredName, 'Maya Lin');
    expect(repo.registeredBirthDate!.isBefore(DateTime.now().subtract(const Duration(days: 365 * 18))), isTrue);
    expect(find.text('You are signed in'), findsOneWidget);
  });
}