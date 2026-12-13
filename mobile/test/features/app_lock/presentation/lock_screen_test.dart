import 'package:careconnect/core/session/session_expired.dart';
import 'package:careconnect/features/app_lock/data/secure_pin_storage.dart';
import 'package:careconnect/features/app_lock/presentation/app_lock_controller.dart';
import 'package:careconnect/features/app_lock/presentation/lock_screen.dart';
import 'package:careconnect/features/auth/data/api_auth_repository.dart';
import 'package:careconnect/features/auth/domain/auth_repository.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import '../../../helpers/memory_pin_storage.dart';

class _FakeAuth implements AuthRepository {
  bool signedOut = false;

  @override
  Future<void> signIn({required String email, required String password}) async {}

  @override
  Future<void> signOut() async => signedOut = true;
}

void main() {
  const owner = 'maya.lin@careconnect.clinic';
  const pin = '246810';

  late MemoryPinStorage storage;
  late _FakeAuth auth;
  late DateTime now;

  /// Shows the lock screen with the app locked, as after a long time in the background.
  Future<ProviderContainer> pumpLocked(WidgetTester tester) async {
    tester.view.physicalSize = const Size(1200, 2400);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);

    storage = MemoryPinStorage();
    auth = _FakeAuth();
    now = DateTime.utc(2026, 12, 13, 8);

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          pinStorageProvider.overrideWithValue(storage),
          authRepositoryProvider.overrideWithValue(auth),
          lockClockProvider.overrideWithValue(() => now),
        ],
        child: const MaterialApp(home: LockScreen()),
      ),
    );

    final container = ProviderScope.containerOf(tester.element(find.byType(LockScreen)));
    final controller = container.read(appLockControllerProvider.notifier);

    await tester.runAsync(() async {
      await controller.start(owner);
      await controller.enable(pin);
    });
    controller.appPaused();
    now = now.add(const Duration(minutes: 2));
    controller.appResumed();
    await tester.pump();

    return container;
  }

  Future<void> enter(WidgetTester tester, String digits) async {
    for (final digit in digits.split('')) {
      await tester.tap(find.byKey(Key('key-$digit')));
      await tester.pump();
    }
    await tester.pumpAndSettle();
  }

  testWidgets('the right PIN unlocks the app', (tester) async {
    final container = await pumpLocked(tester);
    expect(container.read(appLockControllerProvider).locked, isTrue);

    await enter(tester, pin);

    expect(container.read(appLockControllerProvider).locked, isFalse);
  });

  testWidgets('a wrong PIN shows the attempts left', (tester) async {
    final container = await pumpLocked(tester);

    await enter(tester, '000000');

    expect(find.text('Incorrect PIN. 4 attempts left.'), findsOneWidget);
    expect(container.read(appLockControllerProvider).locked, isTrue);
  });

  testWidgets('signing out forgets the PIN and ends the session', (tester) async {
    final container = await pumpLocked(tester);

    await tester.tap(find.text('Sign out'));
    await tester.pumpAndSettle();

    expect(auth.signedOut, isTrue);
    expect(storage.value, isNull);
    expect(container.read(appLockControllerProvider).hasPin, isFalse);
    expect(container.read(sessionExpiredProvider), isTrue);
  });
}