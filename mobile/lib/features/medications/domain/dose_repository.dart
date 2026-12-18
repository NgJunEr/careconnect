import 'dose.dart';

/// A problem with a message that is safe to show to the patient.
class DoseException implements Exception {
  const DoseException(this.message);

  final String message;

  @override
  String toString() => message;
}

abstract class DoseRepository {
  /// The doses marked as taken today. Throws [DoseException] on failure.
  Future<List<TakenDose>> today();

  Future<TakenDose> markTaken({required String medicationId, required String time});

  Future<void> undo(String doseId);
}