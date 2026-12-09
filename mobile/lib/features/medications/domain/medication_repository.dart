import 'medication.dart';

/// A problem with a message that is safe to show to the patient.
class MedicationException implements Exception {
  const MedicationException(this.message);

  final String message;

  @override
  String toString() => message;
}

abstract class MedicationRepository {
  /// The patient's medications. Throws [MedicationException] on failure.
  Future<List<Medication>> list();
}