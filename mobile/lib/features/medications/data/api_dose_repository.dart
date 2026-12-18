import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../domain/dose.dart';
import '../domain/dose_repository.dart';

class ApiDoseRepository implements DoseRepository {
  ApiDoseRepository(this._dio);

  final Dio _dio;

  @override
  Future<List<TakenDose>> today() => _guard(() async {
        final response = await _dio.get<Map<String, dynamic>>('/MedicationAdministration');
        final entries = response.data?['entry'] as List? ?? const [];

        return entries
            .map((e) => TakenDose.fromFhir((e as Map)['resource'] as Map<String, dynamic>))
            .toList();
      });

  @override
  Future<TakenDose> markTaken({required String medicationId, required String time}) =>
      _guard(() async {
        final response = await _dio.post<Map<String, dynamic>>(
          '/MedicationAdministration',
          data: {'medication_id': int.parse(medicationId), 'scheduled_time': time},
        );
        return TakenDose.fromFhir(response.data!);
      });

  @override
  Future<void> undo(String doseId) => _guard<void>(() async {
        await _dio.delete<void>('/MedicationAdministration/$doseId');
      });

  Future<T> _guard<T>(Future<T> Function() call) async {
    try {
      return await call();
    } on DioException catch (e) {
      final status = e.response?.statusCode;
      if (status == 401) {
        throw const DoseException('Your session has ended. Sign out and sign in again.');
      }
      if (status == 422) {
        throw const DoseException("That dose isn't due right now.");
      }
      throw const DoseException("We couldn't reach CareConnect. Check your connection and try again.");
    }
  }
}

final doseRepositoryProvider = Provider<DoseRepository>((ref) {
  return ApiDoseRepository(ref.watch(dioProvider));
});