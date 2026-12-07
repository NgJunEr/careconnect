import 'dart:typed_data';

import 'package:careconnect/features/auth/data/api_auth_repository.dart';
import 'package:careconnect/features/auth/domain/auth_repository.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

import '../../../helpers/memory_token_storage.dart';

/// Answers every request with a fixed status and JSON body (no network).
class _FakeAdapter implements HttpClientAdapter {
  _FakeAdapter(this.status, this.body);

  final int status;
  final String body;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    return ResponseBody.fromString(
      body,
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

ApiAuthRepository _repo(MemoryTokenStorage storage, int status, String body) {
  final dio = Dio(BaseOptions(baseUrl: 'http://test.local/api/v1'))
    ..httpClientAdapter = _FakeAdapter(status, body);
  return ApiAuthRepository(dio, storage);
}

void main() {
  test('stores the token after a successful sign-in', () async {
    final storage = MemoryTokenStorage();
    final repo = _repo(storage, 200, '{"token":"abc123"}');

    await repo.signIn(email: 'maya@example.test', password: 'correct-horse-battery');

    expect(storage.token, 'abc123');
  });

  test('wrong credentials give a friendly message and store nothing', () async {
    final storage = MemoryTokenStorage();
    final repo = _repo(storage, 401, '{"message":"no"}');

    expect(
      () => repo.signIn(email: 'maya@example.test', password: 'wrong'),
      throwsA(
        isA<AuthException>().having(
          (e) => e.message,
          'message',
          'Invalid email or password. Please try again.',
        ),
      ),
    );
    expect(storage.token, isNull);
  });

  test('rate limiting gives its own message', () async {
    final repo = _repo(MemoryTokenStorage(), 429, '{}');

    expect(
      () => repo.signIn(email: 'maya@example.test', password: 'x'),
      throwsA(isA<AuthException>().having((e) => e.message, 'message', contains('Too many'))),
    );
  });
}