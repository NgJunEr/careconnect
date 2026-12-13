import 'package:careconnect/features/app_lock/domain/pin_storage.dart';

class MemoryPinStorage implements PinStorage {
  String? value;

  @override
  Future<String?> read() async => value;

  @override
  Future<void> write(String newValue) async => value = newValue;

  @override
  Future<void> delete() async => value = null;
}