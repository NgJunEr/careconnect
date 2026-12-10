import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../session/session_expired.dart';
import '../storage/token_storage.dart';

/// Override at build time: flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
const apiBaseUrl = String.fromEnvironment(
  'API_BASE_URL',
  defaultValue: 'http://127.0.0.1:8000/api/v1',
);

final dioProvider = Provider<Dio>((ref) {
  final storage = ref.watch(tokenStorageProvider);

  final dio = Dio(
    BaseOptions(
      baseUrl: apiBaseUrl,
      connectTimeout: const Duration(seconds: 10),
      receiveTimeout: const Duration(seconds: 15),
      headers: {'Accept': 'application/json'},
    ),
  );

  // Adds the token to every request, and ends the session when the server
  // stops accepting it. There is deliberately no logging interceptor:
  // request and response bodies can contain patient data.
  dio.interceptors.add(
    InterceptorsWrapper(
      onRequest: (options, handler) async {
        final token = await storage.read();
        if (token != null) {
          options.headers['Authorization'] = 'Bearer $token';
        }
        handler.next(options);
      },
      onError: (error, handler) async {
        // Sign-in and register answer 401 for a wrong password, which is not an ended session.
        final isAuthCall = error.requestOptions.path.startsWith('/auth/');

        if (error.response?.statusCode == 401 && !isAuthCall) {
          await storage.delete();
          ref.read(sessionExpiredProvider.notifier).expire();
        }
        handler.next(error);
      },
    ),
  );

  return dio;
});