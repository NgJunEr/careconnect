import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/api_appointment_repository.dart';
import '../domain/appointment.dart';

// autoDispose: patient data is dropped once no screen shows it (e.g. after sign-out).
// retry is off so an error is shown at once, with a "Try again" button.
final appointmentsProvider = FutureProvider.autoDispose<List<Appointment>>(
  (ref) => ref.watch(appointmentRepositoryProvider).list(),
  retry: (_, _) => null,
);

final practitionersProvider = FutureProvider.autoDispose<List<Practitioner>>(
  (ref) => ref.watch(appointmentRepositoryProvider).practitioners(),
  retry: (_, _) => null,
);
