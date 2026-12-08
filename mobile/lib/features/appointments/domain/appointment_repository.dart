import 'appointment.dart';

/// A problem with a message that is safe to show to the patient.
class AppointmentException implements Exception {
  const AppointmentException(this.message);

  final String message;

  @override
  String toString() => message;
}

/// Every method throws [AppointmentException] on failure.
abstract class AppointmentRepository {
  Future<List<Appointment>> list();

  Future<List<Practitioner>> practitioners();

  Future<void> request({
    required DateTime start,
    required String reason,
    String? practitionerId,
  });

  Future<void> cancel(String id);
}
