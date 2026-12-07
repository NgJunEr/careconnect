/// A sign-in problem with a message that is safe to show to the patient.
class AuthException implements Exception {
  const AuthException(this.message);

  final String message;

  @override
  String toString() => message;
}

abstract class AuthRepository {
  /// Signs in and stores the token. Throws [AuthException] on failure.
  Future<void> signIn({required String email, required String password});
}