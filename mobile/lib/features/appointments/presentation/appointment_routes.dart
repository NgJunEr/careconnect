import 'package:go_router/go_router.dart';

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
      path: 'profile',
      builder: (context, state) => const ProfileScreen(),
    ),
  ],
);