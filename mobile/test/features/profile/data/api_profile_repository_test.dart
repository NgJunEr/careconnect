import 'dart:typed_data';

import 'package:careconnect/features/profile/data/api_profile_repository.dart';
import 'package:careconnect/features/profile/domain/profile_repository.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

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

ApiProfileRepository _repo(_FakeAdapter adapter) {
  final dio = Dio(BaseOptions(baseUrl: 'http://test.local/api/v1'))..httpClientAdapter = adapter;
  return ApiProfileRepository(dio);
}

void main() {
  test('reads the profile from a FHIR Patient', () async {
    final adapter = _FakeAdapter(
      200,
      '{"resourceType":"Patient","id":"1","active":true,'
      '"name":[{"text":"Maya Lin"}],'
      '"telecom":[{"system":"email","value":"maya@example.test"}],'
      '"birthDate":"1989-04-14"}',
    );

    final profile = await _repo(adapter).me();

    expect(profile.name, 'Maya Lin');
    expect(profile.email, 'maya@example.test');
    expect(profile.phone, isNull);
    expect(profile.birthDate, DateTime(1989, 4, 14));
  });

  test('an ended session gives a friendly message', () async {
    final repo = _repo(_FakeAdapter(401, '{}'));

    await expectLater(
      repo.me(),
      throwsA(isA<ProfileException>().having((e) => e.message, 'message', contains('session'))),
    );
  });
}