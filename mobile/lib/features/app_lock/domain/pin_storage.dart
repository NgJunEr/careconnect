/// Where the app lock record lives. Never plain text, never logged.
abstract class PinStorage {
  Future<String?> read();
  Future<void> write(String value);
  Future<void> delete();
}