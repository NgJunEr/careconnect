import 'dart:typed_data';

import 'package:careconnect/core/network/api_client.dart';
import 'package:careconnect/core/session/session_expired.dart';
import 'package:careconnect/core/storage/token_storage.dart';
import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

import '../../helpers/memory_token_storage.dart';

class _UnauthorizedAdapter implements HttpClientAdapter {
  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    return ResponseBody.fromString(
      '{}',
      401,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  (ProviderContainer, MemoryTokenStorage, Dio) setUpClient() {
    final storage = MemoryTokenStorage()..token = 'abc123';
    final container = ProviderContainer(
      overrides: [tokenStorageProvider.overrideWithValue(storage)],
    );
    addTearDown(container.dispose);

    final dio = container.read(dioProvider)..httpClientAdapter = _UnauthorizedAdapter();
    return (container, storage, dio);
  }

  test('a 401 on a signed-in request ends the session', () async {
    final (container, storage, dio) = setUpClient();

    await expectLater(dio.get<void>('/Appointment'), throwsA(isA<DioException>()));

    expect(storage.token, isNull);
    expect(container.read(sessionExpiredProvider), isTrue);
  });

  test('a 401 on sign-in is just a wrong password, not an ended session', () async {
    final (container, storage, dio) = setUpClient();

    await expectLater(dio.post<void>('/auth/login'), throwsA(isA<DioException>()));

    expect(storage.token, 'abc123');
    expect(container.read(sessionExpiredProvider), isFalse);
  });
}