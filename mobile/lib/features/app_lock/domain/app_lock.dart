import 'dart:convert';
import 'dart:math';

import 'package:crypto/crypto.dart';

import 'pin_storage.dart';

enum PinResult { correct, wrong, lockedOut }

/// The PIN rules. Only a salted hash is kept, inside secure storage.
class AppLock {
  AppLock(this._storage);

  static const pinLength = 6;
  static const maxAttempts = 5;

  final PinStorage _storage;

  Future<bool> hasPin() async => await _load() != null;

  /// The patient (email) the PIN belongs to, or null when there is no PIN.
  Future<String?> owner() async => (await _load())?['owner'] as String?;

  Future<void> setPin(String pin, {required String owner}) async {
    if (!RegExp('^[0-9]{$pinLength}\$').hasMatch(pin)) {
      throw ArgumentError('The PIN must be $pinLength digits.');
    }

    final random = Random.secure();
    final salt = base64Encode(List.generate(16, (_) => random.nextInt(256)));

    await _save({
      'salt': salt,
      'hash': _hash(pin, salt),
      'owner': _normalise(owner),
      'failures': 0,
    });
  }

  Future<PinResult> verify(String pin) async {
    final record = await _load();
    // No PIN to check against: never unlock.
    if (record == null) return PinResult.lockedOut;

    if (_hash(pin, record['salt'] as String) == record['hash']) {
      await _save({...record, 'failures': 0});
      return PinResult.correct;
    }

    final failures = (record['failures'] as int) + 1;
    if (failures >= maxAttempts) {
      await clear();
      return PinResult.lockedOut;
    }

    await _save({...record, 'failures': failures});
    return PinResult.wrong;
  }

  Future<int> attemptsLeft() async {
    final record = await _load();
    return record == null ? 0 : maxAttempts - (record['failures'] as int);
  }

  /// Stops one patient inheriting another's PIN on a shared phone.
  Future<void> forgetUnlessOwnedBy(String email) async {
    final record = await _load();
    if (record != null && record['owner'] != _normalise(email)) await clear();
  }

  Future<void> clear() => _storage.delete();

  Future<Map<String, dynamic>?> _load() async {
    final value = await _storage.read();
    return value == null ? null : jsonDecode(value) as Map<String, dynamic>;
  }

  Future<void> _save(Map<String, dynamic> record) => _storage.write(jsonEncode(record));

  String _hash(String pin, String salt) => sha256.convert(utf8.encode('$salt:$pin')).toString();

  String _normalise(String email) => email.trim().toLowerCase();
}