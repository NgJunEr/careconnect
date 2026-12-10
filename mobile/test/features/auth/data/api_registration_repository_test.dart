import 'dart:typed_data';

import 'package:careconnect/features/auth/data/api_registration_repository.dart';
import 'package:careconnect/features/auth/domain/auth_repository.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

import '../../../helpers/memory_token_storage.dart';

/// Answers every request with a fixed status and JSON body, and remembers the request.
class _FakeAdapter implements HttpClientAdapter {
  _FakeAdapter(this.status, this.body);

  final int status;
  final String body;
  RequestOptions? last;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    last = options;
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

ApiRegistrationRepository _repo(MemoryTokenStorage storage, _FakeAdapter adapter) {
  final dio = Dio(BaseOptions(baseUrl: 'http://test.local/api/v1'))..httpClientAdapter = adapter;
  return ApiRegistrationRepository(dio, storage);
}

Future<void> _register(ApiRegistrationRepository repo, {String? phone}) => repo.register(
      name: 'Maya Lin',
      email: 'maya@example.test',
      phone: phone,
      dateOfBirth: DateTime(1989, 4, 14),
      password: 'correct-horse-battery',
    );

void main() {
  test('sends the details and stores the token', () async {
    final storage = MemoryTokenStorage();
    final adapter = _FakeAdapter(201, '{"token":"abc123"}');

    await _register(_repo(storage, adapter), phone: '(555) 234-8910');

    final data = adapter.last!.data as Map;
    expect(adapter.last!.path, '/auth/register');
    expect(data['name'], 'Maya Lin');
    expect(data['date_of_birth'], '1989-04-14');
    expect(data['phone'], '(555) 234-8910');
    expect(storage.token, 'abc123');
  });

  test('an empty phone number is not sent', () async {
    final adapter = _FakeAdapter(201, '{"token":"abc123"}');

    await _register(_repo(MemoryTokenStorage(), adapter), phone: '  ');

    expect((adapter.last!.data as Map).containsKey('phone'), isFalse);
  });

  test('an email that is already registered gives a friendly message', () async {
    final storage = MemoryTokenStorage();
    final repo = _repo(
      storage,
      _FakeAdapter(422, '{"message":"no","errors":{"email":["The email has already been taken."]}}'),
    );

    await expectLater(
      _register(repo),
      throwsA(isA<AuthException>().having((e) => e.message, 'message', contains('already be registered'))),
    );
    expect(storage.token, isNull);
  });
}