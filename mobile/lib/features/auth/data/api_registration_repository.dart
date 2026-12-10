import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/network/api_client.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/auth_repository.dart';
import '../domain/registration_repository.dart';

class ApiRegistrationRepository implements RegistrationRepository {
  ApiRegistrationRepository(this._dio, this._storage);

  final Dio _dio;
  final TokenStorage _storage;

  @override
  Future<void> register({
    required String name,
    required String email,
    String? phone,
    required DateTime dateOfBirth,
    required String password,
  }) async {
    try {
      final response = await _dio.post<Map<String, dynamic>>(
        '/auth/register',
        data: {
          'name': name,
          'email': email,
          if (phone != null && phone.trim().isNotEmpty) 'phone': phone.trim(),
          // A date without a time or time zone.
          'date_of_birth': DateFormat('yyyy-MM-dd').format(dateOfBirth),
          'password': password,
        },
      );

      final token = response.data?['token'];
      if (token is! String) {
        throw const AuthException('Something went wrong. Please try again.');
      }
      await _storage.write(token);
    } on DioException catch (e) {
      if (e.response?.statusCode == 422) {
        final errors = (e.response?.data as Map?)?['errors'] as Map?;
        throw AuthException(
          errors != null && errors.containsKey('email')
              ? 'Check your email address. It may already be registered.'
              : 'Please check your details and try again.',
        );
      }
      throw const AuthException(
        "We couldn't reach CareConnect. Check your connection and try again.",
      );
    }
  }
}

final registrationRepositoryProvider = Provider<RegistrationRepository>((ref) {
  return ApiRegistrationRepository(ref.watch(dioProvider), ref.watch(tokenStorageProvider));
});