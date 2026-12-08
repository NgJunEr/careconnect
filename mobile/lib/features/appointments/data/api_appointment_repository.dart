import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../domain/appointment.dart';
import '../domain/appointment_repository.dart';

class ApiAppointmentRepository implements AppointmentRepository {
  ApiAppointmentRepository(this._dio);

  final Dio _dio;

  @override
  Future<List<Appointment>> list() => _guard(() async {
        final response = await _dio.get<Map<String, dynamic>>('/Appointment');
        return _resources(response.data).map(Appointment.fromFhir).toList();
      });

  @override
  Future<List<Practitioner>> practitioners() => _guard(() async {
        final response = await _dio.get<Map<String, dynamic>>('/Practitioner');
        return _resources(response.data).map(Practitioner.fromFhir).toList();
      });

  @override
  Future<void> request({
    required DateTime start,
    required String reason,
    String? practitionerId,
  }) =>
      _guard(() async {
        await _dio.post<void>(
          '/Appointment',
          data: {
            'requested_start': start.toUtc().toIso8601String(),
            'reason': reason,
            if (practitionerId != null) 'practitioner_id': int.parse(practitionerId),
          },
        );
      });

  @override
  Future<void> cancel(String id) => _guard(() async {
        await _dio.delete<void>('/Appointment/$id');
      });

  Iterable<Map<String, dynamic>> _resources(Map<String, dynamic>? bundle) {
    final entries = bundle?['entry'] as List? ?? const [];
    return entries.map((e) => (e as Map)['resource'] as Map<String, dynamic>);
  }

  Future<T> _guard<T>(Future<T> Function() action) async {
    try {
      return await action();
    } on DioException catch (e) {
      throw AppointmentException(switch (e.response?.statusCode) {
        401 => 'Your session has ended. Sign out and sign in again.',
        409 => 'This appointment can no longer be cancelled.',
        422 => 'Please check the details and try again.',
        429 => 'Too many requests. Please wait a minute and try again.',
        _ => "We couldn't reach CareConnect. Check your connection and try again.",
      });
    }
  }
}

final appointmentRepositoryProvider = Provider<AppointmentRepository>((ref) {
  return ApiAppointmentRepository(ref.watch(dioProvider));
});
