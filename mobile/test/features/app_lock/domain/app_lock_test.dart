import 'package:careconnect/features/app_lock/domain/app_lock.dart';
import 'package:flutter_test/flutter_test.dart';

import '../../../helpers/memory_pin_storage.dart';

void main() {
  const owner = 'maya.lin@careconnect.clinic';
  late MemoryPinStorage storage;
  late AppLock lock;

  setUp(() {
    storage = MemoryPinStorage();
    lock = AppLock(storage);
  });

  test('has no PIN until one is set', () async {
    expect(await lock.hasPin(), isFalse);

    await lock.setPin('246810', owner: owner);

    expect(await lock.hasPin(), isTrue);
  });

  test('accepts the right PIN and rejects a wrong one', () async {
    await lock.setPin('246810', owner: owner);

    expect(await lock.verify('111111'), PinResult.wrong);
    expect(await lock.verify('246810'), PinResult.correct);
  });

  test('never stores the PIN itself', () async {
    await lock.setPin('246810', owner: owner);

    expect(storage.value, isNot(contains('246810')));
  });

  test('only accepts six digits', () async {
    for (final pin in ['12345', '1234567', '12a456', '']) {
      await expectLater(lock.setPin(pin, owner: owner), throwsArgumentError);
    }
    expect(await lock.hasPin(), isFalse);
  });

  test('removes the PIN after five wrong attempts', () async {
    await lock.setPin('246810', owner: owner);

    for (var i = 0; i < 4; i++) {
      expect(await lock.verify('000000'), PinResult.wrong);
    }

    expect(await lock.verify('000000'), PinResult.lockedOut);
    expect(await lock.hasPin(), isFalse);
  });

  test('a correct PIN resets the attempt count', () async {
    await lock.setPin('246810', owner: owner);
    await lock.verify('000000');
    expect(await lock.attemptsLeft(), 4);

    await lock.verify('246810');

    expect(await lock.attemptsLeft(), 5);
  });

  test('remembers wrong attempts after a restart', () async {
    await lock.setPin('246810', owner: owner);
    await lock.verify('000000');

    expect(await AppLock(storage).attemptsLeft(), 4);
  });

  test('forgets the PIN when a different patient signs in', () async {
    await lock.setPin('246810', owner: owner);

    await lock.forgetUnlessOwnedBy(' Maya.Lin@careconnect.clinic ');
    expect(await lock.hasPin(), isTrue);

    await lock.forgetUnlessOwnedBy('someone.else@careconnect.clinic');
    expect(await lock.hasPin(), isFalse);
  });
}