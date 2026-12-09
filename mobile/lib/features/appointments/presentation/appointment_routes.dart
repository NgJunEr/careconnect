import 'package:go_router/go_router.dart';

import '../../health_summary/presentation/health_summary_screen.dart';
import '../../medications/presentation/medications_screen.dart';
import '../../profile/presentation/profile_screen.dart';
import 'appointment_detail_screen.dart';
import 'appointments_screen.dart';
import 'request_appointment_screen.dart';

/// The signed-in area. Shared with widget tests so they use the real paths.
final appointmentRoutes = GoRoute(
  path: '/home',
  builder: (context, state) => const AppointmentsScreen(),
  routes: [
    GoRoute(
      path: 'new',
      builder: (context, state) => const RequestAppointmentScreen(),
    ),
    GoRoute(
      path: 'appointments/:id',
      builder: (context, state) => AppointmentDetailScreen(id: state.pathParameters['id']!),
    ),
    GoRoute(
      path: 'medications',
      builder: (context, state) => const MedicationsScreen(),
    ),
    GoRoute(
      path: 'health',
      builder: (context, state) => const HealthSummaryScreen(),
    ),
    GoRoute(
      path: 'profile',
      builder: (context, state) => const ProfileScreen(),
    ),
  ],
);