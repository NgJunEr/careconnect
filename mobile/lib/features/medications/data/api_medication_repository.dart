import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../domain/medication.dart';
import '../domain/medication_repository.dart';

class ApiMedicationRepository implements MedicationRepository {
  ApiMedicationRepository(this._dio);

  final Dio _dio;

  @override
  Future<List<Medication>> list() async {
    try {
      final response = await _dio.get<Map<String, dynamic>>('/MedicationRequest');
      final entries = response.data?['entry'] as List? ?? const [];

      return entries
          .map((e) => Medication.fromFhir((e as Map)['resource'] as Map<String, dynamic>))
          .toList();
    } on DioException catch (e) {
      throw MedicationException(
        e.response?.statusCode == 401
            ? 'Your session has ended. Sign out and sign in again.'
            : "We couldn't reach CareConnect. Check your connection and try again.",
      );
    }
  }
}

final medicationRepositoryProvider = Provider<MedicationRepository>((ref) {
  return ApiMedicationRepository(ref.watch(dioProvider));
});