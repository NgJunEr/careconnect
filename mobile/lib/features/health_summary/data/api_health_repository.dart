import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../domain/health_repository.dart';
import '../domain/health_summary.dart';

class ApiHealthRepository implements HealthRepository {
  ApiHealthRepository(this._dio);

  final Dio _dio;

  @override
  Future<HealthSummary> load() async {
    try {
      final results = await Future.wait([
        _resources('/AllergyIntolerance'),
        _resources('/Condition'),
        _resources('/Observation'),
      ]);

      return HealthSummary.of(
        allergies: results[0].map(AllergyItem.fromFhir).toList(),
        conditions: results[1].map(HealthCondition.fromFhir).toList(),
        vitals: results[2].map(Vital.fromFhir).toList(),
      );
    } on DioException catch (e) {
      throw HealthException(
        e.response?.statusCode == 401
            ? 'Your session has ended. Sign out and sign in again.'
            : "We couldn't reach CareConnect. Check your connection and try again.",
      );
    }
  }

  Future<List<Map<String, dynamic>>> _resources(String path) async {
    final response = await _dio.get<Map<String, dynamic>>(path);
    final entries = response.data?['entry'] as List? ?? const [];

    return entries.map((e) => (e as Map)['resource'] as Map<String, dynamic>).toList();
  }
}

final healthRepositoryProvider = Provider<HealthRepository>((ref) {
  return ApiHealthRepository(ref.watch(dioProvider));
});