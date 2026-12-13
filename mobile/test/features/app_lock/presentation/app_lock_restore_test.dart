import 'package:careconnect/core/session/session_expired.dart';
import 'package:careconnect/core/storage/token_storage.dart';
import 'package:careconnect/features/app_lock/data/secure_pin_storage.dart';
import 'package:careconnect/features/app_lock/domain/app_lock.dart';
import 'package:careconnect/features/app_lock/presentation/app_lock_controller.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

import '../../../helpers/memory_pin_storage.dart';
import '../../../helpers/memory_token_storage.dart';

void main() {
  const owner = 'maya.lin@careconnect.clinic';
  const pin = '246810';

  late MemoryPinStorage pins;
  late MemoryTokenStorage tokens;
  late ProviderContainer container;

  setUp(() {
    pins = MemoryPinStorage();
    tokens = MemoryTokenStorage();
    container = ProviderContainer(
      overrides: [
        pinStorageProvider.overrideWithValue(pins),
        tokenStorageProvider.overrideWithValue(tokens),
      ],
    );
    addTearDown(container.dispose);
  });

  AppLockController controller() => container.read(appLockControllerProvider.notifier);
  LockState state() => container.read(appLockControllerProvider);

  Future<void> storePin() => AppLock(pins).setPin(pin, owner: owner);

  test('opens locked on a signed-in screen when a session and a PIN exist', () async {
    await storePin();
    tokens.token = 'saved-token';

    await controller().restore('/home/profile');

    expect(state().hasPin, isTrue);
    expect(state().locked, isTrue);
  });

  test('does not lock on the sign-in screen', () async {
    await storePin();
    tokens.token = 'saved-token';

    await controller().restore('/sign-in');

    expect(state().locked, isFalse);
  });

  test('does not lock without a saved session', () async {
    await storePin();

    await controller().restore('/home/profile');

    expect(state().locked, isFalse);
  });

  test('does not lock without a PIN', () async {
    tokens.token = 'saved-token';

    await controller().restore('/home/profile');

    expect(state().hasPin, isFalse);
    expect(state().locked, isFalse);
  });

  test('does not lock after the session already ended', () async {
    await storePin();
    tokens.token = 'saved-token';
    container.read(sessionExpiredProvider.notifier).expire();

    await controller().restore('/home/profile');

    expect(state().locked, isFalse);
  });

  test('the right PIN unlocks, and the PIN can be changed afterwards', () async {
    await storePin();
    tokens.token = 'saved-token';
    await controller().restore('/home/profile');

    expect(await controller().unlock(pin), PinResult.correct);
    expect(state().locked, isFalse);

    await controller().enable('135790');
    expect(await AppLock(pins).verify('135790'), PinResult.correct);
  });
}