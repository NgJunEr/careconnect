import 'package:careconnect/features/app_lock/data/secure_pin_storage.dart';
import 'package:careconnect/features/app_lock/domain/app_lock.dart';
import 'package:careconnect/features/app_lock/presentation/app_lock_controller.dart';
import 'package:careconnect/features/auth/data/api_auth_repository.dart';
import 'package:careconnect/features/auth/domain/auth_repository.dart';
import 'package:careconnect/features/auth/presentation/sign_in_screen.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../helpers/memory_pin_storage.dart';

class _FakeAuthRepository implements AuthRepository {
  @override
  Future<void> signIn({required String email, required String password}) async {}

  @override
  Future<void> signOut() async {}
}

void main() {
  const pinOwner = 'maya.lin@careconnect.clinic';

  /// A PIN is already stored for [pinOwner]; then [typedEmail] signs in.
  Future<ProviderContainer> signInAs(WidgetTester tester, String typedEmail) async {
    await tester.binding.setSurfaceSize(const Size(430, 1000));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    final storage = MemoryPinStorage();
    await tester.runAsync(() => AppLock(storage).setPin('246810', owner: pinOwner));

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          authRepositoryProvider.overrideWithValue(_FakeAuthRepository()),
          pinStorageProvider.overrideWithValue(storage),
        ],
        child: MaterialApp.router(
          routerConfig: GoRouter(
            routes: [
              GoRoute(path: '/', builder: (context, state) => const SignInScreen()),
              GoRoute(path: '/home', builder: (context, state) => const Text('You are signed in')),
            ],
          ),
        ),
      ),
    );
    final container = ProviderScope.containerOf(tester.element(find.byType(SignInScreen)));

    await tester.enterText(find.byKey(const Key('email-field')), typedEmail);
    await tester.enterText(find.byKey(const Key('password-field')), 'correct-horse-battery');
    await tester.tap(find.widgetWithText(FilledButton, 'Sign in'));
    await tester.pumpAndSettle();

    expect(find.text('You are signed in'), findsOneWidget);
    return container;
  }

  testWidgets('signing in as the PIN owner turns the app lock on', (tester) async {
    final container = await signInAs(tester, pinOwner);

    expect(container.read(appLockControllerProvider).hasPin, isTrue);
  });

  testWidgets('another patient signing in does not get the PIN', (tester) async {
    final container = await signInAs(tester, 'someone.else@careconnect.clinic');

    expect(container.read(appLockControllerProvider).hasPin, isFalse);
  });
}