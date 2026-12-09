import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../domain/patient_profile.dart';
import '../domain/profile_repository.dart';

class ApiProfileRepository implements ProfileRepository {
  ApiProfileRepository(this._dio);

  final Dio _dio;

  @override
  Future<PatientProfile> me() async {
    try {
      final response = await _dio.get<Map<String, dynamic>>('/Patient/me');
      return PatientProfile.fromFhir(response.data!);
    } on DioException catch (e) {
      throw ProfileException(
        e.response?.statusCode == 401
            ? 'Your session has ended. Sign out and sign in again.'
            : "We couldn't reach CareConnect. Check your connection and try again.",
      );
    }
  }
}

final profileRepositoryProvider = Provider<ProfileRepository>((ref) {
  return ApiProfileRepository(ref.watch(dioProvider));
});