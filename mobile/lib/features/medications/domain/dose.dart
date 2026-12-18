/// A dose the patient marked as taken (a FHIR MedicationAdministration).
class TakenDose {
  const TakenDose({required this.id, required this.medicationId, required this.time});

  factory TakenDose.fromFhir(Map<String, dynamic> json) {
    // "MedicationRequest/3" becomes "3".
    final request = (json['request'] as Map)['reference'] as String;
    final slot = (json['extension'] as List).first as Map;

    return TakenDose(
      id: json['id'] as String,
      medicationId: request.split('/').last,
      time: slot['valueString'] as String,
    );
  }

  final String id;
  final String medicationId;

  /// The scheduled slot, such as "08:00".
  final String time;
}