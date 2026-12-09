/// FHIR clinicalStatus code, for example "active".
String _status(Map<String, dynamic> json) {
  final coding = (json['clinicalStatus'] as Map)['coding'] as List;
  return (coding.first as Map)['code'] as String;
}

String _number(num value) =>
    value == value.roundToDouble() ? value.round().toString() : value.toStringAsFixed(1);

String _unit(String unit) => unit == 'mm[Hg]' ? 'mmHg' : unit;

/// A FHIR AllergyIntolerance.
class AllergyItem {
  const AllergyItem({
    required this.substance,
    required this.isHighRisk,
    required this.isActive,
    this.reaction,
  });

  factory AllergyItem.fromFhir(Map<String, dynamic> json) {
    String? reaction;
    final reactions = json['reaction'] as List?;
    if (reactions != null && reactions.isNotEmpty) {
      final manifestations = (reactions.first as Map)['manifestation'] as List?;
      if (manifestations != null && manifestations.isNotEmpty) {
        reaction = (manifestations.first as Map)['text'] as String?;
      }
    }

    return AllergyItem(
      substance: (json['code'] as Map)['text'] as String,
      reaction: reaction,
      isHighRisk: json['criticality'] == 'high',
      isActive: _status(json) == 'active',
    );
  }

  final String substance;
  final String? reaction;
  final bool isHighRisk;
  final bool isActive;
}

/// A FHIR Condition.
class HealthCondition {
  const HealthCondition({required this.name, required this.isActive, this.onset});

  factory HealthCondition.fromFhir(Map<String, dynamic> json) {
    final onset = json['onsetDateTime'];

    return HealthCondition(
      name: (json['code'] as Map)['text'] as String,
      // A date without a time: no time zone conversion.
      onset: onset is String ? DateTime.parse(onset) : null,
      isActive: _status(json) == 'active',
    );
  }

  final String name;
  final DateTime? onset;
  final bool isActive;
}

/// A FHIR vital-signs Observation, with its value ready to show.
class Vital {
  const Vital({required this.label, required this.value, required this.measuredAt});

  factory Vital.fromFhir(Map<String, dynamic> json) {
    final quantity = json['valueQuantity'] as Map?;
    String value;

    if (quantity != null) {
      value = '${_number(quantity['value'] as num)} ${_unit(quantity['unit'] as String)}';
    } else {
      // Blood pressure: systolic and diastolic as two components.
      final parts = (json['component'] as List)
          .map((c) => (c as Map)['valueQuantity'] as Map)
          .toList();
      value = '${parts.map((p) => _number(p['value'] as num)).join('/')} '
          '${_unit(parts.first['unit'] as String)}';
    }

    return Vital(
      label: (json['code'] as Map)['text'] as String,
      value: value,
      measuredAt: DateTime.parse(json['effectiveDateTime'] as String).toLocal(),
    );
  }

  final String label;
  final String value;
  final DateTime measuredAt;
}

class HealthSummary {
  const HealthSummary({required this.allergies, required this.conditions, required this.vitals});

  /// Keeps current allergies and conditions, and the newest reading of each
  /// vital type. [vitals] must be newest first, as the API returns them.
  factory HealthSummary.of({
    required List<AllergyItem> allergies,
    required List<HealthCondition> conditions,
    required List<Vital> vitals,
  }) {
    final seen = <String>{};

    return HealthSummary(
      allergies: allergies.where((a) => a.isActive).toList(),
      conditions: conditions.where((c) => c.isActive).toList(),
      vitals: vitals.where((v) => seen.add(v.label)).toList(),
    );
  }

  final List<AllergyItem> allergies;
  final List<HealthCondition> conditions;
  final List<Vital> vitals;
}