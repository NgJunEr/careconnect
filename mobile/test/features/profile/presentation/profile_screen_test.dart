import 'package:careconnect/features/auth/data/api_auth_repository.dart';
import 'package:careconnect/features/auth/domain/auth_repository.dart';
import 'package:careconnect/features/profile/data/api_profile_repository.dart';
import 'package:careconnect/features/profile/domain/patient_profile.dart';
import 'package:careconnect/features/profile/domain/profile_repository.dart';
import 'package:careconnect/features/profile/presentation/profile_screen.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

class _FakeProfileRepository implements ProfileRepository {
  @override
  Future<PatientProfile> me() async => PatientProfile(
        name: 'Maya Lin',
        birthDate: DateTime(1989, 4, 14),
        email: 'maya@example.test',
      );
}

class _FakeAuthRepository implements AuthRepository {
  bool signedOut = false;

  @override
  Future<void> signIn({required String email, required String password}) async {}

  @override
  Future<void> signOut() async => signedOut = true;
}

void main() {
  Future<_FakeAuthRepository> pumpApp(WidgetTester tester) async {
    final auth = _FakeAuthRepository();
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          profileRepositoryProvider.overrideWithValue(_FakeProfileRepository()),
          authRepositoryProvider.overrideWithValue(auth),
        ],
        child: MaterialApp.router(
          routerConfig: GoRouter(
            initialLocation: '/profile',
            routes: [
              GoRoute(path: '/profile', builder: (context, state) => const ProfileScreen()),
              GoRoute(path: '/sign-in', builder: (context, state) => const Text('Sign-in page')),
            ],
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    return auth;
  }

  testWidgets('shows the patient details', (tester) async {
    await pumpApp(tester);

    expect(find.text('Maya Lin'), findsOneWidget);
    expect(find.text('maya@example.test'), findsOneWidget);
    expect(find.text('14 Apr 1989'), findsOneWidget);
    expect(find.text('Not provided'), findsOneWidget);
  });

  testWidgets('sign out returns to the sign-in page', (tester) async {
    final auth = await pumpApp(tester);

    await tester.tap(find.text('Sign out'));
    await tester.pumpAndSettle();

    expect(auth.signedOut, isTrue);
    expect(find.text('Sign-in page'), findsOneWidget);
  });
}