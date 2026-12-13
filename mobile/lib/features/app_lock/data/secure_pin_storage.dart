import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../domain/app_lock.dart';
import '../domain/pin_storage.dart';

class SecurePinStorage implements PinStorage {
  SecurePinStorage([FlutterSecureStorage? storage])
      : _storage = storage ?? const FlutterSecureStorage();

  static const _key = 'app_lock';
  final FlutterSecureStorage _storage;

  @override
  Future<String?> read() => _storage.read(key: _key);

  @override
  Future<void> write(String value) => _storage.write(key: _key, value: value);

  @override
  Future<void> delete() => _storage.delete(key: _key);
}

final pinStorageProvider = Provider<PinStorage>((ref) => SecurePinStorage());

final appLockProvider = Provider<AppLock>((ref) => AppLock(ref.watch(pinStorageProvider)));