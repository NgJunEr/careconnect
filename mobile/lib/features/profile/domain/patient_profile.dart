/// The parts of a FHIR R4 Patient that the app shows.
class PatientProfile {
  const PatientProfile({
    required this.name,
    required this.birthDate,
    this.email,
    this.phone,
  });

  factory PatientProfile.fromFhir(Map<String, dynamic> json) {
    String? contact(String system) {
      for (final entry in (json['telecom'] as List? ?? const [])) {
        if ((entry as Map)['system'] == system) return entry['value'] as String?;
      }
      return null;
    }

    final names = json['name'] as List;

    return PatientProfile(
      name: (names.first as Map)['text'] as String,
      // A date without a time: no time zone conversion.
      birthDate: DateTime.parse(json['birthDate'] as String),
      email: contact('email'),
      phone: contact('phone'),
    );
  }

  final String name;
  final DateTime birthDate;
  final String? email;
  final String? phone;
}