import 'package:careconnect/features/app_lock/data/secure_pin_storage.dart';
import 'package:careconnect/features/app_lock/domain/app_lock.dart';
import 'package:careconnect/features/app_lock/presentation/app_lock_controller.dart';
import 'package:careconnect/core/session/session_expired.dart';
import 'package:careconnect/features/auth/data/api_auth_repository.dart';
import 'package:careconnect/features/auth/domain/auth_repository.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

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
  late ProviderContainer container;

  setUp(() {
    storage = MemoryPinStorage();
    auth = _FakeAuth();
    now = DateTime.utc(2026, 12, 13, 8);
    container = ProviderContainer(
      overrides: [
        pinStorageProvider.overrideWithValue(storage),
        authRepositoryProvider.overrideWithValue(auth),
        lockClockProvider.overrideWithValue(() => now),
      ],
    );
    addTearDown(container.dispose);
  });

  AppLockController controller() => container.read(appLockControllerProvider.notifier);
  LockState state() => container.read(appLockControllerProvider);

  /// Signed in with a PIN, then the app goes to the background for [away].
  Future<void> background(Duration away) async {
    await controller().start(owner);
    await controller().enable(pin);
    controller().appPaused();
    now = now.add(away);
    controller().appResumed();
  }

  test('starts without a PIN', () async {
    await controller().start(owner);

    expect(state().hasPin, isFalse);
    expect(state().locked, isFalse);
  });

  test('enabling a PIN leaves the app unlocked', () async {
    await controller().start(owner);
    await controller().enable(pin);

    expect(state().hasPin, isTrue);
    expect(state().locked, isFalse);
  });

  test('locks after a minute in the background', () async {
    await background(const Duration(minutes: 1));

    expect(state().locked, isTrue);
  });

  test('does not lock after a short time away', () async {
    await background(const Duration(seconds: 59));

    expect(state().locked, isFalse);
  });

  test('does not lock when there is no PIN', () async {
    await controller().start(owner);
    controller().appPaused();
    now = now.add(const Duration(hours: 1));
    controller().appResumed();

    expect(state().locked, isFalse);
  });

  test('the right PIN unlocks', () async {
    await background(const Duration(minutes: 2));

    expect(await controller().unlock(pin), PinResult.correct);
    expect(state().locked, isFalse);
  });

  test('a wrong PIN stays locked', () async {
    await background(const Duration(minutes: 2));

    expect(await controller().unlock('000000'), PinResult.wrong);
    expect(state().locked, isTrue);
    expect(auth.signedOut, isFalse);
  });

  test('five wrong PINs remove the PIN and sign out', () async {
    await background(const Duration(minutes: 2));

    for (var i = 0; i < 4; i++) {
      await controller().unlock('000000');
    }
    expect(await controller().unlock('000000'), PinResult.lockedOut);

    expect(auth.signedOut, isTrue);
    expect(storage.value, isNull);
    expect(state().hasPin, isFalse);
    expect(state().locked, isFalse);
  });

  test('an ended session switches the lock off but keeps the PIN', () async {
    await background(const Duration(minutes: 2));

    container.read(sessionExpiredProvider.notifier).expire();

    expect(state().hasPin, isFalse);
    expect(state().locked, isFalse);
    expect(storage.value, isNotNull);
  });

  test("another patient signing in does not inherit the PIN", () async {
    await controller().start(owner);
    await controller().enable(pin);

    await controller().start('someone.else@careconnect.clinic');

    expect(state().hasPin, isFalse);
    expect(storage.value, isNull);
  });

  test('disabling removes the PIN', () async {
    await controller().start(owner);
    await controller().enable(pin);

    await controller().disable();

    expect(state().hasPin, isFalse);
    expect(storage.value, isNull);
  });

  test('signing out removes the PIN and ends the session', () async {
    await controller().start(owner);
    await controller().enable(pin);

    await controller().signOut();

    expect(auth.signedOut, isTrue);
    expect(storage.value, isNull);
    expect(state().hasPin, isFalse);
    expect(container.read(sessionExpiredProvider), isTrue);
  });

  test('cannot enable a PIN before signing in', () async {
    await expectLater(controller().enable(pin), throwsStateError);
  });
}