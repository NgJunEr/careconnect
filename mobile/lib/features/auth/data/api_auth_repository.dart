import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/auth_repository.dart';

class ApiAuthRepository implements AuthRepository {
  ApiAuthRepository(this._dio, this._storage);

  final Dio _dio;
  final TokenStorage _storage;

  @override
  Future<void> signIn({required String email, required String password}) async {
    try {
      final response = await _dio.post<Map<String, dynamic>>(
        '/auth/login',
        data: {'email': email, 'password': password},
      );

      final token = response.data?['token'];
      if (token is! String) {
        throw const AuthException('Something went wrong. Please try again.');
      }
      await _storage.write(token);
    } on DioException catch (e) {
      final status = e.response?.statusCode;
      if (status == 401) {
        throw const AuthException('Invalid email or password. Please try again.');
      }
      if (status == 429) {
        throw const AuthException('Too many attempts. Please wait a minute and try again.');
      }
      throw const AuthException(
        "We couldn't reach CareConnect. Check your connection and try again.",
      );
    }
  }

  @override
  Future<void> signOut() async {
    try {
      await _dio.post<void>('/auth/logout');
    } on DioException {
      // Offline or already expired: still remove the token from this device.
    } finally {
      await _storage.delete();
    }
  }
}

final authRepositoryProvider = Provider<AuthRepository>((ref) {
  return ApiAuthRepository(ref.watch(dioProvider), ref.watch(tokenStorageProvider));
});