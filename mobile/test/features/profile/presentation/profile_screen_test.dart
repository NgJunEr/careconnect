import 'package:careconnect/features/app_lock/data/secure_pin_storage.dart';
import 'package:careconnect/features/app_lock/presentation/app_lock_controller.dart';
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

import '../../../helpers/memory_pin_storage.dart';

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
  late _FakeAuthRepository auth;
  late MemoryPinStorage storage;

  Future<ProviderContainer> pumpApp(WidgetTester tester) async {
    await tester.binding.setSurfaceSize(const Size(430, 1000));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    auth = _FakeAuthRepository();
    storage = MemoryPinStorage();

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          profileRepositoryProvider.overrideWithValue(_FakeProfileRepository()),
          authRepositoryProvider.overrideWithValue(auth),
          pinStorageProvider.overrideWithValue(storage),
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

    final container = ProviderScope.containerOf(tester.element(find.byType(ProfileScreen)));
    await tester.runAsync(() => container.read(appLockControllerProvider.notifier).start('maya@example.test'));
    return container;
  }

  Future<void> turnLockOn(WidgetTester tester, {required String pin, required String confirm}) async {
    await tester.tap(find.byKey(const Key('app-lock-switch')));
    await tester.pumpAndSettle();
    await tester.enterText(find.byKey(const Key('pin-field')), pin);
    await tester.enterText(find.byKey(const Key('confirm-pin-field')), confirm);
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
  }

  testWidgets('shows the patient details', (tester) async {
    await pumpApp(tester);

    expect(find.text('Maya Lin'), findsOneWidget);
    expect(find.text('maya@example.test'), findsOneWidget);
    expect(find.text('14 Apr 1989'), findsOneWidget);
    expect(find.text('Not provided'), findsOneWidget);
  });

  testWidgets('sign out forgets the PIN and returns to the sign-in page', (tester) async {
    final container = await pumpApp(tester);
    await turnLockOn(tester, pin: '246810', confirm: '246810');
    expect(storage.value, isNotNull);

    await tester.tap(find.text('Sign out'));
    await tester.pumpAndSettle();

    expect(auth.signedOut, isTrue);
    expect(storage.value, isNull);
    expect(container.read(appLockControllerProvider).hasPin, isFalse);
    expect(find.text('Sign-in page'), findsOneWidget);
  });

  testWidgets('turning on app lock sets the PIN', (tester) async {
    final container = await pumpApp(tester);

    await turnLockOn(tester, pin: '246810', confirm: '246810');

    expect(container.read(appLockControllerProvider).hasPin, isTrue);
    expect(storage.value, isNotNull);
  });

  testWidgets('PINs that do not match set nothing', (tester) async {
    final container = await pumpApp(tester);

    await turnLockOn(tester, pin: '246810', confirm: '135790');

    expect(find.text('The PINs do not match.'), findsOneWidget);
    expect(container.read(appLockControllerProvider).hasPin, isFalse);
    expect(storage.value, isNull);
  });

  testWidgets('turning off app lock removes the PIN', (tester) async {
    final container = await pumpApp(tester);
    await turnLockOn(tester, pin: '246810', confirm: '246810');

    await tester.tap(find.byKey(const Key('app-lock-switch')));
    await tester.pumpAndSettle();

    expect(container.read(appLockControllerProvider).hasPin, isFalse);
    expect(storage.value, isNull);
  });
}