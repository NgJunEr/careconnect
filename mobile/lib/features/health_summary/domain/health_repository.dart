import 'health_summary.dart';

/// A problem with a message that is safe to show to the patient.
class HealthException implements Exception {
  const HealthException(this.message);

  final String message;

  @override
  String toString() => message;
}

abstract class HealthRepository {
  /// Throws [HealthException] on failure.
  Future<HealthSummary> load();
}