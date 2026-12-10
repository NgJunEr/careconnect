abstract class RegistrationRepository {
  /// Creates the account, signs in and stores the token.
  /// Throws an [AuthException] (see auth_repository.dart) on failure.
  Future<void> register({
    required String name,
    required String email,
    String? phone,
    required DateTime dateOfBirth,
    required String password,
  });
}