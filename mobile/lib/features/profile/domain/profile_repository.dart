import 'patient_profile.dart';

/// A problem with a message that is safe to show to the patient.
class ProfileException implements Exception {
  const ProfileException(this.message);

  final String message;

  @override
  String toString() => message;
}

abstract class ProfileRepository {
  /// The signed-in patient. Throws [ProfileException] on failure.
  Future<PatientProfile> me();
}