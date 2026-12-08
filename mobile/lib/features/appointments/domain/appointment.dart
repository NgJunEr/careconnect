enum AppointmentStatus {
  proposed('Pending'),
  booked('Booked'),
  fulfilled('Completed'),
  noshow('Missed'),
  cancelled('Cancelled');

  const AppointmentStatus(this.label);

  /// What the patient reads. The enum name is the FHIR R4 status code.
  final String label;
}

/// The parts of a FHIR R4 Appointment that the app shows.
class Appointment {
  const Appointment({
    required this.id,
    required this.status,
    this.start,
    this.requestedStart,
    this.reason,
    this.cancellationReason,
    this.clinicianName,
  });

  factory Appointment.fromFhir(Map<String, dynamic> json) {
    DateTime? time(Object? value) => value is String ? DateTime.parse(value).toLocal() : null;

    final requested = json['requestedPeriod'] as List?;
    final reasons = json['reasonCode'] as List?;
    final cancellation = json['cancelationReason'] as Map?; // R4 spelling

    String? clinician;
    for (final participant in (json['participant'] as List? ?? const [])) {
      final actor = (participant as Map)['actor'] as Map?;
      final reference = actor?['reference'] as String?;
      if (reference != null && reference.startsWith('Practitioner/')) {
        clinician = actor?['display'] as String?;
      }
    }

    return Appointment(
      id: json['id'] as String,
      status: AppointmentStatus.values.byName(json['status'] as String),
      start: time(json['start']),
      requestedStart: requested == null || requested.isEmpty
          ? null
          : time((requested.first as Map)['start']),
      reason: reasons == null || reasons.isEmpty ? null : (reasons.first as Map)['text'] as String?,
      cancellationReason: cancellation?['text'] as String?,
      clinicianName: clinician,
    );
  }

  final String id;
  final AppointmentStatus status;
  final DateTime? start;
  final DateTime? requestedStart;
  final String? reason;
  final String? cancellationReason;
  final String? clinicianName;

  /// The confirmed time, or the requested one while staff have not confirmed.
  DateTime? get when => start ?? requestedStart;

  /// Pending, or booked and still ahead. The server allows cancelling exactly these.
  bool isUpcoming(DateTime now) =>
      status == AppointmentStatus.proposed ||
      (status == AppointmentStatus.booked && (start?.isAfter(now) ?? true));
}

class Practitioner {
  const Practitioner({required this.id, required this.name});

  factory Practitioner.fromFhir(Map<String, dynamic> json) {
    final names = json['name'] as List;
    return Practitioner(id: json['id'] as String, name: (names.first as Map)['text'] as String);
  }

  final String id;
  final String name;
}

enum TimeWindow {
  morning('Morning (from 9:00)', 9),
  afternoon('Afternoon (from 14:00)', 14),
  evening('Evening (from 17:00)', 17);

  const TimeWindow(this.label, this.hour);

  final String label;
  final int hour;

  DateTime on(DateTime date) => DateTime(date.year, date.month, date.day, hour);
}
