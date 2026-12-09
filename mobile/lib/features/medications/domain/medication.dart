/// The parts of a FHIR R4 MedicationRequest that the app shows.
class Medication {
  const Medication({
    required this.id,
    required this.name,
    required this.directions,
    required this.doseTimes,
    required this.startDate,
    required this.isActive,
    this.prescriberName,
  });

  factory Medication.fromFhir(Map<String, dynamic> json) {
    final dosage = (json['dosageInstruction'] as List).first as Map;
    final times = ((dosage['timing'] as Map)['repeat'] as Map)['timeOfDay'] as List;

    return Medication(
      id: json['id'] as String,
      name: (json['medicationCodeableConcept'] as Map)['text'] as String,
      directions: dosage['text'] as String,
      // "08:00:00" becomes "08:00".
      doseTimes: times.map((time) => (time as String).substring(0, 5)).toList(),
      startDate: DateTime.parse(json['authoredOn'] as String),
      isActive: json['status'] == 'active',
      prescriberName: (json['requester'] as Map?)?['display'] as String?,
    );
  }

  final String id;
  final String name;
  final String directions;
  final List<String> doseTimes;
  final DateTime startDate;
  final bool isActive;
  final String? prescriberName;
}

/// Dose time to the medications due then, earliest first.
Map<String, List<Medication>> dailySchedule(List<Medication> medications, DateTime now) {
  final schedule = <String, List<Medication>>{};

  for (final medication in medications) {
    if (!medication.isActive || medication.startDate.isAfter(now)) continue;
    for (final time in medication.doseTimes) {
      schedule.putIfAbsent(time, () => []).add(medication);
    }
  }

  return {for (final time in schedule.keys.toList()..sort()) time: schedule[time]!};
}